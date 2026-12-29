<section class="rg-section pt-2">
    <div class="container">
        <div class="text-center mb-4">
            <h1 class="rg-section-title">Pricing Plans</h1>
            <p class="rg-muted mx-auto" style="max-width:680px">
                Start free with one listing. Upgrade for more listings, detailed
                SEO reports and keyword tracking. Paid placements are always
                labelled as sponsored.
            </p>
        </div>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet,
                so plans cannot be loaded. Please complete the installation described in the README.
            </div>
        <?php elseif ($plans): ?>
            <div class="row g-3 pt-3">
                <?php foreach ($plans as $plan): ?>
                    <?php require BASE_PATH . '/views/components/pricing-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <p class="rg-muted small text-center mt-4">
                Pay securely with UPI: scan our QR code, pay the exact amount,
                and submit your transaction reference. Your plan is activated
                after we verify the payment.
            </p>
        <?php else: ?>
            <div class="rg-empty">
                <i class="bi bi-tag"></i>
                No plans found. Import <code>database/seed.sql</code> to add the default plans.
            </div>
        <?php endif; ?>
    </div>
</section>
