<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Keyword;
use App\Models\OAuthConnection;

/**
 * Pulls Search Console metrics for tracked keywords (Phase 4).
 *
 * Data comes only from the official Search Console API for properties
 * the owner verified and connected via OAuth: clicks, impressions, CTR
 * and average position per query per day. Average position is reported
 * exactly as Search Console defines it — it is not a live SERP rank.
 * Without configuration or a connection this is a safe no-op.
 */
final class SearchConsoleSync
{
    /** Days of history pulled on each sync (Search Console final data). */
    public const SYNC_DAYS = 28;

    /**
     * Sync every mapped property for one user.
     *
     * @return array{ok:bool,message:string,keywords_updated:int,rows_stored:int}
     */
    public static function syncUser(int $userId): array
    {
        if (!GoogleOAuthService::isConfigured()) {
            return self::result(false,
                'Google Search Console is not configured on this server yet, '
                . 'so keyword data cannot be synced. Your keywords are saved '
                . 'and will start collecting data once it is connected.');
        }
        $connections = OAuthConnection::mappedForUser($userId);
        if ($connections === []) {
            return self::result(false,
                'Connect Google Search Console and map a verified property '
                . 'to your website first, then sync again.');
        }
        return self::syncConnections($connections);
    }

    /**
     * Sync every mapped property for every user (CLI cron script).
     *
     * @return array{ok:bool,message:string,keywords_updated:int,rows_stored:int}
     */
    public static function syncAll(): array
    {
        if (!GoogleOAuthService::isConfigured()) {
            // Safe no-op for cron: not an error, just nothing to do yet.
            return self::result(true,
                'Google Search Console is not configured; nothing to sync.');
        }
        $connections = OAuthConnection::allMapped();
        if ($connections === []) {
            return self::result(true, 'No mapped Search Console properties; nothing to sync.');
        }
        return self::syncConnections($connections);
    }

    private static function syncConnections(array $connections): array
    {
        $keywordsUpdated = 0;
        $rowsStored = 0;
        $errors = 0;
        $endDate = date('Y-m-d', strtotime('-2 days'));
        $startDate = date('Y-m-d', strtotime('-' . (self::SYNC_DAYS + 1) . ' days'));

        foreach ($connections as $connection) {
            $accessToken = self::validAccessToken($connection);
            if ($accessToken === null) {
                $errors++;
                continue;
            }
            $keywords = Keyword::activeForWebsite((int) $connection['website_id']);
            if ($keywords === []) {
                continue;
            }

            // Group keywords by device/country so each filter combination
            // needs only one API query.
            $groups = [];
            foreach ($keywords as $keyword) {
                $key = ($keyword['device'] ?? 'all') . '|' . ($keyword['country'] ?? '');
                $groups[$key][] = $keyword;
            }

            foreach ($groups as $group) {
                $first = $group[0];
                $rows = GoogleOAuthService::queryAnalytics(
                    $accessToken,
                    (string) $connection['property_url'],
                    $startDate,
                    $endDate,
                    (string) ($first['device'] ?? 'all'),
                    $first['country'] ?? null
                );
                if ($rows === null) {
                    $errors++;
                    continue;
                }
                $byQuery = [];
                foreach ($group as $keyword) {
                    $byQuery[mb_strtolower(trim((string) $keyword['keyword']))] = $keyword;
                }
                $touched = [];
                foreach ($rows as $row) {
                    $keyword = $byQuery[mb_strtolower($row['query'])] ?? null;
                    if ($keyword === null) {
                        continue;
                    }
                    Keyword::upsertHistory(
                        (int) $keyword['id'],
                        $row['date'],
                        $row['clicks'],
                        $row['impressions'],
                        $row['ctr'],
                        $row['position']
                    );
                    $rowsStored++;
                    $touched[(int) $keyword['id']] = true;
                }
                $keywordsUpdated += count($touched);
            }
        }

        if ($errors > 0 && $rowsStored === 0) {
            return self::result(false,
                'Search Console sync could not fetch data. Please reconnect '
                . 'your Google account and try again.', $keywordsUpdated, $rowsStored);
        }
        return self::result(true,
            'Search Console sync complete: ' . $rowsStored . ' daily records stored for '
            . $keywordsUpdated . ' keyword(s).',
            $keywordsUpdated, $rowsStored);
    }

    /** Current access token, refreshing it first when expired. */
    private static function validAccessToken(array $connection): ?string
    {
        $accessToken = $connection['access_token'] ?? null;
        $expiresAt = $connection['token_expires_at'] ?? null;
        $expired = $expiresAt === null || strtotime((string) $expiresAt) <= time() + 60;
        if (!$expired && is_string($accessToken) && $accessToken !== '') {
            return $accessToken;
        }
        $refreshToken = $connection['refresh_token'] ?? null;
        if (!is_string($refreshToken) || $refreshToken === '') {
            return is_string($accessToken) && $accessToken !== '' ? $accessToken : null;
        }
        $refreshed = GoogleOAuthService::refreshAccessToken($refreshToken);
        if ($refreshed === null) {
            return null;
        }
        OAuthConnection::updateAccessToken(
            (int) $connection['user_id'],
            $refreshed['access_token'],
            $refreshed['expires_at']
        );
        return $refreshed['access_token'];
    }

    private static function result(bool $ok, string $message, int $keywords = 0, int $rows = 0): array
    {
        return [
            'ok' => $ok,
            'message' => $message,
            'keywords_updated' => $keywords,
            'rows_stored' => $rows,
        ];
    }
}
