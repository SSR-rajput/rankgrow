<section class="rg-section pt-2">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <h1 class="rg-section-title">Edit Website</h1>
                <p class="rg-muted">
                    Current status: <?= website_status_badge($website['status']) ?>
                    Saving changes sends the listing back to Pending Approval.
                </p>

                <?php if (!empty($website['admin_note'])
                    && in_array($website['status'], ['rejected', 'changes_requested'], true)): ?>
                    <div class="alert alert-<?= $website['status'] === 'rejected' ? 'danger' : 'info' ?>">
                        <strong><?= $website['status'] === 'rejected' ? 'Reason for rejection:' : 'Changes requested:' ?></strong>
                        <?= e($website['admin_note']) ?>
                    </div>
                <?php endif; ?>

                <div class="rg-card">
                    <h2 class="h5 mb-3">Website Details</h2>
                    <?php require BASE_PATH . '/views/components/website-form.php'; ?>
                </div>
            </div>
        </div>
    </div>
</section>
