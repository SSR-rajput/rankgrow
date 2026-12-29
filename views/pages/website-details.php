<?php
$host = parse_url($website['url'], PHP_URL_HOST) ?: $website['url'];
$rel = !empty($website['is_featured']) ? 'sponsored nofollow noopener' : 'ugc nofollow noopener';
?>
<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => $website['name'],
    'url' => $website['url'],
    'description' => $website['short_description'] ?? '',
], JSON_UNESCAPED_SLASHES) ?>
</script>
<section class="rg-section pt-2">
    <div class="container">
        <div class="rg-card">
            <div class="d-flex align-items-start gap-3 flex-wrap">
                <?php if (!empty($website['logo_path'])): ?>
                    <img src="<?= e($website['logo_path']) ?>" alt="<?= e($website['name']) ?> logo"
                         class="rg-site-logo" style="width:72px;height:72px">
                <?php else: ?>
                    <span class="rg-site-logo rg-site-logo-fallback" style="width:72px;height:72px;font-size:1.8rem" aria-hidden="true">
                        <?= e(mb_strtoupper(mb_substr($website['name'], 0, 1))) ?>
                    </span>
                <?php endif; ?>
                <div class="flex-grow-1">
                    <h1 class="h3 mb-1">
                        <?= e($website['name']) ?>
                        <?php if (!empty($website['is_verified'])): ?>
                            <span class="text-info fs-5" title="Verified listing">
                                <i class="bi bi-patch-check-fill"></i>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($website['is_featured'])): ?>
                            <span class="badge rg-badge-sponsored align-middle">Sponsored</span>
                        <?php endif; ?>
                    </h1>
                    <p class="rg-muted mb-2"><?= e($host) ?></p>
                    <?php if (!empty($website['category_name'])): ?>
                        <a class="badge rg-badge-category text-decoration-none"
                           href="/explore?category=<?= e($website['category_slug']) ?>">
                            <?= e($website['category_name']) ?>
                        </a>
                    <?php endif; ?>
                </div>
                <a class="btn btn-rg-primary" href="<?= e($website['url']) ?>"
                   target="_blank" rel="<?= e($rel) ?>">
                    Visit Website <i class="bi bi-box-arrow-up-right ms-1"></i>
                </a>
            </div>

            <?php if (!empty($website['screenshot_path'])): ?>
                <img src="<?= e($website['screenshot_path']) ?>"
                     alt="Screenshot of <?= e($website['name']) ?>"
                     class="img-fluid rounded mt-4" loading="lazy">
            <?php endif; ?>

            <h2 class="h5 mt-4">About this website</h2>
            <p class="rg-muted"><?= nl2br(e($website['long_description'] ?: $website['short_description'] ?? '')) ?></p>

            <?php if (!empty($website['keywords'])): ?>
                <h2 class="h5 mt-4">Keywords</h2>
                <p class="mb-0">
                    <?php foreach (explode(',', $website['keywords']) as $keyword): ?>
                        <a class="badge rg-badge-category text-decoration-none me-1"
                           href="/explore?q=<?= e(urlencode(trim($keyword))) ?>">
                            <?= e(trim($keyword)) ?>
                        </a>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>

            <div class="row g-3 mt-2">
                <div class="col-6 col-md-3">
                    <span class="rg-muted small d-block">Listing Type</span>
                    <strong><?= !empty($website['is_featured']) ? 'Featured' : 'Standard' ?></strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="rg-muted small d-block">Verification</span>
                    <strong><?= !empty($website['is_verified']) ? 'Verified' : 'Not verified' ?></strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="rg-muted small d-block">Listed On</span>
                    <strong><?= e(date('d M Y', strtotime($website['approved_at'] ?: $website['created_at']))) ?></strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="rg-muted small d-block">Views</span>
                    <strong><?= number_format((int) $website['views_count']) ?></strong>
                </div>
            </div>
        </div>

        <?php if (!empty($related)): ?>
            <h2 class="rg-section-title h4 mt-5 mb-3">Related Websites</h2>
            <div class="row g-3">
                <?php foreach ($related as $website): ?>
                    <?php require BASE_PATH . '/views/components/website-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
