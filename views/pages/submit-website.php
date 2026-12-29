<section class="rg-section pt-2">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <h1 class="rg-section-title">Submit Your Website</h1>
                <p class="rg-muted">
                    Get listed in the RankGrow directory and reach people searching
                    for websites like yours.
                </p>

                <div class="row g-3 my-4">
                    <?php
                    $steps = [
                        ['bi-send', '1. Submit your website', 'Add your URL, description, category and logo below.'],
                        ['bi-hourglass-split', '2. Pending Approval', 'Our team reviews every submission for quality and relevance.'],
                        ['bi-patch-check', '3. Go live', 'Approved websites appear in Explore, categories and search.'],
                    ];
                    foreach ($steps as [$icon, $name, $text]):
                    ?>
                        <div class="col-md-4">
                            <article class="rg-card rg-tool-card h-100">
                                <i class="bi <?= e($icon) ?>"></i>
                                <h2 class="h6"><?= e($name) ?></h2>
                                <p class="rg-muted small mb-0"><?= e($text) ?></p>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="rg-card">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <h2 class="h5 mb-0">Website Details</h2>
                        <?php if ($isAdmin): ?>
                            <span class="badge rg-badge-category">Admin account — no listing limit</span>
                        <?php else: ?>
                            <span class="badge rg-badge-category">
                                <?= e($plan['name'] ?? 'Free') ?> plan:
                                <?= (int) $usedListings ?> of <?= (int) $maxListings ?> listing<?= (int) $maxListings === 1 ? '' : 's' ?> used
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (!$isAdmin && $usedListings >= $maxListings): ?>
                        <div class="alert alert-warning">
                            <strong>Listing limit reached.</strong>
                            Your <?= e($plan['name'] ?? 'Free') ?> plan includes
                            <?= (int) $maxListings ?> website listing<?= (int) $maxListings === 1 ? '' : 's' ?>.
                            <a href="/pricing">View plans</a> to add more websites, or manage your
                            existing submissions under <a href="/user/websites">My Websites</a>.
                        </div>
                    <?php endif; ?>

                    <?php require BASE_PATH . '/views/components/website-form.php'; ?>
                </div>
            </div>
        </div>
    </div>
</section>
