<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Genuine user reviews (moderated). Reviews are created by users in a
 * future-facing flow; Phase 5 adds admin moderation: approve, reject
 * and delete. No reviews are ever seeded or fabricated.
 */
final class Review
{
    public const STATUSES = ['pending', 'approved', 'rejected'];

    public static function adminList(?string $status, int $limit, int $offset): array
    {
        $sql = 'SELECT r.*, u.name AS user_name, u.email AS user_email,
                       w.name AS website_name, w.slug AS website_slug
                FROM reviews r
                JOIN users u ON u.id = r.user_id
                LEFT JOIN websites w ON w.id = r.website_id
                WHERE 1 = 1';
        $params = [];
        if ($status !== null && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND r.status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY r.created_at DESC, r.id DESC LIMIT ' . (int) $limit
            . ' OFFSET ' . (int) $offset;
        return Database::select($sql, $params);
    }

    public static function adminCount(?string $status): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM reviews WHERE 1 = 1';
        $params = [];
        if ($status !== null && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }
        $row = Database::selectOne($sql, $params);
        return (int) ($row['c'] ?? 0);
    }

    /** @return array<string,int> status => count */
    public static function countsByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach (Database::select('SELECT status, COUNT(*) AS c FROM reviews GROUP BY status') as $row) {
            $counts[$row['status']] = (int) $row['c'];
        }
        return $counts;
    }

    public static function findById(int $id): ?array
    {
        return Database::selectOne(
            'SELECT * FROM reviews WHERE id = :id LIMIT 1', ['id' => $id]
        );
    }

    public static function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, self::STATUSES, true)) {
            return false;
        }
        return Database::execute(
            'UPDATE reviews SET status = :status WHERE id = :id',
            ['status' => $status, 'id' => $id]
        ) >= 0;
    }

    public static function delete(int $id): bool
    {
        return Database::execute(
            'DELETE FROM reviews WHERE id = :id', ['id' => $id]
        ) > 0;
    }
}
