<?php
declare(strict_types=1);

namespace App\Models;

final class ContactMessage
{
    public static function create(string $name, string $email, string $subject, string $message): bool
    {
        return Database::execute(
            'INSERT INTO contact_messages (name, email, subject, message, status, ip_address)
             VALUES (:name, :email, :subject, :message, :status, :ip)',
            [
                'name' => trim($name),
                'email' => strtolower(trim($email)),
                'subject' => trim($subject),
                'message' => trim($message),
                'status' => 'unread',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]
        ) >= 0;
    }

    /* ---------------- Admin management (Phase 5) ---------------- */

    public static function adminList(?string $status, int $limit, int $offset): array
    {
        $sql = 'SELECT * FROM contact_messages WHERE 1 = 1';
        $params = [];
        if ($status !== null && in_array($status, ['unread', 'read', 'replied', 'archived'], true)) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit
            . ' OFFSET ' . (int) $offset;
        return Database::select($sql, $params);
    }

    public static function adminCount(?string $status): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM contact_messages WHERE 1 = 1';
        $params = [];
        if ($status !== null && in_array($status, ['unread', 'read', 'replied', 'archived'], true)) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }
        $row = Database::selectOne($sql, $params);
        return (int) ($row['c'] ?? 0);
    }

    public static function countUnread(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM contact_messages WHERE status = 'unread'"
        );
        return (int) ($row['c'] ?? 0);
    }

    public static function findById(int $id): ?array
    {
        return Database::selectOne(
            'SELECT * FROM contact_messages WHERE id = :id LIMIT 1', ['id' => $id]
        );
    }

    public static function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['unread', 'read', 'replied', 'archived'], true)) {
            return false;
        }
        return Database::execute(
            'UPDATE contact_messages SET status = :status WHERE id = :id',
            ['status' => $status, 'id' => $id]
        ) >= 0;
    }

    public static function delete(int $id): bool
    {
        return Database::execute(
            'DELETE FROM contact_messages WHERE id = :id', ['id' => $id]
        ) > 0;
    }

}
