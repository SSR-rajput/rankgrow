<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Basic session-based rate limiting for login / contact / forgot-password.
 * Production note: move to a shared store (Redis/DB) behind load balancers.
 */
final class RateLimiter
{
    public static function tooMany(string $key, int $maxAttempts, int $windowSeconds): bool
    {
        $now = time();
        $attempts = array_filter(
            $_SESSION['_rate'][$key] ?? [],
            static fn (int $t): bool => $t > $now - $windowSeconds
        );
        $_SESSION['_rate'][$key] = array_values($attempts);
        return count($attempts) >= $maxAttempts;
    }

    public static function hit(string $key): void
    {
        $_SESSION['_rate'][$key][] = time();
    }

    public static function clear(string $key): void
    {
        unset($_SESSION['_rate'][$key]);
    }
}
