<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\AdminLog;
use App\Models\Database;
use App\Models\OAuthConnection;
use App\Models\Website;
use App\Services\GoogleOAuthService;
use App\Services\RateLimiter;
use App\Services\TokenCipher;

/**
 * Google Search Console connection (Phase 4).
 *
 * OAuth flow: POST start (CSRF) -> Google consent -> GET callback with
 * state verification -> tokens stored server-side (encrypted when
 * APP_KEY is set) -> user maps a verified property to a website.
 * Without Google credentials the page shows a configuration notice.
 */
final class SearchConsoleController
{
    public function index(): void
    {
        AuthMiddleware::requireLogin();
        $user = current_user();
        $userId = (int) $user['id'];
        $configured = GoogleOAuthService::isConfigured();
        $connected = OAuthConnection::isConnected($userId);
        $properties = null;
        $propertiesError = null;

        if ($configured && $connected) {
            $connection = OAuthConnection::firstWithTokens($userId);
            $accessToken = $connection['access_token'] ?? null;
            if (is_string($accessToken) && $accessToken !== '') {
                $properties = GoogleOAuthService::listProperties($accessToken);
                if ($properties === null) {
                    $propertiesError = 'Your verified properties could not be loaded from Google. '
                        . 'Please reconnect your Google account.';
                }
            } else {
                $propertiesError = 'Your Google connection needs to be renewed. '
                    . 'Please reconnect your Google account.';
            }
        }

        render('pages/user/search-console', [
            'title' => 'Google Search Console — RankGrow',
            'meta_description' => 'Connect Google Search Console to track keyword performance on RankGrow.',
            'user' => $user,
            'googleConfigured' => $configured,
            'googleProblems' => GoogleOAuthService::diagnostics(),
            'connected' => $connected,
            'connections' => OAuthConnection::forUser($userId),
            'properties' => $properties,
            'propertiesError' => $propertiesError,
            'websites' => Website::forUser($userId),
            'appKeyConfigured' => TokenCipher::isConfigured(),
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [
                ['Home', '/'], ['Dashboard', '/user/dashboard'],
                ['Keyword Tracking', '/user/keywords'], ['Search Console', null],
            ],
        ]);
    }

    /** Start OAuth: store a one-time state, redirect to Google. */
    public function start(): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/search-console');
        }
        if (!GoogleOAuthService::isConfigured()) {
            flash('warning',
                'Google Search Console is not configured on this server yet. '
                . 'The site administrator needs to add the Google OAuth credentials first.');
            redirect('/user/search-console');
        }
        if (RateLimiter::tooMany('oauth_start', 10, 3600)) {
            flash('warning', 'Too many connection attempts. Please try again after one hour.');
            redirect('/user/search-console');
        }
        RateLimiter::hit('oauth_start');
        $state = bin2hex(random_bytes(32));
        $_SESSION['_oauth_state'] = $state;
        $_SESSION['_oauth_user_id'] = (int) current_user()['id'];
        redirect(GoogleOAuthService::authorizationUrl($state));
    }

    /** OAuth callback from Google. */
    public function callback(): void
    {
        AuthMiddleware::requireLogin();
        $userId = (int) current_user()['id'];
        $expectedState = $_SESSION['_oauth_state'] ?? '';
        $expectedUser = $_SESSION['_oauth_user_id'] ?? null;
        unset($_SESSION['_oauth_state'], $_SESSION['_oauth_user_id']);

        $state = (string) ($_GET['state'] ?? '');
        if ($expectedState === '' || $expectedUser !== $userId
            || !hash_equals((string) $expectedState, $state)) {
            flash('danger', 'The Google connection could not be verified. Please try connecting again.');
            redirect('/user/search-console');
        }
        if (!empty($_GET['error'])) {
            $googleError = preg_replace('/[^a-z_]/', '', (string) $_GET['error']);
            flash('warning', $googleError === 'access_denied'
                ? 'Google connection was cancelled on the Google screen. No changes were made.'
                : 'Google returned an error: ' . $googleError
                    . '. If the app is in Testing mode in Google Cloud Console, '
                    . 'add your Google account as a test user, then try again.');
            redirect('/user/search-console');
        }
        $code = (string) ($_GET['code'] ?? '');
        $exchange = $code !== ''
            ? GoogleOAuthService::exchangeCodeDetailed($code)
            : ['tokens' => null, 'error' => 'Google did not send a sign-in code.'];
        $tokens = $exchange['tokens'];
        if ($tokens === null) {
            flash('danger', $exchange['error']
                ?? 'Google did not return a valid connection. Please try again.');
            redirect('/user/search-console');
        }

        OAuthConnection::saveTokens(
            $userId,
            $tokens['access_token'],
            $tokens['refresh_token'],
            $tokens['expires_at'],
            $tokens['scope']
        );
        AdminLog::recordSystem('search_console.connected', 'user', $userId, []);
        flash('success',
            'Google Search Console connected. Now choose a verified property '
            . 'and map it to your website.');
        redirect('/user/search-console');
    }

    /** Map a verified property to one of the user's websites. */
    public function mapProperty(): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/search-console');
        }
        $userId = (int) current_user()['id'];
        $propertyUrl = trim((string) ($_POST['property_url'] ?? ''));
        $websiteId = isset($_POST['website_id']) && is_numeric($_POST['website_id'])
            ? (int) $_POST['website_id']
            : 0;

        if ($propertyUrl === '' || mb_strlen($propertyUrl) > 500) {
            flash('danger', 'Please choose a verified Search Console property.');
            redirect('/user/search-console');
        }
        $website = $websiteId > 0 ? Website::findOwnById($websiteId, $userId) : null;
        if ($website === null) {
            flash('danger', 'Please choose one of your websites.');
            redirect('/user/search-console');
        }
        if (!OAuthConnection::mapProperty($userId, $propertyUrl, $websiteId)) {
            flash('danger', 'Connect Google Search Console first, then map a property.');
            redirect('/user/search-console');
        }
        flash('success',
            'Property mapped to ' . $website['name']
            . '. Add keywords and sync to collect performance data.');
        redirect('/user/keywords');
    }

    public function unmap(string $id): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/search-console');
        }
        if (OAuthConnection::unmapOwn((int) $id, (int) current_user()['id'])) {
            flash('success', 'Property mapping removed. Your keyword history is kept.');
        } else {
            flash('warning', 'That property mapping could not be found.');
        }
        redirect('/user/search-console');
    }

    public function disconnect(): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/search-console');
        }
        $userId = (int) current_user()['id'];
        $connection = OAuthConnection::firstWithTokens($userId);
        $token = $connection['refresh_token'] ?? $connection['access_token'] ?? null;
        if (is_string($token) && $token !== '') {
            GoogleOAuthService::revoke($token);
        }
        OAuthConnection::disconnect($userId);
        AdminLog::recordSystem('search_console.disconnected', 'user', $userId, []);
        flash('success',
            'Google Search Console disconnected. Your keywords and history remain, '
            . 'but no new data will be collected.');
        redirect('/user/search-console');
    }
}
