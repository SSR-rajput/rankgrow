<?php
declare(strict_types=1);

/**
 * RankGrow bootstrap: config, secure session, autoloader, error handling.
 * No Composer/vendor required to run Phase 1.
 */

$GLOBALS['rankgrow_config'] = require __DIR__ . '/config/config.php';

require __DIR__ . '/helpers/helpers.php';

if (config('app.debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

/* Simple PSR-4-ish autoloader: App\Controllers\HomeController
   -> app/controllers/HomeController.php */
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $parts = explode('\\', substr($class, 4));
    $file = array_pop($parts);
    $dir = implode('/', array_map('strtolower', $parts));
    $path = BASE_PATH . '/app/' . ($dir !== '' ? $dir . '/' : '') . $file . '.php';
    if (is_file($path)) {
        require $path;
    }
});

/* Secure session cookie: HttpOnly + SameSite=Lax (+ Secure on HTTPS). */
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_name('rankgrow_session');
    session_start();
}

/* Security headers on every HTML/JSON response (Phase 5 hardening).
   CSP allows Bootstrap/Icons from jsDelivr and Razorpay Checkout;
   inline scripts are not used (see public/assets/js/app.js). */
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' https://cdn.jsdelivr.net https://checkout.razorpay.com; "
        . "style-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; "
        . "font-src 'self' https://cdn.jsdelivr.net data:; "
        . "img-src 'self' data: https:; "
        . "connect-src 'self' https://checkout.razorpay.com https://api.razorpay.com; "
        . "frame-src https://checkout.razorpay.com https://api.razorpay.com; "
        // form-action must allow accounts.google.com: the Search Console
        // connect form POSTs to us and we 302-redirect to Google consent.
        // Browsers apply form-action to the whole redirect chain, so
        // 'self' alone silently blocks the Google redirect (button loads
        // briefly, nothing happens, no error shown to the user).
        . "object-src 'none'; base-uri 'self'; frame-ancestors 'self'; "
        . "form-action 'self' https://accounts.google.com");
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if ($https) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
