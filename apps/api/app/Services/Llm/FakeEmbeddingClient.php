<?php

namespace App\Services\Llm;

use App\Services\Llm\Contracts\EmbeddingClient;

/**
 * Deterministic bag-of-words embeddings for local development and tests.
 */
class FakeEmbeddingClient implements EmbeddingClient
{
    public function embed(array $texts): array
    {
        return array_map(fn (string $text) => $this->vector($text), $texts);
    }

    public function model(): string
    {
        return (string) config('ai.embedding_model', 'fake-embedding');
    }

    public function dimensions(): int
    {
        return (int) config('ai.embedding_dim', 32);
    }

    /**
     * @return array<int, float>
     */
    private function vector(string $text): array
    {
        $dim = $this->dimensions();
        $vector = array_fill(0, $dim, 0.0);
        $tokens = preg_split('/[^a-z0-9]+/i', strtolower($text)) ?: [];

        foreach ($tokens as $token) {
            if ($token === '') {
                continue;
            }
            $index = hexdec(substr(hash('sha256', $token), 0, 8)) % $dim;
            $vector[$index] += 1.0;
        }

        $norm = sqrt(array_sum(array_map(fn (float $value) => $value * $value, $vector))) ?: 1.0;

        return array_map(fn (float $value) => $value / $norm, $vector);
    }
}
