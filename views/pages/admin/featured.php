<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1"><i class="bi bi-star me-2"></i>Featured Listings</h1>
        <p class="rg-muted">
            Featured listings appear on the homepage with a Sponsored label.
            Feature or unfeature a listing from its review page.
        </p>
        <?php if ($featured): ?>
            <div class="rg-card p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr><th>Website</th><th>Owner</th><th>Status</th><th>Featured Until</th><th></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($featured as $website): ?>
                            <tr>
                                <td>
                                    <strong><?= e($website['name']) ?></strong><br>
                                    <span class="rg-muted small"><?= e($website['domain']) ?></span>
                                </td>
                                <td class="small"><?= e($website['owner_email'] ?? '') ?></td>
                                <td><?= website_status_badge($website['status']) ?></td>
                                <td class="small">
                                    <?= !empty($website['featured_until'])
                                        ? e(date('d M Y', strtotime($website['featured_until'])))
                                        : 'Until removed' ?>
                                </td>
                                <td class="text-end">
                                    <form method="post"
                                          action="/admin/websites/<?= (int) $website['id'] ?>/feature"
                                          class="d-inline"
                                          data-confirm="Remove featured placement from this listing?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="featured" value="0">
                                        <button class="btn btn-outline-danger btn-sm" type="submit">
                                            Unfeature
                                        </button>
                                    </form>
                                    <a class="btn btn-rg-outline btn-sm"
                                       href="/admin/websites/<?= (int) $website['id'] ?>">Review</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="rg-empty mt-4">
                <i class="bi bi-star"></i>
                No featured listings right now. Approve a listing, then feature it
                from its review page — or users can buy Featured Promotion.
            </div>
        <?php endif; ?>
    </div>
</section>
