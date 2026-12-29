<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1"><i class="bi bi-credit-card me-2"></i>Subscriptions</h1>
        <p class="rg-muted"><?= number_format((int) $pagination['total']) ?> subscription(s).</p>

        <ul class="nav nav-pills rg-pills my-3">
            <?php foreach (['all' => 'All', 'active' => 'Active', 'expired' => 'Expired',
                            'cancelled' => 'Cancelled', 'pending' => 'Pending'] as $value => $label): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $selectedStatus === $value ? 'active' : '' ?>"
                       href="/admin/subscriptions?status=<?= e($value) ?>"><?= e($label) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if ($subscriptions): ?>
            <div class="rg-card p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr><th>User</th><th>Plan</th><th>Status</th><th>Starts</th><th>Ends</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($subscriptions as $subscription): ?>
                            <tr>
                                <td>
                                    <strong><?= e($subscription['user_name']) ?></strong><br>
                                    <span class="rg-muted small"><?= e($subscription['user_email']) ?></span>
                                </td>
                                <td><?= e($subscription['plan_name']) ?></td>
                                <td>
                                    <span class="badge <?= $subscription['status'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                        <?= e(ucfirst($subscription['status'])) ?>
                                    </span>
                                </td>
                                <td class="small"><?= e(date('d M Y', strtotime($subscription['starts_at']))) ?></td>
                                <td class="small">
                                    <?= !empty($subscription['ends_at'])
                                        ? e(date('d M Y', strtotime($subscription['ends_at'])))
                                        : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?= pagination_links($pagination) ?>
        <?php else: ?>
            <div class="rg-empty mt-4">
                <i class="bi bi-credit-card"></i>
                No subscriptions in this state yet.
            </div>
        <?php endif; ?>
    </div>
</section>
