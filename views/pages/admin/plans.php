<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1"><i class="bi bi-tag me-2"></i>Pricing Plans</h1>
        <p class="rg-muted">
            Prices and limits apply immediately to the pricing page, checkout and
            plan allowances. Existing subscriptions keep their end dates.
        </p>
        <div class="row g-3">
            <?php foreach ($plans as $plan): ?>
                <div class="col-md-6 col-lg-3">
                    <article class="rg-card h-100">
                        <h2 class="h6">
                            <?= e($plan['name']) ?>
                            <?php if (!empty($plan['is_popular'])): ?>
                                <span class="badge text-bg-primary ms-1">Popular</span>
                            <?php endif; ?>
                            <?php if (empty($plan['is_active'])): ?>
                                <span class="badge text-bg-secondary ms-1">Inactive</span>
                            <?php endif; ?>
                        </h2>
                        <p class="mb-1">
                            <strong><?= e(money_inr($plan['price'])) ?></strong>
                            <span class="rg-muted small">
                                / <?= e(str_replace('_', ' ', $plan['billing_period'])) ?>
                                <?php if (!empty($plan['duration_days'])): ?>
                                    (<?= (int) $plan['duration_days'] ?> days)
                                <?php endif; ?>
                            </span>
                        </p>
                        <ul class="rg-muted small ps-3">
                            <li><?= (int) $plan['max_websites'] ?> website listing(s)</li>
                            <li><?= (int) $plan['max_keywords'] ?> tracked keyword(s)</li>
                            <li><?= (int) $plan['featured_credits'] ?> featured credit(s)</li>
                        </ul>
                        <a class="btn btn-rg-outline btn-sm mt-auto"
                           href="/admin/plans/<?= (int) $plan['id'] ?>/edit">
                            <i class="bi bi-pencil me-1"></i>Edit Plan
                        </a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
