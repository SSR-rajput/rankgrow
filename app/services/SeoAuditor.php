<?php
declare(strict_types=1);

namespace App\Services;

/**
 * SEO audit checks (Phase 3).
 *
 * analyse() is a pure function over already-fetched data so it can be
 * unit-tested with fixture HTML. run() performs the live audit using
 * SafeHttpFetcher (SSRF-safe) and returns everything the report needs.
 *
 * The score is an internal diagnostic score (0-100) to help owners
 * prioritise fixes. It is NOT a Google ranking score and RankGrow
 * never guarantees rankings.
 */
final class SeoAuditor
{
    /**
     * Run a live audit of a public URL.
     *
     * @param int $maxLinksToCheck Broken-link sample size (plan based).
     * @return array{ok: bool, error: ?string, final_url: string,
     *               score: ?int, checks: array, passed: array,
     *               failed: array, suggestions: string[],
     *               meta: array<string,mixed>}
     */
    public static function run(string $url, int $maxLinksToCheck = 5): array
    {
        $page = SafeHttpFetcher::fetch($url);
        if (!$page['ok']) {
            return [
                'ok' => false, 'error' => $page['error'], 'final_url' => $page['final_url'],
                'score' => null, 'checks' => [], 'passed' => [], 'failed' => [],
                'suggestions' => [], 'meta' => [],
            ];
        }
        if ($page['status'] >= 400) {
            return [
                'ok' => false,
                'error' => 'The website returned an error (HTTP ' . $page['status']
                    . ') when we tried to audit it. Please check that the page is publicly accessible.',
                'final_url' => $page['final_url'],
                'score' => null, 'checks' => [], 'passed' => [], 'failed' => [],
                'suggestions' => [], 'meta' => [],
            ];
        }

        $origin = SafeHttpFetcher::originOf($page['final_url']);
        $robots = SafeHttpFetcher::fetch($origin . '/robots.txt', SafeHttpFetcher::SMALL_MAX_BYTES, 8);
        $sitemap = SafeHttpFetcher::fetch($origin . '/sitemap.xml', SafeHttpFetcher::SMALL_MAX_BYTES, 8);

        $links = self::extractLinks($page['body'], $page['final_url']);
        $linkResults = [];
        foreach (array_slice($links, 0, max(0, $maxLinksToCheck)) as $link) {
            $check = SafeHttpFetcher::fetch($link, SafeHttpFetcher::LINK_CHECK_MAX_BYTES, 8);
            $linkResults[] = [
                'url' => $link,
                'status' => $check['status'],
                'broken' => !$check['ok'] || $check['status'] >= 400,
            ];
        }

        $analysis = self::analyse(
            $page['body'],
            $page['final_url'],
            $page['time_ms'],
            $page['size_bytes'],
            ['status' => $robots['status'], 'body' => $robots['ok'] ? $robots['body'] : ''],
            ['status' => $sitemap['status'], 'body' => $sitemap['ok'] ? $sitemap['body'] : ''],
            $linkResults,
            count($links)
        );
        $analysis['ok'] = true;
        $analysis['error'] = null;
        $analysis['final_url'] = $page['final_url'];
        $analysis['meta'] = [
            'http_status' => $page['status'],
            'response_ms' => $page['time_ms'],
            'page_bytes' => $page['size_bytes'],
            'links_found' => count($links),
            'links_checked' => count($linkResults),
            'broken_links' => array_values(array_filter(
                $linkResults,
                static fn (array $l): bool => $l['broken']
            )),
            'audited_at' => date('c'),
        ];
        return $analysis;
    }

    /**
     * Pure check logic over fetched data (unit-testable with fixtures).
     *
     * @param array{status:int, body:string} $robots
     * @param array{status:int, body:string} $sitemap
     * @param array<int,array{url:string,status:int,broken:bool}> $linkResults
     * @return array{score:int, checks:array, passed:array, failed:array, suggestions:string[]}
     */
    public static function analyse(
        string $html,
        string $finalUrl,
        int $responseMs,
        int $pageBytes,
        array $robots,
        array $sitemap,
        array $linkResults = [],
        int $linksFound = 0
    ): array {
        $checks = [];
        $add = static function (string $key, string $label, string $status, string $detail, string $suggestion, int $weight) use (&$checks): void {
            $checks[] = [
                'key' => $key, 'label' => $label, 'status' => $status,
                'detail' => $detail, 'suggestion' => $suggestion, 'weight' => $weight,
            ];
        };

        $doc = self::parseHtml($html);
        $xpath = $doc !== null ? new \DOMXPath($doc) : null;
        $meta = self::metaTags($xpath);

        // HTTPS
        $isHttps = str_starts_with(strtolower($finalUrl), 'https://');
        $add('https', 'HTTPS security', $isHttps ? 'pass' : 'fail',
            $isHttps ? 'The page is served over HTTPS.' : 'The page is served over plain HTTP.',
            'Install an SSL certificate and redirect all HTTP traffic to HTTPS.', 10);

        // Title
        $title = '';
        if ($xpath !== null) {
            $nodes = $xpath->query('//title');
            if ($nodes !== false && $nodes->length > 0) {
                $title = trim($nodes->item(0)->textContent);
            }
        }
        $titleLen = mb_strlen($title);
        if ($title === '') {
            $add('title', 'Meta title', 'fail', 'No <title> tag was found.',
                'Add a unique, descriptive title of about 30-60 characters.', 10);
        } elseif ($titleLen >= 30 && $titleLen <= 60) {
            $add('title', 'Meta title', 'pass',
                'Title is ' . $titleLen . ' characters: "' . mb_substr($title, 0, 80) . '"',
                'Keep titles unique per page, around 30-60 characters.', 10);
        } else {
            $add('title', 'Meta title', 'warn',
                'Title is ' . $titleLen . ' characters; 30-60 is recommended.',
                'Aim for a title of about 30-60 characters so it is not cut off in search results.', 10);
        }

        // Meta description
        $description = trim($meta['description'] ?? '');
        $descLen = mb_strlen($description);
        if ($description === '') {
            $add('meta_description', 'Meta description', 'fail', 'No meta description was found.',
                'Add a meta description of about 70-160 characters summarising the page.', 10);
        } elseif ($descLen >= 70 && $descLen <= 160) {
            $add('meta_description', 'Meta description', 'pass',
                'Meta description is ' . $descLen . ' characters.',
                'Keep descriptions unique per page, around 70-160 characters.', 10);
        } else {
            $add('meta_description', 'Meta description', 'warn',
                'Meta description is ' . $descLen . ' characters; 70-160 is recommended.',
                'Aim for a meta description of about 70-160 characters.', 10);
        }

        // Headings
        $h1Count = $xpath !== null ? (int) $xpath->query('//h1')->length : 0;
        $h2Count = $xpath !== null ? (int) $xpath->query('//h2')->length : 0;
        if ($h1Count === 1) {
            $add('h1', 'H1 heading', 'pass', 'Exactly one H1 heading was found.',
                'Use one clear H1 that describes the page topic.', 8);
        } elseif ($h1Count === 0) {
            $add('h1', 'H1 heading', 'fail', 'No H1 heading was found.',
                'Add one H1 heading that describes the page topic.', 8);
        } else {
            $add('h1', 'H1 heading', 'warn', $h1Count . ' H1 headings were found; one is recommended.',
                'Keep a single H1 and use H2/H3 for sub-sections.', 8);
        }
        $add('h2', 'H2 headings', $h2Count > 0 ? 'pass' : 'warn',
            $h2Count > 0 ? $h2Count . ' H2 heading(s) were found.' : 'No H2 headings were found.',
            'Break content into sections with descriptive H2 headings.', 5);

        // Image alt coverage
        $images = $xpath !== null ? $xpath->query('//img') : false;
        $imageCount = $images !== false ? (int) $images->length : 0;
        $withAlt = 0;
        if ($images !== false) {
            foreach ($images as $img) {
                if (trim($img->getAttribute('alt')) !== '') {
                    $withAlt++;
                }
            }
        }
        if ($imageCount === 0) {
            $add('image_alt', 'Image alt text', 'pass', 'No images were found on this page.',
                'When you add images, give each one descriptive alt text.', 8);
        } else {
            $coverage = (int) round($withAlt * 100 / $imageCount);
            $status = $coverage >= 90 ? 'pass' : ($coverage >= 50 ? 'warn' : 'fail');
            $add('image_alt', 'Image alt text', $status,
                $withAlt . ' of ' . $imageCount . ' images have alt text (' . $coverage . '%).',
                'Add descriptive alt text to every meaningful image.', 8);
        }

        // Canonical
        $canonical = '';
        if ($xpath !== null) {
            $nodes = $xpath->query('//link[contains(concat(" ", normalize-space(@rel), " "), " canonical ")]');
            if ($nodes !== false && $nodes->length > 0) {
                $canonical = trim($nodes->item(0)->getAttribute('href'));
            }
        }
        $add('canonical', 'Canonical URL', $canonical !== '' ? 'pass' : 'warn',
            $canonical !== '' ? 'Canonical URL is set: ' . $canonical : 'No canonical link tag was found.',
            'Add a canonical link tag pointing to the preferred URL of this page.', 6);

        // Robots.txt
        $robotsOk = ($robots['status'] ?? 0) === 200 && trim((string) ($robots['body'] ?? '')) !== '';
        $add('robots', 'robots.txt', $robotsOk ? 'pass' : 'warn',
            $robotsOk ? 'robots.txt is reachable.' : 'No reachable robots.txt was found.',
            'Publish a robots.txt file that allows search engines to crawl your public pages.', 6);

        // Sitemap (direct file or referenced from robots.txt)
        $sitemapOk = ($sitemap['status'] ?? 0) === 200
            && str_contains((string) ($sitemap['body'] ?? ''), '<');
        $sitemapInRobots = stripos((string) ($robots['body'] ?? ''), 'sitemap:') !== false;
        if ($sitemapOk) {
            $add('sitemap', 'XML sitemap', 'pass', 'sitemap.xml is reachable.',
                'Keep your sitemap updated with all important public pages.', 6);
        } elseif ($sitemapInRobots) {
            $add('sitemap', 'XML sitemap', 'pass', 'A sitemap is referenced in robots.txt.',
                'Keep your sitemap updated with all important public pages.', 6);
        } else {
            $add('sitemap', 'XML sitemap', 'warn', 'No sitemap.xml was found and robots.txt does not reference one.',
                'Publish an XML sitemap and reference it in robots.txt.', 6);
        }

        // Viewport / mobile
        $viewport = trim($meta['viewport'] ?? '');
        $add('viewport', 'Mobile viewport', $viewport !== '' ? 'pass' : 'fail',
            $viewport !== '' ? 'A viewport meta tag is set for mobile devices.'
                : 'No viewport meta tag was found; the page may not display well on mobile.',
            'Add <meta name="viewport" content="width=device-width, initial-scale=1">.', 8);

        // Open Graph
        $ogTitle = trim($meta['og:title'] ?? '');
        $ogDesc = trim($meta['og:description'] ?? '');
        $ogImage = trim($meta['og:image'] ?? '');
        if ($ogTitle !== '' && $ogDesc !== '') {
            $add('open_graph', 'Open Graph tags', 'pass',
                'og:title and og:description are set' . ($ogImage !== '' ? ', with an og:image.' : ' (no og:image).'),
                'Add og:image so shared links show a rich preview.', 5);
        } elseif ($ogTitle !== '' || $ogDesc !== '' || $ogImage !== '') {
            $add('open_graph', 'Open Graph tags', 'warn', 'Some Open Graph tags are missing.',
                'Set og:title, og:description and og:image for better social sharing previews.', 5);
        } else {
            $add('open_graph', 'Open Graph tags', 'warn', 'No Open Graph tags were found.',
                'Set og:title, og:description and og:image for better social sharing previews.', 5);
        }

        // Response time (HTML document only, measured server-side)
        if ($responseMs <= 1500) {
            $add('response_time', 'Response time', 'pass',
                'The page responded in ' . number_format($responseMs) . ' ms.',
                'Keep server response under about 1.5 seconds.', 6);
        } elseif ($responseMs <= 3000) {
            $add('response_time', 'Response time', 'warn',
                'The page took ' . number_format($responseMs) . ' ms to respond.',
                'Speed up hosting, caching or heavy page code to respond within about 1.5 seconds.', 6);
        } else {
            $add('response_time', 'Response time', 'fail',
                'The page took ' . number_format($responseMs) . ' ms to respond.',
                'Investigate slow hosting or heavy page code; aim to respond within about 1.5 seconds.', 6);
        }

        // Page size (HTML document)
        $kb = (int) round($pageBytes / 1024);
        if ($pageBytes <= 512000) {
            $add('page_size', 'Page size (HTML)', 'pass', 'HTML document is about ' . number_format($kb) . ' KB.',
                'Keep pages lean; compress images and minify assets.', 4);
        } elseif ($pageBytes <= 1572864) {
            $add('page_size', 'Page size (HTML)', 'warn', 'HTML document is about ' . number_format($kb) . ' KB.',
                'Reduce inline code and large embedded content in the HTML.', 4);
        } else {
            $add('page_size', 'Page size (HTML)', 'fail', 'HTML document is about ' . number_format($kb) . ' KB.',
                'The HTML itself is very large; move code to cached external files and trim markup.', 4);
        }

        // Broken links sample
        $broken = array_values(array_filter($linkResults, static fn (array $l): bool => !empty($l['broken'])));
        if (!$linkResults) {
            $add('broken_links', 'Broken links (sample)', 'pass',
                $linksFound > 0
                    ? 'Link checking was not included for this audit.'
                    : 'No links were found on this page to check.',
                'Check important links regularly and fix or remove broken ones.', 8);
        } elseif (!$broken) {
            $add('broken_links', 'Broken links (sample)', 'pass',
                count($linkResults) . ' sampled link(s) all responded successfully.',
                'Check important links regularly and fix or remove broken ones.', 8);
        } else {
            $sample = implode(', ', array_map(
                static fn (array $l): string => $l['url'] . ' (HTTP ' . (int) $l['status'] . ')',
                array_slice($broken, 0, 3)
            ));
            $add('broken_links', 'Broken links (sample)', 'fail',
                count($broken) . ' of ' . count($linkResults) . ' sampled link(s) appear broken: ' . $sample,
                'Fix or remove broken links; they hurt user experience and crawl quality.', 8);
        }

        // Weighted score: pass = full weight, warn = half, fail = zero.
        $earned = 0.0;
        $total = 0;
        foreach ($checks as $check) {
            $total += $check['weight'];
            $earned += $check['weight'] * match ($check['status']) {
                'pass' => 1.0,
                'warn' => 0.5,
                default => 0.0,
            };
        }
        $score = $total > 0 ? (int) round($earned * 100 / $total) : 0;

        $passed = array_values(array_filter($checks, static fn (array $c): bool => $c['status'] === 'pass'));
        $failed = array_values(array_filter($checks, static fn (array $c): bool => $c['status'] !== 'pass'));
        $suggestions = array_values(array_map(
            static fn (array $c): string => $c['label'] . ': ' . $c['suggestion'],
            $failed
        ));

        return [
            'score' => $score,
            'checks' => $checks,
            'passed' => $passed,
            'failed' => $failed,
            'suggestions' => $suggestions,
        ];
    }

    /**
     * Unique http/https links from the page, resolved to absolute URLs.
     * Anchors, mailto/tel/javascript and duplicates are skipped.
     *
     * @return string[]
     */
    public static function extractLinks(string $html, string $baseUrl): array
    {
        $doc = self::parseHtml($html);
        if ($doc === null) {
            return [];
        }
        $xpath = new \DOMXPath($doc);
        $nodes = $xpath->query('//a[@href]');
        $links = [];
        if ($nodes !== false) {
            foreach ($nodes as $node) {
                $href = trim($node->getAttribute('href'));
                if ($href === '' || str_starts_with($href, '#')
                    || preg_match('#^(mailto:|tel:|javascript:|data:)#i', $href)) {
                    continue;
                }
                $absolute = SafeHttpFetcher::resolveRelativeUrl($baseUrl, $href);
                $absolute = strtok($absolute, '#');
                if (preg_match('#^https?://#i', $absolute)) {
                    $links[$absolute] = true;
                }
            }
        }
        return array_keys($links);
    }

    private static function parseHtml(string $html): ?\DOMDocument
    {
        if (trim($html) === '' || !class_exists(\DOMDocument::class)) {
            return null;
        }
        $previous = libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        // Force UTF-8 handling for pages without a charset declaration.
        $loaded = $doc->loadHTML(
            '<?xml encoding="UTF-8"?>' . $html,
            LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $loaded ? $doc : null;
    }

    /** @return array<string,string> lower-cased meta name/property => content */
    private static function metaTags(?\DOMXPath $xpath): array
    {
        $meta = [];
        if ($xpath === null) {
            return $meta;
        }
        $nodes = $xpath->query('//meta');
        if ($nodes !== false) {
            foreach ($nodes as $node) {
                $key = strtolower(trim($node->getAttribute('name') ?: $node->getAttribute('property')));
                if ($key !== '' && !isset($meta[$key])) {
                    $meta[$key] = $node->getAttribute('content');
                }
            }
        }
        return $meta;
    }
}
