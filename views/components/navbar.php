<?php $user = current_user(); $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH); ?>
<nav class="navbar navbar-expand-lg rg-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand rg-brand" href="/">
            <span class="rg-logo"><i class="bi bi-graph-up-arrow"></i></span>
            Rank<span class="rg-brand-accent">Grow</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#rgNav" aria-controls="rgNav" aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="rgNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <?php
                $links = [
                    ['/', 'Home'], ['/explore', 'Explore'], ['/categories', 'Categories'],
                    ['/seo-tools', 'SEO Tools'], ['/pricing', 'Pricing'], ['/blog', 'Blog'],
                ];
                foreach ($links as [$url, $label]):
                ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPath === $url ? 'active' : '' ?>"
                           href="<?= e($url) ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a class="btn btn-rg-primary btn-sm" href="/submit-website">
                    <i class="bi bi-plus-circle me-1"></i>Submit Website
                </a>
                <?php if ($user): ?>
                    <div class="dropdown">
                        <button class="btn btn-rg-outline btn-sm dropdown-toggle" type="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i><?= e($user['name']) ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end rg-dropdown">
                            <li><a class="dropdown-item" href="/user/dashboard">
                                <i class="bi bi-speedometer2 me-2"></i>My Dashboard</a></li>
                            <li><a class="dropdown-item" href="/user/websites">
                                <i class="bi bi-globe2 me-2"></i>My Websites</a></li>
                            <li><a class="dropdown-item" href="/user/audits">
                                <i class="bi bi-clipboard2-pulse me-2"></i>SEO Audits</a></li>
                            <li><a class="dropdown-item" href="/user/keywords">
                                <i class="bi bi-graph-up me-2"></i>Keyword Tracking</a></li>
                            <li><a class="dropdown-item" href="/user/subscription">
                                <i class="bi bi-credit-card me-2"></i>Subscription</a></li>
                            <li><a class="dropdown-item" href="/user/settings">
                                <i class="bi bi-gear me-2"></i>Account Settings</a></li>
                            <?php if (is_admin()): ?>
                                <li><a class="dropdown-item" href="/admin">
                                    <i class="bi bi-shield-lock me-2"></i>Admin Panel</a></li>
                                <li><a class="dropdown-item" href="/admin/websites?status=pending">
                                    <i class="bi bi-hourglass-split me-2"></i>Review Submissions</a></li>
                                <li><a class="dropdown-item" href="/admin/payments">
                                    <i class="bi bi-qr-code me-2"></i>Payments</a></li>
                                <li><a class="dropdown-item" href="/admin/settings">
                                    <i class="bi bi-gear me-2"></i>Settings &amp; API Keys</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="/logout">
                                    <?= csrf_field() ?>
                                    <button class="dropdown-item" type="submit">
                                        <i class="bi bi-box-arrow-right me-2"></i>Log Out
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="btn btn-rg-outline btn-sm" href="/login">Log In</a>
                    <a class="btn btn-light btn-sm fw-semibold" href="/register">Get Started Free</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
