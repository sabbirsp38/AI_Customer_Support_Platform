<?php

namespace App\Services\Retrieval;

use App\Models\Bot;
use App\Services\Llm\Contracts\EmbeddingClient;
use Illuminate\Support\Facades\DB;

class HybridRetriever
{
    public function __construct(
        private readonly EmbeddingClient $embeddings,
        private readonly RankFusion $fusion,
    ) {}

    /**
     * Hybrid vector + keyword retrieval, always filtered by tenant and bot (RAG-1).
     *
     * @return array<int, array{id: string, content: string, score: float, metadata: array<string, mixed>, source_id: string}>
     */
    public function retrieve(Bot $bot, string $query, ?int $limit = null): array
    {
        $limit = $limit ?? (int) config('ai.retrieval_limit', 8);
        $vector = $this->embeddings->embed([$query])[0] ?? [];
        $literal = '['.implode(',', array_map(fn ($value) => sprintf('%.8F', $value), $vector)).']';

        $vectorRows = DB::select(
            'SELECT id, content, metadata, source_id, 1 - (embedding <=> ?::vector) AS score
             FROM chunks
             WHERE organization_id = ? AND bot_id = ? AND embedding IS NOT NULL
             ORDER BY embedding <=> ?::vector
             LIMIT 20',
            [$literal, $bot->organization_id, $bot->id, $literal],
        );

        $keywordRows = DB::select(
            'SELECT id, content, metadata, source_id, ts_rank(tsv, plainto_tsquery(\'english\', ?)) AS score
             FROM chunks
             WHERE organization_id = ? AND bot_id = ? AND tsv @@ plainto_tsquery(\'english\', ?)
             ORDER BY score DESC
             LIMIT 20',
            [$query, $bot->organization_id, $bot->id, $query],
        );

        $byId = [];
        foreach ([...$vectorRows, ...$keywordRows] as $row) {
            $byId[$row->id] = $row;
        }

        $fused = $this->fusion->fuse([
            array_map(fn ($row) => $row->id, $vectorRows),
            array_map(fn ($row) => $row->id, $keywordRows),
        ]);

        $results = [];
        foreach (array_slice($fused, 0, $limit) as $item) {
            $row = $byId[$item['id']] ?? null;
            if ($row === null) {
                continue;
            }
            $results[] = [
                'id' => $row->id,
                'content' => $row->content,
                'score' => (float) $item['score'],
                'metadata' => json_decode($row->metadata ?? '[]', true) ?: [],
                'source_id' => $row->source_id,
            ];
        }

        return $this->rerank($query, $results);
    }

    /**
     * @param  array<int, array{id: string, content: string, score: float, metadata: array<string, mixed>, source_id: string}>  $results
     * @return array<int, array{id: string, content: string, score: float, metadata: array<string, mixed>, source_id: string}>
     */
    private function rerank(string $query, array $results): array
    {
        $tokens = preg_split('/[^a-z0-9]+/i', strtolower($query)) ?: [];
        foreach ($results as &$result) {
            $overlap = 0;
            $haystack = strtolower($result['content']);
            foreach ($tokens as $token) {
                if (strlen($token) > 2 && str_contains($haystack, $token)) {
                    $overlap++;
                }
            }
            $result['score'] = min(1, ($result['score'] * 8) + ($overlap * 0.12));
        }
        unset($result);

        usort($results, fn ($a, $b) => $b['score'] <=> $a['score']);

        return $results;
    }
}
