<section class="rg-section pt-2">
    <div class="container">
        <h1 class="rg-section-title">Explore Websites</h1>
        <p class="rg-muted">Browse approved websites in the RankGrow directory.</p>

        <form method="get" action="/explore" class="row g-2 my-4" role="search">
            <div class="col-md-5">
                <input type="search" name="q" class="form-control"
                       placeholder="Search by name or keyword…"
                       value="<?= e($query) ?>" aria-label="Search websites">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select" aria-label="Filter by category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category['slug']) ?>"
                            <?= $selectedCategory === $category['slug'] ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="sort" class="form-select" aria-label="Sort websites">
                    <?php
                    $sortOptions = [
                        'featured' => 'Featured First',
                        'newest' => 'Newest First',
                        'popular' => 'Most Viewed',
                        'name' => 'Name A–Z',
                    ];
                    foreach ($sortOptions as $value => $label):
                    ?>
                        <option value="<?= e($value) ?>"
                            <?= ($selectedSort ?? 'featured') === $value ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-rg-primary w-100" type="submit">
                    <i class="bi bi-search me-1"></i>Search
                </button>
            </div>
        </form>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet.
                Please complete the installation described in the README.
            </div>
        <?php elseif ($websites): ?>
            <p class="rg-muted small"><?= number_format((int) ($pagination['total'] ?? count($websites))) ?> website(s) found.</p>
            <div class="row g-3">
                <?php foreach ($websites as $website): ?>
                    <?php require BASE_PATH . '/views/components/website-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?= pagination_links($pagination) ?>
        <?php else: ?>
            <div class="rg-empty">
                <i class="bi bi-search"></i>
                No websites match your search yet.
                <a href="/submit-website">Submit your website</a> to be listed here,
                or <a href="/explore">clear the filters</a>.
            </div>
        <?php endif; ?>
    </div>
</section>
