<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Google Search Console OAuth + API client (Phase 4).
 *
 * Configuration comes through ApiConfig: Admin -> Settings -> API Keys
 * first, GOOGLE_OAUTH_* environment variables as fallback. Without it,
 * every method reports
 * "not configured" and no data is fabricated.
 *
 * Scope is read-only: https://www.googleapis.com/auth/webmasters.readonly
 * Secrets and tokens are never logged or sent to the browser.
 */
final class GoogleOAuthService
{
    public const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';
    private const API_BASE = 'https://www.googleapis.com/webmasters/v3';

    public static function isConfigured(): bool
    {
        return ApiConfig::get('google_oauth_client_id') !== ''
            && ApiConfig::get('google_oauth_client_secret') !== ''
            && ApiConfig::get('google_oauth_redirect_uri') !== '';
    }

    /**
     * Human-readable configuration problems (empty array = looks good).
     * Shown on the admin settings and Search Console pages so a wrong
     * paste is visible instead of the Connect button doing nothing.
     *
     * @return string[]
     */
    public static function diagnostics(): array
    {
        $problems = [];
        foreach (['google_oauth_client_id', 'google_oauth_client_secret',
                  'google_oauth_redirect_uri'] as $field) {
            if (ApiConfig::isUnreadable($field)) {
                $problems[] = ApiConfig::FIELDS[$field]['label']
                    . ' is saved but cannot be read (it was encrypted with a '
                    . 'different APP_KEY). Please enter it again.';
                continue;
            }
            $warning = ApiConfig::formatWarning($field);
            if ($warning !== null) {
                $problems[] = $warning;
            }
        }
        $redirect = ApiConfig::get('google_oauth_redirect_uri');
        $expected = function_exists('app_url')
            ? app_url('/oauth/google/callback')
            : '';
        if ($redirect !== '' && $expected !== '' && $redirect !== $expected) {
            $problems[] = 'The saved Redirect URI (' . $redirect . ') does not match '
                . 'this site\'s callback (' . $expected . '). Google requires an exact '
                . 'match with the Authorized redirect URI in Google Cloud Console.';
        }
        return $problems;
    }

    /** Authorization URL the user is redirected to (state = CSRF guard). */
    public static function authorizationUrl(string $state): string
    {
        $params = [
            'client_id' => ApiConfig::get('google_oauth_client_id'),
            'redirect_uri' => ApiConfig::get('google_oauth_redirect_uri'),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            // Force consent so Google returns a refresh token.
            'prompt' => 'consent',
            'state' => $state,
        ];
        return self::AUTH_URL . '?' . http_build_query($params);
    }

    /**
     * Exchange the callback code for tokens (server-side).
     *
     * @return array{access_token:string,refresh_token:?string,expires_at:?string,scope:string}|null
     */
    public static function exchangeCode(string $code): ?array
    {
        return self::exchangeCodeDetailed($code)['tokens'];
    }

    /**
     * Like exchangeCode(), but also returns Google's real error
     * (error code + description) so failures are never silent.
     * Error descriptions from Google never contain the secret.
     *
     * @return array{tokens: ?array, error: ?string}
     */
    public static function exchangeCodeDetailed(string $code): array
    {
        if (!self::isConfigured() || $code === '') {
            return ['tokens' => null, 'error' => 'Google OAuth is not configured on this server.'];
        }
        $result = self::requestDetailed('POST', self::TOKEN_URL, [
            'Content-Type: application/x-www-form-urlencoded',
        ], http_build_query([
            'code' => $code,
            'client_id' => ApiConfig::get('google_oauth_client_id'),
            'client_secret' => ApiConfig::get('google_oauth_client_secret'),
            'redirect_uri' => ApiConfig::get('google_oauth_redirect_uri'),
            'grant_type' => 'authorization_code',
        ]));
        $tokens = self::parseTokenResponse($result['data']);
        if ($tokens !== null) {
            return ['tokens' => $tokens, 'error' => null];
        }
        return ['tokens' => null, 'error' => self::describeError($result)];
    }

    /** Clear message from a Google OAuth/API error response. */
    public static function describeError(array $result): string
    {
        $status = (int) ($result['status'] ?? 0);
        $data = is_array($result['data'] ?? null) ? $result['data'] : [];
        $code = is_string($data['error'] ?? null) ? $data['error'] : '';
        $description = is_string($data['error_description'] ?? null)
            ? mb_substr($data['error_description'], 0, 300) : '';
        $message = 'Google rejected the connection'
            . ($status > 0 ? ' (HTTP ' . $status . ')' : '')
            . ($code !== '' ? ': ' . $code : '')
            . ($description !== '' ? ' — ' . $description : '') . '.';
        if ($code === 'invalid_client') {
            $message .= ' The Client ID or Client Secret saved in '
                . 'Admin -> Settings -> API Keys is wrong; please re-copy both.';
        } elseif ($code === 'redirect_uri_mismatch') {
            $message .= ' The Redirect URI does not match Google Cloud Console; '
                . 'both must be exactly: ' . ApiConfig::get('google_oauth_redirect_uri');
        } elseif ($code === 'invalid_grant') {
            $message .= ' The sign-in code expired or was already used; please connect again.';
        }
        return $message;
    }

    /**
     * Refresh an access token.
     *
     * @return array{access_token:string,refresh_token:?string,expires_at:?string,scope:string}|null
     */
    public static function refreshAccessToken(string $refreshToken): ?array
    {
        if (!self::isConfigured() || $refreshToken === '') {
            return null;
        }
        $response = self::postForm(self::TOKEN_URL, [
            'refresh_token' => $refreshToken,
            'client_id' => ApiConfig::get('google_oauth_client_id'),
            'client_secret' => ApiConfig::get('google_oauth_client_secret'),
            'grant_type' => 'refresh_token',
        ]);
        return self::parseTokenResponse($response);
    }

    /** Best-effort token revocation on disconnect. */
    public static function revoke(string $token): void
    {
        if ($token === '') {
            return;
        }
        self::postForm(self::REVOKE_URL, ['token' => $token]);
    }

    /**
     * Verified Search Console properties for the connected account.
     *
     * @return array<int,array{property_url:string,permission_level:string}>|null
     *         null when the API call failed.
     */
    public static function listProperties(string $accessToken): ?array
    {
        $response = self::getJson(self::API_BASE . '/sites', $accessToken);
        if ($response === null) {
            return null;
        }
        return self::parseProperties($response);
    }

    /**
     * Daily Search Console metrics for one property.
     *
     * Dimensions: date + query, so each row is one query on one day.
     * Optional device/country filters narrow the data to match how the
     * keyword was tracked.
     *
     * @return array<int,array{date:string,query:string,clicks:int,impressions:int,ctr:float,position:?float}>|null
     */
    public static function queryAnalytics(
        string $accessToken,
        string $propertyUrl,
        string $startDate,
        string $endDate,
        ?string $device = null,
        ?string $country = null
    ): ?array {
        $filters = [];
        if ($device !== null && $device !== '' && $device !== 'all') {
            $filters[] = [
                'dimension' => 'device',
                'operator' => 'equals',
                'expression' => strtoupper($device),
            ];
        }
        if ($country !== null && $country !== '') {
            $filters[] = [
                'dimension' => 'country',
                'operator' => 'equals',
                'expression' => strtolower($country),
            ];
        }
        $body = [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dimensions' => ['date', 'query'],
            'rowLimit' => 5000,
            'dataState' => 'final',
        ];
        if ($filters !== []) {
            $body['dimensionFilterGroups'] = [['filters' => $filters]];
        }
        $url = self::API_BASE . '/sites/' . rawurlencode($propertyUrl)
            . '/searchAnalytics/query';
        $response = self::postJson($url, $body, $accessToken);
        if ($response === null) {
            return null;
        }
        return self::parseAnalyticsRows($response);
    }

    /* ---------------- Parsers (fixture-tested) ---------------- */

    /** @return array{access_token:string,refresh_token:?string,expires_at:?string,scope:string}|null */
    public static function parseTokenResponse(?array $response): ?array
    {
        if ($response === null || empty($response['access_token'])
            || !is_string($response['access_token'])) {
            return null;
        }
        $expiresAt = null;
        if (isset($response['expires_in']) && is_numeric($response['expires_in'])) {
            $expiresAt = date('Y-m-d H:i:s', time() + (int) $response['expires_in']);
        }
        return [
            'access_token' => $response['access_token'],
            'refresh_token' => isset($response['refresh_token']) && is_string($response['refresh_token'])
                ? $response['refresh_token']
                : null,
            'expires_at' => $expiresAt,
            'scope' => isset($response['scope']) && is_string($response['scope'])
                ? $response['scope']
                : self::SCOPE,
        ];
    }

    /** @return array<int,array{property_url:string,permission_level:string}> */
    public static function parseProperties(array $response): array
    {
        $properties = [];
        foreach (($response['siteEntry'] ?? []) as $entry) {
            if (!is_array($entry) || empty($entry['siteUrl']) || !is_string($entry['siteUrl'])) {
                continue;
            }
            $properties[] = [
                'property_url' => $entry['siteUrl'],
                'permission_level' => isset($entry['permissionLevel']) && is_string($entry['permissionLevel'])
                    ? $entry['permissionLevel']
                    : '',
            ];
        }
        return $properties;
    }

    /** @return array<int,array{date:string,query:string,clicks:int,impressions:int,ctr:float,position:?float}> */
    public static function parseAnalyticsRows(array $response): array
    {
        $rows = [];
        foreach (($response['rows'] ?? []) as $row) {
            if (!is_array($row) || !isset($row['keys']) || !is_array($row['keys'])
                || count($row['keys']) < 2) {
                continue;
            }
            $date = (string) $row['keys'][0];
            $query = trim((string) $row['keys'][1]);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $query === '') {
                continue;
            }
            $rows[] = [
                'date' => $date,
                'query' => $query,
                'clicks' => (int) round((float) ($row['clicks'] ?? 0)),
                'impressions' => (int) round((float) ($row['impressions'] ?? 0)),
                'ctr' => isset($row['ctr']) && is_numeric($row['ctr']) ? (float) $row['ctr'] : 0.0,
                'position' => isset($row['position']) && is_numeric($row['position'])
                    ? (float) $row['position']
                    : null,
            ];
        }
        return $rows;
    }

    /* ---------------- HTTP helpers ---------------- */

    private static function postForm(string $url, array $fields): ?array
    {
        return self::request('POST', $url, [
            'Content-Type: application/x-www-form-urlencoded',
        ], http_build_query($fields));
    }

    private static function getJson(string $url, string $accessToken): ?array
    {
        return self::request('GET', $url, [
            'Authorization: Bearer ' . $accessToken,
            'Accept: application/json',
        ], null);
    }

    private static function postJson(string $url, array $body, string $accessToken): ?array
    {
        return self::request('POST', $url, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
            'Accept: application/json',
        ], json_encode($body, JSON_UNESCAPED_SLASHES) ?: '{}');
    }

    private static function request(string $method, string $url, array $headers, ?string $body): ?array
    {
        $result = self::requestDetailed($method, $url, $headers, $body);
        $status = $result['status'];
        if ($status < 200 || $status >= 300) {
            // Never log response bodies here: token endpoints can echo
            // sensitive material in errors.
            error_log('[RankGrow] Google API request failed with HTTP ' . $status);
            return null;
        }
        return $result['data'];
    }

    /** @return array{status: int, data: ?array} */
    private static function requestDetailed(string $method, string $url, array $headers, ?string $body): array
    {
        if (!function_exists('curl_init')) {
            return ['status' => 0, 'data' => null];
        }
        $ch = curl_init($url);
        if ($ch === false) {
            return ['status' => 0, 'data' => null];
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if (!is_string($raw) || $raw === '') {
            return ['status' => $status, 'data' => null];
        }
        $decoded = json_decode($raw, true);
        return ['status' => $status, 'data' => is_array($decoded) ? $decoded : null];
    }
}
