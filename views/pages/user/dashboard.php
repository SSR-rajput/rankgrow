<section class="rg-section pt-2">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">My Dashboard</h1>
                <p class="rg-muted mb-0">
                    Welcome, <?= e($user['name']) ?> (<?= e($user['email']) ?>)
                </p>
            </div>
            <a class="btn btn-rg-primary" href="/submit-website">
                <i class="bi bi-plus-circle me-1"></i>Submit New Website
            </a>
        </div>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet.
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <article class="rg-card rg-dash-stat h-100">
                    <i class="bi bi-globe2"></i>
                    <strong><?= number_format($myWebsites) ?></strong>
                    <span class="rg-muted">My Websites
                        (<?= number_format($approvedWebsites ?? 0) ?> approved,
                        <?= number_format($pendingWebsites ?? 0) ?> pending)</span>
                </article>
            </div>
            <div class="col-6 col-lg-3">
                <article class="rg-card rg-dash-stat h-100">
                    <i class="bi bi-clipboard2-pulse"></i>
                    <strong><?= number_format($auditCount ?? 0) ?></strong>
                    <span class="rg-muted">SEO Audit Reports
                        <?= ($latestScore ?? null) !== null
                            ? '· latest score ' . (int) $latestScore . '/100'
                            : '· no audit yet' ?></span>
                </article>
            </div>
            <div class="col-6 col-lg-3">
                <article class="rg-card rg-dash-stat h-100">
                    <i class="bi bi-graph-up"></i>
                    <strong><?= number_format($keywordCount ?? 0) ?></strong>
                    <span class="rg-muted">Tracked Keywords
                        (<?= number_format($keywordCount ?? 0) ?> of <?= number_format($keywordLimit ?? 3) ?> used)</span>
                </article>
            </div>
            <div class="col-6 col-lg-3">
                <article class="rg-card rg-dash-stat h-100">
                    <i class="bi bi-gem"></i>
                    <strong><?= e($plan['name'] ?? 'Free') ?></strong>
                    <span class="rg-muted">Current Plan ·
                        <?= (int) ($usedListings ?? 0) ?> of <?= (int) ($maxListings ?? 1) ?> listings used</span>
                </article>
            </div>
        </div>

        <div class="row g-3 mt-2">
            <?php
            $modules = [
                ['bi-globe2', 'My Websites', 'Manage your submitted websites and listing status.', null, '/user/websites'],
                ['bi-clipboard2-pulse', 'SEO Audit Reports', 'Run audits and review improvement suggestions.', null, '/user/audits'],
                ['bi-graph-up', 'Keyword Tracking', 'Search Console performance for your verified websites.', null, '/user/keywords'],
                ['bi-credit-card', 'Subscription & Payments', 'Plan details, usage and payment history. Pay with UPI QR code.', null, '/user/subscription'],
                ['bi-gear', 'Account Settings', 'Update your name, email and password.', null, '/user/settings'],
            ];
            foreach ($modules as [$icon, $name, $text, $phase, $url]):
            ?>
                <div class="col-md-6">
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

        <?php if (!empty($latestAudits)): ?>
            <div class="rg-card mt-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h2 class="h6 mb-0">Latest SEO Audits</h2>
                    <a class="small" href="/user/audits">View all audits</a>
                </div>
                <ul class="list-unstyled mb-0 mt-2">
                    <?php foreach ($latestAudits as $audit): ?>
                        <li class="d-flex justify-content-between flex-wrap gap-2 py-2 border-bottom">
                            <span>
                                <?= e($audit['website_name'] ?? $audit['url']) ?> —
                                <?php if ($audit['status'] === 'completed' && $audit['score'] !== null): ?>
                                    score <?= (int) $audit['score'] ?>/100
                                <?php else: ?>
                                    <?= e(ucfirst($audit['status'])) ?>
                                <?php endif; ?>
                                <span class="rg-muted small">
                                    · <?= e(date('d M Y', strtotime($audit['created_at']))) ?>
                                </span>
                            </span>
                            <a href="/user/audits/<?= (int) $audit['id'] ?>">View report</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="rg-card mt-4">
            <h2 class="h6">Account</h2>
            <p class="rg-muted small mb-3">
                Signed in as <?= e($user['name']) ?> · <?= e($user['email']) ?> ·
                Role: <?= e(ucfirst($user['role'])) ?>
            </p>
            <div class="d-flex gap-2 flex-wrap">
                <a class="btn btn-rg-outline btn-sm" href="/user/settings">Account Settings</a>
                <a class="btn btn-rg-outline btn-sm" href="/pricing">View Plans</a>
                <a class="btn btn-rg-outline btn-sm" href="/explore">Explore Directory</a>
                <form method="post" action="/logout" class="d-inline">
                    <?= csrf_field() ?>
                    <button class="btn btn-rg-outline btn-sm" type="submit">
                        <i class="bi bi-box-arrow-right me-1"></i>Log Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
