<?php
declare(strict_types=1);

namespace App\Services;

use App\Controllers\WebsiteController;

/**
 * SSRF-safe HTTP fetcher for SEO audits (Phase 3).
 *
 * Every URL that RankGrow fetches server-side goes through here:
 *  - http/https only, no credentials in the URL, no custom ports
 *  - hostnames are resolved and EVERY resolved address must be a public
 *    IP (private, loopback, link-local, CGNAT, multicast, reserved and
 *    documentation ranges are blocked, for IPv4 and IPv6)
 *  - the connection is pinned to a validated IP (CURLOPT_RESOLVE) so a
 *    DNS answer cannot change between validation and connection
 *    (DNS-rebinding / TOCTOU protection); TLS still verifies the hostname
 *  - redirects are followed manually (max 3) and every redirect target
 *    is re-validated from scratch
 *  - connect/total timeouts and a hard response-size cap
 *
 * Test override: AUDIT_ALLOW_PRIVATE_FOR_TESTS=true disables the
 * private-address and custom-port blocks so audits can run against a
 * local fixture server during automated tests. It defaults to OFF and
 * must never be enabled in production.
 */
final class SafeHttpFetcher
{
    public const MAX_REDIRECTS = 3;
    public const DEFAULT_MAX_BYTES = 2097152;   // 2 MB
    public const SMALL_MAX_BYTES = 524288;      // 512 KB (robots/sitemap)
    public const LINK_CHECK_MAX_BYTES = 65536;  // 64 KB (status only)

    public static function allowPrivateForTests(): bool
    {
        return (bool) config('audit.allow_private_for_tests', false);
    }

    /**
     * Validate a URL for server-side fetching.
     *
     * @return array{0: ?string, 1: ?string} [normalised URL, error message]
     */
    public static function validateUrl(string $rawUrl): array
    {
        $rawUrl = trim($rawUrl);
        if (self::allowPrivateForTests()) {
            // Test mode only: still http/https, no credentials, sane length.
            if ($rawUrl === '' || mb_strlen($rawUrl) > 500 || preg_match('/\s/', $rawUrl)) {
                return [null, 'Please enter a valid website URL.'];
            }
            $candidate = preg_match('#^[a-z][a-z0-9+.-]*://#i', $rawUrl)
                ? $rawUrl
                : 'http://' . $rawUrl;
            $parts = parse_url($candidate);
            if ($parts === false || empty($parts['host'])
                || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
                || isset($parts['user']) || isset($parts['pass'])) {
                return [null, 'Please enter a valid website URL.'];
            }
            return [$candidate, null];
        }

        // Reuse the Phase 2 submission validation: scheme, credentials,
        // localhost/.local/.internal, private IP literals, custom ports.
        [$url, , $error] = WebsiteController::normaliseUrl($rawUrl);
        if ($error !== null || $url === null) {
            return [null, 'This website address cannot be audited. Only public http:// or https:// websites can be checked.'];
        }
        return [$url, null];
    }

    /**
     * True only for globally routable public IPs. Blocks loopback,
     * private, link-local, CGNAT, multicast, reserved, broadcast and
     * documentation ranges, including IPv4-mapped IPv6 addresses.
     */
    public static function isPublicIp(string $ip): bool
    {
        $ip = trim($ip, "[] \t");
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return false;
        }

        if (strlen($packed) === 16) {
            // IPv4-mapped (::ffff:a.b.c.d) and IPv4-compatible: judge the v4 part.
            if (str_starts_with($packed, "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff")
                || str_starts_with($packed, str_repeat("\x00", 12))) {
                return self::isPublicIp((string) inet_ntop(substr($packed, 12)));
            }
            $first = ord($packed[0]);
            $second = ord($packed[1]);
            if ($packed === inet_pton('::1') || $packed === inet_pton('::')) {
                return false; // loopback / unspecified
            }
            if ($first === 0xfe && ($second & 0xc0) === 0x80) {
                return false; // fe80::/10 link-local
            }
            if (($first & 0xfe) === 0xfc) {
                return false; // fc00::/7 unique local
            }
            if ($first === 0xff) {
                return false; // ff00::/8 multicast
            }
            if ($first === 0x20 && $second === 0x01
                && ord($packed[2]) === 0x0d && ord($packed[3]) === 0xb8) {
                return false; // 2001:db8::/32 documentation
            }
            if ($first === 0x01 && $second === 0x00) {
                return false; // 100::/64 discard-only (first 64 bits check below is enough here)
            }
            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        }

        $long = ip2long($ip);
        if ($long === false) {
            return false;
        }
        $blocked = [
            ['0.0.0.0', 8],        // "this host" / software
            ['10.0.0.0', 8],       // private
            ['100.64.0.0', 10],    // CGNAT shared address space
            ['127.0.0.0', 8],      // loopback
            ['169.254.0.0', 16],   // link-local (cloud metadata lives here)
            ['172.16.0.0', 12],    // private
            ['192.0.0.0', 24],     // IETF protocol assignments
            ['192.0.2.0', 24],     // TEST-NET-1 documentation
            ['192.88.99.0', 24],   // 6to4 relay (deprecated)
            ['192.168.0.0', 16],   // private
            ['198.18.0.0', 15],    // benchmarking
            ['198.51.100.0', 24],  // TEST-NET-2 documentation
            ['203.0.113.0', 24],   // TEST-NET-3 documentation
            ['224.0.0.0', 4],      // multicast
            ['240.0.0.0', 4],      // reserved + broadcast
        ];
        foreach ($blocked as [$network, $prefix]) {
            $mask = $prefix === 0 ? 0 : (0xFFFFFFFF << (32 - $prefix)) & 0xFFFFFFFF;
            if (($long & $mask) === (ip2long($network) & $mask)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Resolve a host and return its addresses only when every one is
     * public. Returns [ips, error]. IP literals are judged directly.
     *
     * @return array{0: string[], 1: ?string}
     */
    public static function resolvePublic(string $host): array
    {
        $host = strtolower(trim($host, "[] \t."));
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (self::allowPrivateForTests() || self::isPublicIp($host)) {
                return [[$host], null];
            }
            return [[], 'This website address is not a public address and cannot be audited.'];
        }

        $ips = [];
        $records = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (!empty($record['ip'])) {
                    $ips[] = $record['ip'];
                }
                if (!empty($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }
        if (!$ips) {
            $v4 = @gethostbynamel($host);
            if (is_array($v4)) {
                $ips = $v4;
            }
        }
        $ips = array_values(array_unique($ips));
        if (!$ips) {
            return [[], 'We could not resolve this website address. Please check that the website is online and the URL is correct.'];
        }
        if (!self::allowPrivateForTests()) {
            foreach ($ips as $ip) {
                if (!self::isPublicIp($ip)) {
                    return [[], 'This website address resolves to a non-public address and cannot be audited.'];
                }
            }
        }
        return [$ips, null];
    }

    /**
     * Fetch a URL with full SSRF protection.
     *
     * @return array{ok: bool, status: int, headers: array<string,string>,
     *               body: string, final_url: string, time_ms: int,
     *               size_bytes: int, error: ?string}
     */
    public static function fetch(string $rawUrl, int $maxBytes = self::DEFAULT_MAX_BYTES, int $timeoutSeconds = 10): array
    {
        $result = [
            'ok' => false, 'status' => 0, 'headers' => [], 'body' => '',
            'final_url' => $rawUrl, 'time_ms' => 0, 'size_bytes' => 0, 'error' => null,
        ];
        if (!function_exists('curl_init')) {
            $result['error'] = 'The server is missing the PHP cURL extension required for SEO audits.';
            return $result;
        }

        $url = $rawUrl;
        $started = microtime(true);

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            [$normalised, $error] = self::validateUrl($url);
            if ($error !== null || $normalised === null) {
                $result['error'] = $error ?? 'This website address cannot be audited.';
                $result['time_ms'] = (int) round((microtime(true) - $started) * 1000);
                return $result;
            }
            $url = $normalised;
            $parts = parse_url($url);
            $scheme = strtolower((string) $parts['scheme']);
            $host = strtolower((string) $parts['host']);
            $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

            [$ips, $resolveError] = self::resolvePublic($host);
            if ($resolveError !== null || !$ips) {
                $result['error'] = $resolveError ?? 'We could not resolve this website address.';
                $result['time_ms'] = (int) round((microtime(true) - $started) * 1000);
                return $result;
            }

            $body = '';
            $headers = [];
            $tooLarge = false;
            $ch = curl_init($url);
            $resolveHost = trim($host, '[]');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => $timeoutSeconds,
                CURLOPT_USERAGENT => 'RankGrowBot/1.0 (+' . config('app.url') . '/seo-tools) SEO audit',
                CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,text/plain,*/*;q=0.8'],
                CURLOPT_ENCODING => '',
                // Pin the connection to a validated IP (anti DNS-rebinding).
                // The URL keeps the hostname, so TLS SNI/certificate checks
                // still verify the real host.
                CURLOPT_RESOLVE => [$resolveHost . ':' . $port . ':' . $ips[0]],
                CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$headers): int {
                    $length = strlen($line);
                    $line = trim($line);
                    if (str_contains($line, ':')) {
                        [$name, $value] = explode(':', $line, 2);
                        $headers[strtolower(trim($name))] = trim($value);
                    }
                    return $length;
                },
                CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$body, $maxBytes, &$tooLarge): int {
                    if (strlen($body) + strlen($chunk) > $maxBytes) {
                        $tooLarge = true;
                        return 0; // abort transfer
                    }
                    $body .= $chunk;
                    return strlen($chunk);
                },
            ]);
            curl_exec($ch);
            $errno = curl_errno($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);

            if ($tooLarge) {
                $result['error'] = 'The page is too large to audit (over '
                    . number_format($maxBytes / 1048576, 1) . ' MB).';
                $result['status'] = $status;
                $result['final_url'] = $url;
                $result['time_ms'] = (int) round((microtime(true) - $started) * 1000);
                return $result;
            }
            if ($errno !== 0) {
                $result['error'] = 'We could not reach this website. It may be offline, too slow, or blocking automated checks.';
                $result['final_url'] = $url;
                $result['time_ms'] = (int) round((microtime(true) - $started) * 1000);
                return $result;
            }

            if (in_array($status, [301, 302, 303, 307, 308], true) && !empty($headers['location'])) {
                if ($hop === self::MAX_REDIRECTS) {
                    $result['error'] = 'This website redirected too many times to audit.';
                    $result['status'] = $status;
                    $result['final_url'] = $url;
                    $result['time_ms'] = (int) round((microtime(true) - $started) * 1000);
                    return $result;
                }
                // Re-validate the redirect target from scratch next loop.
                $url = self::resolveRelativeUrl($url, $headers['location']);
                continue;
            }

            $result['ok'] = true;
            $result['status'] = $status;
            $result['headers'] = $headers;
            $result['body'] = $body;
            $result['final_url'] = $url;
            $result['size_bytes'] = strlen($body);
            $result['time_ms'] = (int) round((microtime(true) - $started) * 1000);
            return $result;
        }

        $result['error'] = 'This website redirected too many times to audit.';
        return $result;
    }

    /** Resolve a possibly-relative redirect/link URL against a base URL. */
    public static function resolveRelativeUrl(string $base, string $target): string
    {
        $target = trim($target);
        if ($target === '') {
            return $base;
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $target)) {
            return $target;
        }
        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        if (str_starts_with($target, '//')) {
            return $scheme . ':' . $target;
        }
        if (str_starts_with($target, '/')) {
            return $scheme . '://' . $host . $port . $target;
        }
        $path = $parts['path'] ?? '/';
        $dir = str_ends_with($path, '/') ? $path : substr($path, 0, strrpos($path, '/') + 1);
        return $scheme . '://' . $host . $port . $dir . $target;
    }

    /** Origin (scheme://host[:port]) of a URL, for robots.txt / sitemap.xml. */
    public static function originOf(string $url): string
    {
        $parts = parse_url($url);
        $origin = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
        if (isset($parts['port'])) {
            $origin .= ':' . $parts['port'];
        }
        return $origin;
    }
}
