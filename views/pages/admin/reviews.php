<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1"><i class="bi bi-star-half me-2"></i>Reviews</h1>
        <p class="rg-muted">Moderate genuine user reviews. Only approved reviews can be shown publicly.</p>

        <ul class="nav nav-pills rg-pills my-3">
            <?php foreach (['pending' => 'Pending', 'approved' => 'Approved',
                            'rejected' => 'Rejected', 'all' => 'All'] as $value => $label): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $selectedStatus === $value ? 'active' : '' ?>"
                       href="/admin/reviews?status=<?= e($value) ?>">
                        <?= e($label) ?>
                        <?php if ($value !== 'all'): ?>
                            (<?= (int) ($statusCounts[$value] ?? 0) ?>)
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if ($reviews): ?>
            <div class="row g-3">
                <?php foreach ($reviews as $review): ?>
                    <div class="col-md-6">
                        <article class="rg-card h-100">
                            <div class="d-flex justify-content-between gap-2 flex-wrap">
                                <strong><?= e($review['title'] ?: 'Review') ?></strong>
                                <span class="badge <?= $review['status'] === 'approved' ? 'text-bg-success' : ($review['status'] === 'pending' ? 'text-bg-warning' : 'text-bg-danger') ?>">
                                    <?= e(ucfirst($review['status'])) ?>
                                </span>
                            </div>
                            <p class="text-warning mb-1" aria-label="<?= (int) $review['rating'] ?> out of 5 stars">
                                <?= str_repeat('★', (int) $review['rating']) ?><?= str_repeat('☆', 5 - (int) $review['rating']) ?>
                            </p>
                            <p class="rg-muted small"><?= e($review['body']) ?></p>
                            <p class="rg-muted small">
                                By <?= e($review['user_name']) ?> (<?= e($review['user_email']) ?>)
                                <?php if (!empty($review['website_name'])): ?>
                                    · for <?= e($review['website_name']) ?>
                                <?php endif; ?>
                                · <?= e(time_ago($review['created_at'])) ?>
                            </p>
                            <div class="d-flex gap-2 flex-wrap mt-auto">
                                <?php foreach (['approved' => 'Approve', 'rejected' => 'Reject', 'pending' => 'Move to Pending'] as $value => $label): ?>
                                    <?php if ($review['status'] !== $value): ?>
                                        <form method="post" class="d-inline"
                                              action="/admin/reviews/<?= (int) $review['id'] ?>/status">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm <?= $value === 'approved' ? 'btn-rg-primary' : 'btn-rg-outline' ?>"
                                                    type="submit" name="status" value="<?= e($value) ?>">
                                                <?= e($label) ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <form method="post" class="d-inline"
                                      action="/admin/reviews/<?= (int) $review['id'] ?>/delete"
                                      data-confirm="Delete this review permanently?">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                                </form>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <?= pagination_links($pagination) ?>
        <?php else: ?>
            <div class="rg-empty mt-4">
                <i class="bi bi-star-half"></i>
                No reviews in this state. Reviews are never fabricated — this
                list fills only when real users write reviews.
            </div>
        <?php endif; ?>
    </div>
</section>
