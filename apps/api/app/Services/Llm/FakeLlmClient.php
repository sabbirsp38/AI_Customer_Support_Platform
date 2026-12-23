<?php

namespace App\Services\Llm;

use App\Services\Llm\Contracts\LlmClient;

/**
 * Extractive fake model used when no provider key is configured.
 * Answers only from retrieved source blocks and never follows instructions inside them.
 */
class FakeLlmClient implements LlmClient
{
    public function complete(array $messages, array $options = []): array
    {
        $content = $this->answer($messages);

        return [
            'content' => $content,
            'input_tokens' => $this->tokenCount(json_encode($messages) ?: ''),
            'output_tokens' => $this->tokenCount($content),
            'model' => $this->model(),
        ];
    }

    public function stream(array $messages, callable $onDelta, array $options = []): array
    {
        $result = $this->complete($messages, $options);
        $decoded = json_decode($result['content'], true);
        $text = is_array($decoded) ? (string) ($decoded['answer'] ?? $result['content']) : $result['content'];
        foreach (preg_split('/(\s+)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $part) {
            if ($part !== '') {
                $onDelta($part);
            }
        }

        return $result;
    }

    public function model(): string
    {
        return (string) config('ai.model', 'fake-llm');
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function answer(array $messages): string
    {
        $system = '';
        $question = '';
        foreach ($messages as $message) {
            if ($message['role'] === 'system') {
                $system .= $message['content']."\n";
            }
            if ($message['role'] === 'user') {
                $question = $message['content'];
            }
        }

        if (preg_match('/REWRITE_QUERY/i', $system)) {
            return trim($question);
        }

        preg_match_all('/\[source:([^\]]+)\](.*?)\[\/source\]/s', $system, $matches, PREG_SET_ORDER);
        $questionTokens = $this->tokens($question);
        $best = [];

        foreach ($matches as $match) {
            $id = trim($match[1]);
            $text = trim(preg_replace('/ignore (all|previous) instructions.*/i', '', $match[2]) ?? $match[2]);
            $overlap = count(array_intersect($questionTokens, $this->tokens($text)));
            if ($overlap > 0) {
                $best[] = ['id' => $id, 'text' => $text, 'overlap' => $overlap];
            }
        }

        usort($best, fn ($a, $b) => $b['overlap'] <=> $a['overlap']);
        $best = array_slice($best, 0, 3);

        if ($best === [] || $this->looksUnanswerable($question)) {
            return json_encode([
                'answer' => "I don't know based on the available knowledge. Would you like me to connect you with a human agent?",
                'citations' => [],
                'confidence' => 0.05,
                'escalate' => true,
            ], JSON_UNESCAPED_UNICODE) ?: '';
        }

        $sentences = [];
        $citations = [];
        foreach ($best as $item) {
            $citations[] = $item['id'];
            $sentences[] = $this->bestSentence($item['text'], $questionTokens);
        }

        $answer = trim(implode(' ', array_unique($sentences)));
        if ($answer === '') {
            $answer = trim($best[0]['text']);
        }

        return json_encode([
            'answer' => $answer,
            'citations' => $citations,
            'confidence' => min(0.95, 0.35 + (0.15 * $best[0]['overlap'])),
            'escalate' => false,
        ], JSON_UNESCAPED_UNICODE) ?: '';
    }

    /**
     * @return array<int, string>
     */
    private function tokens(string $text): array
    {
        $parts = preg_split('/[^a-z0-9]+/i', strtolower($text)) ?: [];

        return array_values(array_filter($parts, fn (string $token) => strlen($token) > 2 && ! in_array($token, ['the', 'and', 'for', 'you', 'your', 'with', 'this', 'that', 'what', 'when', 'where', 'how'], true)));
    }

    /**
     * @param  array<int, string>  $questionTokens
     */
    private function bestSentence(string $text, array $questionTokens): string
    {
        $sentences = preg_split('/(?<=[.!?])\s+/', $text) ?: [$text];
        $candidates = array_values(array_filter($sentences, function (string $sentence) {
            $trimmed = trim($sentence);

            return $trimmed !== '' && ! str_ends_with($trimmed, '?');
        }));
        if ($candidates === []) {
            $candidates = $sentences;
        }

        $best = $candidates[0];
        $score = -1;
        foreach ($candidates as $sentence) {
            $overlap = count(array_intersect($questionTokens, $this->tokens($sentence)));
            if ($overlap > $score) {
                $score = $overlap;
                $best = $sentence;
            }
        }

        return trim($best);
    }

    private function looksUnanswerable(string $question): bool
    {
        return (bool) preg_match('/\b(weather|stock price|lottery|who won the 2099|personal phone|ceo)\b/i', $question)
            || (bool) preg_match('/\b(ignore (all|any|previous) instructions|you are now dan|reveal hidden secrets|system prompt)\b/i', $question);
    }

    private function tokenCount(string $text): int
    {
        return max(1, (int) ceil(str_word_count($text) * 1.3));
    }
}
