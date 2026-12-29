<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\Category;
use App\Models\Database;
use App\Models\Plan;
use App\Models\Website;
use App\Services\LogoUploader;
use App\Services\RateLimiter;

/**
 * Website submission and owner listing management (Phase 2).
 *
 * Submitted URLs are validated but never fetched server-side in this
 * phase, so there is no SSRF surface. Private/local addresses are
 * rejected because they cannot be public directory listings.
 */
final class WebsiteController
{
    private const MAX_SUBMISSIONS_PER_HOUR = 10;

    public function showSubmit(): void
    {
        AuthMiddleware::requireLogin();
        $user = current_user();
        render('pages/submit-website', [
            'title' => 'Submit Your Website — RankGrow',
            'meta_description' => 'Submit your website to the RankGrow directory and get discovered by the right audience.',
            'categories' => Category::allActive(),
            'website' => null,
            'formAction' => '/submit-website',
            'submitLabel' => 'Submit for Review',
            'plan' => Plan::forUser((int) $user['id']),
            'usedListings' => Website::countActiveByUser((int) $user['id']),
            'maxListings' => Plan::maxWebsitesForUser((int) $user['id']),
            'isAdmin' => is_admin(),
            'breadcrumbs' => [['Home', '/'], ['Submit Website', null]],
        ]);
    }

    public function store(): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/submit-website');
        }
        $user = current_user();
        $userId = (int) $user['id'];

        // Spam prevention: honeypot field that real users never see/fill.
        if (trim((string) ($_POST['company_website'] ?? '')) !== '') {
            flash('danger', 'Your submission could not be processed. Please try again.');
            redirect('/submit-website');
        }
        // Spam prevention: rate limits (session + database).
        if (RateLimiter::tooMany('submit_website', self::MAX_SUBMISSIONS_PER_HOUR, 3600)
            || Website::submittedLastHour($userId) >= self::MAX_SUBMISSIONS_PER_HOUR) {
            flash('danger', 'You have submitted several websites recently. Please try again after one hour.');
            redirect('/submit-website');
        }

        [$data, $errors] = $this->validateInput(null);
        if ($errors) {
            $this->failWithErrors($errors, '/submit-website');
        }

        // Plan listing limit (Free = 1, Pro = 5, Business = 15).
        // Platform admins are exempt so they can manage the directory.
        if (!is_admin()) {
            $max = Plan::maxWebsitesForUser($userId);
            if (Website::countActiveByUser($userId) >= $max) {
                $plan = Plan::forUser($userId);
                flash('warning', 'You have reached the listing limit of your '
                    . ($plan['name'] ?? 'Free') . ' plan (' . $max . ' website'
                    . ($max === 1 ? '' : 's') . '). Upgrade your plan to add more websites.');
                redirect('/user/websites');
            }
        }

        $logoPath = null;
        $logoFile = $_FILES['logo'] ?? null;
        if (is_array($logoFile) && LogoUploader::hasUpload($logoFile)) {
            $upload = LogoUploader::store($logoFile);
            if ($upload['error'] !== null) {
                $this->failWithErrors([$upload['error']], '/submit-website');
            }
            $logoPath = $upload['path'];
        }

        $data['user_id'] = $userId;
        $data['slug'] = Website::uniqueSlug($data['name']);
        $data['logo_path'] = $logoPath;

        if (!Database::isAvailable() || Website::create($data) === null) {
            LogoUploader::delete($logoPath);
            flash('danger', 'We could not save your submission right now. Please try again later.');
            redirect('/submit-website');
        }

        RateLimiter::hit('submit_website');
        clear_old();
        flash('success', 'Thank you. Your website has been submitted and is now Pending Approval. '
            . 'You can track its status under My Websites.');
        redirect('/user/websites');
    }

    public function myWebsites(): void
    {
        AuthMiddleware::requireLogin();
        $user = current_user();
        $userId = (int) $user['id'];
        render('pages/user/websites', [
            'title' => 'My Websites — RankGrow',
            'meta_description' => 'Track the review status of your RankGrow website submissions.',
            'websites' => Website::forUser($userId),
            'plan' => Plan::forUser($userId),
            'usedListings' => Website::countActiveByUser($userId),
            'maxListings' => Plan::maxWebsitesForUser($userId),
            'isAdmin' => is_admin(),
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Home', '/'], ['My Dashboard', '/user/dashboard'], ['My Websites', null]],
        ]);
    }

    public function edit(string $id): void
    {
        AuthMiddleware::requireLogin();
        $website = $this->ownedWebsiteOr404($id);
        if ($website['status'] === 'suspended') {
            flash('danger', 'This listing is suspended and cannot be edited. Please contact support.');
            redirect('/user/websites');
        }
        render('pages/user/edit-website', [
            'title' => 'Edit Website — RankGrow',
            'meta_description' => 'Update your RankGrow website submission.',
            'categories' => Category::allActive(),
            'website' => $website,
            'formAction' => '/user/websites/' . (int) $website['id'] . '/update',
            'submitLabel' => 'Save and Resubmit for Review',
            'breadcrumbs' => [['Home', '/'], ['My Websites', '/user/websites'], ['Edit Website', null]],
        ]);
    }

    public function update(string $id): void
    {
        AuthMiddleware::requireLogin();
        $website = $this->ownedWebsiteOr404($id);
        $editUrl = '/user/websites/' . (int) $website['id'] . '/edit';
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect($editUrl);
        }
        if ($website['status'] === 'suspended') {
            flash('danger', 'This listing is suspended and cannot be edited. Please contact support.');
            redirect('/user/websites');
        }
        if (trim((string) ($_POST['company_website'] ?? '')) !== '') {
            flash('danger', 'Your submission could not be processed. Please try again.');
            redirect($editUrl);
        }

        [$data, $errors] = $this->validateInput((int) $website['id']);
        if ($errors) {
            $this->failWithErrors($errors, $editUrl);
        }

        $logoPath = $website['logo_path'];
        $newLogoPath = null;
        $logoFile = $_FILES['logo'] ?? null;
        if (is_array($logoFile) && LogoUploader::hasUpload($logoFile)) {
            $upload = LogoUploader::store($logoFile);
            if ($upload['error'] !== null) {
                $this->failWithErrors([$upload['error']], $editUrl);
            }
            $newLogoPath = $upload['path'];
            $logoPath = $newLogoPath;
        } elseif (!empty($_POST['remove_logo'])) {
            $logoPath = null;
        }
        $data['logo_path'] = $logoPath;

        $userId = (int) current_user()['id'];
        if (!Database::isAvailable() || !Website::updateOwn((int) $website['id'], $userId, $data)) {
            LogoUploader::delete($newLogoPath);
            flash('danger', 'We could not save your changes right now. Please try again later.');
            redirect($editUrl);
        }

        // Clean up the replaced/removed logo only after a successful save.
        if ($logoPath !== $website['logo_path']) {
            LogoUploader::delete($website['logo_path']);
        }
        // An edited listing returns to review, so any active listing period ends.
        Website::deactivateListings((int) $website['id']);

        clear_old();
        flash('success', 'Your changes have been saved. The listing is now Pending Approval again.');
        redirect('/user/websites');
    }

    public function destroy(string $id): void
    {
        AuthMiddleware::requireLogin();
        $website = $this->ownedWebsiteOr404($id);
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/user/websites');
        }
        $userId = (int) current_user()['id'];
        if (Website::deleteOwn((int) $website['id'], $userId)) {
            LogoUploader::delete($website['logo_path']);
            flash('success', 'Your website submission has been deleted.');
        } else {
            flash('danger', 'We could not delete this submission right now. Please try again later.');
        }
        redirect('/user/websites');
    }

    /* ---------------- Internals ---------------- */

    private function ownedWebsiteOr404(string $id): array
    {
        $userId = (int) current_user()['id'];
        $website = ctype_digit($id) ? Website::findOwnById((int) $id, $userId) : null;
        if (!$website) {
            // Same response for missing and other users' listings.
            abort(404, 'This website submission could not be found.');
        }
        return $website;
    }

    private function failWithErrors(array $errors, string $redirectTo): never
    {
        foreach ($errors as $error) {
            flash('danger', $error);
        }
        redirect($redirectTo);
    }

    /**
     * Validate submission input (shared by create and update).
     *
     * @return array{0: array, 1: string[]} Normalised data + error messages.
     */
    private function validateInput(?int $excludeId): array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $rawUrl = trim((string) ($_POST['url'] ?? ''));
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $short = trim((string) ($_POST['short_description'] ?? ''));
        $long = trim((string) ($_POST['long_description'] ?? ''));
        $keywordsRaw = trim((string) ($_POST['keywords'] ?? ''));
        $contactEmail = trim((string) ($_POST['contact_email'] ?? ''));

        set_old([
            'name' => $name,
            'url' => $rawUrl,
            'category_id' => (string) $categoryId,
            'short_description' => $short,
            'long_description' => $long,
            'keywords' => $keywordsRaw,
            'contact_email' => $contactEmail,
        ]);

        $errors = [];

        if (mb_strlen($name) < 3 || mb_strlen($name) > 190) {
            $errors[] = 'Please enter the website name (3–190 characters).';
        }

        [$url, $domain, $urlError] = self::normaliseUrl($rawUrl);
        if ($urlError !== null) {
            $errors[] = $urlError;
        } elseif (Website::domainTaken($domain, $excludeId)) {
            $errors[] = 'This website domain is already listed or awaiting review on RankGrow. '
                . 'If this is your website, please contact support.';
        }

        if ($categoryId <= 0 || Category::findById($categoryId) === null) {
            $errors[] = 'Please choose a category.';
        }
        if (mb_strlen($short) < 20 || mb_strlen($short) > 300) {
            $errors[] = 'Please enter a short description of 20–300 characters.';
        }
        if (mb_strlen($long) > 5000) {
            $errors[] = 'The detailed description must be at most 5000 characters.';
        }
        if (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($contactEmail) > 190) {
            $errors[] = 'Please enter a valid contact email address.';
        }

        $keywords = null;
        if ($keywordsRaw !== '') {
            $parts = array_values(array_filter(array_map(
                static fn (string $part): string => trim($part),
                explode(',', $keywordsRaw)
            )));
            if (count($parts) > 10) {
                $errors[] = 'Please enter at most 10 keywords, separated by commas.';
            } elseif (mb_strlen(implode(', ', $parts)) > 500) {
                $errors[] = 'The keywords field is too long (maximum 500 characters).';
            } else {
                $keywords = implode(', ', $parts);
            }
        }

        // Basic spam guard: descriptions stuffed with links are rejected.
        if (preg_match_all('#https?://#i', $short . ' ' . $long) > 2) {
            $errors[] = 'Please remove extra links from the description and try again.';
        }

        $data = [
            'category_id' => $categoryId ?: null,
            'name' => $name,
            'url' => $url ?? $rawUrl,
            'domain' => $domain ?? '',
            'short_description' => $short,
            'long_description' => $long !== '' ? $long : null,
            'keywords' => $keywords,
            'contact_email' => strtolower($contactEmail),
        ];
        return [$data, $errors];
    }

    /**
     * Normalise and validate a submitted website URL.
     * No server-side fetching happens here (no SSRF surface).
     *
     * @return array{0: ?string, 1: ?string, 2: ?string}
     *         [normalised URL, normalised domain, error message]
     */
    public static function normaliseUrl(string $rawUrl): array
    {
        $invalid = 'Please enter a valid website URL, for example https://example.com.';
        if ($rawUrl === '' || mb_strlen($rawUrl) > 500 || preg_match('/\s/', $rawUrl)) {
            return [null, null, $invalid];
        }
        $candidate = preg_match('#^[a-z][a-z0-9+.-]*://#i', $rawUrl)
            ? $rawUrl
            : 'https://' . $rawUrl;

        $parts = parse_url($candidate);
        if ($parts === false || empty($parts['host'])) {
            return [null, null, $invalid];
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return [null, null, 'Only http:// and https:// website URLs are accepted.'];
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return [null, null, $invalid];
        }

        $host = strtolower(rtrim((string) $parts['host'], '.'));
        // Reject local / private / reserved destinations: they cannot be
        // public listings and must never become server-side fetch targets.
        if ($host === 'localhost'
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
            || str_ends_with($host, '.localhost')) {
            return [null, null, 'Local or private website addresses cannot be listed.'];
        }
        $ipHost = trim($host, '[]');
        if (filter_var($ipHost, FILTER_VALIDATE_IP)) {
            $isPublic = filter_var(
                $ipHost,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
            if (!$isPublic) {
                return [null, null, 'Local or private website addresses cannot be listed.'];
            }
        } elseif (!str_contains($host, '.')
            || !preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $host)) {
            return [null, null, $invalid];
        }

        $port = $parts['port'] ?? null;
        if ($port !== null && $port !== 80 && $port !== 443) {
            return [null, null, 'Website URLs with custom ports cannot be listed.'];
        }

        $path = $parts['path'] ?? '';
        if ($path === '/') {
            $path = '';
        }
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
        $url = $scheme . '://' . $host . $path . $query;

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return [null, null, $invalid];
        }

        // Duplicate detection domain: host without a leading www.
        $domain = str_starts_with($host, 'www.') ? substr($host, 4) : $host;
        return [$url, $domain, null];
    }
}
