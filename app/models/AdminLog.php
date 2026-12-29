<?php
declare(strict_types=1);

namespace App\Models;

/** Audit trail for administrator actions (admin_logs table). */
final class AdminLog
{
    public static function record(int $adminId, string $action, string $entityType, ?int $entityId, array $details = []): void
    {
        Database::execute(
            'INSERT INTO admin_logs (admin_id, action, entity_type, entity_id, details, ip_address)
             VALUES (:admin_id, :action, :entity_type, :entity_id, :details, :ip)',
            [
                'admin_id' => $adminId,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'details' => $details ? json_encode($details, JSON_UNESCAPED_SLASHES) : null,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]
        );
    }

    /**
     * Audit trail for system events with no admin actor, such as verified
     * payment webhooks (admin_id stays NULL).
     */
    public static function recordSystem(string $action, string $entityType, ?int $entityId, array $details = []): void
    {
        Database::execute(
            'INSERT INTO admin_logs (admin_id, action, entity_type, entity_id, details, ip_address)
             VALUES (NULL, :action, :entity_type, :entity_id, :details, :ip)',
            [
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'details' => $details ? json_encode($details, JSON_UNESCAPED_SLASHES) : null,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]
        );
    }

    /* ---------------- Admin viewer (Phase 5) ---------------- */

    /** Audit log list with optional action/search filter, paginated. */
    public static function adminList(?string $query, int $limit, int $offset): array
    {
        $sql = 'SELECT l.*, u.name AS admin_name, u.email AS admin_email
                FROM admin_logs l
                LEFT JOIN users u ON u.id = l.admin_id
                WHERE 1 = 1';
        $params = [];
        if ($query !== null && trim($query) !== '') {
            $sql .= ' AND (l.action LIKE :q1 OR l.entity_type LIKE :q2 OR u.email LIKE :q3)';
            $like = '%' . trim($query) . '%';
            $params = ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        $sql .= ' ORDER BY l.created_at DESC, l.id DESC LIMIT ' . (int) $limit
            . ' OFFSET ' . (int) $offset;
        return Database::select($sql, $params);
    }

    public static function adminCount(?string $query): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM admin_logs l
                LEFT JOIN users u ON u.id = l.admin_id WHERE 1 = 1';
        $params = [];
        if ($query !== null && trim($query) !== '') {
            $sql .= ' AND (l.action LIKE :q1 OR l.entity_type LIKE :q2 OR u.email LIKE :q3)';
            $like = '%' . trim($query) . '%';
            $params = ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        $row = Database::selectOne($sql, $params);
        return (int) ($row['c'] ?? 0);
    }

}
