<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Models\Database;
use App\Models\User;

/** Route guards: call at the top of protected controller actions. */
final class AuthMiddleware
{
    public static function requireLogin(): void
    {
        if (!current_user()) {
            flash('warning', 'Please log in to continue.');
            redirect('/login');
        }
        self::refreshSessionUser();
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!is_admin()) {
            flash('danger', 'You do not have permission to access the admin panel.');
            redirect('/user/dashboard');
        }
    }

    public static function requireGuest(): void
    {
        if (current_user()) {
            redirect(is_admin() ? '/admin' : '/user/dashboard');
        }
    }

    /**
     * Re-check the signed-in account against the database (Phase 5):
     * suspended accounts lose access immediately and role changes
     * (promote/demote) apply without waiting for the next login.
     * Skipped when the database is unavailable so a database outage
     * does not log everyone out.
     */
    private static function refreshSessionUser(): void
    {
        if (!Database::isAvailable()) {
            return;
        }
        $fresh = User::findById((int) current_user()['id']);
        if ($fresh === null || ($fresh['status'] ?? 'active') !== 'active') {
            $_SESSION = [];
            flash('danger', 'Your account is not active. Please contact support.');
            redirect('/login');
        }
        $_SESSION['user'] = User::sessionData($fresh);
    }
}
