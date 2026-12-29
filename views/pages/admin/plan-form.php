<section class="rg-section pt-2">
    <div class="container" style="max-width:820px">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1">Edit Plan: <?= e($plan['name']) ?></h1>
        <p class="rg-muted">Slug <code><?= e($plan['slug']) ?></code> cannot be changed.</p>

        <form method="post" action="/admin/plans/<?= (int) $plan['id'] ?>/update" class="rg-card">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="plan-name">Plan Name</label>
                    <input class="form-control" id="plan-name" name="name" required maxlength="100"
                           value="<?= e($plan['name']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="plan-price">Price (₹)</label>
                    <input class="form-control" id="plan-price" name="price" type="number"
                           step="0.01" min="0" required value="<?= e($plan['price']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="plan-period">Billing Period</label>
                    <select class="form-select" id="plan-period" name="billing_period">
                        <?php foreach (['free' => 'Free', 'month' => 'Monthly', 'year' => 'Yearly', 'one_time' => 'One-time'] as $value => $label): ?>
                            <option value="<?= e($value) ?>"
                                <?= $plan['billing_period'] === $value ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="plan-description">Description</label>
                    <input class="form-control" id="plan-description" name="description" maxlength="500"
                           value="<?= e($plan['description'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="plan-duration">Duration Days</label>
                    <input class="form-control" id="plan-duration" name="duration_days" type="number"
                           min="1" value="<?= e($plan['duration_days'] ?? '') ?>"
                           placeholder="e.g. 7 for Featured">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="plan-websites">Max Websites</label>
                    <input class="form-control" id="plan-websites" name="max_websites" type="number"
                           min="0" required value="<?= (int) $plan['max_websites'] ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="plan-keywords">Max Keywords</label>
                    <input class="form-control" id="plan-keywords" name="max_keywords" type="number"
                           min="0" required value="<?= (int) $plan['max_keywords'] ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="plan-credits">Featured Credits</label>
                    <input class="form-control" id="plan-credits" name="featured_credits" type="number"
                           min="0" required value="<?= (int) $plan['featured_credits'] ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="plan-features">
                        Features (one per line, shown on the pricing card)
                    </label>
                    <textarea class="form-control" id="plan-features" name="features" rows="5"><?= e(implode("\n", $plan['features_list'] ?? [])) ?></textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="plan-sort">Sort Order</label>
                    <input class="form-control" id="plan-sort" name="sort_order" type="number"
                           value="<?= (int) $plan['sort_order'] ?>">
                </div>
                <div class="col-md-9 d-flex align-items-end gap-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="plan-popular"
                               name="is_popular" value="1" <?= !empty($plan['is_popular']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="plan-popular">Most Popular badge</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="plan-active"
                               name="is_active" value="1" <?= !empty($plan['is_active']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="plan-active">Active (visible &amp; purchasable)</label>
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-rg-primary" type="submit">
                    <i class="bi bi-save me-1"></i>Save Plan
                </button>
                <a class="btn btn-rg-outline" href="/admin/plans">Back to Plans</a>
            </div>
        </form>
    </div>
</section>
