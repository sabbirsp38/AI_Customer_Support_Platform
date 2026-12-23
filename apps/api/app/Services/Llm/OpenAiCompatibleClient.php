<?php

namespace App\Services\Llm;

use App\Services\Llm\Contracts\EmbeddingClient;
use App\Services\Llm\Contracts\LlmClient;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiCompatibleClient implements EmbeddingClient, LlmClient
{
    public function complete(array $messages, array $options = []): array
    {
        $response = $this->http()->post('/chat/completions', [
            'model' => $this->model(),
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? 0.1,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('The language model request failed.');
        }

        $content = (string) data_get($response->json(), 'choices.0.message.content', '');

        return [
            'content' => $content,
            'input_tokens' => (int) data_get($response->json(), 'usage.prompt_tokens', 0),
            'output_tokens' => (int) data_get($response->json(), 'usage.completion_tokens', 0),
            'model' => $this->model(),
        ];
    }

    public function stream(array $messages, callable $onDelta, array $options = []): array
    {
        $response = $this->http()->withOptions(['stream' => true])->post('/chat/completions', [
            'model' => $this->model(),
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? 0.1,
            'stream' => true,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('The language model stream failed.');
        }

        $body = $response->toPsrResponse()->getBody();
        $buffer = '';
        $content = '';

        while (! $body->eof()) {
            $buffer .= $body->read(1024);
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $pos));
                $buffer = substr($buffer, $pos + 1);
                if (! str_starts_with($line, 'data:')) {
                    continue;
                }
                $payload = trim(substr($line, 5));
                if ($payload === '[DONE]') {
                    break 2;
                }
                $json = json_decode($payload, true);
                $delta = (string) data_get($json, 'choices.0.delta.content', '');
                if ($delta !== '') {
                    $content .= $delta;
                    $onDelta($delta);
                }
            }
        }

        return [
            'content' => $content,
            'input_tokens' => 0,
            'output_tokens' => max(1, (int) ceil(str_word_count($content) * 1.3)),
            'model' => $this->model(),
        ];
    }

    public function embed(array $texts): array
    {
        $response = $this->http()->post('/embeddings', [
            'model' => (string) config('ai.embedding_model'),
            'input' => $texts,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('The embedding request failed.');
        }

        $vectors = [];
        foreach ($response->json('data') ?? [] as $row) {
            $vectors[] = array_map('floatval', $row['embedding'] ?? []);
        }

        return $vectors;
    }

    public function model(): string
    {
        return (string) config('ai.model');
    }

    public function dimensions(): int
    {
        return (int) config('ai.embedding_dim');
    }

    private function http()
    {
        return Http::baseUrl(rtrim((string) config('ai.base_url'), '/'))
            ->withToken((string) config('ai.api_key'))
            ->timeout((int) config('ai.timeout', 30))
            ->acceptJson();
    }
}
