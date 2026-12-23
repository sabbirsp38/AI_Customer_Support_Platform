<?php

namespace App\Services\Llm\Contracts;

interface EmbeddingClient
{
    /**
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>>
     */
    public function embed(array $texts): array;

    public function model(): string;

    public function dimensions(): int;
}
