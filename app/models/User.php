<?php
declare(strict_types=1);

namespace App\Models;

final class User
{
    public static function findByEmail(string $email): ?array
    {
        return Database::selectOne(
            'SELECT * FROM users WHERE email = :email LIMIT 1',
            ['email' => strtolower(trim($email))]
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::selectOne('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    /** Create a user. Returns new id, or null on failure/duplicate. */
    public static function create(string $name, string $email, string $password, string $role = 'user'): ?int
    {
        $result = Database::execute(
            'INSERT INTO users (name, email, password_hash, role, status)
             VALUES (:name, :email, :hash, :role, :status)',
            [
                'name' => trim($name),
                'email' => strtolower(trim($email)),
                'hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role,
                'status' => 'active',
            ]
        );
        if ($result < 0) {
            return null;
        }
        return (int) Database::lastInsertId();
    }

    /** True when another account already uses this email address. */
    public static function emailTakenByOther(string $email, int $userId): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1',
            ['email' => strtolower(trim($email)), 'id' => $userId]
        );
        return $row !== null;
    }

    /** Update profile name/email (account settings, Phase 3). */
    public static function updateProfile(int $id, string $name, string $email): bool
    {
        return Database::execute(
            'UPDATE users SET name = :name, email = :email WHERE id = :id',
            [
                'name' => trim($name),
                'email' => strtolower(trim($email)),
                'id' => $id,
            ]
        ) >= 0;
    }

    public static function updatePassword(int $id, string $password): void
    {
        Database::execute(
            'UPDATE users SET password_hash = :hash,
                    password_reset_token_hash = NULL,
                    password_reset_expires_at = NULL
             WHERE id = :id',
            ['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]
        );
    }

    public static function setResetToken(int $id, string $tokenHash, string $expiresAt): void
    {
        Database::execute(
            'UPDATE users SET password_reset_token_hash = :hash,
                    password_reset_expires_at = :expires
             WHERE id = :id',
            ['hash' => $tokenHash, 'expires' => $expiresAt, 'id' => $id]
        );
    }

    public static function findByResetTokenHash(string $tokenHash): ?array
    {
        return Database::selectOne(
            'SELECT * FROM users
             WHERE password_reset_token_hash = :hash
               AND password_reset_expires_at > NOW()
             LIMIT 1',
            ['hash' => $tokenHash]
        );
    }

    public static function touchLastLogin(int $id): void
    {
        Database::execute('UPDATE users SET last_login_at = NOW() WHERE id = :id', ['id' => $id]);
    }

    /** Safe subset stored in the session (never the password hash). */
    public static function sessionData(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
    }

    /* ---------------- Admin management (Phase 5) ---------------- */

    /** Admin user list with optional name/email search, paginated. */
    public static function adminList(?string $query, int $limit, int $offset): array
    {
        $sql = 'SELECT u.*,
                    (SELECT COUNT(*) FROM websites w WHERE w.user_id = u.id) AS website_count
                FROM users u WHERE 1 = 1';
        $params = [];
        if ($query !== null && trim($query) !== '') {
            $sql .= ' AND (u.name LIKE :q1 OR u.email LIKE :q2)';
            $params['q1'] = '%' . trim($query) . '%';
            $params['q2'] = '%' . trim($query) . '%';
        }
        $sql .= ' ORDER BY u.created_at DESC, u.id DESC LIMIT ' . (int) $limit
            . ' OFFSET ' . (int) $offset;
        return Database::select($sql, $params);
    }

    public static function adminCount(?string $query): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM users WHERE 1 = 1';
        $params = [];
        if ($query !== null && trim($query) !== '') {
            $sql .= ' AND (name LIKE :q1 OR email LIKE :q2)';
            $params['q1'] = '%' . trim($query) . '%';
            $params['q2'] = '%' . trim($query) . '%';
        }
        $row = Database::selectOne($sql, $params);
        return (int) ($row['c'] ?? 0);
    }

    public static function countAdmins(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM users WHERE role = 'admin' AND status = 'active'"
        );
        return (int) ($row['c'] ?? 0);
    }

    public static function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['active', 'suspended', 'banned'], true)) {
            return false;
        }
        return Database::execute(
            'UPDATE users SET status = :status WHERE id = :id',
            ['status' => $status, 'id' => $id]
        ) >= 0;
    }

    public static function setRole(int $id, string $role): bool
    {
        if (!in_array($role, ['admin', 'user'], true)) {
            return false;
        }
        return Database::execute(
            'UPDATE users SET role = :role WHERE id = :id',
            ['role' => $role, 'id' => $id]
        ) >= 0;
    }

}
