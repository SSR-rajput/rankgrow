<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">Payments</h1>
                <p class="rg-muted mb-0">
                    Verify UPI payments and review payment history.
                </p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a class="btn btn-rg-primary" href="/admin/payment-settings">
                    <i class="bi bi-qr-code me-1"></i>UPI QR Settings
                </a>
                <a class="btn btn-rg-outline" href="/admin">Admin Dashboard</a>
            </div>
        </div>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet.
            </div>
        <?php endif; ?>

        <?php if (!$upiConfigured): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-1"></i>
                UPI checkout is not set up yet. Upload your UPI QR code and UPI ID in
                <a href="/admin/payment-settings">UPI QR Settings</a> so users can pay you directly.
            </div>
        <?php endif; ?>

        <div class="alert alert-warning">
            <i class="bi bi-shield-exclamation me-1"></i>
            <strong>Before approving:</strong> open your own UPI app and confirm the
            money actually arrived — match the <strong>UTR</strong>, the
            <strong>exact amount</strong> and the reference note. Screenshots can be
            faked; only your UPI app / bank statement is proof. Approving activates
            the payer's plan immediately.
        </div>

        <div class="rg-card mb-4">
            <h2 class="h5">
                Pending Verification
                <span class="badge text-bg-warning"><?= count($pendingPayments) ?></span>
            </h2>
            <?php if (!$pendingPayments): ?>
                <p class="rg-muted mb-0">No UPI payments are waiting for verification.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Payer</th>
                                <th>Plan</th>
                                <th>Amount</th>
                                <th>Reference / UTR</th>
                                <th>Screenshot</th>
                                <th>Submitted</th>
                                <th>Decision</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingPayments as $payment): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($payment['payer_name'] ?? '') ?></strong>
                                        <span class="rg-muted small d-block">
                                            <?= e($payment['payer_email'] ?? '') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= e($payment['plan_name'] ?? '—') ?>
                                        <?php if (!empty($payment['website_name'])): ?>
                                            <span class="rg-muted small d-block">
                                                Feature: <?= e($payment['website_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= e(money_inr($payment['amount'])) ?></strong></td>
                                    <td>
                                        <span class="d-block">Ref: <?= e($payment['reference_code'] ?? '—') ?></span>
                                        <span class="d-block">UTR: <strong><?= e($payment['utr'] ?? '—') ?></strong></span>
                                    </td>
                                    <td>
                                        <?php if (!empty($payment['proof_path'])): ?>
                                            <a href="<?= e($payment['proof_path']) ?>" target="_blank" rel="noopener">
                                                <img src="<?= e($payment['proof_path']) ?>"
                                                     alt="Payment screenshot"
                                                     style="max-width:90px" class="rounded">
                                            </a>
                                        <?php else: ?>
                                            <span class="rg-muted">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(date('d M Y, h:i A', strtotime($payment['updated_at']))) ?></td>
                                    <td style="min-width:230px">
                                        <form method="post"
                                              action="/admin/payments/<?= (int) $payment['id'] ?>/approve"
                                              class="mb-2"
                                              data-confirm="Approve this payment? Confirm you verified the UTR and amount in your UPI app. The plan will activate immediately.">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-success btn-sm w-100" type="submit">
                                                <i class="bi bi-check-circle me-1"></i>Approve &amp; Activate
                                            </button>
                                        </form>
                                        <form method="post"
                                              action="/admin/payments/<?= (int) $payment['id'] ?>/reject">
                                            <?= csrf_field() ?>
                                            <div class="input-group input-group-sm">
                                                <input class="form-control" type="text" name="reason"
                                                       maxlength="1000" required
                                                       placeholder="Rejection reason">
                                                <button class="btn btn-outline-danger" type="submit">Reject</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="rg-card">
            <h2 class="h5">Recent Payments</h2>
            <?php if (!$recentPayments): ?>
                <p class="rg-muted mb-0">No payments yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Payer</th>
                                <th>Plan</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Reference / UTR</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentPayments as $payment): ?>
                                <tr>
                                    <td><?= e(date('d M Y', strtotime($payment['created_at']))) ?></td>
                                    <td>
                                        <?= e($payment['payer_name'] ?? '') ?>
                                        <span class="rg-muted small d-block">
                                            <?= e($payment['payer_email'] ?? '') ?>
                                        </span>
                                    </td>
                                    <td><?= e($payment['plan_name'] ?? '—') ?></td>
                                    <td><?= e(money_inr($payment['amount'])) ?></td>
                                    <td><?= e(ucfirst($payment['gateway'] ?? '')) ?></td>
                                    <td>
                                        <span class="d-block"><?= e($payment['reference_code'] ?? '—') ?></span>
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
                                            default => ucfirst(str_replace('_', ' ', $payment['status'])),
                                        };
                                        ?>
                                        <span class="badge <?= $statusClass ?>"><?= e($statusLabel) ?></span>
                                        <?php if (!empty($payment['admin_note'])): ?>
                                            <span class="rg-muted small d-block">
                                                <?= e($payment['admin_note']) ?>
                                            </span>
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
