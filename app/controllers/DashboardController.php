<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\Database;
use App\Models\Keyword;
use App\Models\Plan;
use App\Models\SeoAudit;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Website;
use App\Services\RateLimiter;

/**
 * User dashboard (Phase 1 overview, completed in Phase 3):
 * overview with real counts, subscription details, account settings.
 * Keyword tracking lives in KeywordController; plan purchases in
 * BillingController (Phase 4).
 */
final class DashboardController
{
    public function index(): void
    {
        AuthMiddleware::requireLogin();
        $user = current_user();
        $userId = (int) $user['id'];
        $websites = Website::forUser($userId);
        $countStatus = static fn (string $status): int => count(array_filter(
            $websites,
            static fn (array $w): bool => $w['status'] === $status
        ));

        $latestAudits = SeoAudit::forUser($userId, null, 5);
        $latestScore = null;
        foreach ($latestAudits as $audit) {
            if ($audit['status'] === 'completed' && $audit['score'] !== null) {
                $latestScore = (int) $audit['score'];
                break;
            }
        }

        render('pages/user/dashboard', [
            'title' => 'My Dashboard — RankGrow',
            'meta_description' => 'Manage your RankGrow website listings, SEO reports and subscription.',
            'user' => $user,
            'myWebsites' => Website::countByUser($userId),
            'usedListings' => Website::countActiveByUser($userId),
            'maxListings' => Plan::maxWebsitesForUser($userId),
            'plan' => Plan::forUser($userId),
            'pendingWebsites' => $countStatus('pending'),
            'approvedWebsites' => $countStatus('approved'),
            'auditCount' => SeoAudit::countByUser($userId),
            'latestScore' => $latestScore,
            'latestAudits' => $latestAudits,
            'keywordCount' => Keyword::countByUser($userId),
            'keywordLimit' => Plan::maxKeywordsForUser($userId),
            'dbAvailable' => Database::isAvailable(),
        ]);
    }

    /** Subscription details: current plan, usage, payment history. */
    public function subscription(): void
    {
        AuthMiddleware::requireLogin();
        $user = current_user();
        $userId = (int) $user['id'];

        render('pages/user/subscription', [
            'title' => 'Subscription & Payments — RankGrow',
            'meta_description' => 'Your RankGrow plan, usage and payment history.',
            'user' => $user,
            'plan' => Plan::forUser($userId),
            'subscription' => Subscription::activeForUser($userId),
            'payments' => Subscription::paymentsForUser($userId),
            'usedListings' => Website::countActiveByUser($userId),
            'maxListings' => Plan::maxWebsitesForUser($userId),
            'auditsToday' => SeoAudit::countLastDayByUser($userId),
            'auditAllowance' => Plan::auditAllowanceForUser($userId),
            'keywordCount' => Keyword::countByUser($userId),
            'keywordLimit' => Plan::maxKeywordsForUser($userId),
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Home', '/'], ['Dashboard', '/user/dashboard'], ['Subscription', null]],
        ]);
    }

    public function settings(): void
    {
        AuthMiddleware::requireLogin();
        $user = User::findById((int) current_user()['id']);
        render('pages/user/settings', [
            'title' => 'Account Settings — RankGrow',
            'meta_description' => 'Update your RankGrow account name, email and password.',
            'user' => $user,
            'breadcrumbs' => [['Home', '/'], ['Dashboard', '/user/dashboard'], ['Account Settings', null]],
        ]);
    }

    /** Update name/email. Current password is always required. */
    public function updateSettings(): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/settings');
        }
        $userId = (int) current_user()['id'];
        $user = User::findById($userId);
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $currentPassword = (string) ($_POST['current_password'] ?? '');

        if ($user === null || !password_verify($currentPassword, (string) $user['password_hash'])) {
            flash('danger', 'Your current password is incorrect. No changes were saved.');
            redirect('/user/settings');
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            flash('danger', 'Please enter your name (2-100 characters).');
            redirect('/user/settings');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            flash('danger', 'Please enter a valid email address.');
            redirect('/user/settings');
        }
        if (User::emailTakenByOther($email, $userId)) {
            flash('danger', 'This email address is already used by another account.');
            redirect('/user/settings');
        }

        User::updateProfile($userId, $name, $email);
        $_SESSION['user'] = User::sessionData(User::findById($userId));
        flash('success', 'Your account settings have been updated.');
        redirect('/user/settings');
    }

    /** Change password with current-password verification. */
    public function updatePassword(): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/settings');
        }
        if (RateLimiter::tooMany('change_password', 10, 3600)) {
            flash('danger', 'Too many attempts. Please try again after one hour.');
            redirect('/user/settings');
        }
        RateLimiter::hit('change_password');

        $userId = (int) current_user()['id'];
        $user = User::findById($userId);
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmation = (string) ($_POST['new_password_confirmation'] ?? '');

        if ($user === null || !password_verify($currentPassword, (string) $user['password_hash'])) {
            flash('danger', 'Your current password is incorrect. Your password was not changed.');
            redirect('/user/settings');
        }
        if ($policyError = password_policy_error($newPassword)) {
            flash('danger', $policyError);
            redirect('/user/settings');
        }
        if ($newPassword !== $confirmation) {
            flash('danger', 'The new password and confirmation do not match.');
            redirect('/user/settings');
        }
        if (password_verify($newPassword, (string) $user['password_hash'])) {
            flash('danger', 'Your new password must be different from your current password.');
            redirect('/user/settings');
        }

        User::updatePassword($userId, $newPassword);
        session_regenerate_id(true);
        csrf_rotate();
        RateLimiter::clear('change_password');
        flash('success', 'Your password has been changed successfully.');
        redirect('/user/settings');
    }
}
