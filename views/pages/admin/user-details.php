<section class="rg-section pt-2">
    <div class="container" style="max-width:900px">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1"><?= e($managedUser['name']) ?></h1>
        <p class="rg-muted">
            <?= e($managedUser['email']) ?> ·
            Joined <?= e(date('d M Y', strtotime($managedUser['created_at']))) ?> ·
            <?= $managedUser['role'] === 'admin' ? 'Administrator' : 'Normal user' ?> ·
            Status: <strong><?= e(ucfirst($managedUser['status'])) ?></strong>
            <?php if ($isSelf): ?> · <span class="badge text-bg-info">This is you</span><?php endif; ?>
        </p>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="rg-card h-100">
                    <h2 class="h6">Account Status</h2>
                    <p class="rg-muted small">
                        Suspended or banned users cannot log in, and an active
                        session is ended immediately.
                    </p>
                    <form method="post" action="/admin/users/<?= (int) $managedUser['id'] ?>/status"
                          class="d-flex gap-2 flex-wrap"
                          data-confirm="Change this account status?">
                        <?= csrf_field() ?>
                        <?php foreach (['active' => 'Activate', 'suspended' => 'Suspend', 'banned' => 'Ban'] as $value => $label): ?>
                            <button class="btn btn-sm <?= $managedUser['status'] === $value ? 'btn-rg-primary' : 'btn-rg-outline' ?>"
                                    type="submit" name="status" value="<?= e($value) ?>"
                                    <?= $managedUser['status'] === $value ? 'disabled' : '' ?>>
                                <?= e($label) ?>
                            </button>
                        <?php endforeach; ?>
                    </form>
                </div>
            </div>
            <div class="col-md-6">
                <div class="rg-card h-100">
                    <h2 class="h6">Role</h2>
                    <p class="rg-muted small">
                        Administrators can access the full admin panel, including
                        payments and API keys. You cannot remove your own admin
                        role or the last admin account.
                    </p>
                    <form method="post" action="/admin/users/<?= (int) $managedUser['id'] ?>/role"
                          class="d-flex gap-2 flex-wrap"
                          data-confirm="Change this user role?">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm <?= $managedUser['role'] === 'admin' ? 'btn-rg-primary' : 'btn-rg-outline' ?>"
                                type="submit" name="role" value="admin"
                                <?= $managedUser['role'] === 'admin' ? 'disabled' : '' ?>>
                            Make Admin
                        </button>
                        <button class="btn btn-sm <?= $managedUser['role'] === 'user' ? 'btn-rg-primary' : 'btn-rg-outline' ?>"
                                type="submit" name="role" value="user"
                                <?= $managedUser['role'] === 'user' ? 'disabled' : '' ?>>
                            Remove Admin
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="rg-card mt-4">
            <h2 class="h6">Subscription</h2>
            <?php if ($subscription): ?>
                <p class="mb-0">
                    <strong><?= e($subscription['plan_name']) ?></strong>
                    <?php if (!empty($subscription['ends_at'])): ?>
                        · active until <?= e(date('d M Y', strtotime($subscription['ends_at']))) ?>
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <p class="rg-muted mb-0">No active paid subscription (Free plan).</p>
            <?php endif; ?>
        </div>

        <div class="rg-card mt-4">
            <h2 class="h6">Websites (<?= count($websites) ?>)</h2>
            <?php if ($websites): ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($websites as $website): ?>
                        <li class="list-group-item bg-transparent text-light d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <span>
                                <strong><?= e($website['name']) ?></strong>
                                <span class="rg-muted small">· <?= e($website['domain']) ?></span>
                                <?= website_status_badge($website['status']) ?>
                            </span>
                            <a class="btn btn-rg-outline btn-sm"
                               href="/admin/websites/<?= (int) $website['id'] ?>">Review</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="rg-muted mb-0">This user has not submitted any websites.</p>
            <?php endif; ?>
        </div>

        <?php if ($payments): ?>
            <div class="rg-card mt-4">
                <h2 class="h6">Recent Payments</h2>
                <ul class="list-group list-group-flush">
                    <?php foreach ($payments as $payment): ?>
                        <li class="list-group-item bg-transparent text-light d-flex justify-content-between gap-2 flex-wrap">
                            <span><?= e($payment['plan_name'] ?? 'Payment') ?>
                                <span class="rg-muted small">· <?= e($payment['reference_code'] ?? '') ?></span>
                            </span>
                            <span><?= e(money_inr($payment['amount'])) ?> ·
                                <span class="badge text-bg-secondary"><?= e(ucfirst(str_replace('_', ' ', $payment['status']))) ?></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>
