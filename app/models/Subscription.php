<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Subscription and payment read models for the dashboard.
 * Purchases happen through BillingController (UPI QR primary,
 * Razorpay secondary); activation lives in BillingService.
 */
final class Subscription
{
    /** Active subscription with plan details, if the user has one. */
    public static function activeForUser(int $userId): ?array
    {
        return Database::selectOne(
            "SELECT s.*, p.name AS plan_name, p.slug AS plan_slug, p.price AS plan_price,
                    p.billing_period AS plan_billing_period
             FROM subscriptions s
             JOIN plans p ON p.id = s.plan_id
             WHERE s.user_id = :uid AND s.status = 'active'
               AND (s.ends_at IS NULL OR s.ends_at > NOW())
             ORDER BY s.created_at DESC
             LIMIT 1",
            ['uid' => $userId]
        );
    }

    /** Payment history for the user, newest first. */
    public static function paymentsForUser(int $userId, int $limit = 20): array
    {
        return Database::select(
            'SELECT pay.*, p.name AS plan_name
             FROM payments pay
             LEFT JOIN plans p ON p.id = pay.plan_id
             WHERE pay.user_id = :uid
             ORDER BY pay.created_at DESC, pay.id DESC
             LIMIT ' . (int) $limit,
            ['uid' => $userId]
        );
    }

    /* ---------------- Admin management (Phase 5) ---------------- */

    /** All subscriptions with user and plan, newest first, paginated. */
    public static function adminList(?string $status, int $limit, int $offset): array
    {
        $sql = 'SELECT s.*, p.name AS plan_name, u.name AS user_name, u.email AS user_email
                FROM subscriptions s
                JOIN plans p ON p.id = s.plan_id
                JOIN users u ON u.id = s.user_id
                WHERE 1 = 1';
        $params = [];
        if ($status !== null && in_array($status, ['active', 'expired', 'cancelled', 'pending'], true)) {
            $sql .= ' AND s.status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY s.created_at DESC, s.id DESC LIMIT ' . (int) $limit
            . ' OFFSET ' . (int) $offset;
        return Database::select($sql, $params);
    }

    public static function adminCount(?string $status): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM subscriptions WHERE 1 = 1';
        $params = [];
        if ($status !== null && in_array($status, ['active', 'expired', 'cancelled', 'pending'], true)) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }
        $row = Database::selectOne($sql, $params);
        return (int) ($row['c'] ?? 0);
    }

    public static function countActive(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM subscriptions
             WHERE status = 'active' AND (ends_at IS NULL OR ends_at > NOW())"
        );
        return (int) ($row['c'] ?? 0);
    }

}
