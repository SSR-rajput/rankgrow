<?php
declare(strict_types=1);

/**
 * RankGrow front controller + router (clean URLs).
 * Web server document root must point to this public/ directory.
 */

/* PHP built-in server: let it serve real static files (CSS/JS/images). */
if (PHP_SAPI === 'cli-server') {
    $staticPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $staticFile = __DIR__ . $staticPath;
    if ($staticPath !== '/' && is_file($staticFile)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AdminController;
use App\Controllers\BillingController;
use App\Controllers\KeywordController;
use App\Controllers\SearchConsoleController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\SeoAuditController;
use App\Controllers\WebsiteController;
use App\Models\Category;
use App\Models\Website;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = '/' . trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/');
if ($path !== '/') {
    $path = rtrim($path, '/');
}

/* Static SEO files handled by the router so they stay dynamic. */
if ($method === 'GET' && $path === '/robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /user/\n"
        . "Disallow: /checkout/\nDisallow: /oauth/\nDisallow: /webhooks/\n"
        . "Disallow: /login\nDisallow: /register\nDisallow: /forgot-password\n\n";
    echo 'Sitemap: ' . app_url('/sitemap.xml') . "\n";
    exit;
}

if ($method === 'GET' && $path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    $urls = ['/', '/explore', '/categories', '/submit-website', '/seo-tools',
             '/pricing', '/blog', '/about', '/contact', '/privacy-policy', '/terms'];
    foreach (Category::allWithCounts() as $category) {
        $urls[] = '/explore?category=' . urlencode($category['slug']);
    }
    foreach (Website::approvedSlugs() as $website) {
        $urls[] = '/website/' . $website['slug'];
    }
    foreach (\App\Models\BlogPost::publishedSlugs() as $post) {
        $urls[] = '/blog/' . $post['slug'];
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (array_unique($urls) as $url) {
        echo '  <url><loc>' . e(app_url($url)) . '</loc></url>' . "\n";
    }
    echo '</urlset>' . "\n";
    exit;
}

if ($method === 'GET' && $path === '/api/health') {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'ok',
        'app' => config('app.name'),
        'database' => \App\Models\Database::isAvailable() ? 'connected' : 'not connected',
        'time' => date('c'),
    ]);
    exit;
}

$routes = [
    ['GET',  '/',                              [HomeController::class, 'index']],
    ['GET',  '/explore',                       [PageController::class, 'explore']],
    ['GET',  '/website/{slug}',                [PageController::class, 'websiteDetails']],
    ['GET',  '/categories',                    [PageController::class, 'categories']],
    ['GET',  '/submit-website',                [WebsiteController::class, 'showSubmit']],
    ['POST', '/submit-website',                [WebsiteController::class, 'store']],
    ['GET',  '/seo-tools',                     [PageController::class, 'seoTools']],
    ['GET',  '/pricing',                       [PageController::class, 'pricing']],
    ['GET',  '/blog',                          [PageController::class, 'blog']],
    ['GET',  '/blog/{slug}',                   [PageController::class, 'blogPost']],
    ['GET',  '/about',                         [PageController::class, 'about']],
    ['GET',  '/contact',                       [PageController::class, 'contact']],
    ['POST', '/contact',                       [PageController::class, 'sendContact']],
    ['GET',  '/privacy-policy',                [PageController::class, 'privacy']],
    ['GET',  '/terms',                         [PageController::class, 'terms']],
    ['GET',  '/login',                         [AuthController::class, 'showLogin']],
    ['POST', '/login',                         [AuthController::class, 'login']],
    ['GET',  '/register',                      [AuthController::class, 'showRegister']],
    ['POST', '/register',                      [AuthController::class, 'register']],
    ['POST', '/logout',                        [AuthController::class, 'logout']],
    ['GET',  '/forgot-password',               [AuthController::class, 'showForgotPassword']],
    ['POST', '/forgot-password',               [AuthController::class, 'forgotPassword']],
    ['GET',  '/reset-password',                [AuthController::class, 'showResetPassword']],
    ['POST', '/reset-password',                [AuthController::class, 'resetPassword']],
    ['GET',  '/user/dashboard',                [DashboardController::class, 'index']],
    ['GET',  '/user/subscription',             [DashboardController::class, 'subscription']],
    ['GET',  '/user/keywords',                 [KeywordController::class, 'index']],
    ['POST', '/user/keywords',                 [KeywordController::class, 'store']],
    ['POST', '/user/keywords/sync',            [KeywordController::class, 'sync']],
    ['GET',  '/user/keywords/{id}',            [KeywordController::class, 'history']],
    ['POST', '/user/keywords/{id}/delete',     [KeywordController::class, 'destroy']],
    ['GET',  '/user/search-console',           [SearchConsoleController::class, 'index']],
    ['POST', '/user/search-console/connect',   [SearchConsoleController::class, 'start']],
    ['POST', '/user/search-console/map',       [SearchConsoleController::class, 'mapProperty']],
    ['POST', '/user/search-console/{id}/unmap',[SearchConsoleController::class, 'unmap']],
    ['POST', '/user/search-console/disconnect',[SearchConsoleController::class, 'disconnect']],
    ['GET',  '/oauth/google/callback',         [SearchConsoleController::class, 'callback']],
    ['GET',  '/checkout/{slug}',               [BillingController::class, 'checkout']],
    ['POST', '/checkout/{slug}/upi',           [BillingController::class, 'startUpi']],
    ['POST', '/checkout/{slug}/razorpay',      [BillingController::class, 'startRazorpay']],
    ['GET',  '/checkout/payment/{id}',         [BillingController::class, 'upiPayment']],
    ['POST', '/checkout/payment/{id}/utr',     [BillingController::class, 'submitUtr']],
    ['POST', '/checkout/razorpay/verify',      [BillingController::class, 'verifyRazorpay']],
    ['POST', '/checkout/razorpay/failed',      [BillingController::class, 'failedRazorpay']],
    ['POST', '/webhooks/razorpay',             [BillingController::class, 'webhook']],
    ['GET',  '/user/settings',                 [DashboardController::class, 'settings']],
    ['POST', '/user/settings',                 [DashboardController::class, 'updateSettings']],
    ['POST', '/user/settings/password',        [DashboardController::class, 'updatePassword']],
    ['GET',  '/user/audits',                   [SeoAuditController::class, 'index']],
    ['POST', '/user/audits',                   [SeoAuditController::class, 'runFromForm']],
    ['GET',  '/user/audits/{id}',              [SeoAuditController::class, 'report']],
    ['POST', '/user/websites/{id}/audit',      [SeoAuditController::class, 'run']],
    ['GET',  '/user/websites',                 [WebsiteController::class, 'myWebsites']],
    ['GET',  '/user/websites/{id}/edit',       [WebsiteController::class, 'edit']],
    ['POST', '/user/websites/{id}/update',     [WebsiteController::class, 'update']],
    ['POST', '/user/websites/{id}/delete',     [WebsiteController::class, 'destroy']],
    ['GET',  '/admin',                         [AdminController::class, 'index']],
    ['GET',  '/admin/websites',                [AdminController::class, 'websites']],
    ['GET',  '/admin/websites/{id}',           [AdminController::class, 'websiteDetails']],
    ['POST', '/admin/websites/{id}/approve',   [AdminController::class, 'approveWebsite']],
    ['POST', '/admin/websites/{id}/reject',    [AdminController::class, 'rejectWebsite']],
    ['POST', '/admin/websites/{id}/request-changes', [AdminController::class, 'requestChangesWebsite']],
    ['GET',  '/admin/payments',                [AdminController::class, 'payments']],
    ['POST', '/admin/payments/{id}/approve',   [AdminController::class, 'approvePayment']],
    ['POST', '/admin/payments/{id}/reject',    [AdminController::class, 'rejectPayment']],
    ['GET',  '/admin/payment-settings',        [AdminController::class, 'paymentSettings']],
    ['POST', '/admin/payment-settings',        [AdminController::class, 'updatePaymentSettings']],
    ['GET',  '/admin/users',                   [AdminController::class, 'users']],
    ['GET',  '/admin/users/{id}',              [AdminController::class, 'userDetails']],
    ['POST', '/admin/users/{id}/status',       [AdminController::class, 'updateUserStatus']],
    ['POST', '/admin/users/{id}/role',         [AdminController::class, 'updateUserRole']],
    ['POST', '/admin/websites/{id}/feature',   [AdminController::class, 'featureWebsite']],
    ['POST', '/admin/websites/{id}/suspend',   [AdminController::class, 'suspendWebsite']],
    ['POST', '/admin/websites/{id}/unsuspend', [AdminController::class, 'unsuspendWebsite']],
    ['GET',  '/admin/featured',                [AdminController::class, 'featured']],
    ['GET',  '/admin/categories',              [AdminController::class, 'categories']],
    ['POST', '/admin/categories',              [AdminController::class, 'storeCategory']],
    ['POST', '/admin/categories/{id}/update',  [AdminController::class, 'updateCategory']],
    ['POST', '/admin/categories/{id}/delete',  [AdminController::class, 'deleteCategory']],
    ['GET',  '/admin/plans',                   [AdminController::class, 'plans']],
    ['GET',  '/admin/plans/{id}/edit',         [AdminController::class, 'editPlan']],
    ['POST', '/admin/plans/{id}/update',       [AdminController::class, 'updatePlan']],
    ['GET',  '/admin/subscriptions',           [AdminController::class, 'subscriptions']],
    ['GET',  '/admin/blog',                    [AdminController::class, 'blog']],
    ['GET',  '/admin/blog/new',                [AdminController::class, 'createBlogPost']],
    ['POST', '/admin/blog',                    [AdminController::class, 'storeBlogPost']],
    ['GET',  '/admin/blog/{id}/edit',          [AdminController::class, 'editBlogPost']],
    ['POST', '/admin/blog/{id}/update',        [AdminController::class, 'updateBlogPost']],
    ['POST', '/admin/blog/{id}/delete',        [AdminController::class, 'deleteBlogPost']],
    ['POST', '/admin/blog-categories',         [AdminController::class, 'storeBlogCategory']],
    ['POST', '/admin/blog-categories/{id}/delete', [AdminController::class, 'deleteBlogCategory']],
    ['GET',  '/admin/messages',                [AdminController::class, 'messages']],
    ['GET',  '/admin/messages/{id}',           [AdminController::class, 'messageDetails']],
    ['POST', '/admin/messages/{id}/status',    [AdminController::class, 'updateMessageStatus']],
    ['POST', '/admin/messages/{id}/delete',    [AdminController::class, 'deleteMessage']],
    ['GET',  '/admin/reviews',                 [AdminController::class, 'reviews']],
    ['POST', '/admin/reviews/{id}/status',     [AdminController::class, 'updateReviewStatus']],
    ['POST', '/admin/reviews/{id}/delete',     [AdminController::class, 'deleteReview']],
    ['GET',  '/admin/logs',                    [AdminController::class, 'logs']],
    ['GET',  '/admin/settings',                [AdminController::class, 'settings']],
    ['POST', '/admin/settings/api-keys',       [AdminController::class, 'updateApiKeys']],
    ['POST', '/admin/settings/api-test',       [AdminController::class, 'testApi']],
];

foreach ($routes as [$routeMethod, $pattern, $handler]) {
    if ($routeMethod !== $method) {
        continue;
    }
    $regex = '#^' . preg_replace('/\{[a-z_]+\}/', '([a-z0-9-]+)', $pattern) . '$#';
    if (preg_match($regex, $path, $matches)) {
        array_shift($matches);
        [$class, $action] = $handler;
        (new $class())->$action(...$matches);
        exit;
    }
}

abort(404, 'The page you are looking for could not be found.');
