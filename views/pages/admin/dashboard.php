<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">
                    <i class="bi bi-shield-lock me-2"></i>Admin Dashboard
                </h1>
                <p class="rg-muted mb-0">Platform overview and submission review.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a class="btn btn-rg-primary" href="/admin/websites?status=pending">
                    <i class="bi bi-hourglass-split me-1"></i>Review Submissions
                    (<?= number_format((int) $counts['pending']) ?> pending)
                </a>
                <a class="btn btn-rg-outline" href="/user/dashboard">My Dashboard</a>
            </div>
        </div>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet.
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <?php
            $cards = [
                ['bi-people', $counts['users'], 'Total Users'],
                ['bi-globe2', $counts['websites'], 'Total Websites'],
                ['bi-hourglass-split', $counts['pending'], 'Pending Approvals'],
                ['bi-patch-check', $counts['approved'], 'Approved Listings'],
                ['bi-star', $counts['featured'], 'Featured Listings'],
                ['bi-qr-code', $counts['pending_payments'], 'Payments to Verify'],
                ['bi-credit-card', $counts['active_subscriptions'], 'Active Subscriptions'],
                ['bi-cash-coin', $counts['revenue_total'], 'Total Revenue (₹)'],
                ['bi-clipboard2-pulse', $counts['audits'], 'SEO Audits Run'],
                ['bi-graph-up', $counts['keywords'], 'Keywords Tracked'],
                ['bi-envelope', $counts['messages_unread'], 'Unread Messages'],
                ['bi-journal-text', $counts['blog_published'], 'Published Blog Posts'],
            ];
            foreach ($cards as [$icon, $value, $label]):
            ?>
                <div class="col-6 col-lg-3">
                    <article class="rg-card rg-dash-stat h-100">
                        <i class="bi <?= e($icon) ?>"></i>
                        <strong><?= number_format((int) $value) ?></strong>
                        <span class="rg-muted"><?= e($label) ?></span>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($pendingWebsites)): ?>
            <div class="rg-card mt-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h2 class="h6 mb-0">Latest Pending Submissions</h2>
                    <a class="btn btn-rg-outline btn-sm" href="/admin/websites?status=pending">
                        View Full Queue
                    </a>
                </div>
                <ul class="list-group list-group-flush">
                    <?php foreach ($pendingWebsites as $pending): ?>
                        <li class="list-group-item bg-transparent text-light d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <span>
                                <strong><?= e($pending['name']) ?></strong>
                                <span class="rg-muted small">· <?= e($pending['domain']) ?>
                                    · <?= e($pending['owner_email'] ?? '') ?></span>
                            </span>
                            <a class="btn btn-rg-primary btn-sm"
                               href="/admin/websites/<?= (int) $pending['id'] ?>">Review</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row g-3 mt-2">
            <?php
            $modules = [
                ['bi-globe2', 'Manage Websites', 'Approve, reject, feature or suspend submissions.', null, '/admin/websites?status=pending'],
                ['bi-people', 'Manage Users', 'View users, change roles, suspend accounts.', null, '/admin/users'],
                ['bi-grid', 'Categories', 'Create and organise directory categories.', null, '/admin/categories'],
                ['bi-tag', 'Pricing Plans', 'Edit plan prices, limits and features.', null, '/admin/plans'],
                ['bi-qr-code', 'Payments & UPI Settings', 'Verify UPI payments and manage your QR code.', null, '/admin/payments'],
                ['bi-credit-card', 'Subscriptions', 'Review active and expired subscriptions.', null, '/admin/subscriptions'],
                ['bi-journal-text', 'Blog Management', 'Create and publish articles with SEO fields.', null, '/admin/blog'],
                ['bi-envelope', 'Contact Messages', 'Read and manage contact form messages.', null, '/admin/messages'],
                ['bi-star-half', 'Reviews', 'Moderate genuine user reviews.', null, '/admin/reviews'],
                ['bi-list-check', 'Audit Logs', 'Review administrator activity.', null, '/admin/logs'],
                ['bi-gear', 'Settings & API Keys', 'Enter PageSpeed, Google and Razorpay keys here.', null, '/admin/settings'],
                ['bi-star', 'Featured Listings', 'See and manage homepage featured placements.', null, '/admin/featured'],
            ];
            foreach ($modules as [$icon, $name, $text, $phase, $url]):
            ?>
                <div class="col-md-6 col-lg-4">
                    <article class="rg-card rg-tool-card h-100">
                        <i class="bi <?= e($icon) ?>"></i>
                        <h2 class="h6">
                            <?php if ($url): ?>
                                <a class="rg-card-title" href="<?= e($url) ?>"><?= e($name) ?></a>
                            <?php else: ?>
                                <?= e($name) ?>
                            <?php endif; ?>
                            <?php if ($phase): ?>
                                <span class="badge rg-badge-category ms-1"><?= e($phase) ?></span>
                            <?php endif; ?>
                        </h2>
                        <p class="rg-muted small mb-0"><?= e($text) ?></p>
                        <?php if ($url): ?>
                            <a class="btn btn-rg-outline btn-sm mt-3" href="<?= e($url) ?>">
                                Open <?= e($name) ?>
                            </a>
                        <?php endif; ?>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
