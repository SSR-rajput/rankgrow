<?php /** Expects $website row. */ ?>
<div class="col-md-6 col-lg-4">
    <article class="rg-card h-100">
        <div class="d-flex align-items-start gap-3">
            <?php if (!empty($website['logo_path'])): ?>
                <img src="<?= e($website['logo_path']) ?>" alt="<?= e($website['name']) ?> logo"
                     class="rg-site-logo" loading="lazy">
            <?php else: ?>
                <span class="rg-site-logo rg-site-logo-fallback" aria-hidden="true">
                    <?= e(mb_strtoupper(mb_substr($website['name'], 0, 1))) ?>
                </span>
            <?php endif; ?>
            <div class="min-w-0">
                <h3 class="h6 mb-1 text-truncate">
                    <a class="rg-card-title" href="/website/<?= e($website['slug']) ?>">
                        <?= e($website['name']) ?>
                    </a>
                </h3>
                <span class="rg-muted small text-truncate d-block">
                    <?= e(parse_url($website['url'], PHP_URL_HOST) ?: $website['url']) ?>
                </span>
            </div>
            <?php if (!empty($website['is_featured'])): ?>
                <span class="badge rg-badge-sponsored ms-auto">Sponsored</span>
            <?php endif; ?>
        </div>
        <p class="rg-muted small mt-3 mb-3 rg-clamp-2">
            <?= e($website['short_description'] ?? '') ?>
        </p>
        <div class="d-flex align-items-center justify-content-between mt-auto">
            <?php if (!empty($website['category_name'])): ?>
                <a class="badge rg-badge-category text-decoration-none"
                   href="/explore?category=<?= e($website['category_slug']) ?>">
                    <?= e($website['category_name']) ?>
                </a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <span class="rg-muted small">
                <i class="bi bi-eye me-1"></i><?= number_format((int) $website['views_count']) ?>
                <?php if (!empty($website['is_verified'])): ?>
                    <span class="ms-2 text-info" title="Verified listing">
                        <i class="bi bi-patch-check-fill"></i> Verified
                    </span>
                <?php endif; ?>
            </span>
        </div>
    </article>
</div>
