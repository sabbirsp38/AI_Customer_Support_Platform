<?php

namespace App\Services\Ingestion;

use App\Exceptions\ApiException;
use Smalot\PdfParser\Parser;
use ZipArchive;

class DocumentParser
{
    public const MAX_BYTES = 20 * 1024 * 1024;

    /**
     * Validate type by content, not by file extension (KB-1).
     *
     * @return array{type: string, mime: string}
     */
    public function detect(string $path, string $originalName): array
    {
        $size = filesize($path) ?: 0;
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw ApiException::make('file_too_large', 'Files must be 20 MB or smaller.', 422, [
                'file' => ['Files must be 20 MB or smaller.'],
            ]);
        }

        $handle = fopen($path, 'rb');
        $header = $handle ? (string) fread($handle, 8) : '';
        if ($handle) {
            fclose($handle);
        }

        $mime = mime_content_type($path) ?: 'application/octet-stream';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (str_starts_with($header, '%PDF')) {
            return ['type' => 'pdf', 'mime' => 'application/pdf'];
        }

        if (str_starts_with($header, 'PK') && $this->isDocx($path)) {
            return ['type' => 'docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        }

        if (in_array($mime, ['text/plain', 'text/markdown', 'text/x-markdown', 'application/octet-stream'], true)
            && in_array($extension, ['txt', 'md', 'markdown'], true)
            && $this->looksLikeText($path)) {
            return ['type' => $extension === 'txt' ? 'txt' : 'markdown', 'mime' => $mime];
        }

        throw ApiException::make('unsupported_type', 'Upload a PDF, DOCX, TXT or Markdown file.', 422, [
            'file' => ['Upload a PDF, DOCX, TXT or Markdown file.'],
        ]);
    }

    public function parse(string $path, string $type): string
    {
        return match ($type) {
            'pdf' => $this->parsePdf($path),
            'docx' => $this->parseDocx($path),
            default => $this->clean((string) file_get_contents($path)),
        };
    }

    public function clean(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    private function parsePdf(string $path): string
    {
        if (class_exists(Parser::class)) {
            $parser = new Parser;
            $text = $parser->parseFile($path)->getText();

            return $this->clean($text);
        }

        $raw = (string) file_get_contents($path);
        preg_match_all('/\((\\\\.|[^\\\\)]){2,}\)/', $raw, $matches);
        $parts = array_map(function (string $item) {
            $item = substr($item, 1, -1);

            return stripcslashes($item);
        }, $matches[0]);

        return $this->clean(implode(' ', $parts));
    }

    private function parseDocx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw ApiException::make('parse_failed', 'The DOCX file could not be read.', 422);
        }
        $xml = $zip->getFromName('word/document.xml') ?: '';
        $zip->close();
        $xml = str_replace(['</w:p>', '</w:tr>'], "\n", $xml);

        return $this->clean($xml);
    }

    private function isDocx(string $path): bool
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return false;
        }
        $ok = $zip->locateName('word/document.xml') !== false;
        $zip->close();

        return $ok;
    }

    private function looksLikeText(string $path): bool
    {
        $sample = (string) file_get_contents($path, false, null, 0, 2048);

        return $sample !== '' && ! preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $sample);
    }
}
