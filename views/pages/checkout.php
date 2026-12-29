<section class="rg-section pt-2">
    <div class="container" style="max-width:820px">
        <h1 class="rg-section-title mb-1">Checkout</h1>
        <p class="rg-muted">
            You are purchasing <strong><?= e($plan['name']) ?></strong> for
            <strong><?= e(money_inr($plan['price'])) ?></strong>
            <?= $plan['billing_period'] === 'one_time'
                ? 'for ' . (int) $plan['duration_days'] . ' days'
                : 'for 30 days' ?>.
            Your plan is activated only after your payment is verified.
        </p>

        <div class="rg-card mb-4">
            <h2 class="h5"><i class="bi bi-qr-code me-1"></i>Pay with UPI QR Code</h2>
            <?php if (!$upiConfigured): ?>
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    <strong>Configuration required:</strong> UPI payment is not set up
                    yet. The site administrator needs to upload the UPI QR code and
                    UPI ID in the admin panel before plans can be purchased.
                    No payment can be taken until then.
                </div>
            <?php elseif ($isFeatured && !$approvedWebsites): ?>
                <div class="alert alert-warning mb-0">
                    Featured Promotion needs one of your <strong>approved</strong>
                    websites. <a href="/submit-website">Submit your website</a> and
                    wait for approval, then purchase the promotion.
                </div>
            <?php else: ?>
                <p class="rg-muted">
                    Scan the QR code with any UPI app, pay the exact amount with the
                    reference we show you as the payment note, then submit your
                    UTR / transaction reference. We verify it and activate your plan.
                </p>
                <form method="post" action="/checkout/<?= e($plan['slug']) ?>/upi">
                    <?= csrf_field() ?>
                    <?php if ($isFeatured): ?>
                        <div class="mb-3">
                            <label class="form-label" for="website_id">
                                Website to feature for <?= (int) $plan['duration_days'] ?> days
                            </label>
                            <select class="form-select" id="website_id" name="website_id" required>
                                <?php foreach ($approvedWebsites as $website): ?>
                                    <option value="<?= (int) $website['id'] ?>">
                                        <?= e($website['name']) ?> (<?= e($website['domain']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <button class="btn btn-rg-primary" type="submit">
                        <i class="bi bi-qr-code-scan me-1"></i>
                        Continue to UPI Payment — <?= e(money_inr($plan['price'])) ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="rg-card">
            <h2 class="h5"><i class="bi bi-credit-card me-1"></i>Pay with Razorpay</h2>
            <?php if (!$razorpayConfigured): ?>
                <p class="rg-muted mb-0">
                    Razorpay card/UPI checkout is not configured on this server.
                    Please use the UPI QR payment above.
                </p>
            <?php elseif ($isFeatured && !$approvedWebsites): ?>
                <p class="rg-muted mb-0">
                    Featured Promotion needs one of your approved websites first.
                </p>
            <?php else: ?>
                <p class="rg-muted">
                    Pay by card, UPI or netbanking through Razorpay. Activation
                    happens only after server-side payment verification.
                </p>
                <form method="post" action="/checkout/<?= e($plan['slug']) ?>/razorpay">
                    <?= csrf_field() ?>
                    <?php if ($isFeatured): ?>
                        <div class="mb-3">
                            <label class="form-label" for="rzp_website_id">Website to feature</label>
                            <select class="form-select" id="rzp_website_id" name="website_id" required>
                                <?php foreach ($approvedWebsites as $website): ?>
                                    <option value="<?= (int) $website['id'] ?>">
                                        <?= e($website['name']) ?> (<?= e($website['domain']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <button class="btn btn-rg-outline" type="submit">
                        Continue to Razorpay — <?= e(money_inr($plan['price'])) ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <p class="rg-muted small mt-3">
            Paid placements are labelled as sponsored. RankGrow never guarantees
            search rankings; plans provide listings, reports and tracking tools.
        </p>
    </div>
</section>
