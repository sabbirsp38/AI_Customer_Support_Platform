<?php

namespace App\Services\Support;

class PiiMasker
{
    public function mask(string $text): string
    {
        $text = preg_replace('/\b(?:\d[ -]*?){13,19}\b/', '[card]', $text) ?? $text;
        $text = preg_replace('/(password|passwd|pwd)\s*[:=]\s*\S+/i', '$1=[redacted]', $text) ?? $text;

        return $text;
    }
}
