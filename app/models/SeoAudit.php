<?php
declare(strict_types=1);

namespace App\Models;

/**
 * SEO audit records (Phase 3). Checks, suggestions and the PageSpeed
 * summary are stored as JSON in seo_audits. The score is an internal
 * diagnostic score, not a Google ranking score.
 */
final class SeoAudit
{
    private const COLUMNS = 'a.*, w.name AS website_name, w.domain AS website_domain,
                             w.slug AS website_slug, w.status AS website_status';

    private const JOINS = 'FROM seo_audits a
                           LEFT JOIN websites w ON w.id = a.website_id';

    public static function create(int $userId, ?int $websiteId, string $url): ?int
    {
        $result = Database::execute(
            "INSERT INTO seo_audits (user_id, website_id, url, status)
             VALUES (:uid, :wid, :url, 'running')",
            ['uid' => $userId, 'wid' => $websiteId, 'url' => $url]
        );
        return $result < 0 ? null : (int) Database::lastInsertId();
    }

    /**
     * @param array $passed  Passed check objects
     * @param array $failed  Warning/failed check objects
     * @param string[] $suggestions
     * @param ?array $pagespeed PageSpeed summary and/or audit meta
     */
    public static function complete(
        int $id,
        int $score,
        array $passed,
        array $failed,
        array $suggestions,
        ?array $pagespeed
    ): void {
        Database::execute(
            "UPDATE seo_audits SET
                score = :score,
                passed_checks = :passed,
                failed_checks = :failed,
                suggestions = :suggestions,
                pagespeed_data = :pagespeed,
                status = 'completed',
                error_message = NULL
             WHERE id = :id",
            [
                'score' => max(0, min(100, $score)),
                'passed' => json_encode($passed, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'failed' => json_encode($failed, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'suggestions' => json_encode($suggestions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'pagespeed' => $pagespeed === null
                    ? null
                    : json_encode($pagespeed, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'id' => $id,
            ]
        );
    }

    public static function fail(int $id, string $errorMessage): void
    {
        Database::execute(
            "UPDATE seo_audits SET status = 'failed', error_message = :error WHERE id = :id",
            ['error' => mb_substr($errorMessage, 0, 1000), 'id' => $id]
        );
    }

    /** An audit only when it belongs to the given user (isolation guard). */
    public static function findOwnById(int $id, int $userId): ?array
    {
        $row = Database::selectOne(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . '
             WHERE a.id = :id AND a.user_id = :uid LIMIT 1',
            ['id' => $id, 'uid' => $userId]
        );
        return $row === null ? null : self::decode($row);
    }

    /** Audit history for a user, newest first; optional website filter. */
    public static function forUser(int $userId, ?int $websiteId = null, int $limit = 50): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ' ' . self::JOINS . ' WHERE a.user_id = :uid';
        $params = ['uid' => $userId];
        if ($websiteId !== null) {
            $sql .= ' AND a.website_id = :wid';
            $params['wid'] = $websiteId;
        }
        $sql .= ' ORDER BY a.created_at DESC, a.id DESC LIMIT ' . (int) $limit;
        return array_map([self::class, 'decode'], Database::select($sql, $params));
    }

    public static function countByUser(int $userId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS c FROM seo_audits WHERE user_id = :uid',
            ['uid' => $userId]
        );
        return (int) ($row['c'] ?? 0);
    }

    /** Audits started by this user in the last 24 hours (rate limiting). */
    public static function countLastDayByUser(int $userId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS c FROM seo_audits
             WHERE user_id = :uid AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)',
            ['uid' => $userId]
        );
        return (int) ($row['c'] ?? 0);
    }

    /** Most recent completed audit for a website owned by the user. */
    public static function latestForWebsite(int $websiteId, int $userId): ?array
    {
        $row = Database::selectOne(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . "
             WHERE a.website_id = :wid AND a.user_id = :uid AND a.status = 'completed'
             ORDER BY a.created_at DESC, a.id DESC LIMIT 1",
            ['wid' => $websiteId, 'uid' => $userId]
        );
        return $row === null ? null : self::decode($row);
    }

    private static function decode(array $row): array
    {
        foreach (['passed_checks', 'failed_checks', 'suggestions', 'pagespeed_data'] as $field) {
            $decoded = isset($row[$field]) && is_string($row[$field])
                ? json_decode($row[$field], true)
                : null;
            $row[$field . '_list'] = is_array($decoded) ? $decoded : [];
        }
        return $row;
    }
}
