<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;

/**
 * Unified API credential configuration (Phase 5).
 *
 * Credentials can be entered by the admin in Admin -> Settings ->
 * API Keys (stored server-side in the `settings` table) or provided
 * through the server environment (.env / host dashboard).
 *
 * Resolution order: an admin-panel value overrides the environment
 * value; the environment remains the fallback. Secret values saved
 * from the admin panel are encrypted at rest with AES-256-GCM when
 * APP_KEY is configured (same TokenCipher as OAuth tokens).
 *
 * Secret values are never echoed back to the browser: the admin page
 * only shows a masked form (last 4 characters) and the source.
 */
final class ApiConfig
{
    /**
     * field => [settings key, config() path for env fallback, label, is secret]
     */
    public const FIELDS = [
        'pagespeed_api_key' => [
            'setting' => 'api_pagespeed_key',
            'config' => 'pagespeed.api_key',
            'label' => 'Google PageSpeed Insights API Key',
            'secret' => true,
        ],
        'google_oauth_client_id' => [
            'setting' => 'api_google_client_id',
            'config' => 'google.client_id',
            'label' => 'Google OAuth Client ID',
            'secret' => false,
        ],
        'google_oauth_client_secret' => [
            'setting' => 'api_google_client_secret',
            'config' => 'google.client_secret',
            'label' => 'Google OAuth Client Secret',
            'secret' => true,
        ],
        'google_oauth_redirect_uri' => [
            'setting' => 'api_google_redirect_uri',
            'config' => 'google.redirect_uri',
            'label' => 'Google OAuth Redirect URI',
            'secret' => false,
        ],
        'razorpay_key_id' => [
            'setting' => 'api_razorpay_key_id',
            'config' => 'razorpay.key_id',
            'label' => 'Razorpay Key ID',
            'secret' => false,
        ],
        'razorpay_key_secret' => [
            'setting' => 'api_razorpay_key_secret',
            'config' => 'razorpay.key_secret',
            'label' => 'Razorpay Key Secret',
            'secret' => true,
        ],
        'razorpay_webhook_secret' => [
            'setting' => 'api_razorpay_webhook_secret',
            'config' => 'razorpay.webhook_secret',
            'label' => 'Razorpay Webhook Secret',
            'secret' => true,
        ],
    ];

    /** @var array<string, ?string>|null Per-request cache of settings rows. */
    private static ?array $settingsCache = null;

    /** Effective value: admin-panel setting first, environment fallback. */
    public static function get(string $field): string
    {
        $definition = self::FIELDS[$field] ?? null;
        if ($definition === null) {
            return '';
        }
        $stored = self::storedValue($field);
        if ($stored !== null && trim($stored) !== '') {
            return trim($stored);
        }
        return trim((string) config($definition['config'], ''));
    }

    /** Where the effective value comes from: 'admin', 'env' or null. */
    public static function source(string $field): ?string
    {
        $definition = self::FIELDS[$field] ?? null;
        if ($definition === null) {
            return null;
        }
        $stored = self::storedValue($field);
        if ($stored !== null && trim($stored) !== '') {
            return 'admin';
        }
        return trim((string) config($definition['config'], '')) !== '' ? 'env' : null;
    }

    public static function isConfigured(string $field): bool
    {
        return self::get($field) !== '';
    }

    /**
     * Safe display form for the admin page. Secrets are masked to the
     * last 4 characters; the full secret is never sent to the browser.
     */
    public static function masked(string $field): string
    {
        $value = self::get($field);
        if ($value === '') {
            return 'Not configured';
        }
        if (!(self::FIELDS[$field]['secret'] ?? true)) {
            return $value;
        }
        return strlen($value) <= 4
            ? '••••••••'
            : '••••••••' . substr($value, -4);
    }

    /** Save an admin-panel value (secrets encrypted when APP_KEY is set). */
    public static function set(string $field, string $value): void
    {
        $definition = self::FIELDS[$field] ?? null;
        if ($definition === null) {
            return;
        }
        $value = trim($value);
        if ($definition['secret'] && $value !== '') {
            $value = TokenCipher::encrypt($value);
        }
        Setting::set($definition['setting'], $value);
        self::$settingsCache = null;
    }

    /** Remove the admin-panel value so the environment fallback applies. */
    public static function clear(string $field): void
    {
        $definition = self::FIELDS[$field] ?? null;
        if ($definition === null) {
            return;
        }
        Setting::delete($definition['setting']);
        self::$settingsCache = null;
    }

    /** Decrypted admin-panel value, or null when not set in the panel. */
    private static function storedValue(string $field): ?string
    {
        $definition = self::FIELDS[$field];
        if (self::$settingsCache === null) {
            self::$settingsCache = [];
            foreach (self::FIELDS as $name => $def) {
                self::$settingsCache[$name] = Setting::get($def['setting']);
            }
        }
        $raw = self::$settingsCache[$field] ?? null;
        if ($raw === null || $raw === '') {
            return null;
        }
        if ($definition['secret']) {
            // Returns null when encrypted with a different APP_KEY.
            return TokenCipher::decrypt($raw);
        }
        return $raw;
    }
}
