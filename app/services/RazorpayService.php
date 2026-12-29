<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Razorpay integration (Phase 4, secondary payment method).
 *
 * UPI QR checkout is RankGrow's primary payment method. Razorpay works
 * only when the Razorpay keys are configured (Admin -> Settings ->
 * API Keys, or RAZORPAY_* environment variables as fallback); without
 * them checkout shows a configuration notice and
 * nothing can be purchased or activated through Razorpay.
 *
 * Amounts always come from the plans table (converted to paise here),
 * never from the browser. Secrets never reach the frontend or logs.
 */
final class RazorpayService
{
    private const API_BASE = 'https://api.razorpay.com/v1';

    public static function isConfigured(): bool
    {
        return ApiConfig::get('razorpay_key_id') !== ''
            && ApiConfig::get('razorpay_key_secret') !== '';
    }

    public static function webhookConfigured(): bool
    {
        return ApiConfig::get('razorpay_webhook_secret') !== '';
    }

    public static function keyId(): string
    {
        return ApiConfig::get('razorpay_key_id');
    }

    /**
     * Create a Razorpay order server-side.
     *
     * @return array{id:string,amount:int,currency:string}|null
     */
    public static function createOrder(int $amountPaise, string $receipt, array $notes = []): ?array
    {
        if (!self::isConfigured() || $amountPaise <= 0) {
            return null;
        }
        $response = self::request('POST', '/orders', [
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => mb_substr($receipt, 0, 40),
            'notes' => $notes,
        ]);
        if ($response === null || empty($response['id']) || !is_string($response['id'])) {
            return null;
        }
        return [
            'id' => $response['id'],
            'amount' => (int) ($response['amount'] ?? $amountPaise),
            'currency' => (string) ($response['currency'] ?? 'INR'),
        ];
    }

    /**
     * Verify the checkout handler signature:
     * HMAC-SHA256(order_id + "|" + payment_id, key_secret).
     */
    public static function verifyCheckoutSignature(
        string $orderId,
        string $paymentId,
        string $signature,
        ?string $secret = null
    ): bool {
        $secret ??= ApiConfig::get('razorpay_key_secret');
        if ($orderId === '' || $paymentId === '' || $signature === '' || $secret === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
        return hash_equals($expected, $signature);
    }

    /**
     * Verify a webhook signature over the exact raw request body:
     * HMAC-SHA256(raw_body, webhook_secret).
     */
    public static function verifyWebhookSignature(
        string $rawBody,
        string $signature,
        ?string $secret = null
    ): bool {
        $secret ??= ApiConfig::get('razorpay_webhook_secret');
        if ($rawBody === '' || $signature === '' || $secret === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $signature);
    }

    private static function request(string $method, string $path, array $body): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init(self::API_BASE . $path);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_USERPWD => self::keyId() . ':' . ApiConfig::get('razorpay_key_secret'),
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_SLASHES) ?: '{}',
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if (!is_string($raw) || $raw === '' || $status < 200 || $status >= 300) {
            error_log('[RankGrow] Razorpay API request failed with HTTP ' . $status);
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
