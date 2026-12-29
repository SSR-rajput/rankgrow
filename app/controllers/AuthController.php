<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\Database;
use App\Models\User;
use App\Services\MailService;
use App\Services\RateLimiter;

final class AuthController
{
    public function showLogin(): void
    {
        AuthMiddleware::requireGuest();
        render('pages/login', [
            'title' => 'Log In — RankGrow',
            'meta_description' => 'Log in to your RankGrow account to manage your website listings and SEO reports.',
        ]);
    }

    public function login(): void
    {
        AuthMiddleware::requireGuest();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/login');
        }
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        set_old(['email' => $email]);

        if (RateLimiter::tooMany('login', 10, 900)) {
            flash('danger', 'Too many login attempts. Please wait 15 minutes and try again.');
            redirect('/login');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            flash('danger', 'Please enter a valid email address and your password.');
            redirect('/login');
        }
        if (!Database::isAvailable()) {
            flash('danger', 'The database is not connected yet. Please complete the installation first (see README).');
            redirect('/login');
        }

        $user = User::findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            RateLimiter::hit('login');
            flash('danger', 'Invalid email or password.');
            redirect('/login');
        }
        if (($user['status'] ?? 'active') !== 'active') {
            flash('danger', 'Your account is not active. Please contact support.');
            redirect('/login');
        }

        RateLimiter::clear('login');
        session_regenerate_id(true);
        csrf_rotate();
        $_SESSION['user'] = User::sessionData($user);
        User::touchLastLogin((int) $user['id']);
        clear_old();
        flash('success', 'Welcome back, ' . $user['name'] . '.');
        redirect($user['role'] === 'admin' ? '/admin' : '/user/dashboard');
    }

    public function showRegister(): void
    {
        AuthMiddleware::requireGuest();
        render('pages/register', [
            'title' => 'Create Your Account — RankGrow',
            'meta_description' => 'Create a free RankGrow account to submit your website and start growing organically.',
        ]);
    }

    public function register(): void
    {
        AuthMiddleware::requireGuest();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/register');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');
        $agree = isset($_POST['agree_terms']);
        set_old(['name' => $name, 'email' => $email]);

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Please enter your full name (2–100 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($policyError = password_policy_error($password)) {
            $errors[] = $policyError;
        }
        if ($password !== $confirm) {
            $errors[] = 'The password confirmation does not match.';
        }
        if (!$agree) {
            $errors[] = 'Please accept the Terms and Conditions to continue.';
        }
        if ($errors) {
            foreach ($errors as $error) {
                flash('danger', $error);
            }
            redirect('/register');
        }
        if (!Database::isAvailable()) {
            flash('danger', 'The database is not connected yet. Please complete the installation first (see README).');
            redirect('/register');
        }
        if (User::findByEmail($email)) {
            flash('danger', 'An account with this email address already exists. Please log in instead.');
            redirect('/register');
        }

        try {
            $id = User::create($name, $email, $password, 'user');
        } catch (\PDOException) {
            $id = null;
        }
        if (!$id) {
            flash('danger', 'We could not create your account. Please try again.');
            redirect('/register');
        }

        session_regenerate_id(true);
        csrf_rotate();
        $_SESSION['user'] = [
            'id' => $id, 'name' => $name,
            'email' => strtolower($email), 'role' => 'user',
        ];
        clear_old();
        flash('success', 'Your account has been created. Welcome to RankGrow, ' . $name . '.');
        redirect('/user/dashboard');
    }

    public function logout(): void
    {
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'],
                $params['domain'] ?? '', $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
        flash('success', 'You have been logged out successfully.');
        redirect('/');
    }

    public function showForgotPassword(): void
    {
        AuthMiddleware::requireGuest();
        render('pages/forgot-password', [
            'title' => 'Forgot Password — RankGrow',
            'meta_description' => 'Reset your RankGrow account password securely.',
        ]);
    }

    public function forgotPassword(): void
    {
        AuthMiddleware::requireGuest();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/forgot-password');
        }
        $email = trim((string) ($_POST['email'] ?? ''));
        set_old(['email' => $email]);

        if (RateLimiter::tooMany('forgot', 5, 3600)) {
            flash('danger', 'Too many password reset requests. Please try again after one hour.');
            redirect('/forgot-password');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Please enter a valid email address.');
            redirect('/forgot-password');
        }
        RateLimiter::hit('forgot');

        $user = Database::isAvailable() ? User::findByEmail($email) : null;
        if ($user) {
            $token = bin2hex(random_bytes(32));
            User::setResetToken(
                (int) $user['id'],
                hash('sha256', $token),
                date('Y-m-d H:i:s', time() + 3600)
            );
            $link = app_url('/reset-password?token=' . $token);
            MailService::send(
                $user['email'],
                'Reset your RankGrow password',
                "Hello {$user['name']},\n\n"
                . "We received a request to reset your RankGrow password.\n"
                . "Open the link below within 1 hour to choose a new password:\n\n"
                . $link . "\n\n"
                . "If you did not request this, you can safely ignore this email.\n\n"
                . "— The RankGrow Team"
            );
        }
        // Always the same message, so accounts cannot be enumerated.
        flash('success', 'If an account exists for that email address, a password reset link has been sent.');
        redirect('/login');
    }

    public function showResetPassword(): void
    {
        AuthMiddleware::requireGuest();
        $token = (string) ($_GET['token'] ?? '');
        $valid = $token !== '' && Database::isAvailable()
            && User::findByResetTokenHash(hash('sha256', $token)) !== null;
        render('pages/reset-password', [
            'title' => 'Reset Password — RankGrow',
            'meta_description' => 'Choose a new password for your RankGrow account.',
            'token' => $token,
            'tokenValid' => $valid,
        ]);
    }

    public function resetPassword(): void
    {
        AuthMiddleware::requireGuest();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/forgot-password');
        }
        $token = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $user = $token !== '' && Database::isAvailable()
            ? User::findByResetTokenHash(hash('sha256', $token))
            : null;
        if (!$user) {
            flash('danger', 'This password reset link is invalid or has expired. Please request a new one.');
            redirect('/forgot-password');
        }
        if ($policyError = password_policy_error($password)) {
            flash('danger', $policyError);
            redirect('/reset-password?token=' . urlencode($token));
        }
        if ($password !== $confirm) {
            flash('danger', 'The password confirmation does not match.');
            redirect('/reset-password?token=' . urlencode($token));
        }
        User::updatePassword((int) $user['id'], $password);
        flash('success', 'Your password has been reset. Please log in with your new password.');
        redirect('/login');
    }
}
