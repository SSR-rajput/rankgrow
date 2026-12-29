<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\Database;
use App\Models\Plan;
use App\Models\SeoAudit;
use App\Models\Website;
use App\Services\PageSpeedService;
use App\Services\RateLimiter;
use App\Services\SafeHttpFetcher;
use App\Services\SeoAuditor;

/**
 * SEO audits (Phase 3): run audits on the user's own websites, view
 * history and detailed reports. Audits only run on websites the user
 * owns (pending, approved or changes-requested), which keeps the
 * server-side fetching surface limited and accountable. All fetching
 * goes through SafeHttpFetcher (SSRF protection).
 */
final class SeoAuditController
{
    /** Website statuses that may be audited by their owner. */
    private const AUDITABLE_STATUSES = ['pending', 'approved', 'changes_requested'];

    public function index(): void
    {
        AuthMiddleware::requireLogin();
        $user = current_user();
        $userId = (int) $user['id'];

        $websiteFilter = isset($_GET['website_id']) ? (int) $_GET['website_id'] : null;
        if ($websiteFilter !== null && Website::findOwnById($websiteFilter, $userId) === null) {
            $websiteFilter = null;
        }

        $allowance = Plan::auditAllowanceForUser($userId);
        render('pages/user/audits', [
            'title' => 'SEO Audit Reports — RankGrow',
            'meta_description' => 'Run SEO audits on your websites and review improvement suggestions.',
            'user' => $user,
            'websites' => array_values(array_filter(
                Website::forUser($userId),
                static fn (array $w): bool => in_array($w['status'], self::AUDITABLE_STATUSES, true)
            )),
            'audits' => SeoAudit::forUser($userId, $websiteFilter),
            'websiteFilter' => $websiteFilter,
            'plan' => Plan::forUser($userId),
            'allowance' => $allowance,
            'auditsToday' => SeoAudit::countLastDayByUser($userId),
            'pagespeedConfigured' => PageSpeedService::isConfigured(),
            'pagespeedNotice' => PageSpeedService::configurationNotice(),
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Home', '/'], ['Dashboard', '/user/dashboard'], ['SEO Audits', null]],
        ]);
    }

    /** POST /user/audits — website_id from the run-audit form. */
    public function runFromForm(): void
    {
        $this->runForWebsite((string) ($_POST['website_id'] ?? ''));
    }

    /** POST /user/websites/{id}/audit — shortcut from My Websites. */
    public function run(string $id): void
    {
        $this->runForWebsite($id);
    }

    public function report(string $id): void
    {
        AuthMiddleware::requireLogin();
        $user = current_user();
        $audit = SeoAudit::findOwnById((int) $id, (int) $user['id']);
        if ($audit === null) {
            abort(404, 'The audit report you are looking for could not be found.');
        }

        $history = [];
        if (!empty($audit['website_id'])) {
            $history = array_values(array_filter(
                SeoAudit::forUser((int) $user['id'], (int) $audit['website_id'], 10),
                static fn (array $a): bool => (int) $a['id'] !== (int) $audit['id']
            ));
        }

        render('pages/user/audit-report', [
            'title' => 'SEO Audit Report — RankGrow',
            'meta_description' => 'Detailed SEO audit report with passed checks, issues and improvement suggestions.',
            'user' => $user,
            'audit' => $audit,
            'history' => $history,
            'pagespeedConfigured' => PageSpeedService::isConfigured(),
            'pagespeedNotice' => PageSpeedService::configurationNotice(),
            'breadcrumbs' => [
                ['Home', '/'], ['Dashboard', '/user/dashboard'],
                ['SEO Audits', '/user/audits'], ['Report', null],
            ],
        ]);
    }

    private function runForWebsite(string $id): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/audits');
        }
        $user = current_user();
        $userId = (int) $user['id'];

        $website = Website::findOwnById((int) $id, $userId);
        if ($website === null) {
            abort(404, 'The website you are looking for could not be found.');
        }
        if (!in_array($website['status'], self::AUDITABLE_STATUSES, true)) {
            flash('warning', 'This website cannot be audited while its status is '
                . website_status_label($website['status']) . '.');
            redirect('/user/websites');
        }

        // Rate limit: plan allowance per day (database) + session guard.
        $allowance = Plan::auditAllowanceForUser($userId);
        $perDay = is_admin() ? max($allowance['per_day'], 100) : $allowance['per_day'];
        if (RateLimiter::tooMany('seo_audit', $perDay, 86400)
            || SeoAudit::countLastDayByUser($userId) >= $perDay) {
            flash('danger', 'You have reached your plan limit of ' . $perDay
                . ' SEO audits per day. Please try again tomorrow or upgrade your plan.');
            redirect('/user/audits');
        }

        [$url, $urlError] = SafeHttpFetcher::validateUrl((string) $website['url']);
        if ($urlError !== null || $url === null) {
            flash('danger', $urlError ?? 'This website address cannot be audited.');
            redirect('/user/audits');
        }

        $auditId = SeoAudit::create($userId, (int) $website['id'], $url);
        if ($auditId === null) {
            flash('danger', 'The audit could not be started. Please try again.');
            redirect('/user/audits');
        }
        RateLimiter::hit('seo_audit');

        $result = SeoAuditor::run($url, $allowance['link_sample']);
        if (!$result['ok']) {
            SeoAudit::fail($auditId, (string) $result['error']);
            flash('danger', (string) $result['error']);
            redirect('/user/audits/' . $auditId);
        }

        // PageSpeed is included when configured; otherwise the report
        // shows a clear configuration notice. Data is never fabricated.
        $pagespeedData = ['audit_meta' => $result['meta']];
        if (PageSpeedService::isConfigured()) {
            $pagespeed = PageSpeedService::fetch($result['final_url']);
            if ($pagespeed['ok']) {
                $pagespeedData['pagespeed'] = $pagespeed['data'];
            } else {
                $pagespeedData['pagespeed_error'] = $pagespeed['error'];
            }
        } else {
            $pagespeedData['pagespeed_error'] = PageSpeedService::configurationNotice();
        }

        SeoAudit::complete(
            $auditId,
            (int) $result['score'],
            $result['passed'],
            $result['failed'],
            $result['suggestions'],
            $pagespeedData
        );
        flash('success', 'SEO audit complete. Your internal diagnostic score is '
            . (int) $result['score'] . '/100.');
        redirect('/user/audits/' . $auditId);
    }
}
