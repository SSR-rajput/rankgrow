<section class="rg-section pt-2">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">Subscription &amp; Payments</h1>
                <p class="rg-muted mb-0">Your current plan, usage and payment history.</p>
            </div>
            <a class="btn btn-rg-primary" href="/pricing">
                <i class="bi bi-gem me-1"></i>View Plans
            </a>
        </div>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet.
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-4">
                <article class="rg-card rg-dash-stat h-100">
                    <i class="bi bi-gem"></i>
                    <strong><?= e($plan['name'] ?? 'Free') ?></strong>
                    <span class="rg-muted">
                        Current plan ·
                        <?= money_inr($plan['price'] ?? 0) ?>
                        <?= ($plan['billing_period'] ?? 'free') === 'month' ? '/month' : '' ?>
                    </span>
                </article>
            </div>
            <div class="col-md-4">
                <article class="rg-card rg-dash-stat h-100">
                    <i class="bi bi-globe2"></i>
                    <strong><?= (int) $usedListings ?> / <?= (int) $maxListings ?></strong>
                    <span class="rg-muted">Website listings used</span>
                </article>
            </div>
            <div class="col-md-4">
                <article class="rg-card rg-dash-stat h-100">
                    <i class="bi bi-clipboard2-pulse"></i>
                    <strong><?= (int) $auditsToday ?> / <?= (int) $auditAllowance['per_day'] ?></strong>
                    <span class="rg-muted">
                        SEO audits used in the last 24 hours
                        (<?= e($auditAllowance['level']) ?> audit)
                    </span>
                </article>
            </div>
        </div>

        <div class="rg-card mt-4">
            <h2 class="h5">Subscription Details</h2>
            <?php if ($subscription): ?>
                <ul class="rg-muted mb-0">
                    <li>Plan: <strong><?= e($subscription['plan_name']) ?></strong></li>
                    <li>Status: <strong><?= e(ucfirst($subscription['status'])) ?></strong></li>
                    <li>Started: <?= e(date('d M Y', strtotime($subscription['starts_at']))) ?></li>
                    <li>
                        Renews / ends:
                        <?= $subscription['ends_at']
                            ? e(date('d M Y', strtotime($subscription['ends_at'])))
                            : 'No end date' ?>
                    </li>
                </ul>
            <?php else: ?>
                <p class="rg-muted mb-2">
                    You are on the <strong><?= e($plan['name'] ?? 'Free') ?></strong> plan.
                    No paid subscription is active on your account.
                </p>
                <p class="rg-muted small mb-0">
                    Upgrade with UPI QR payment: scan, pay the exact amount and submit
                    your transaction reference. Your plan is activated only after we
                    verify the payment — never from the browser alone.
                    <a href="/pricing">Compare plans</a> to see what Pro and Business include.
                </p>
            <?php endif; ?>
        </div>

        <div class="rg-card mt-4">
            <h2 class="h5">Payment History</h2>
            <?php if (!$payments): ?>
                <p class="rg-muted mb-0">
                    No payments yet. When you purchase a plan, every payment
                    will appear here with its status.
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Plan</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Reference</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?= e(date('d M Y', strtotime($payment['created_at']))) ?></td>
                                    <td><?= e($payment['plan_name'] ?? '—') ?></td>
                                    <td><?= money_inr($payment['amount']) ?></td>
                                    <td><?= e(ucfirst($payment['gateway'] ?? $payment['method'] ?? '—')) ?></td>
                                    <td>
                                        <?= e($payment['reference_code'] ?? '—') ?>
                                        <?php if (!empty($payment['utr'])): ?>
                                            <span class="rg-muted small d-block">UTR: <?= e($payment['utr']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = match ($payment['status']) {
                                            'paid' => 'text-bg-success',
                                            'pending_verification' => 'text-bg-warning',
                                            'rejected', 'failed' => 'text-bg-danger',
                                            default => 'text-bg-secondary',
                                        };
                                        $statusLabel = match ($payment['status']) {
                                            'pending_verification' => 'Pending Verification',
                                            'created' => 'Awaiting Payment',
                                            default => ucfirst(str_replace('_', ' ', $payment['status'])),
                                        };
                                        ?>
                                        <span class="badge <?= $statusClass ?>"><?= e($statusLabel) ?></span>
                                        <?php if (!empty($payment['admin_note'])): ?>
                                            <span class="rg-muted small d-block">
                                                <?= e($payment['admin_note']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($payment['status'] === 'created'
                                            && ($payment['gateway'] ?? '') === 'upi'): ?>
                                            <a class="small d-block"
                                               href="/checkout/payment/<?= (int) $payment['id'] ?>">
                                                Continue UPI payment
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
