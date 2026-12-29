<?php
$adminPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '';
$adminLinks = [
    ['/admin', 'bi-speedometer2', 'Dashboard'],
    ['/admin/websites', 'bi-globe2', 'Websites'],
    ['/admin/featured', 'bi-star', 'Featured'],
    ['/admin/users', 'bi-people', 'Users'],
    ['/admin/categories', 'bi-grid', 'Categories'],
    ['/admin/plans', 'bi-tag', 'Plans'],
    ['/admin/payments', 'bi-qr-code', 'Payments'],
    ['/admin/subscriptions', 'bi-credit-card', 'Subscriptions'],
    ['/admin/blog', 'bi-journal-text', 'Blog'],
    ['/admin/messages', 'bi-envelope', 'Messages'],
    ['/admin/reviews', 'bi-star-half', 'Reviews'],
    ['/admin/logs', 'bi-list-check', 'Audit Logs'],
    ['/admin/settings', 'bi-gear', 'Settings & API Keys'],
];
?>
<nav class="rg-admin-nav mb-4" aria-label="Admin">
    <?php foreach ($adminLinks as [$url, $icon, $label]): ?>
        <a class="btn btn-sm <?= $adminPath === $url ? 'btn-rg-primary' : 'btn-rg-outline' ?>"
           href="<?= e($url) ?>">
            <i class="bi <?= e($icon) ?> me-1"></i><?= e($label) ?>
        </a>
    <?php endforeach; ?>
</nav>
