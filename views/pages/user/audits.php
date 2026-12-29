<section class="rg-section pt-2">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">SEO Audit Reports</h1>
                <p class="rg-muted mb-0">
                    <?= e($plan['name'] ?? 'Free') ?> plan (<?= e($allowance['level']) ?> audit):
                    <?= (int) $auditsToday ?> of <?= (int) $allowance['per_day'] ?> audits used in the last 24 hours.
                    <a href="/pricing">View plans</a>
                </p>
            </div>
            <a class="btn btn-rg-outline" href="/user/dashboard">
                <i class="bi bi-speedometer2 me-1"></i>Back to Dashboard
            </a>
        </div>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet.
            </div>
        <?php endif; ?>

        <?php if (!$pagespeedConfigured): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-1"></i><?= e($pagespeedNotice) ?>
                Your internal SEO audit below works without it.
            </div>
        <?php endif; ?>

        <div class="rg-card mb-4">
            <h2 class="h5">Run a New Audit</h2>
            <p class="rg-muted small">
                Audits run on your own submitted websites. The score is an internal
                diagnostic score to help you prioritise fixes — it is not a Google
                ranking score and does not guarantee rankings.
            </p>
            <?php if (!$websites): ?>
                <p class="rg-muted mb-0">
                    You have no auditable websites yet.
                    <a href="/submit-website">Submit your website</a> first, then run an audit on it.
                </p>
            <?php else: ?>
                <form method="post" action="/user/audits" class="row g-2 align-items-end">
                    <?= csrf_field() ?>
                    <div class="col-md-8">
                        <label class="form-label" for="website_id">Choose your website</label>
                        <select class="form-select" id="website_id" name="website_id" required>
                            <?php foreach ($websites as $website): ?>
                                <option value="<?= (int) $website['id'] ?>"
                                    <?= $websiteFilter === (int) $website['id'] ? 'selected' : '' ?>>
                                    <?= e($website['name']) ?> (<?= e($website['domain']) ?>) —
                                    <?= e(website_status_label($website['status'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button class="btn btn-rg-primary w-100" type="submit">
                            <i class="bi bi-clipboard2-pulse me-1"></i>Run SEO Audit
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <h2 class="h5 mb-3">
            <?= $websiteFilter ? 'Audit History for This Website' : 'Your Audit History' ?>
            <?php if ($websiteFilter): ?>
                <a class="small ms-2" href="/user/audits">Show all audits</a>
            <?php endif; ?>
        </h2>

        <?php if (!$audits): ?>
            <div class="rg-empty">
                <i class="bi bi-clipboard2-pulse"></i>
                No audits yet. Run your first SEO audit above to see passed checks,
                issues and improvement suggestions.
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($audits as $audit): ?>
                    <div class="col-12">
                        <article class="rg-card">
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <?php if ($audit['status'] === 'completed' && $audit['score'] !== null): ?>
                                    <span class="badge fs-6 <?= (int) $audit['score'] >= 80 ? 'text-bg-success' : ((int) $audit['score'] >= 50 ? 'text-bg-warning' : 'text-bg-danger') ?>">
                                        <?= (int) $audit['score'] ?>/100
                                    </span>
                                <?php elseif ($audit['status'] === 'failed'): ?>
                                    <span class="badge text-bg-danger">Failed</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary"><?= e(ucfirst($audit['status'])) ?></span>
                                <?php endif; ?>
                                <div class="flex-grow-1 min-w-0">
                                    <h3 class="h6 mb-1">
                                        <?= e($audit['website_name'] ?? $audit['url']) ?>
                                    </h3>
                                    <p class="rg-muted small mb-0">
                                        <?= e($audit['url']) ?> ·
                                        <?= e(date('d M Y, h:i A', strtotime($audit['created_at']))) ?> ·
                                        <?= count($audit['passed_checks_list']) ?> passed,
                                        <?= count($audit['failed_checks_list']) ?> to improve
                                    </p>
                                    <?php if ($audit['status'] === 'failed' && !empty($audit['error_message'])): ?>
                                        <p class="text-danger small mb-0 mt-1"><?= e($audit['error_message']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <a class="btn btn-rg-outline btn-sm" href="/user/audits/<?= (int) $audit['id'] ?>">
                                    <i class="bi bi-file-text me-1"></i>View Report
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
