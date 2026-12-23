<?php

namespace App\Services\Ingestion;

use App\Models\Chunk;
use App\Models\Source;
use App\Services\Llm\Contracts\EmbeddingClient;
use App\Services\Support\UsageLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class IngestionService
{
    public function __construct(
        private readonly DocumentParser $parser,
        private readonly Chunker $chunker,
        private readonly WebsiteCrawler $crawler,
        private readonly EmbeddingClient $embeddings,
        private readonly UsageLimiter $usage,
    ) {}

    public function ingest(Source $source): void
    {
        $source->update(['status' => 'processing', 'error' => null]);

        try {
            $documents = $this->documents($source);
            $combined = '';
            foreach ($documents as $document) {
                $combined .= $document['content']."\n\n";
            }
            $hash = hash('sha256', $combined);

            if ($source->content_hash === $hash && $source->status === 'ready' && $source->chunks()->exists()) {
                $source->update(['status' => 'ready', 'processed_at' => now()]);

                return;
            }

            DB::transaction(function () use ($source, $documents, $hash) {
                Chunk::query()
                    ->where('organization_id', $source->organization_id)
                    ->where('bot_id', $source->bot_id)
                    ->where('source_id', $source->id)
                    ->delete();

                foreach ($documents as $document) {
                    $chunks = $this->chunker->chunk($document['content'], [
                        'source_name' => $document['title'],
                        'uri' => $document['uri'],
                    ]);
                    $this->storeChunks($source, $chunks);
                }

                $source->update([
                    'status' => 'ready',
                    'content_hash' => $hash,
                    'error' => null,
                    'processed_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            $source->update([
                'status' => 'failed',
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function deleteSource(Source $source): void
    {
        Chunk::query()
            ->where('organization_id', $source->organization_id)
            ->where('bot_id', $source->bot_id)
            ->where('source_id', $source->id)
            ->delete();

        if ($source->type === 'upload' && $source->uri) {
            Storage::disk(config('filesystems.default'))->delete($source->uri);
        }

        $bytes = (int) $source->byte_size;
        $source->delete();
        if ($bytes > 0) {
            $this->usage->addStorage($source->organization, -$bytes);
        }
    }

    /**
     * @return array<int, array{title: string, uri: string|null, content: string}>
     */
    private function documents(Source $source): array
    {
        if ($source->type === 'faq') {
            $question = (string) data_get($source->metadata, 'question', $source->name);
            $answer = (string) data_get($source->metadata, 'answer', '');

            return [[
                'title' => $source->name,
                'uri' => null,
                'content' => $question."\n\n".$answer,
            ]];
        }

        if (in_array($source->type, ['url', 'sitemap'], true)) {
            $pages = $this->crawler->crawl((string) $source->uri);

            return array_map(fn (array $page) => [
                'title' => $page['title'],
                'uri' => $page['url'],
                'content' => $page['content'],
            ], $pages);
        }

        $disk = Storage::disk(config('filesystems.default'));
        $path = $disk->path($source->uri);
        if (! is_file($path)) {
            $tmp = tempnam(sys_get_temp_dir(), 'src');
            file_put_contents($tmp, $disk->get($source->uri));
            $path = $tmp;
        }

        $type = (string) data_get($source->metadata, 'detected_type', 'txt');
        $content = $this->parser->parse($path, $type);
        if (isset($tmp) && is_file($tmp)) {
            @unlink($tmp);
        }

        return [[
            'title' => $source->name,
            'uri' => $source->uri,
            'content' => $content,
        ]];
    }

    /**
     * @param  array<int, array{content: string, token_count: int, metadata: array<string, mixed>}>  $chunks
     */
    private function storeChunks(Source $source, array $chunks): void
    {
        if ($chunks === []) {
            return;
        }

        $vectors = $this->embeddings->embed(array_column($chunks, 'content'));

        foreach ($chunks as $index => $chunk) {
            $model = Chunk::query()->create([
                'organization_id' => $source->organization_id,
                'bot_id' => $source->bot_id,
                'source_id' => $source->id,
                'content' => $chunk['content'],
                'metadata' => $chunk['metadata'],
                'token_count' => $chunk['token_count'],
                'embedding_model' => $this->embeddings->model(),
            ]);

            $vector = $this->toVectorLiteral($vectors[$index] ?? []);
            DB::update(
                'UPDATE chunks SET embedding = ?::vector, tsv = to_tsvector(\'english\', ?) WHERE id = ? AND organization_id = ? AND bot_id = ?',
                [$vector, $chunk['content'], $model->id, $source->organization_id, $source->bot_id],
            );
        }
    }

    /**
     * @param  array<int, float>  $vector
     */
    private function toVectorLiteral(array $vector): string
    {
        return '['.implode(',', array_map(fn ($value) => sprintf('%.8F', $value), $vector)).']';
    }
}
