<section class="rg-section pt-2">
    <div class="container" style="max-width:820px">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">UPI Payment Settings</h1>
                <p class="rg-muted mb-0">
                    Your UPI QR code is shown at checkout. Users scan it and pay you directly.
                </p>
            </div>
            <a class="btn btn-rg-outline" href="/admin/payments">Payments</a>
        </div>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet.
            </div>
        <?php endif; ?>

        <?php if (!empty($upi['qr_missing'])): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-1"></i>
                <strong>QR file missing, please re-upload.</strong>
                A QR image was saved earlier, but the file is no longer on the
                server (this can happen after a redeploy on hosting with a
                temporary filesystem). Checkout is showing only your UPI ID
                until you upload the QR image again below.
            </div>
        <?php elseif ($upiConfigured): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-1"></i>
                UPI checkout is live. Users can pay by scanning your QR code.
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-1"></i>
                UPI checkout is not set up yet. Upload your QR code image and enter
                your UPI ID below to start accepting direct UPI payments.
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-5">
                <div class="rg-card text-center h-100">
                    <h2 class="h5">Current QR Code</h2>
                    <?php if (!empty($upi['qr_path']) && empty($upi['qr_missing'])): ?>
                        <img src="<?= e($upi['qr_path']) ?>"
                             alt="Your UPI QR code"
                             class="img-fluid rounded" style="max-width:260px">
                        <?php if (!empty($upi['payee_name'])): ?>
                            <p class="mt-3 mb-1">Payee: <strong><?= e($upi['payee_name']) ?></strong></p>
                        <?php endif; ?>
                        <?php if (!empty($upi['upi_id'])): ?>
                            <p class="rg-muted mb-0">UPI ID: <strong><?= e($upi['upi_id']) ?></strong></p>
                        <?php endif; ?>
                    <?php elseif (!empty($upi['qr_missing'])): ?>
                        <div class="rg-empty">
                            <i class="bi bi-exclamation-triangle"></i>
                            QR file missing, please re-upload.
                        </div>
                        <?php if (!empty($upi['upi_id'])): ?>
                            <p class="rg-muted mt-3 mb-0">UPI ID: <strong><?= e($upi['upi_id']) ?></strong></p>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="rg-empty">
                            <i class="bi bi-qr-code"></i>
                            No QR code uploaded yet.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-7">
                <div class="rg-card h-100">
                    <h2 class="h5">Update UPI Details</h2>
                    <p class="rg-muted small">
                        Download your QR code image from your UPI app
                        (Google Pay, PhonePe, Paytm, BHIM, etc.) and upload it here.
                        Make sure the QR code belongs to the same UPI ID you enter.
                    </p>
                    <form method="post" action="/admin/payment-settings"
                          enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="qr_image">
                                UPI QR Code Image <?= (!empty($upi['qr_path']) && empty($upi['qr_missing'])) ? '(leave empty to keep current)' : '' ?>
                            </label>
                            <input class="form-control" type="file" id="qr_image" name="qr_image"
                                   accept="image/png,image/jpeg,image/webp,image/gif"
                                   <?= (empty($upi['qr_path']) || !empty($upi['qr_missing'])) ? 'required' : '' ?>>
                            <div class="form-text">
                                PNG, JPEG, WebP or GIF, maximum 8 MB. A full phone screenshot is fine — large images are resized automatically.
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="upi_id">UPI ID</label>
                            <input class="form-control" type="text" id="upi_id" name="upi_id"
                                   maxlength="100" required
                                   value="<?= e($upi['upi_id'] ?? '') ?>"
                                   placeholder="yourname@okbank">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="payee_name">Payee Name</label>
                            <input class="form-control" type="text" id="payee_name" name="payee_name"
                                   maxlength="100" required
                                   value="<?= e($upi['payee_name'] ?? '') ?>"
                                   placeholder="Name shown to payers">
                            <div class="form-text">
                                Shown at checkout so payers can confirm they are paying the right person.
                            </div>
                        </div>
                        <button class="btn btn-rg-primary" type="submit">
                            <i class="bi bi-save me-1"></i>Save UPI Settings
                        </button>
                    </form>
                    <div class="alert alert-warning mt-4 mb-0">
                        <i class="bi bi-shield-exclamation me-1"></i>
                        <strong>Fraud caution:</strong> always verify the UTR and exact
                        amount in your own UPI app before approving a payment in the
                        <a href="/admin/payments">verification queue</a>.
                        Screenshots alone are not proof of payment.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
