<?php
declare(strict_types=1);

/**
 * RankGrow configuration.
 * Loads .env (project root) without any Composer dependency.
 */

define('BASE_PATH', dirname(__DIR__, 2));

(function (): void {
    $envFile = BASE_PATH . '/.env';
    if (!is_file($envFile)) {
        return;
    }
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (strlen($value) >= 2
            && (($value[0] === '"' && str_ends_with($value, '"'))
                || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        }
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
})();

function env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

function env_bool(string $key, bool $default = false): bool
{
    $value = env($key);
    if ($value === null) {
        return $default;
    }
    return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
}

date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Kolkata') ?: 'Asia/Kolkata');

return [
    'app' => [
        'name' => env('APP_NAME', 'RankGrow'),
        'env' => env('APP_ENV', 'local'),
        'debug' => env_bool('APP_DEBUG', false),
        'url' => rtrim(env('APP_URL', 'http://localhost:8000') ?: '', '/'),
    ],
    'db' => [
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => env('DB_PORT', '3306'),
        'database' => env('DB_DATABASE', 'rankgrow'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),
        // TLS for cloud MySQL (e.g. TiDB Cloud requires it): DB_SSL=true.
        // DB_SSL_CA optionally overrides the CA bundle path.
        'ssl' => env_bool('DB_SSL', false),
        'ssl_ca' => env('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt'),
    ],
    'mail' => [
        'enabled' => env_bool('MAIL_ENABLED', false),
        'from' => env('MAIL_FROM', 'no-reply@example.com'),
        'from_name' => env('MAIL_FROM_NAME', 'RankGrow'),
    ],
    'pagespeed' => [
        // Server-side only; never exposed to the browser.
        'api_key' => env('PAGESPEED_API_KEY', ''),
    ],
    'audit' => [
        // TEST ONLY: allows audits against localhost/private addresses so
        // automated tests can use a local fixture server. Default OFF;
        // never enable in production (it disables SSRF address blocking).
        'allow_private_for_tests' => env_bool('AUDIT_ALLOW_PRIVATE_FOR_TESTS', false),
    ],
    'security' => [
        // Used to encrypt OAuth tokens at rest (AES-256-GCM). Generate a
        // long random value and keep it only in the server environment.
        'app_key' => env('APP_KEY', ''),
    ],
    'google' => [
        // Google Search Console OAuth (Phase 4). Server-side only.
        // GOOGLE_OAUTH_* is the current naming; GOOGLE_* is accepted for
        // compatibility with earlier .env files.
        'client_id' => env('GOOGLE_OAUTH_CLIENT_ID', '') ?: env('GOOGLE_CLIENT_ID', ''),
        'client_secret' => env('GOOGLE_OAUTH_CLIENT_SECRET', '') ?: env('GOOGLE_CLIENT_SECRET', ''),
        'redirect_uri' => env('GOOGLE_OAUTH_REDIRECT_URI', '') ?: env('GOOGLE_REDIRECT_URI', ''),
    ],
    'razorpay' => [
        // Razorpay payments (Phase 4). Key ID is public (sent to the
        // checkout script); the secrets must never reach the browser.
        'key_id' => env('RAZORPAY_KEY_ID', ''),
        'key_secret' => env('RAZORPAY_KEY_SECRET', ''),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET', ''),
    ],
];
