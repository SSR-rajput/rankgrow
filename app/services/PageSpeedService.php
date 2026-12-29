<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Google PageSpeed Insights API integration (Phase 3).
 *
 * Reads the PageSpeed API key through ApiConfig: Admin -> Settings ->
 * API Keys first, PAGESPEED_API_KEY environment variable as fallback
 * (server-side only; the
 * key is never sent to the browser or written to logs). When no key is
 * configured, isConfigured() is false and the UI shows a clear
 * configuration notice while the internal SEO audit still runs.
 * No PageSpeed data is ever fabricated.
 */
final class PageSpeedService
{
    private const API_ENDPOINT = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

    public static function isConfigured(): bool
    {
        return ApiConfig::isConfigured('pagespeed_api_key');
    }

    public static function configurationNotice(): string
    {
        return 'Google PageSpeed Insights is not configured yet. '
            . 'Add the API key in Admin -> Settings -> API Keys (or set PAGESPEED_API_KEY '
            . 'in the server environment) to include '
            . 'Performance, Accessibility, Best Practices, SEO scores and Core Web Vitals in audit reports. '
            . 'See the README section "Getting a Google PageSpeed Insights API key".';
    }

    /**
     * Fetch a PageSpeed summary for a URL (mobile strategy).
     *
     * @return array{ok: bool, error: ?string, data: ?array}
     */
    public static function fetch(string $url): array
    {
        if (!self::isConfigured()) {
            return ['ok' => false, 'error' => self::configurationNotice(), 'data' => null];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'The server is missing the PHP cURL extension required for PageSpeed Insights.', 'data' => null];
        }

        $query = http_build_query([
            'url' => $url,
            'strategy' => 'mobile',
            'key' => ApiConfig::get('pagespeed_api_key'),
        ]);
        foreach (['PERFORMANCE', 'ACCESSIBILITY', 'BEST_PRACTICES', 'SEO'] as $category) {
            $query .= '&category=' . $category;
        }

        $ch = curl_init(self::API_ENDPOINT . '?' . $query);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_USERAGENT => 'RankGrow/1.0 SEO audit',
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($errno !== 0 || !is_string($body)) {
            // Never log the request URL: it contains the API key.
            return ['ok' => false, 'error' => 'PageSpeed Insights could not be reached. The internal audit results are still shown below.', 'data' => null];
        }
        if ($status !== 200) {
            return ['ok' => false, 'error' => self::parseError($status, $body), 'data' => null];
        }

        $data = self::parseResponse($body);
        if ($data === null) {
            return ['ok' => false, 'error' => 'PageSpeed Insights returned an unexpected response. The internal audit results are still shown below.', 'data' => null];
        }
        return ['ok' => true, 'error' => null, 'data' => $data];
    }

    /**
     * Turn a Google API error body into a clear, safe message.
     * API error messages never contain the key, so the real reason
     * (bad key, API not enabled, quota) is shown instead of silence.
     */
    public static function parseError(int $status, string $body): string
    {
        $message = 'PageSpeed Insights returned an error (HTTP ' . $status . ').';
        $decoded = json_decode($body, true);
        $apiMessage = is_array($decoded) ? ($decoded['error']['message'] ?? null) : null;
        if (is_string($apiMessage) && $apiMessage !== '') {
            $message .= ' Google said: ' . mb_substr($apiMessage, 0, 300);
        }
        $reason = is_array($decoded)
            ? ($decoded['error']['details'][0]['reason'] ?? $decoded['error']['status'] ?? null)
            : null;
        if ($reason === 'API_KEY_INVALID' || $status === 400) {
            $message .= ' The saved API key is probably wrong or copied with extra '
                . 'characters — re-copy it in Admin -> Settings -> API Keys.';
        } elseif ($status === 403) {
            $message .= ' Check that the PageSpeed Insights API is enabled in the '
                . 'same Google Cloud project and the key is not restricted away from it.';
        } elseif ($status === 429) {
            $message .= ' The free daily quota may be finished; it resets the next day.';
        }
        return $message;
    }

    /**
     * Live test of the stored key against a small sample page, for the
     * Admin -> Settings "Test" button. Returns Google's real error
     * when the key does not work — never a silent failure.
     *
     * @return array{ok: bool, error: ?string, data: ?array}
     */
    public static function test(): array
    {
        if (!self::isConfigured()) {
            return ['ok' => false, 'error' => self::configurationNotice(), 'data' => null];
        }
        return self::fetch('https://example.com/');
    }

    /**
     * Parse a PageSpeed Insights v5 JSON response into a compact summary.
     * Pure function, unit-tested with a fixture response.
     */
    public static function parseResponse(string $json): ?array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || !isset($decoded['lighthouseResult']['categories'])) {
            return null;
        }
        $lighthouse = $decoded['lighthouseResult'];

        $scores = [];
        foreach (['performance', 'accessibility', 'best-practices', 'seo'] as $category) {
            $score = $lighthouse['categories'][$category]['score'] ?? null;
            $scores[str_replace('-', '_', $category)] = is_numeric($score)
                ? (int) round($score * 100)
                : null;
        }

        $audits = $lighthouse['audits'] ?? [];
        $metric = static function (string $id) use ($audits): ?array {
            if (!isset($audits[$id])) {
                return null;
            }
            return [
                'value' => $audits[$id]['numericValue'] ?? null,
                'display' => $audits[$id]['displayValue'] ?? null,
                'score' => isset($audits[$id]['score']) && is_numeric($audits[$id]['score'])
                    ? (int) round($audits[$id]['score'] * 100)
                    : null,
            ];
        };

        // Real-user field data when Google has enough samples.
        $field = [];
        $fieldMetrics = $decoded['loadingExperience']['metrics'] ?? [];
        foreach ([
            'LARGEST_CONTENTFUL_PAINT_MS' => 'lcp_ms',
            'CUMULATIVE_LAYOUT_SHIFT_SCORE' => 'cls',
            'INTERACTION_TO_NEXT_PAINT' => 'inp_ms',
            'FIRST_CONTENTFUL_PAINT_MS' => 'fcp_ms',
        ] as $apiKey => $name) {
            if (isset($fieldMetrics[$apiKey]['percentile'])) {
                $value = $fieldMetrics[$apiKey]['percentile'];
                $field[$name] = $name === 'cls' ? $value / 100 : $value;
            }
        }

        return [
            'strategy' => 'mobile',
            'scores' => $scores,
            'lab_metrics' => [
                'largest_contentful_paint' => $metric('largest-contentful-paint'),
                'cumulative_layout_shift' => $metric('cumulative-layout-shift'),
                'total_blocking_time' => $metric('total-blocking-time'),
                'first_contentful_paint' => $metric('first-contentful-paint'),
                'speed_index' => $metric('speed-index'),
            ],
            'field_metrics' => $field,
            'final_url' => $lighthouse['finalDisplayedUrl'] ?? $lighthouse['finalUrl'] ?? null,
            'fetched_at' => $decoded['analysisUTCTimestamp'] ?? date('c'),
        ];
    }
}
