<section class="rg-section pt-2">
    <div class="container" style="max-width:820px">
        <h1 class="rg-section-title mb-1">Pay with UPI</h1>
        <p class="rg-muted">
            <?= e($payment['plan_name'] ?? 'RankGrow plan') ?>
            <?php if (!empty($payment['website_name'])): ?>
                for <strong><?= e($payment['website_name']) ?></strong>
            <?php endif; ?>
            · Reference <strong><?= e($payment['reference_code'] ?? '') ?></strong>
        </p>

        <?php if ($payment['status'] === 'paid'): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-1"></i>
                This payment is verified and your plan is active.
                <a href="/user/subscription">View your subscription</a>
            </div>
        <?php elseif ($payment['status'] === 'pending_verification'): ?>
            <div class="alert alert-info">
                <i class="bi bi-hourglass-split me-1"></i>
                <strong>Pending Verification:</strong> we received your UTR
                <strong><?= e($payment['utr'] ?? '') ?></strong>. Your plan will be
                activated after we verify the transaction in our UPI app.
                You can check the status under
                <a href="/user/subscription">Subscription &amp; Payments</a>.
            </div>
        <?php elseif ($payment['status'] === 'rejected'): ?>
            <div class="alert alert-danger">
                <i class="bi bi-x-circle me-1"></i>
                This payment could not be verified and nothing was activated.
                <?php if (!empty($payment['admin_note'])): ?>
                    Reason: <?= e($payment['admin_note']) ?>
                <?php endif; ?>
                If you believe this is a mistake, contact support with your UTR.
            </div>
        <?php else: ?>
            <div class="row g-3">
                <div class="col-md-5">
                    <div class="rg-card text-center h-100">
                        <?php if (!empty($upi['qr_path']) && empty($upi['qr_missing'])): ?>
                            <img src="<?= e($upi['qr_path']) ?>"
                                 alt="UPI QR code for <?= e($upi['payee_name'] ?? 'RankGrow') ?>"
                                 class="img-fluid rounded" style="max-width:280px">
                        <?php else: ?>
                            <div class="alert alert-warning text-start mb-0">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                The QR code image is temporarily unavailable.
                                Please pay using the UPI ID below instead.
                            </div>
                        <?php endif; ?>
                        <p class="mt-3 mb-1">
                            Pay exactly <strong class="fs-4"><?= e(money_inr($payment['amount'])) ?></strong>
                        </p>
                        <?php if (!empty($upi['payee_name'])): ?>
                            <p class="rg-muted mb-1">Payee: <strong><?= e($upi['payee_name']) ?></strong></p>
                        <?php endif; ?>
                        <?php if (!empty($upi['upi_id'])): ?>
                            <p class="rg-muted mb-0">
                                UPI ID: <strong id="upi-id"><?= e($upi['upi_id']) ?></strong>
                                <button class="btn btn-rg-outline btn-sm ms-1" type="button" data-copy-target="upi-id">
                                    Copy
                                </button>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="rg-card h-100">
                        <h2 class="h5">How to Pay</h2>
                        <ol class="rg-muted">
                            <li>Open any UPI app (Google Pay, PhonePe, Paytm, BHIM, etc.).</li>
                            <li>Scan the QR code, or pay to the UPI ID above.</li>
                            <li>
                                Pay exactly <strong><?= e(money_inr($payment['amount'])) ?></strong>
                                and add this reference as the payment note:
                                <strong><?= e($payment['reference_code'] ?? '') ?></strong>
                            </li>
                            <li>Copy the UTR / transaction reference from your UPI app.</li>
                            <li>Submit it below. We verify it and activate your plan.</li>
                        </ol>

                        <form method="post"
                              action="/checkout/payment/<?= (int) $payment['id'] ?>/utr"
                              enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="utr">
                                    UTR / Transaction Reference
                                </label>
                                <input class="form-control" type="text" id="utr" name="utr"
                                       maxlength="64" required
                                       placeholder="e.g. 402912345678"
                                       autocomplete="off">
                                <div class="form-text">
                                    Found in your UPI app under the completed transaction.
                                    Each UTR can be used only once.
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="proof">
                                    Payment Screenshot (optional)
                                </label>
                                <input class="form-control" type="file" id="proof" name="proof"
                                       accept="image/png,image/jpeg,image/webp,image/gif">
                                <div class="form-text">
                                    PNG, JPEG, WebP or GIF, maximum 8 MB. A phone screenshot is fine — large images are resized automatically. Helps us verify faster.
                                </div>
                            </div>
                            <button class="btn btn-rg-primary" type="submit">
                                <i class="bi bi-send-check me-1"></i>Submit for Verification
                            </button>
                        </form>
                        <p class="rg-muted small mt-3 mb-0">
                            Your plan is activated only after we verify the payment.
                            Submitting a reference alone does not activate anything.
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
