<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Razorpay payment records (Phase 4).
 *
 * A payment row is created server-side before checkout with the amount
 * taken from the plans table. It becomes 'paid' only after server-side
 * signature verification or a signature-verified webhook — never from
 * browser success alone.
 */
final class Payment
{
    public static function create(
        int $userId,
        ?int $planId,
        ?int $websiteId,
        float $amount,
        string $currency = 'INR',
        string $gateway = 'upi',
        ?string $referenceCode = null
    ): ?int {
        $result = Database::execute(
            'INSERT INTO payments
                (user_id, plan_id, website_id, gateway, amount, currency, status, reference_code, method)
             VALUES (:uid, :plan_id, :website_id, :gateway, :amount, :currency, :status, :reference, :method)',
            [
                'uid' => $userId,
                'plan_id' => $planId,
                'website_id' => $websiteId,
                'gateway' => $gateway,
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'created',
                'reference' => $referenceCode,
                'method' => $gateway === 'upi' ? 'upi' : null,
            ]
        );
        return $result < 0 ? null : (int) Database::lastInsertId();
    }

    /** Unique human-readable reference the payer adds as the UPI note. */
    public static function newReferenceCode(): string
    {
        return 'RG-' . strtoupper(bin2hex(random_bytes(4)));
    }

    public static function findOwnById(int $id, int $userId): ?array
    {
        return Database::selectOne(
            'SELECT pay.*, p.name AS plan_name, p.slug AS plan_slug,
                    p.billing_period AS plan_billing_period,
                    p.duration_days AS plan_duration_days,
                    w.name AS website_name
             FROM payments pay
             LEFT JOIN plans p ON p.id = pay.plan_id
             LEFT JOIN websites w ON w.id = pay.website_id
             WHERE pay.id = :id AND pay.user_id = :uid LIMIT 1',
            ['id' => $id, 'uid' => $userId]
        );
    }

    public static function utrTaken(string $utr, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM payments WHERE utr = :utr';
        $params = ['utr' => $utr];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude';
            $params['exclude'] = $excludeId;
        }
        return Database::selectOne($sql . ' LIMIT 1', $params) !== null;
    }

    /** Record a UPI payment claim: created -> pending_verification. */
    public static function submitUtr(int $id, int $userId, string $utr, ?string $proofPath): bool
    {
        return Database::execute(
            "UPDATE payments
             SET utr = :utr, proof_path = :proof, status = 'pending_verification',
                 admin_note = NULL
             WHERE id = :id AND user_id = :uid AND status = 'created'",
            ['utr' => $utr, 'proof' => $proofPath, 'id' => $id, 'uid' => $userId]
        ) > 0;
    }

    /** Admin queue: payments awaiting verification, oldest first. */
    public static function pendingVerification(): array
    {
        return Database::select(
            "SELECT pay.*, p.name AS plan_name, u.name AS payer_name,
                    u.email AS payer_email, w.name AS website_name
             FROM payments pay
             LEFT JOIN plans p ON p.id = pay.plan_id
             LEFT JOIN users u ON u.id = pay.user_id
             LEFT JOIN websites w ON w.id = pay.website_id
             WHERE pay.status = 'pending_verification'
             ORDER BY pay.updated_at ASC, pay.id ASC"
        );
    }

    public static function countPendingVerification(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM payments WHERE status = 'pending_verification'"
        );
        return (int) ($row['c'] ?? 0);
    }

    /** Recent payments for the admin panel. */
    public static function recentForAdmin(int $limit = 50): array
    {
        return Database::select(
            'SELECT pay.*, p.name AS plan_name, u.name AS payer_name,
                    u.email AS payer_email, w.name AS website_name
             FROM payments pay
             LEFT JOIN plans p ON p.id = pay.plan_id
             LEFT JOIN users u ON u.id = pay.user_id
             LEFT JOIN websites w ON w.id = pay.website_id
             ORDER BY pay.created_at DESC, pay.id DESC
             LIMIT ' . (int) $limit
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::selectOne(
            'SELECT pay.*, p.name AS plan_name, p.slug AS plan_slug,
                    p.billing_period AS plan_billing_period,
                    p.duration_days AS plan_duration_days
             FROM payments pay
             LEFT JOIN plans p ON p.id = pay.plan_id
             WHERE pay.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public static function findByOrderId(string $orderId): ?array
    {
        return Database::selectOne(
            'SELECT pay.*, p.name AS plan_name, p.slug AS plan_slug,
                    p.billing_period AS plan_billing_period,
                    p.duration_days AS plan_duration_days
             FROM payments pay
             LEFT JOIN plans p ON p.id = pay.plan_id
             WHERE pay.gateway_order_id = :order_id LIMIT 1',
            ['order_id' => $orderId]
        );
    }

    public static function setOrderId(int $id, string $orderId): void
    {
        Database::execute(
            'UPDATE payments SET gateway_order_id = :order_id WHERE id = :id',
            ['order_id' => $orderId, 'id' => $id]
        );
    }

    /** Mark failed (never overrides an already-paid payment). */
    public static function markFailed(int $id, ?string $gatewayPaymentId = null): bool
    {
        return Database::execute(
            "UPDATE payments
             SET status = 'failed', gateway_payment_id = COALESCE(:payment_id, gateway_payment_id)
             WHERE id = :id AND status <> 'paid'",
            ['payment_id' => $gatewayPaymentId, 'id' => $id]
        ) > 0;
    }

    public static function countCreatedLastHour(int $userId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS c FROM payments
             WHERE user_id = :uid AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)',
            ['uid' => $userId]
        );
        return (int) ($row['c'] ?? 0);
    }

    /* ---------------- Admin statistics (Phase 5) ---------------- */

    /** Total revenue from successfully paid payments. */
    public static function totalRevenue(): float
    {
        $row = Database::selectOne(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE status = 'paid'"
        );
        return (float) ($row['total'] ?? 0);
    }

    public static function revenueLastDays(int $days): float
    {
        $row = Database::selectOne(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM payments
             WHERE status = 'paid' AND paid_at > DATE_SUB(NOW(), INTERVAL :days DAY)",
            ['days' => $days]
        );
        return (float) ($row['total'] ?? 0);
    }

}
