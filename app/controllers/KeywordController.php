<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\Database;
use App\Models\Keyword;
use App\Models\OAuthConnection;
use App\Models\Plan;
use App\Models\Website;
use App\Services\GoogleOAuthService;
use App\Services\RateLimiter;
use App\Services\SearchConsoleSync;

/**
 * Keyword tracking (Phase 4).
 *
 * Keywords are managed here; performance data comes only from Google
 * Search Console for verified properties connected via OAuth. Until a
 * property is connected, history is honestly empty.
 */
final class KeywordController
{
    public function index(): void
    {
        AuthMiddleware::requireLogin();
        $user = current_user();
        $userId = (int) $user['id'];
        $websiteFilter = isset($_GET['website']) && is_numeric($_GET['website'])
            ? (int) $_GET['website']
            : null;
        if ($websiteFilter !== null
            && Website::findOwnById($websiteFilter, $userId) === null) {
            $websiteFilter = null;
        }

        render('pages/user/keywords', [
            'title' => 'Keyword Tracking — RankGrow',
            'meta_description' => 'Track Search Console keyword performance for your verified websites.',
            'user' => $user,
            'keywords' => Keyword::forUser($userId, $websiteFilter),
            'websites' => Website::forUser($userId),
            'websiteFilter' => $websiteFilter,
            'plan' => Plan::forUser($userId),
            'keywordCount' => Keyword::countByUser($userId),
            'keywordLimit' => $this->keywordLimit($user),
            'googleConfigured' => GoogleOAuthService::isConfigured(),
            'searchConsoleConnected' => OAuthConnection::isConnected($userId),
            'mappedProperties' => array_filter(
                OAuthConnection::forUser($userId),
                static fn (array $row): bool => !empty($row['property_url']) && !empty($row['website_id'])
            ),
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Home', '/'], ['Dashboard', '/user/dashboard'], ['Keyword Tracking', null]],
        ]);
    }

    public function store(): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/keywords');
        }
        $user = current_user();
        $userId = (int) $user['id'];
        $websiteId = isset($_POST['website_id']) && is_numeric($_POST['website_id'])
            ? (int) $_POST['website_id']
            : 0;
        $keyword = trim((string) ($_POST['keyword'] ?? ''));
        $keyword = preg_replace('/\s+/', ' ', $keyword) ?? '';
        $device = (string) ($_POST['device'] ?? 'all');
        $country = strtoupper(trim((string) ($_POST['country'] ?? '')));

        $website = $websiteId > 0 ? Website::findOwnById($websiteId, $userId) : null;
        if ($website === null) {
            flash('danger', 'Please choose one of your websites.');
            redirect('/user/keywords');
        }
        if (mb_strlen($keyword) < 2 || mb_strlen($keyword) > 255) {
            flash('danger', 'Please enter a keyword between 2 and 255 characters.');
            redirect('/user/keywords');
        }
        if (!in_array($device, Keyword::DEVICES, true)) {
            $device = 'all';
        }
        if ($country !== '' && !preg_match('/^[A-Z]{2}$/', $country)) {
            flash('danger', 'Country must be a 2-letter code such as IN or US, or left blank.');
            redirect('/user/keywords');
        }
        if (Keyword::existsForWebsite($websiteId, $keyword, $device)) {
            flash('warning', 'This keyword is already tracked for that website and device.');
            redirect('/user/keywords');
        }
        $limit = $this->keywordLimit($user);
        if ($limit !== null && Keyword::countByUser($userId) >= $limit) {
            $plan = Plan::forUser($userId);
            flash('danger',
                'Your ' . ($plan['name'] ?? 'Free') . ' plan allows ' . $limit
                . ' tracked keyword(s). Upgrade your plan to track more keywords.');
            redirect('/user/keywords');
        }

        $id = Keyword::create($userId, $websiteId, $keyword, $country !== '' ? $country : null, $device);
        if ($id === null) {
            flash('danger', 'The keyword could not be saved. Please try again.');
            redirect('/user/keywords');
        }
        flash('success', 'Keyword added. Connect Search Console and sync to collect its performance data.');
        redirect('/user/keywords');
    }

    public function destroy(string $id): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/keywords');
        }
        $userId = (int) current_user()['id'];
        $keyword = Keyword::findOwnById((int) $id, $userId);
        if ($keyword === null) {
            abort(404, 'This keyword could not be found.');
        }
        Keyword::deleteOwn((int) $id, $userId);
        flash('success', 'Keyword removed from tracking.');
        redirect('/user/keywords');
    }

    /** History for one keyword: table + inline SVG chart. */
    public function history(string $id): void
    {
        AuthMiddleware::requireLogin();
        $userId = (int) current_user()['id'];
        $keyword = Keyword::findOwnById((int) $id, $userId);
        if ($keyword === null) {
            abort(404, 'This keyword could not be found.');
        }
        $historyDesc = Keyword::history((int) $id);
        render('pages/user/keyword-history', [
            'title' => 'Keyword History — RankGrow',
            'meta_description' => 'Search Console history for your tracked keyword.',
            'user' => current_user(),
            'keyword' => $keyword,
            'history' => $historyDesc,
            'chartRows' => array_reverse($historyDesc),
            'googleConfigured' => GoogleOAuthService::isConfigured(),
            'searchConsoleConnected' => OAuthConnection::isConnected($userId),
            'breadcrumbs' => [
                ['Home', '/'], ['Dashboard', '/user/dashboard'],
                ['Keyword Tracking', '/user/keywords'], ['History', null],
            ],
        ]);
    }

    /** Manual Search Console sync (rate limited). */
    public function sync(): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/keywords');
        }
        if (RateLimiter::tooMany('search_console_sync', 6, 3600)) {
            flash('warning', 'You have synced several times recently. Please try again after one hour.');
            redirect('/user/keywords');
        }
        RateLimiter::hit('search_console_sync');
        $result = SearchConsoleSync::syncUser((int) current_user()['id']);
        flash($result['ok'] ? 'success' : 'warning', $result['message']);
        redirect('/user/keywords');
    }

    /** Plan keyword limit; admins are exempt. Null means unlimited. */
    private function keywordLimit(array $user): ?int
    {
        if (($user['role'] ?? '') === 'admin') {
            return null;
        }
        return Plan::maxKeywordsForUser((int) $user['id']);
    }
}
