<?php /** Expects $plan row with features_list. */ ?>
<div class="col-md-6 col-lg-3">
    <article class="rg-card rg-price-card h-100 <?= !empty($plan['is_popular']) ? 'rg-price-popular' : '' ?>">
        <?php if (!empty($plan['is_popular'])): ?>
            <span class="badge rg-badge-popular">Most Popular</span>
        <?php endif; ?>
        <h3 class="h5"><?= e($plan['name']) ?></h3>
        <p class="rg-muted small"><?= e($plan['description'] ?? '') ?></p>
        <p class="rg-price">
            <?= e(money_inr($plan['price'])) ?>
            <span class="rg-muted fs-6">
                / <?= $plan['billing_period'] === 'one_time'
                    ? (int) $plan['duration_days'] . ' days'
                    : e($plan['billing_period']) ?>
            </span>
        </p>
        <ul class="list-unstyled rg-feature-list">
            <?php foreach ($plan['features_list'] as $feature): ?>
                <li><i class="bi bi-check-circle-fill"></i><?= e($feature) ?></li>
            <?php endforeach; ?>
        </ul>
        <?php if ((float) $plan['price'] > 0): ?>
            <a class="btn <?= !empty($plan['is_popular']) ? 'btn-rg-primary' : 'btn-rg-outline' ?> w-100 mt-auto"
               href="<?= current_user() ? '/checkout/' . e($plan['slug']) : '/login' ?>">
                <?= $plan['billing_period'] === 'one_time' ? 'Promote My Website' : 'Buy ' . e($plan['name']) ?>
            </a>
        <?php elseif (current_user()): ?>
            <a class="btn btn-rg-outline w-100 mt-auto" href="/user/dashboard">Go to Dashboard</a>
        <?php else: ?>
            <a class="btn btn-rg-outline w-100 mt-auto" href="/register">Get Started Free</a>
        <?php endif; ?>
    </article>
</div>
