<?php

namespace App\Services\Ingestion;

use App\Exceptions\ApiException;
use Illuminate\Support\Facades\Http;

class WebsiteCrawler
{
    public function __construct(
        private readonly SsrfGuard $ssrf,
        private readonly DocumentParser $parser,
    ) {}

    /**
     * Crawl a site or sitemap with domain allow-list, page limit and robots.txt (KB-2).
     *
     * @return array<int, array{url: string, title: string, content: string}>
     */
    public function crawl(string $startUrl, ?int $maxPages = null): array
    {
        $this->ssrf->assertSafeUrl($startUrl);
        $host = strtolower((string) parse_url($startUrl, PHP_URL_HOST));
        $limit = $maxPages ?? (int) config('ai.crawl_max_pages', 25);
        $robots = $this->robots($startUrl, $host);

        $queue = $this->isSitemap($startUrl) ? $this->sitemapUrls($startUrl, $host) : [$startUrl];
        $seen = [];
        $pages = [];

        while ($queue !== [] && count($pages) < $limit) {
            $url = array_shift($queue);
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;

            if (! $this->ssrf->hostAllowed($url, [$host])) {
                continue;
            }
            if (! $this->allowedByRobots($url, $robots)) {
                continue;
            }

            $this->ssrf->assertSafeUrl($url);
            $response = Http::timeout(10)->withHeaders(['User-Agent' => 'SupportPlatformCrawler/1.0'])->get($url);
            if ($response->failed()) {
                continue;
            }

            $html = $response->body();
            $title = $this->title($html) ?: $url;
            $content = $this->parser->clean($html);
            if ($content !== '') {
                $pages[] = ['url' => $url, 'title' => $title, 'content' => $content];
            }

            if (! $this->isSitemap($startUrl)) {
                foreach ($this->links($html, $url) as $link) {
                    if ($this->ssrf->hostAllowed($link, [$host]) && ! isset($seen[$link])) {
                        $queue[] = $link;
                    }
                }
            }
        }

        if ($pages === []) {
            throw ApiException::make('crawl_failed', 'No crawlable pages were found.', 422);
        }

        return $pages;
    }

    /**
     * @return array<int, string>
     */
    private function sitemapUrls(string $sitemapUrl, string $host): array
    {
        $this->ssrf->assertSafeUrl($sitemapUrl);
        $xml = Http::timeout(10)->get($sitemapUrl)->body();
        preg_match_all('/<loc>\s*([^<]+)\s*<\/loc>/i', $xml, $matches);
        $urls = [];
        foreach ($matches[1] as $loc) {
            $loc = html_entity_decode(trim($loc));
            if ($this->ssrf->hostAllowed($loc, [$host])) {
                $urls[] = $loc;
            }
        }

        return $urls !== [] ? $urls : [$sitemapUrl];
    }

    /**
     * @return array<int, string>
     */
    private function robots(string $startUrl, string $host): array
    {
        $robotsUrl = parse_url($startUrl, PHP_URL_SCHEME).'://'.$host.'/robots.txt';
        try {
            $this->ssrf->assertSafeUrl($robotsUrl);
            $body = Http::timeout(5)->get($robotsUrl)->body();
        } catch (\Throwable) {
            return [];
        }

        $disallow = [];
        $applies = false;
        foreach (preg_split("/\r\n|\n|\r/", $body) ?: [] as $line) {
            $line = trim($line);
            if (preg_match('/^user-agent:\s*(.+)$/i', $line, $match)) {
                $agent = strtolower(trim($match[1]));
                $applies = $agent === '*' || str_contains($agent, 'supportplatform');
            } elseif ($applies && preg_match('/^disallow:\s*(.*)$/i', $line, $match)) {
                $path = trim($match[1]);
                if ($path !== '') {
                    $disallow[] = $path;
                }
            }
        }

        return $disallow;
    }

    /**
     * @param  array<int, string>  $disallow
     */
    private function allowedByRobots(string $url, array $disallow): bool
    {
        $path = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
        foreach ($disallow as $rule) {
            if ($rule === '/' || str_starts_with($path, $rule)) {
                return false;
            }
        }

        return true;
    }

    private function isSitemap(string $url): bool
    {
        return str_contains(strtolower($url), 'sitemap');
    }

    private function title(string $html): ?string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $match)) {
            return trim(html_entity_decode(strip_tags($match[1])));
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function links(string $html, string $base): array
    {
        preg_match_all('/href=["\']([^"\']+)["\']/i', $html, $matches);
        $links = [];
        foreach ($matches[1] as $href) {
            $absolute = $this->absolutize($base, html_entity_decode($href));
            if ($absolute !== null) {
                $links[] = $absolute;
            }
        }

        return array_values(array_unique($links));
    }

    private function absolutize(string $base, string $href): ?string
    {
        if (str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'javascript:')) {
            return null;
        }
        if (preg_match('#^https?://#i', $href)) {
            return strtok($href, '#') ?: $href;
        }
        $parts = parse_url($base);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }
        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }

        return $origin.'/'.ltrim($href, '/');
    }
}
