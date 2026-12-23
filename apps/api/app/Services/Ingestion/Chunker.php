<?php

namespace App\Services\Ingestion;

class Chunker
{
    /**
     * Split text into overlapping chunks of about 500-800 tokens (ING-1).
     *
     * @return array<int, array{content: string, token_count: int, metadata: array<string, mixed>}>
     */
    public function chunk(string $text, array $baseMetadata = []): array
    {
        $min = (int) config('ai.chunk_min_tokens', 500);
        $max = (int) config('ai.chunk_max_tokens', 800);
        $overlapRatio = (float) config('ai.chunk_overlap_ratio', 0.12);
        $target = (int) round(($min + $max) / 2);
        $overlap = max(1, (int) round($target * $overlapRatio));

        $sections = $this->sections($text);
        $chunks = [];

        foreach ($sections as $section) {
            $tokens = $this->tokens($section['content']);
            if ($tokens === []) {
                continue;
            }

            $offset = 0;
            $index = 0;
            while ($offset < count($tokens)) {
                $slice = array_slice($tokens, $offset, $target);
                $content = trim(implode(' ', $slice));
                if ($content !== '') {
                    $chunks[] = [
                        'content' => $content,
                        'token_count' => count($slice),
                        'metadata' => array_merge($baseMetadata, [
                            'heading' => $section['heading'],
                            'location' => $section['location'].'#'.$index,
                        ]),
                    ];
                }
                if ($offset + $target >= count($tokens)) {
                    break;
                }
                $offset += max(1, $target - $overlap);
                $index++;
            }
        }

        return $chunks;
    }

    public function tokenCount(string $text): int
    {
        return count($this->tokens($text));
    }

    /**
     * @return array<int, string>
     */
    public function tokens(string $text): array
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $text) ?? $text);

        return $normalized === '' ? [] : (preg_split('/\s+/', $normalized) ?: []);
    }

    /**
     * @return array<int, array{heading: string|null, location: string, content: string}>
     */
    private function sections(string $text): array
    {
        $lines = preg_split("/\r\n|\n|\r/", $text) ?: [];
        $sections = [];
        $heading = null;
        $buffer = [];
        $location = 1;

        $flush = function () use (&$sections, &$buffer, &$heading, &$location): void {
            $content = trim(implode("\n", $buffer));
            if ($content !== '') {
                $sections[] = [
                    'heading' => $heading,
                    'location' => 'section-'.$location,
                    'content' => $content,
                ];
                $location++;
            }
            $buffer = [];
        };

        foreach ($lines as $line) {
            if (preg_match('/^\s{0,3}#{1,6}\s+(.+)$/', $line, $match) || preg_match('/^([A-Z][A-Za-z0-9 ,.&-]{3,80})$/', trim($line), $match)) {
                $flush();
                $heading = trim($match[1]);
                $buffer[] = $heading;

                continue;
            }
            $buffer[] = $line;
        }
        $flush();

        return $sections === [] ? [['heading' => null, 'location' => 'section-1', 'content' => $text]] : $sections;
    }
}
