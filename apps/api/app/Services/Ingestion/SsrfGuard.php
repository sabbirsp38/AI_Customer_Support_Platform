<?php

namespace App\Services\Ingestion;

use App\Exceptions\ApiException;

class SsrfGuard
{
    public function assertSafeUrl(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            throw ApiException::make('invalid_url', 'Enter a valid http or https URL.', 422);
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw ApiException::make('invalid_url', 'Only http and https URLs are allowed.', 422);
        }

        $host = strtolower($parts['host']);
        if (in_array($host, ['localhost', 'metadata.google.internal'], true) || str_ends_with($host, '.localhost')) {
            throw ApiException::make('ssrf_blocked', 'Private or internal addresses cannot be crawled.', 422);
        }

        $ips = $this->resolve($host);
        foreach ($ips as $ip) {
            if ($this->isPrivate($ip)) {
                throw ApiException::make('ssrf_blocked', 'Private or internal addresses cannot be crawled.', 422);
            }
        }

        return $url;
    }

    public function hostAllowed(string $url, array $allowedHosts): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach ($allowedHosts as $allowed) {
            $allowed = strtolower(trim($allowed));
            if ($allowed !== '' && ($host === $allowed || str_ends_with($host, '.'.$allowed))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $records = @dns_get_record($host, DNS_A + DNS_AAAA) ?: [];
        $ips = [];
        foreach ($records as $record) {
            if (isset($record['ip'])) {
                $ips[] = $record['ip'];
            }
            if (isset($record['ipv6'])) {
                $ips[] = $record['ipv6'];
            }
        }

        if ($ips === []) {
            $fallback = gethostbyname($host);
            if ($fallback !== $host) {
                $ips[] = $fallback;
            }
        }

        if ($ips === []) {
            throw ApiException::make('invalid_url', 'The host could not be resolved.', 422);
        }

        return $ips;
    }

    private function isPrivate(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return true;
        }

        return ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
}
