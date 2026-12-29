<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Encryption for OAuth tokens stored in the database (Phase 4).
 *
 * When APP_KEY is set in the server environment, tokens are encrypted
 * with AES-256-GCM (random IV per value, authentication tag verified on
 * decrypt) and stored with an "enc:v1:" prefix. Without APP_KEY the
 * value is stored as-is so the feature still works, but the README
 * strongly recommends setting APP_KEY in production — a database leak
 * must not hand out usable Google tokens.
 */
final class TokenCipher
{
    private const PREFIX = 'enc:v1:';
    private const CIPHER = 'aes-256-gcm';

    public static function isConfigured(): bool
    {
        return trim((string) config('security.app_key', '')) !== '';
    }

    public static function encrypt(string $plain): string
    {
        if ($plain === '' || !self::isConfigured()) {
            return $plain;
        }
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt(
            $plain,
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );
        if ($cipher === false) {
            // Never silently fall back to plaintext when a key exists.
            throw new \RuntimeException('Token encryption failed.');
        }
        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    /** Returns the plaintext, or null when missing/tampered/undecryptable. */
    public static function decrypt(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return null;
        }
        if (!str_starts_with($stored, self::PREFIX)) {
            // Stored before APP_KEY was configured.
            return $stored;
        }
        if (!self::isConfigured()) {
            return null;
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }

    private static function key(): string
    {
        $configured = trim((string) config('security.app_key', ''));
        $decoded = base64_decode($configured, true);
        if ($decoded !== false && strlen($decoded) === 32) {
            return $decoded;
        }
        // Any long random string works; normalise it to 32 bytes.
        return hash('sha256', $configured, true);
    }
}
