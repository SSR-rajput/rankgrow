<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\AdminLog;
use App\Models\Database;
use App\Models\Payment;
use App\Models\Website;

/**
 * Payment activation (Phase 4).
 *
 * A plan is activated ONLY from here, and only after one of:
 *  - admin approval of a UPI QR payment (UTR verified by the admin in
 *    their own UPI app), or
 *  - a Razorpay checkout signature verified server-side, or
 *  - a Razorpay webhook with a verified signature.
 * User submission alone never activates anything. Activation is
 * idempotent: replaying a webhook or approval for an already-paid
 * payment changes nothing.
 */
final class BillingService
{
    /**
     * Mark a payment paid and activate the subscription / featured
     * placement it bought.
     *
     * @param string $source 'upi_admin_approval' | 'razorpay_checkout' | 'razorpay_webhook'
     * @return array{ok:bool,already_paid:bool,message:string}
     */
    public static function activatePaidPayment(
        int $paymentId,
        string $source,
        ?string $gatewayPaymentId = null,
        ?string $gatewaySignature = null,
        ?string $method = null,
        ?array $webhookPayload = null,
        ?int $adminId = null
    ): array {
        $payment = Payment::findById($paymentId);
        if ($payment === null) {
            return ['ok' => false, 'already_paid' => false, 'message' => 'Payment not found.'];
        }
        if ($payment['status'] === 'paid') {
            return ['ok' => true, 'already_paid' => true,
                    'message' => 'This payment was already processed.'];
        }
        if ($payment['status'] === 'rejected' || $payment['status'] === 'refunded') {
            return ['ok' => false, 'already_paid' => false,
                    'message' => 'This payment cannot be activated in its current state.'];
        }

        $isFeatured = ($payment['plan_billing_period'] ?? '') === 'one_time';
        $website = null;
        if ($isFeatured) {
            $websiteId = isset($payment['website_id']) ? (int) $payment['website_id'] : 0;
            $website = $websiteId > 0 ? Website::findById($websiteId) : null;
            if ($website === null || (int) $website['user_id'] !== (int) $payment['user_id']) {
                return ['ok' => false, 'already_paid' => false,
                        'message' => 'The website for this featured promotion could not be found.'];
            }
            if ($website['status'] !== 'approved') {
                return ['ok' => false, 'already_paid' => false,
                        'message' => 'Featured promotion needs an approved website. '
                            . 'Approve the listing first, then approve this payment.'];
            }
        }

        $pdo = Database::connection();
        if ($pdo === null) {
            return ['ok' => false, 'already_paid' => false,
                    'message' => 'The database is not connected yet.'];
        }

        $pdo->beginTransaction();
        try {
            // Re-check inside the transaction so concurrent webhook +
            // checkout verification cannot double-activate.
            $fresh = Payment::findById($paymentId);
            if ($fresh === null || $fresh['status'] === 'paid') {
                $pdo->commit();
                return ['ok' => true, 'already_paid' => true,
                        'message' => 'This payment was already processed.'];
            }

            $subscriptionId = null;
            if ($isFeatured) {
                self::activateFeatured($payment, $website);
            } else {
                $subscriptionId = self::activateSubscription($payment);
            }

            Database::execute(
                "UPDATE payments
                 SET status = 'paid', paid_at = NOW(),
                     gateway_payment_id = COALESCE(:payment_id, gateway_payment_id),
                     gateway_signature = COALESCE(:signature, gateway_signature),
                     method = COALESCE(:method, method),
                     webhook_payload = COALESCE(:payload, webhook_payload),
                     subscription_id = COALESCE(:subscription_id, subscription_id),
                     admin_note = NULL
                 WHERE id = :id AND status <> 'paid'",
                [
                    'payment_id' => $gatewayPaymentId,
                    'signature' => $gatewaySignature,
                    'method' => $method,
                    'payload' => $webhookPayload !== null
                        ? json_encode($webhookPayload, JSON_UNESCAPED_SLASHES)
                        : null,
                    'subscription_id' => $subscriptionId,
                    'id' => $paymentId,
                ]
            );
            $pdo->commit();
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[RankGrow] Payment activation failed: ' . $ex->getMessage());
            return ['ok' => false, 'already_paid' => false,
                    'message' => 'Payment activation failed. Please try again.'];
        }

        $details = [
            'source' => $source,
            'user_id' => (int) $payment['user_id'],
            'plan' => $payment['plan_slug'] ?? null,
            'amount' => (float) $payment['amount'],
            'gateway' => $payment['gateway'],
            'reference_code' => $payment['reference_code'] ?? null,
        ];
        if ($adminId !== null) {
            AdminLog::record($adminId, 'payment.approved', 'payment', $paymentId, $details);
        } else {
            AdminLog::recordSystem('payment.paid', 'payment', $paymentId, $details);
        }

        return ['ok' => true, 'already_paid' => false,
                'message' => $isFeatured
                    ? 'Payment verified. The featured promotion is now active.'
                    : 'Payment verified. Your subscription is now active.'];
    }

    /** Admin approves a pending UPI payment after verifying the UTR. */
    public static function approveUpiPayment(int $paymentId, int $adminId): array
    {
        $payment = Payment::findById($paymentId);
        if ($payment === null || $payment['status'] !== 'pending_verification') {
            return ['ok' => false, 'already_paid' => false,
                    'message' => 'This payment is not awaiting verification.'];
        }
        return self::activatePaidPayment($paymentId, 'upi_admin_approval', null, null, 'upi', null, $adminId);
    }

    /** Admin rejects a pending UPI payment with a reason for the payer. */
    public static function rejectUpiPayment(int $paymentId, int $adminId, string $reason): array
    {
        $changed = Database::execute(
            "UPDATE payments SET status = 'rejected', admin_note = :reason
             WHERE id = :id AND status = 'pending_verification'",
            ['reason' => $reason, 'id' => $paymentId]
        ) > 0;
        if (!$changed) {
            return ['ok' => false, 'message' => 'This payment is not awaiting verification.'];
        }
        AdminLog::record($adminId, 'payment.rejected', 'payment', $paymentId, [
            'reason' => $reason,
        ]);
        return ['ok' => true, 'message' => 'Payment rejected. Nothing was activated.'];
    }

    /**
     * Expire subscriptions, featured listings and featured flags whose
     * end date has passed. Safe to run repeatedly (cron / CLI script).
     *
     * @return array{subscriptions:int,listings:int,websites:int}
     */
    public static function expireDue(): array
    {
        // Compare against app-local time: end dates are written by PHP
        // in APP_TIMEZONE, which may differ from the database server zone.
        $now = date('Y-m-d H:i:s');
        $subscriptions = Database::execute(
            "UPDATE subscriptions SET status = 'expired'
             WHERE status = 'active' AND ends_at IS NOT NULL AND ends_at <= :now",
            ['now' => $now]
        );
        $listings = Database::execute(
            "UPDATE listings SET status = 'expired'
             WHERE status = 'active' AND listing_type = 'featured'
               AND ends_at IS NOT NULL AND ends_at <= :now",
            ['now' => $now]
        );
        $websites = Database::execute(
            'UPDATE websites SET is_featured = 0
             WHERE is_featured = 1 AND featured_until IS NOT NULL AND featured_until <= :now',
            ['now' => $now]
        );
        return [
            'subscriptions' => max(0, $subscriptions),
            'listings' => max(0, $listings),
            'websites' => max(0, $websites),
        ];
    }

    /** Create or extend the user's subscription for the paid plan. */
    private static function activateSubscription(array $payment): ?int
    {
        $userId = (int) $payment['user_id'];
        $planId = (int) $payment['plan_id'];
        $days = self::planDurationDays($payment);

        $activeSamePlan = Database::selectOne(
            "SELECT id, ends_at FROM subscriptions
             WHERE user_id = :uid AND plan_id = :plan_id AND status = 'active'
               AND (ends_at IS NULL OR ends_at > NOW())
             ORDER BY created_at DESC LIMIT 1",
            ['uid' => $userId, 'plan_id' => $planId]
        );
        if ($activeSamePlan !== null) {
            // Renewal extends from the current end date.
            Database::execute(
                'UPDATE subscriptions
                 SET ends_at = DATE_ADD(GREATEST(COALESCE(ends_at, NOW()), NOW()), INTERVAL :days DAY)
                 WHERE id = :id',
                ['days' => $days, 'id' => (int) $activeSamePlan['id']]
            );
            return (int) $activeSamePlan['id'];
        }

        // A different plan replaces the current one.
        Database::execute(
            "UPDATE subscriptions SET status = 'expired', ends_at = NOW()
             WHERE user_id = :uid AND status = 'active'",
            ['uid' => $userId]
        );
        Database::execute(
            "INSERT INTO subscriptions (user_id, plan_id, status, starts_at, ends_at)
             VALUES (:uid, :plan_id, 'active', NOW(), DATE_ADD(NOW(), INTERVAL :days DAY))",
            ['uid' => $userId, 'plan_id' => $planId, 'days' => $days]
        );
        $id = Database::lastInsertId();
        return $id !== null ? (int) $id : null;
    }

    /** Feature the website for the plan duration (extends if already featured). */
    private static function activateFeatured(array $payment, array $website): void
    {
        $days = self::planDurationDays($payment);
        Database::execute(
            'UPDATE websites
             SET is_featured = 1,
                 featured_until = DATE_ADD(
                     GREATEST(COALESCE(featured_until, NOW()), NOW()),
                     INTERVAL :days DAY)
             WHERE id = :id',
            ['days' => $days, 'id' => (int) $website['id']]
        );
        $updated = Website::findById((int) $website['id']);
        Database::execute(
            "INSERT INTO listings (website_id, user_id, listing_type, status, starts_at, ends_at)
             VALUES (:wid, :uid, 'featured', 'active', NOW(), :ends_at)",
            [
                'wid' => (int) $website['id'],
                'uid' => (int) $payment['user_id'],
                'ends_at' => $updated['featured_until'] ?? null,
            ]
        );
    }

    private static function planDurationDays(array $payment): int
    {
        $duration = isset($payment['plan_duration_days']) && $payment['plan_duration_days'] !== null
            ? (int) $payment['plan_duration_days']
            : 0;
        if ($duration > 0) {
            return $duration;
        }
        return match ($payment['plan_billing_period'] ?? 'month') {
            'year' => 365,
            'one_time' => 7,
            default => 30,
        };
    }
}
