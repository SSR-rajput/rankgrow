<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Tracked keywords and their Search Console history (Phase 4).
 *
 * Ranking data comes only from Google Search Console (average position,
 * clicks, impressions, CTR) for verified properties the owner connected
 * via OAuth. RankGrow never scrapes Google and never claims a live
 * search-result rank.
 */
final class Keyword
{
    public const DEVICES = ['all', 'desktop', 'mobile', 'tablet'];

    /** All keywords for a user with website name and latest history row. */
    public static function forUser(int $userId, ?int $websiteId = null): array
    {
        $sql = 'SELECT k.*, w.name AS website_name, w.slug AS website_slug,
                       w.status AS website_status,
                       (SELECT rh.average_position FROM rank_history rh
                         WHERE rh.keyword_id = k.id
                         ORDER BY rh.checked_on DESC LIMIT 1) AS latest_position,
                       (SELECT rh.clicks FROM rank_history rh
                         WHERE rh.keyword_id = k.id
                         ORDER BY rh.checked_on DESC LIMIT 1) AS latest_clicks,
                       (SELECT rh.impressions FROM rank_history rh
                         WHERE rh.keyword_id = k.id
                         ORDER BY rh.checked_on DESC LIMIT 1) AS latest_impressions,
                       (SELECT rh.ctr FROM rank_history rh
                         WHERE rh.keyword_id = k.id
                         ORDER BY rh.checked_on DESC LIMIT 1) AS latest_ctr,
                       (SELECT rh.checked_on FROM rank_history rh
                         WHERE rh.keyword_id = k.id
                         ORDER BY rh.checked_on DESC LIMIT 1) AS latest_checked_on,
                       (SELECT rh.average_position FROM rank_history rh
                         WHERE rh.keyword_id = k.id
                         ORDER BY rh.checked_on DESC LIMIT 1 OFFSET 1) AS previous_position
                FROM keywords k
                JOIN websites w ON w.id = k.website_id
                WHERE k.user_id = :uid';
        $params = ['uid' => $userId];
        if ($websiteId !== null) {
            $sql .= ' AND k.website_id = :wid';
            $params['wid'] = $websiteId;
        }
        $sql .= ' ORDER BY w.name ASC, k.keyword ASC, k.device ASC';
        return Database::select($sql, $params);
    }

    public static function countByUser(int $userId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS c FROM keywords WHERE user_id = :uid AND is_active = 1',
            ['uid' => $userId]
        );
        return (int) ($row['c'] ?? 0);
    }

    /** A keyword only when it belongs to the given user (isolation guard). */
    public static function findOwnById(int $id, int $userId): ?array
    {
        return Database::selectOne(
            'SELECT k.*, w.name AS website_name, w.slug AS website_slug, w.url AS website_url
             FROM keywords k
             JOIN websites w ON w.id = k.website_id
             WHERE k.id = :id AND k.user_id = :uid LIMIT 1',
            ['id' => $id, 'uid' => $userId]
        );
    }

    public static function existsForWebsite(int $websiteId, string $keyword, string $device): bool
    {
        return Database::selectOne(
            'SELECT id FROM keywords
             WHERE website_id = :wid AND LOWER(keyword) = LOWER(:keyword) AND device = :device
             LIMIT 1',
            ['wid' => $websiteId, 'keyword' => $keyword, 'device' => $device]
        ) !== null;
    }

    public static function create(
        int $userId,
        int $websiteId,
        string $keyword,
        ?string $country,
        string $device
    ): ?int {
        $result = Database::execute(
            'INSERT INTO keywords (user_id, website_id, keyword, country, device, is_active)
             VALUES (:uid, :wid, :keyword, :country, :device, 1)',
            [
                'uid' => $userId,
                'wid' => $websiteId,
                'keyword' => $keyword,
                'country' => $country,
                'device' => $device,
            ]
        );
        return $result < 0 ? null : (int) Database::lastInsertId();
    }

    public static function deleteOwn(int $id, int $userId): bool
    {
        return Database::execute(
            'DELETE FROM keywords WHERE id = :id AND user_id = :uid',
            ['id' => $id, 'uid' => $userId]
        ) > 0;
    }

    /** Active keywords for one website (used by Search Console sync). */
    public static function activeForWebsite(int $websiteId): array
    {
        return Database::select(
            'SELECT * FROM keywords WHERE website_id = :wid AND is_active = 1 ORDER BY id ASC',
            ['wid' => $websiteId]
        );
    }

    /** History rows for a keyword, oldest first (for the chart/table). */
    public static function history(int $keywordId, int $limit = 90): array
    {
        return Database::select(
            'SELECT * FROM rank_history WHERE keyword_id = :kid
             ORDER BY checked_on DESC LIMIT ' . (int) $limit,
            ['kid' => $keywordId]
        );
    }

    /**
     * Store one day of Search Console metrics for a keyword.
     * Re-syncing the same day updates the row instead of duplicating it.
     */
    public static function upsertHistory(
        int $keywordId,
        string $checkedOn,
        int $clicks,
        int $impressions,
        float $ctr,
        ?float $averagePosition
    ): void {
        Database::execute(
            'INSERT INTO rank_history
                (keyword_id, clicks, impressions, ctr, average_position, checked_on)
             VALUES (:kid, :clicks, :impressions, :ctr, :position, :checked_on)
             ON DUPLICATE KEY UPDATE
                clicks = VALUES(clicks),
                impressions = VALUES(impressions),
                ctr = VALUES(ctr),
                average_position = VALUES(average_position)',
            [
                'kid' => $keywordId,
                'clicks' => $clicks,
                'impressions' => $impressions,
                'ctr' => $ctr,
                'position' => $averagePosition,
                'checked_on' => $checkedOn,
            ]
        );
        Database::execute(
            'UPDATE keywords SET last_checked_at = NOW() WHERE id = :kid',
            ['kid' => $keywordId]
        );
    }
}
