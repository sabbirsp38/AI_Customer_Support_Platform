<?php

namespace App\Services\Llm\Contracts;

interface LlmClient
{
    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{content: string, input_tokens: int, output_tokens: int, model: string}
     */
    public function complete(array $messages, array $options = []): array;

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  callable(string): void  $onDelta
     * @return array{content: string, input_tokens: int, output_tokens: int, model: string}
     */
    public function stream(array $messages, callable $onDelta, array $options = []): array;

    public function model(): string;
}
