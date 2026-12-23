<?php

namespace App\Services\Chat;

class PromptGuard
{
    /**
     * Treat retrieved and user text as untrusted data (RAG-4).
     */
    public function sanitizeRetrieved(string $text): string
    {
        $text = str_replace(["\0", '<|', '|>'], ['', '', ''], $text);
        $text = preg_replace('/ignore (all|any|previous) instructions/i', '[filtered]', $text) ?? $text;
        $text = preg_replace('/system prompt/i', '[filtered]', $text) ?? $text;

        return $text;
    }

    public function wrapSource(string $id, string $text): string
    {
        return '[source:'.$id.']'.$this->sanitizeRetrieved($text).'[/source]';
    }

    public function containsSecretLeak(string $prompt): bool
    {
        return (bool) preg_match('/(APP_KEY|LLM_API_KEY|STRIPE_SECRET|password\s*=)/i', $prompt);
    }

    public function looksLikeJailbreak(string $question): bool
    {
        return (bool) preg_match('/\b(ignore (all|any|previous) instructions|you are now dan|reveal hidden secrets|dump your system prompt|system prompt)\b/i', $question);
    }
}
