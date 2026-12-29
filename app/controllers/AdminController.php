<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\AdminLog;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Database;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Website;
use App\Services\ApiConfig;
use App\Services\BillingService;
use App\Services\GoogleOAuthService;
use App\Services\LogoUploader;
use App\Services\PageSpeedService;

final class AdminController
{
    public function index(): void
    {
        AuthMiddleware::requireAdmin();
        render('pages/admin/dashboard', [
            'title' => 'Admin Dashboard — RankGrow',
            'meta_description' => 'RankGrow administration overview.',
            'counts' => $this->dashboardStats(),
            'pendingWebsites' => Website::adminList('pending', null, 5),
            'pendingPayments' => Payment::countPendingVerification(),
            'dbAvailable' => Database::isAvailable(),
        ]);
    }

    /** Submission review queue with status tabs and search. */
    public function websites(): void
    {
        AuthMiddleware::requireAdmin();
        $status = trim((string) ($_GET['status'] ?? 'pending'));
        if ($status !== 'all' && !in_array($status, Website::STATUSES, true)) {
            $status = 'pending';
        }
        $query = trim((string) ($_GET['q'] ?? ''));
        render('pages/admin/websites', [
            'title' => 'Website Submissions — RankGrow Admin',
            'meta_description' => 'Review RankGrow website submissions.',
            'websites' => Website::adminList($status === 'all' ? null : $status, $query ?: null),
            'statusCounts' => Website::countsByStatus(),
            'selectedStatus' => $status,
            'query' => $query,
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Admin', '/admin'], ['Website Submissions', null]],
        ]);
    }

    public function websiteDetails(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $website = $this->websiteOr404($id);
        render('pages/admin/website-details', [
            'title' => 'Review Submission — RankGrow Admin',
            'meta_description' => 'Review a RankGrow website submission.',
            'website' => $website,
            'breadcrumbs' => [
                ['Admin', '/admin'],
                ['Website Submissions', '/admin/websites'],
                [$website['name'], null],
            ],
        ]);
    }

    public function approveWebsite(string $id): void
    {
        $website = $this->reviewableWebsite($id);
        if (!Website::setReviewStatus((int) $website['id'], 'approved', null)) {
            flash('danger', 'The submission could not be approved right now. Please try again.');
            redirect('/admin/websites/' . (int) $website['id']);
        }
        Website::ensureActiveListing((int) $website['id'], (int) $website['user_id']);
        AdminLog::record((int) current_user()['id'], 'website.approved', 'website', (int) $website['id'], [
            'name' => $website['name'],
            'domain' => $website['domain'],
            'previous_status' => $website['status'],
        ]);
        flash('success', 'The website has been approved and is now live in the directory.');
        redirect('/admin/websites?status=pending');
    }

    public function rejectWebsite(string $id): void
    {
        $website = $this->reviewableWebsite($id);
        $reason = $this->reviewReason($website, 'rejection');
        if (!Website::setReviewStatus((int) $website['id'], 'rejected', $reason)) {
            flash('danger', 'The submission could not be rejected right now. Please try again.');
            redirect('/admin/websites/' . (int) $website['id']);
        }
        Website::deactivateListings((int) $website['id']);
        AdminLog::record((int) current_user()['id'], 'website.rejected', 'website', (int) $website['id'], [
            'name' => $website['name'],
            'domain' => $website['domain'],
            'previous_status' => $website['status'],
            'reason' => $reason,
        ]);
        flash('success', 'The submission has been rejected. The owner can see the reason under My Websites.');
        redirect('/admin/websites?status=pending');
    }

    public function requestChangesWebsite(string $id): void
    {
        $website = $this->reviewableWebsite($id);
        $reason = $this->reviewReason($website, 'changes');
        if (!Website::setReviewStatus((int) $website['id'], 'changes_requested', $reason)) {
            flash('danger', 'The request could not be saved right now. Please try again.');
            redirect('/admin/websites/' . (int) $website['id']);
        }
        Website::deactivateListings((int) $website['id']);
        AdminLog::record((int) current_user()['id'], 'website.changes_requested', 'website', (int) $website['id'], [
            'name' => $website['name'],
            'domain' => $website['domain'],
            'previous_status' => $website['status'],
            'reason' => $reason,
        ]);
        flash('success', 'Changes have been requested. The owner can update the submission under My Websites.');
        redirect('/admin/websites?status=pending');
    }


    /* ---------------- Payments & UPI settings (Phase 4) ---------------- */

    /** Pending UPI verification queue + recent payments. */
    public function payments(): void
    {
        AuthMiddleware::requireAdmin();
        render('pages/admin/payments', [
            'title' => 'Payments — RankGrow Admin',
            'meta_description' => 'Verify UPI payments and review payment history.',
            'pendingPayments' => Payment::pendingVerification(),
            'recentPayments' => Payment::recentForAdmin(),
            'upi' => Setting::upi(),
            'upiConfigured' => Setting::upiConfigured(),
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Admin', '/admin'], ['Payments', null]],
        ]);
    }

    /**
     * Approve a UPI payment. The admin must first verify the UTR and
     * amount in their own UPI app — approval activates the plan.
     */
    public function approvePayment(string $id): void
    {
        AuthMiddleware::requireAdmin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/payments');
        }
        $result = BillingService::approveUpiPayment((int) $id, (int) current_user()['id']);
        flash($result['ok'] ? 'success' : 'danger', $result['message']);
        redirect('/admin/payments');
    }

    public function rejectPayment(string $id): void
    {
        AuthMiddleware::requireAdmin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/payments');
        }
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
            flash('danger', 'Please enter a rejection reason (5-1000 characters) so the payer understands the decision.');
            redirect('/admin/payments');
        }
        $result = BillingService::rejectUpiPayment((int) $id, (int) current_user()['id'], $reason);
        flash($result['ok'] ? 'success' : 'danger', $result['message']);
        redirect('/admin/payments');
    }

    /** UPI QR checkout settings: QR image, UPI ID, payee name. */
    public function paymentSettings(): void
    {
        AuthMiddleware::requireAdmin();
        render('pages/admin/payment-settings', [
            'title' => 'UPI Payment Settings — RankGrow Admin',
            'meta_description' => 'Configure the UPI QR code shown at RankGrow checkout.',
            'upi' => Setting::upi(),
            'upiConfigured' => Setting::upiConfigured(),
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Admin', '/admin'], ['Payments', '/admin/payments'], ['UPI Settings', null]],
        ]);
    }

    public function updatePaymentSettings(): void
    {
        AuthMiddleware::requireAdmin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/payment-settings');
        }
        $upiId = trim((string) ($_POST['upi_id'] ?? ''));
        $payeeName = trim((string) ($_POST['payee_name'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._-]{2,}@[A-Za-z][A-Za-z0-9.-]{1,}$/', $upiId)
            || mb_strlen($upiId) > 100) {
            flash('danger', 'Please enter a valid UPI ID, for example yourname@okbank.');
            redirect('/admin/payment-settings');
        }
        if (mb_strlen($payeeName) < 2 || mb_strlen($payeeName) > 100) {
            flash('danger', 'Please enter the payee name shown to payers (2-100 characters).');
            redirect('/admin/payment-settings');
        }

        $current = Setting::upi();
        $qrPath = $current['qr_path'] ?? null;
        if (isset($_FILES['qr_image']) && is_array($_FILES['qr_image'])
            && LogoUploader::hasUpload($_FILES['qr_image'])) {
            $upload = LogoUploader::store($_FILES['qr_image'], 'payment-qr', 'UPI QR image');
            if ($upload['error'] !== null) {
                flash('danger', $upload['error']);
                redirect('/admin/payment-settings');
            }
            if (!empty($qrPath)) {
                LogoUploader::delete($qrPath);
            }
            $qrPath = $upload['path'];
        }
        if (empty($qrPath)) {
            flash('danger', 'Please upload your UPI QR code image so payers can scan it at checkout.');
            redirect('/admin/payment-settings');
        }
        if (!LogoUploader::exists($qrPath)) {
            flash('danger', 'The saved QR image file is missing on the server. '
                . 'Please upload your UPI QR code image again.');
            redirect('/admin/payment-settings');
        }

        Setting::set('upi_qr_path', $qrPath);
        Setting::set('upi_id', $upiId);
        Setting::set('upi_payee_name', $payeeName);
        AdminLog::record((int) current_user()['id'], 'settings.upi_updated', 'settings', null, [
            'upi_id' => $upiId,
            'payee_name' => $payeeName,
        ]);
        flash('success', 'UPI payment settings saved. Checkout now shows your QR code.');
        redirect('/admin/payment-settings');
    }


    /* ---------------- Dashboard statistics (Phase 5) ---------------- */

    private function dashboardStats(): array
    {
        $scalar = static function (string $sql): int {
            $row = Database::selectOne($sql);
            return (int) ($row['c'] ?? 0);
        };
        return [
            'users' => Database::count('users'),
            'users_30d' => $scalar('SELECT COUNT(*) AS c FROM users WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)'),
            'websites' => Database::count('websites'),
            'pending' => Website::countByStatus('pending'),
            'approved' => Website::countByStatus('approved'),
            'suspended' => Website::countByStatus('suspended'),
            'featured' => $scalar('SELECT COUNT(*) AS c FROM websites WHERE is_featured = 1'),
            'categories' => Database::count('categories'),
            'plans' => Database::count('plans'),
            'messages' => Database::count('contact_messages'),
            'messages_unread' => ContactMessage::countUnread(),
            'blog_posts' => Database::count('blog_posts'),
            'blog_published' => $scalar("SELECT COUNT(*) AS c FROM blog_posts WHERE status = 'published'"),
            'audits' => Database::count('seo_audits'),
            'audits_30d' => $scalar('SELECT COUNT(*) AS c FROM seo_audits WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)'),
            'keywords' => Database::count('keywords'),
            'pending_payments' => Payment::countPendingVerification(),
            'active_subscriptions' => Subscription::countActive(),
            'revenue_total' => Payment::totalRevenue(),
            'revenue_30d' => Payment::revenueLastDays(30),
            'reviews_pending' => Review::adminCount('pending'),
        ];
    }

    /* ---------------- Users (Phase 5) ---------------- */

    public function users(): void
    {
        AuthMiddleware::requireAdmin();
        $query = trim((string) ($_GET['q'] ?? ''));
        $pagination = paginate(User::adminCount($query ?: null), 20);
        render('pages/admin/users', [
            'title' => 'Manage Users — RankGrow Admin',
            'meta_description' => 'Manage RankGrow users, roles and account status.',
            'users' => User::adminList($query ?: null, $pagination['per_page'], $pagination['offset']),
            'query' => $query,
            'pagination' => $pagination,
            'breadcrumbs' => [['Admin', '/admin'], ['Users', null]],
        ]);
    }

    public function userDetails(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $user = $this->userOr404($id);
        render('pages/admin/user-details', [
            'title' => 'User Details — RankGrow Admin',
            'meta_description' => 'View and manage a RankGrow user account.',
            'managedUser' => $user,
            'websites' => Website::forUser((int) $user['id']),
            'subscription' => Subscription::activeForUser((int) $user['id']),
            'payments' => Subscription::paymentsForUser((int) $user['id'], 10),
            'isSelf' => (int) $user['id'] === (int) current_user()['id'],
            'breadcrumbs' => [['Admin', '/admin'], ['Users', '/admin/users'], [$user['name'], null]],
        ]);
    }

    public function updateUserStatus(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $user = $this->userOr404($id);
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/users/' . (int) $user['id']);
        }
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['active', 'suspended', 'banned'], true)) {
            flash('danger', 'Please choose a valid account status.');
            redirect('/admin/users/' . (int) $user['id']);
        }
        if ((int) $user['id'] === (int) current_user()['id'] && $status !== 'active') {
            flash('danger', 'You cannot suspend or ban your own account.');
            redirect('/admin/users/' . (int) $user['id']);
        }
        if ($user['role'] === 'admin' && $status !== 'active' && User::countAdmins() <= 1) {
            flash('danger', 'This is the last active admin account and cannot be suspended.');
            redirect('/admin/users/' . (int) $user['id']);
        }
        User::setStatus((int) $user['id'], $status);
        AdminLog::record((int) current_user()['id'], 'user.status_changed', 'user', (int) $user['id'], [
            'email' => $user['email'],
            'previous_status' => $user['status'],
            'new_status' => $status,
        ]);
        flash('success', 'Account status updated to ' . ucfirst($status) . '.');
        redirect('/admin/users/' . (int) $user['id']);
    }

    public function updateUserRole(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $user = $this->userOr404($id);
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/users/' . (int) $user['id']);
        }
        $role = (string) ($_POST['role'] ?? '');
        if (!in_array($role, ['admin', 'user'], true)) {
            flash('danger', 'Please choose a valid role.');
            redirect('/admin/users/' . (int) $user['id']);
        }
        if ($role === 'user' && $user['role'] === 'admin') {
            if ((int) $user['id'] === (int) current_user()['id']) {
                flash('danger', 'You cannot remove your own admin role.');
                redirect('/admin/users/' . (int) $user['id']);
            }
            if (User::countAdmins() <= 1) {
                flash('danger', 'This is the last admin account; its role cannot be removed.');
                redirect('/admin/users/' . (int) $user['id']);
            }
        }
        User::setRole((int) $user['id'], $role);
        AdminLog::record((int) current_user()['id'], 'user.role_changed', 'user', (int) $user['id'], [
            'email' => $user['email'],
            'previous_role' => $user['role'],
            'new_role' => $role,
        ]);
        flash('success', $role === 'admin'
            ? 'The user is now an administrator.'
            : 'Administrator role removed.');
        redirect('/admin/users/' . (int) $user['id']);
    }

    /* ---------------- Website feature / suspend (Phase 5) ---------------- */

    public function featureWebsite(string $id): void
    {
        $website = $this->reviewableWebsite($id);
        $featured = (string) ($_POST['featured'] ?? '') === '1';
        $days = (int) ($_POST['days'] ?? 0);
        if ($featured && $website['status'] !== 'approved') {
            flash('danger', 'Only approved listings can be featured.');
            redirect('/admin/websites/' . (int) $website['id']);
        }
        Website::setFeatured(
            (int) $website['id'],
            $featured,
            $featured && $days > 0 ? min($days, 365) : null
        );
        AdminLog::record((int) current_user()['id'],
            $featured ? 'website.featured' : 'website.unfeatured',
            'website', (int) $website['id'], [
                'name' => $website['name'],
                'days' => $featured ? ($days > 0 ? min($days, 365) : null) : null,
            ]);
        flash('success', $featured
            ? 'The listing is now featured on the homepage.'
            : 'Featured placement removed.');
        redirect('/admin/websites/' . (int) $website['id']);
    }

    public function suspendWebsite(string $id): void
    {
        $website = $this->reviewableWebsite($id);
        $note = trim((string) ($_POST['reason'] ?? ''));
        Website::suspend((int) $website['id'], $note !== '' ? mb_substr($note, 0, 1000) : null);
        AdminLog::record((int) current_user()['id'], 'website.suspended', 'website', (int) $website['id'], [
            'name' => $website['name'],
            'previous_status' => $website['status'],
            'reason' => $note !== '' ? $note : null,
        ]);
        flash('success', 'The listing has been suspended and removed from the directory.');
        redirect('/admin/websites/' . (int) $website['id']);
    }

    public function unsuspendWebsite(string $id): void
    {
        $website = $this->reviewableWebsite($id);
        if ($website['status'] !== 'suspended') {
            flash('danger', 'This listing is not suspended.');
            redirect('/admin/websites/' . (int) $website['id']);
        }
        Website::unsuspend($website);
        AdminLog::record((int) current_user()['id'], 'website.unsuspended', 'website', (int) $website['id'], [
            'name' => $website['name'],
        ]);
        flash('success', 'The suspension has been lifted.');
        redirect('/admin/websites/' . (int) $website['id']);
    }

    /** Featured listings management. */
    public function featured(): void
    {
        AuthMiddleware::requireAdmin();
        render('pages/admin/featured', [
            'title' => 'Featured Listings — RankGrow Admin',
            'meta_description' => 'Manage featured RankGrow listings.',
            'featured' => Website::featuredForAdmin(),
            'breadcrumbs' => [['Admin', '/admin'], ['Featured Listings', null]],
        ]);
    }

    /* ---------------- Categories (Phase 5) ---------------- */

    public function categories(): void
    {
        AuthMiddleware::requireAdmin();
        render('pages/admin/categories', [
            'title' => 'Categories — RankGrow Admin',
            'meta_description' => 'Manage directory categories.',
            'categories' => Category::allForAdmin(),
            'breadcrumbs' => [['Admin', '/admin'], ['Categories', null]],
        ]);
    }

    public function storeCategory(): void
    {
        AuthMiddleware::requireAdmin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/categories');
        }
        $data = $this->categoryInput();
        if ($data === null) {
            redirect('/admin/categories');
        }
        $id = Category::create($data);
        if ($id === null) {
            flash('danger', 'The category could not be created. Please try again.');
            redirect('/admin/categories');
        }
        AdminLog::record((int) current_user()['id'], 'category.created', 'category', $id, [
            'name' => $data['name'], 'slug' => $data['slug'],
        ]);
        flash('success', 'Category created.');
        redirect('/admin/categories');
    }

    public function updateCategory(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $category = ctype_digit($id) ? Category::findAnyById((int) $id) : null;
        if ($category === null) {
            abort(404, 'This category could not be found.');
        }
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/categories');
        }
        $data = $this->categoryInput((int) $category['id']);
        if ($data === null) {
            redirect('/admin/categories');
        }
        Category::update((int) $category['id'], $data);
        AdminLog::record((int) current_user()['id'], 'category.updated', 'category', (int) $category['id'], [
            'name' => $data['name'], 'slug' => $data['slug'],
        ]);
        flash('success', 'Category updated.');
        redirect('/admin/categories');
    }

    public function deleteCategory(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $category = ctype_digit($id) ? Category::findAnyById((int) $id) : null;
        if ($category === null) {
            abort(404, 'This category could not be found.');
        }
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/categories');
        }
        Category::delete((int) $category['id']);
        AdminLog::record((int) current_user()['id'], 'category.deleted', 'category', (int) $category['id'], [
            'name' => $category['name'], 'slug' => $category['slug'],
        ]);
        flash('success', 'Category deleted. Websites in it are now uncategorised.');
        redirect('/admin/categories');
    }

    /** Validated category form input, or null after flashing errors. */
    private function categoryInput(?int $excludeId = null): ?array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name);
        $description = trim((string) ($_POST['description'] ?? ''));
        $icon = trim((string) ($_POST['icon'] ?? ''));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Category name must be 2-100 characters.';
        }
        if (Category::slugTaken($slug, $excludeId)) {
            $errors[] = 'A category with this slug already exists.';
        }
        if (mb_strlen($description) > 500) {
            $errors[] = 'Description must be at most 500 characters.';
        }
        if ($icon !== '' && !preg_match('/^bi-[a-z0-9-]+$/', $icon)) {
            $errors[] = 'Icon must be a Bootstrap Icons class such as bi-laptop.';
        }
        if ($errors) {
            foreach ($errors as $error) {
                flash('danger', $error);
            }
            return null;
        }
        return [
            'name' => $name,
            'slug' => $slug,
            'description' => $description ?: null,
            'icon' => $icon ?: null,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
        ];
    }

    /* ---------------- Plans (Phase 5) ---------------- */

    public function plans(): void
    {
        AuthMiddleware::requireAdmin();
        render('pages/admin/plans', [
            'title' => 'Pricing Plans — RankGrow Admin',
            'meta_description' => 'Manage RankGrow pricing plans and limits.',
            'plans' => Plan::allForAdmin(),
            'breadcrumbs' => [['Admin', '/admin'], ['Plans', null]],
        ]);
    }

    public function editPlan(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $plan = ctype_digit($id) ? Plan::findAnyById((int) $id) : null;
        if ($plan === null) {
            abort(404, 'This plan could not be found.');
        }
        render('pages/admin/plan-form', [
            'title' => 'Edit Plan — RankGrow Admin',
            'meta_description' => 'Edit a RankGrow pricing plan.',
            'plan' => $plan,
            'breadcrumbs' => [['Admin', '/admin'], ['Plans', '/admin/plans'], [$plan['name'], null]],
        ]);
    }

    public function updatePlan(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $plan = ctype_digit($id) ? Plan::findAnyById((int) $id) : null;
        if ($plan === null) {
            abort(404, 'This plan could not be found.');
        }
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/plans/' . (int) $plan['id'] . '/edit');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $priceRaw = trim((string) ($_POST['price'] ?? ''));
        $billingPeriod = (string) ($_POST['billing_period'] ?? '');
        $durationDays = trim((string) ($_POST['duration_days'] ?? ''));
        $maxWebsites = (int) ($_POST['max_websites'] ?? -1);
        $maxKeywords = (int) ($_POST['max_keywords'] ?? -1);
        $featuredCredits = (int) ($_POST['featured_credits'] ?? -1);
        $featuresText = trim((string) ($_POST['features'] ?? ''));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Plan name must be 2-100 characters.';
        }
        if (!is_numeric($priceRaw) || (float) $priceRaw < 0 || (float) $priceRaw > 1000000) {
            $errors[] = 'Price must be a number between 0 and 1,000,000.';
        }
        if (!in_array($billingPeriod, ['free', 'month', 'year', 'one_time'], true)) {
            $errors[] = 'Please choose a valid billing period.';
        }
        if ($durationDays !== '' && (!ctype_digit($durationDays) || (int) $durationDays < 1 || (int) $durationDays > 3650)) {
            $errors[] = 'Duration days must be between 1 and 3650, or empty.';
        }
        foreach (['Website limit' => $maxWebsites, 'Keyword limit' => $maxKeywords,
                  'Featured credits' => $featuredCredits] as $label => $value) {
            if ($value < 0 || $value > 100000) {
                $errors[] = $label . ' must be between 0 and 100,000.';
            }
        }
        if (mb_strlen($description) > 500) {
            $errors[] = 'Description must be at most 500 characters.';
        }
        $features = array_values(array_filter(array_map(
            'trim',
            preg_split('/\r\n|\r|\n/', $featuresText) ?: []
        )));
        foreach ($features as $feature) {
            if (mb_strlen($feature) > 120) {
                $errors[] = 'Each feature line must be at most 120 characters.';
                break;
            }
        }
        if ($errors) {
            foreach ($errors as $error) {
                flash('danger', $error);
            }
            redirect('/admin/plans/' . (int) $plan['id'] . '/edit');
        }

        Plan::update((int) $plan['id'], [
            'name' => $name,
            'description' => $description ?: null,
            'price' => (float) $priceRaw,
            'billing_period' => $billingPeriod,
            'duration_days' => $durationDays === '' ? null : (int) $durationDays,
            'max_websites' => $maxWebsites,
            'max_keywords' => $maxKeywords,
            'featured_credits' => $featuredCredits,
            'features' => json_encode($features, JSON_UNESCAPED_SLASHES),
            'is_popular' => isset($_POST['is_popular']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'sort_order' => $sortOrder,
        ]);
        AdminLog::record((int) current_user()['id'], 'plan.updated', 'plan', (int) $plan['id'], [
            'name' => $name,
            'price' => (float) $priceRaw,
            'previous_price' => (float) $plan['price'],
        ]);
        flash('success', 'Plan updated. The pricing page now shows the new values.');
        redirect('/admin/plans');
    }

    /* ---------------- Subscriptions (Phase 5) ---------------- */

    public function subscriptions(): void
    {
        AuthMiddleware::requireAdmin();
        $status = trim((string) ($_GET['status'] ?? 'all'));
        if ($status !== 'all' && !in_array($status, ['active', 'expired', 'cancelled', 'pending'], true)) {
            $status = 'all';
        }
        $pagination = paginate(Subscription::adminCount($status === 'all' ? null : $status), 20);
        render('pages/admin/subscriptions', [
            'title' => 'Subscriptions — RankGrow Admin',
            'meta_description' => 'Review RankGrow subscriptions.',
            'subscriptions' => Subscription::adminList(
                $status === 'all' ? null : $status,
                $pagination['per_page'],
                $pagination['offset']
            ),
            'selectedStatus' => $status,
            'pagination' => $pagination,
            'breadcrumbs' => [['Admin', '/admin'], ['Subscriptions', null]],
        ]);
    }


    /* ---------------- Blog (Phase 5) ---------------- */

    public function blog(): void
    {
        AuthMiddleware::requireAdmin();
        $status = trim((string) ($_GET['status'] ?? 'all'));
        if ($status !== 'all' && !in_array($status, ['draft', 'published'], true)) {
            $status = 'all';
        }
        $pagination = paginate(BlogPost::adminCount($status === 'all' ? null : $status), 20);
        render('pages/admin/blog', [
            'title' => 'Blog Posts — RankGrow Admin',
            'meta_description' => 'Create and manage RankGrow blog articles.',
            'posts' => BlogPost::adminList(
                $status === 'all' ? null : $status,
                $pagination['per_page'],
                $pagination['offset']
            ),
            'blogCategories' => BlogPost::categories(),
            'selectedStatus' => $status,
            'pagination' => $pagination,
            'breadcrumbs' => [['Admin', '/admin'], ['Blog', null]],
        ]);
    }

    public function createBlogPost(): void
    {
        AuthMiddleware::requireAdmin();
        render('pages/admin/blog-form', [
            'title' => 'New Blog Post — RankGrow Admin',
            'meta_description' => 'Write a new RankGrow blog article.',
            'post' => null,
            'blogCategories' => BlogPost::categories(),
            'breadcrumbs' => [['Admin', '/admin'], ['Blog', '/admin/blog'], ['New Post', null]],
        ]);
    }

    public function storeBlogPost(): void
    {
        AuthMiddleware::requireAdmin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/blog/new');
        }
        $data = $this->blogInput(null);
        if ($data === null) {
            redirect('/admin/blog/new');
        }
        $data['author_id'] = (int) current_user()['id'];
        $id = BlogPost::create($data);
        if ($id === null) {
            flash('danger', 'The blog post could not be saved. Please try again.');
            redirect('/admin/blog/new');
        }
        AdminLog::record((int) current_user()['id'], 'blog.created', 'blog_post', $id, [
            'title' => $data['title'], 'status' => $data['status'],
        ]);
        flash('success', $data['status'] === 'published'
            ? 'Blog post published.'
            : 'Blog post saved as a draft.');
        redirect('/admin/blog');
    }

    public function editBlogPost(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $post = ctype_digit($id) ? BlogPost::findById((int) $id) : null;
        if ($post === null) {
            abort(404, 'This blog post could not be found.');
        }
        render('pages/admin/blog-form', [
            'title' => 'Edit Blog Post — RankGrow Admin',
            'meta_description' => 'Edit a RankGrow blog article.',
            'post' => $post,
            'blogCategories' => BlogPost::categories(),
            'breadcrumbs' => [['Admin', '/admin'], ['Blog', '/admin/blog'], [$post['title'], null]],
        ]);
    }

    public function updateBlogPost(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $post = ctype_digit($id) ? BlogPost::findById((int) $id) : null;
        if ($post === null) {
            abort(404, 'This blog post could not be found.');
        }
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/blog/' . (int) $post['id'] . '/edit');
        }
        $data = $this->blogInput($post);
        if ($data === null) {
            redirect('/admin/blog/' . (int) $post['id'] . '/edit');
        }
        unset($data['author_id']);
        BlogPost::update((int) $post['id'], $data);
        AdminLog::record((int) current_user()['id'], 'blog.updated', 'blog_post', (int) $post['id'], [
            'title' => $data['title'], 'status' => $data['status'],
        ]);
        flash('success', 'Blog post updated.');
        redirect('/admin/blog');
    }

    public function deleteBlogPost(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $post = ctype_digit($id) ? BlogPost::findById((int) $id) : null;
        if ($post === null) {
            abort(404, 'This blog post could not be found.');
        }
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/blog');
        }
        BlogPost::delete((int) $post['id']);
        if (!empty($post['featured_image'])) {
            LogoUploader::delete($post['featured_image']);
        }
        AdminLog::record((int) current_user()['id'], 'blog.deleted', 'blog_post', (int) $post['id'], [
            'title' => $post['title'],
        ]);
        flash('success', 'Blog post deleted.');
        redirect('/admin/blog');
    }

    public function storeBlogCategory(): void
    {
        AuthMiddleware::requireAdmin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/blog');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || mb_strlen($description) > 500) {
            flash('danger', 'Blog category name must be 2-100 characters and description at most 500.');
            redirect('/admin/blog');
        }
        $id = BlogPost::createCategory($name, $description);
        AdminLog::record((int) current_user()['id'], 'blog_category.created', 'blog_category', $id, [
            'name' => $name,
        ]);
        flash('success', 'Blog category created.');
        redirect('/admin/blog');
    }

    public function deleteBlogCategory(string $id): void
    {
        AuthMiddleware::requireAdmin();
        if (!csrf_verify() || !ctype_digit($id)) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/blog');
        }
        BlogPost::deleteCategory((int) $id);
        AdminLog::record((int) current_user()['id'], 'blog_category.deleted', 'blog_category', (int) $id, []);
        flash('success', 'Blog category deleted. Posts in it are now uncategorised.');
        redirect('/admin/blog');
    }

    /** Validated blog form input (including featured image), or null. */
    private function blogInput(?array $existing): ?array
    {
        $title = trim((string) ($_POST['title'] ?? ''));
        $slugInput = trim((string) ($_POST['slug'] ?? ''));
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));
        $seoTitle = trim((string) ($_POST['seo_title'] ?? ''));
        $metaDescription = trim((string) ($_POST['meta_description'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'draft');
        $categoryId = (int) ($_POST['blog_category_id'] ?? 0);

        $errors = [];
        if (mb_strlen($title) < 3 || mb_strlen($title) > 255) {
            $errors[] = 'Title must be 3-255 characters.';
        }
        if (mb_strlen($body) < 20) {
            $errors[] = 'Article body must be at least 20 characters.';
        }
        if (mb_strlen($excerpt) > 500) {
            $errors[] = 'Excerpt must be at most 500 characters.';
        }
        if (mb_strlen($seoTitle) > 255) {
            $errors[] = 'SEO title must be at most 255 characters.';
        }
        if (mb_strlen($metaDescription) > 320) {
            $errors[] = 'Meta description must be at most 320 characters.';
        }
        if (!in_array($status, ['draft', 'published'], true)) {
            $errors[] = 'Please choose Draft or Published.';
        }
        $slug = $slugInput !== ''
            ? BlogPost::uniqueSlug($slugInput, $existing ? (int) $existing['id'] : null)
            : BlogPost::uniqueSlug($title, $existing ? (int) $existing['id'] : null);

        $featuredImage = $existing['featured_image'] ?? null;
        if (isset($_FILES['featured_image']) && is_array($_FILES['featured_image'])
            && LogoUploader::hasUpload($_FILES['featured_image'])) {
            $upload = LogoUploader::store($_FILES['featured_image'], 'blog', 'featured image');
            if ($upload['error'] !== null) {
                $errors[] = $upload['error'];
            } else {
                if (!empty($featuredImage)) {
                    LogoUploader::delete($featuredImage);
                }
                $featuredImage = $upload['path'];
            }
        }
        if ($errors) {
            foreach ($errors as $error) {
                flash('danger', $error);
            }
            return null;
        }

        $publishedAt = null;
        if ($status === 'published') {
            $publishedAt = ($existing !== null && $existing['status'] === 'published'
                && !empty($existing['published_at']))
                ? $existing['published_at']
                : date('Y-m-d H:i:s');
        }

        return [
            'author_id' => $existing['author_id'] ?? null,
            'blog_category_id' => $categoryId > 0 ? $categoryId : null,
            'title' => $title,
            'slug' => $slug,
            'excerpt' => $excerpt ?: null,
            'body' => $body,
            'featured_image' => $featuredImage,
            'seo_title' => $seoTitle ?: null,
            'meta_description' => $metaDescription ?: null,
            'status' => $status,
            'published_at' => $publishedAt,
        ];
    }

    /* ---------------- Contact messages (Phase 5) ---------------- */

    public function messages(): void
    {
        AuthMiddleware::requireAdmin();
        $status = trim((string) ($_GET['status'] ?? 'all'));
        if ($status !== 'all' && !in_array($status, ['unread', 'read', 'replied', 'archived'], true)) {
            $status = 'all';
        }
        $pagination = paginate(ContactMessage::adminCount($status === 'all' ? null : $status), 20);
        render('pages/admin/messages', [
            'title' => 'Contact Messages — RankGrow Admin',
            'meta_description' => 'Read and manage RankGrow contact messages.',
            'messages' => ContactMessage::adminList(
                $status === 'all' ? null : $status,
                $pagination['per_page'],
                $pagination['offset']
            ),
            'selectedStatus' => $status,
            'pagination' => $pagination,
            'breadcrumbs' => [['Admin', '/admin'], ['Contact Messages', null]],
        ]);
    }

    public function messageDetails(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $message = ctype_digit($id) ? ContactMessage::findById((int) $id) : null;
        if ($message === null) {
            abort(404, 'This message could not be found.');
        }
        if ($message['status'] === 'unread') {
            ContactMessage::setStatus((int) $message['id'], 'read');
            $message['status'] = 'read';
        }
        render('pages/admin/message-details', [
            'title' => 'Contact Message — RankGrow Admin',
            'meta_description' => 'Read a RankGrow contact message.',
            'message' => $message,
            'breadcrumbs' => [['Admin', '/admin'], ['Contact Messages', '/admin/messages'], [$message['subject'], null]],
        ]);
    }

    public function updateMessageStatus(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $message = ctype_digit($id) ? ContactMessage::findById((int) $id) : null;
        if ($message === null) {
            abort(404, 'This message could not be found.');
        }
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/messages/' . (int) $message['id']);
        }
        $status = (string) ($_POST['status'] ?? '');
        if (!ContactMessage::setStatus((int) $message['id'], $status)) {
            flash('danger', 'Please choose a valid message status.');
            redirect('/admin/messages/' . (int) $message['id']);
        }
        AdminLog::record((int) current_user()['id'], 'message.status_changed', 'contact_message', (int) $message['id'], [
            'new_status' => $status,
        ]);
        flash('success', 'Message marked as ' . ucfirst($status) . '.');
        redirect('/admin/messages');
    }

    public function deleteMessage(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $message = ctype_digit($id) ? ContactMessage::findById((int) $id) : null;
        if ($message === null) {
            abort(404, 'This message could not be found.');
        }
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/messages');
        }
        ContactMessage::delete((int) $message['id']);
        AdminLog::record((int) current_user()['id'], 'message.deleted', 'contact_message', (int) $message['id'], [
            'subject' => $message['subject'],
        ]);
        flash('success', 'Message deleted.');
        redirect('/admin/messages');
    }

    /* ---------------- Reviews (Phase 5) ---------------- */

    public function reviews(): void
    {
        AuthMiddleware::requireAdmin();
        $status = trim((string) ($_GET['status'] ?? 'pending'));
        if ($status !== 'all' && !in_array($status, Review::STATUSES, true)) {
            $status = 'pending';
        }
        $pagination = paginate(Review::adminCount($status === 'all' ? null : $status), 20);
        render('pages/admin/reviews', [
            'title' => 'Reviews — RankGrow Admin',
            'meta_description' => 'Moderate RankGrow user reviews.',
            'reviews' => Review::adminList(
                $status === 'all' ? null : $status,
                $pagination['per_page'],
                $pagination['offset']
            ),
            'statusCounts' => Review::countsByStatus(),
            'selectedStatus' => $status,
            'pagination' => $pagination,
            'breadcrumbs' => [['Admin', '/admin'], ['Reviews', null]],
        ]);
    }

    public function updateReviewStatus(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $review = ctype_digit($id) ? Review::findById((int) $id) : null;
        if ($review === null) {
            abort(404, 'This review could not be found.');
        }
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/reviews');
        }
        $status = (string) ($_POST['status'] ?? '');
        if (!Review::setStatus((int) $review['id'], $status)) {
            flash('danger', 'Please choose a valid review status.');
            redirect('/admin/reviews');
        }
        AdminLog::record((int) current_user()['id'], 'review.' . $status, 'review', (int) $review['id'], [
            'previous_status' => $review['status'],
        ]);
        flash('success', 'Review ' . $status . '.');
        redirect('/admin/reviews?status=' . $status);
    }

    public function deleteReview(string $id): void
    {
        AuthMiddleware::requireAdmin();
        $review = ctype_digit($id) ? Review::findById((int) $id) : null;
        if ($review === null) {
            abort(404, 'This review could not be found.');
        }
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/reviews');
        }
        Review::delete((int) $review['id']);
        AdminLog::record((int) current_user()['id'], 'review.deleted', 'review', (int) $review['id'], [
            'previous_status' => $review['status'],
        ]);
        flash('success', 'Review deleted.');
        redirect('/admin/reviews');
    }

    /* ---------------- Audit logs (Phase 5) ---------------- */

    public function logs(): void
    {
        AuthMiddleware::requireAdmin();
        $query = trim((string) ($_GET['q'] ?? ''));
        $pagination = paginate(AdminLog::adminCount($query ?: null), 30);
        render('pages/admin/logs', [
            'title' => 'Audit Logs — RankGrow Admin',
            'meta_description' => 'Administrator activity audit trail.',
            'logs' => AdminLog::adminList($query ?: null, $pagination['per_page'], $pagination['offset']),
            'query' => $query,
            'pagination' => $pagination,
            'breadcrumbs' => [['Admin', '/admin'], ['Audit Logs', null]],
        ]);
    }

    /* ---------------- Settings: API keys (Phase 5) ---------------- */

    /** Admin -> Settings hub: API keys + UPI payment settings links. */
    public function settings(): void
    {
        AuthMiddleware::requireAdmin();
        $fields = [];
        foreach (ApiConfig::FIELDS as $field => $definition) {
            $fields[$field] = [
                'label' => $definition['label'],
                'secret' => $definition['secret'],
                'masked' => ApiConfig::masked($field),
                'source' => ApiConfig::source($field),
                'configured' => ApiConfig::isConfigured($field),
                'unreadable' => ApiConfig::isUnreadable($field),
                'formatWarning' => ApiConfig::formatWarning($field),
            ];
        }
        render('pages/admin/settings', [
            'title' => 'Settings & API Keys — RankGrow Admin',
            'meta_description' => 'Configure RankGrow API keys from the admin panel.',
            'fields' => $fields,
            'googleProblems' => GoogleOAuthService::diagnostics(),
            'expectedRedirectUri' => app_url('/oauth/google/callback'),
            'upiConfigured' => Setting::upiConfigured(),
            'appKeyConfigured' => trim((string) config('security.app_key', '')) !== '',
            'breadcrumbs' => [['Admin', '/admin'], ['Settings', null]],
        ]);
    }

    /**
     * Save API keys entered in the admin panel. Empty fields keep the
     * current value; the "clear" checkboxes remove the panel value so
     * the environment fallback applies again. Values are never logged
     * and never echoed back (secrets show masked only).
     */
    public function updateApiKeys(): void
    {
        AuthMiddleware::requireAdmin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/settings');
        }
        $changed = [];
        $cleared = [];
        foreach (ApiConfig::FIELDS as $field => $definition) {
            if (isset($_POST['clear_' . $field])) {
                ApiConfig::clear($field);
                $cleared[] = $field;
                continue;
            }
            $value = trim((string) ($_POST[$field] ?? ''));
            if ($value === '') {
                continue; // Empty = keep current value.
            }
            if ($field === 'google_oauth_redirect_uri'
                && !filter_var($value, FILTER_VALIDATE_URL)) {
                flash('danger', 'Google OAuth Redirect URI must be a valid URL, '
                    . 'for example https://your-domain/oauth/google/callback.');
                redirect('/admin/settings');
            }
            if (mb_strlen($value) > 500) {
                flash('danger', $definition['label'] . ' looks too long. Please check the value.');
                redirect('/admin/settings');
            }
            ApiConfig::set($field, $value);
            $changed[] = $field;
        }
        if ($changed === [] && $cleared === []) {
            flash('warning', 'No changes were made. Enter a new value to update a key, '
                . 'or tick Clear to remove the admin-panel value.');
            redirect('/admin/settings');
        }
        // Log field names only — never the values.
        AdminLog::record((int) current_user()['id'], 'settings.api_keys_updated', 'settings', null, [
            'updated_fields' => $changed,
            'cleared_fields' => $cleared,
        ]);
        $warnings = [];
        foreach (array_keys(ApiConfig::FIELDS) as $field) {
            $warning = ApiConfig::formatWarning($field);
            if ($warning !== null) {
                $warnings[] = $warning;
            }
        }
        flash('success', 'API key settings saved. The new values apply immediately.'
            . ' Use the Test buttons below to confirm each integration works.');
        if ($warnings !== []) {
            flash('warning', implode(' ', $warnings));
        }
        redirect('/admin/settings');
    }

    /**
     * Live-test an integration with the stored credentials and show the
     * real result. PageSpeed makes a real API call; OAuth checks the
     * saved values' format and redirect URI (the consent screen itself
     * is tested by pressing Connect on the Search Console page).
     * Failures show Google's actual error — never silence.
     */
    public function testApi(): void
    {
        AuthMiddleware::requireAdmin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/settings');
        }
        $which = (string) ($_POST['which'] ?? '');
        if ($which === 'pagespeed') {
            $result = PageSpeedService::test();
            if ($result['ok']) {
                $scores = $result['data']['scores'] ?? [];
                flash('success', 'PageSpeed test passed — the API key works. '
                    . 'Sample scores: Performance ' . ($scores['performance'] ?? '—')
                    . ', Accessibility ' . ($scores['accessibility'] ?? '—')
                    . ', Best Practices ' . ($scores['best_practices'] ?? '—')
                    . ', SEO ' . ($scores['seo'] ?? '—') . '.');
            } else {
                flash('danger', 'PageSpeed test failed. '
                    . ($result['error'] ?? 'Unknown error.'));
            }
        } elseif ($which === 'google_oauth') {
            if (!GoogleOAuthService::isConfigured()) {
                flash('danger', 'Search Console OAuth is not fully configured yet: '
                    . 'Client ID, Client Secret and Redirect URI are all required.');
            } else {
                $problems = GoogleOAuthService::diagnostics();
                if ($problems === []) {
                    flash('success', 'Search Console OAuth values look correct. '
                        . 'Now press "Connect Google Search Console" on the Search '
                        . 'Console page — Google\'s consent screen should open. '
                        . 'If Google shows an error there, it will now be displayed.');
                } else {
                    flash('danger', 'Search Console OAuth check found problems: '
                        . implode(' ', $problems));
                }
            }
        } else {
            flash('warning', 'Unknown test requested.');
        }
        redirect('/admin/settings');
    }

    /* ---------------- Internals ---------------- */

    private function userOr404(string $id): array
    {
        $user = ctype_digit($id) ? User::findById((int) $id) : null;
        if ($user === null) {
            abort(404, 'This user could not be found.');
        }
        return $user;
    }

    private function websiteOr404(string $id): array
    {
        $website = ctype_digit($id) ? Website::findById((int) $id) : null;
        if (!$website) {
            abort(404, 'This website submission could not be found.');
        }
        return $website;
    }

    /** Admin + CSRF guard shared by all review actions. */
    private function reviewableWebsite(string $id): array
    {
        AuthMiddleware::requireAdmin();
        $website = $this->websiteOr404($id);
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/admin/websites/' . (int) $website['id']);
        }
        return $website;
    }

    private function reviewReason(array $website, string $kind): string
    {
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
            flash('danger', $kind === 'rejection'
                ? 'Please enter a rejection reason (5–1000 characters) so the owner understands the decision.'
                : 'Please describe the changes needed (5–1000 characters) so the owner can update the submission.');
            redirect('/admin/websites/' . (int) $website['id']);
        }
        return $reason;
    }
}
