<section class="rg-section pt-2">
    <div class="container">
        <h1 class="rg-section-title">Website Categories</h1>
        <p class="rg-muted">Find websites by industry and niche.</p>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning mt-4">
                <strong>Setup required:</strong> the database is not connected yet.
                Please complete the installation described in the README.
            </div>
        <?php elseif ($categories): ?>
            <div class="row g-3 mt-2">
                <?php foreach ($categories as $category): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <a class="rg-card rg-category-card text-decoration-none h-100"
                           href="/explore?category=<?= e($category['slug']) ?>">
                            <i class="bi <?= e($category['icon'] ?: 'bi-grid') ?>"></i>
                            <strong class="text-white"><?= e($category['name']) ?></strong>
                            <span class="rg-muted small">
                                <?= number_format((int) $category['website_count']) ?> websites
                            </span>
                            <?php if (!empty($category['description'])): ?>
                                <span class="rg-muted small mt-2"><?= e($category['description']) ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="rg-empty mt-4">
                <i class="bi bi-grid"></i>
                No categories yet. Import <code>database/seed.sql</code> to add the default categories.
            </div>
        <?php endif; ?>
    </div>
</section>
