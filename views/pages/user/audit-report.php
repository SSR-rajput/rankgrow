<?php
$pagespeedData = $audit['pagespeed_data_list'] ?? [];
$pagespeed = $pagespeedData['pagespeed'] ?? null;
$pagespeedError = $pagespeedData['pagespeed_error'] ?? null;
$meta = $pagespeedData['audit_meta'] ?? [];
$score = $audit['score'] !== null ? (int) $audit['score'] : null;
$scoreClass = $score === null ? 'text-bg-secondary'
    : ($score >= 80 ? 'text-bg-success' : ($score >= 50 ? 'text-bg-warning' : 'text-bg-danger'));
?>
<section class="rg-section pt-2">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">SEO Audit Report</h1>
                <p class="rg-muted mb-0">
                    <?= e($audit['website_name'] ?? 'Website') ?> ·
                    <?= e($audit['url']) ?> ·
                    <?= e(date('d M Y, h:i A', strtotime($audit['created_at']))) ?>
                </p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <?php if (!empty($audit['website_id'])): ?>
                    <form method="post" action="/user/websites/<?= (int) $audit['website_id'] ?>/audit">
                        <?= csrf_field() ?>
                        <button class="btn btn-rg-primary" type="submit">
                            <i class="bi bi-arrow-repeat me-1"></i>Run Again
                        </button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-rg-outline" href="/user/audits">
                    <i class="bi bi-list-ul me-1"></i>All Audits
                </a>
            </div>
        </div>

        <?php if ($audit['status'] === 'failed'): ?>
            <div class="alert alert-danger">
                <strong>This audit could not be completed.</strong>
                <?= e($audit['error_message'] ?? 'Please check that the website is online and try again.') ?>
            </div>
        <?php elseif ($audit['status'] !== 'completed'): ?>
            <div class="alert alert-warning">
                This audit is <?= e($audit['status']) ?>. Please refresh this page in a moment.
            </div>
        <?php else: ?>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <article class="rg-card rg-dash-stat h-100">
                        <i class="bi bi-clipboard2-pulse"></i>
                        <strong><span class="badge <?= $scoreClass ?>"><?= $score ?>/100</span></strong>
                        <span class="rg-muted">
                            Internal diagnostic score — not a Google ranking score.
                            Rankings are never guaranteed.
                        </span>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="rg-card rg-dash-stat h-100">
                        <i class="bi bi-check-circle"></i>
                        <strong><?= count($audit['passed_checks_list']) ?> passed</strong>
                        <span class="rg-muted"><?= count($audit['failed_checks_list']) ?> check(s) to improve</span>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="rg-card rg-dash-stat h-100">
                        <i class="bi bi-speedometer2"></i>
                        <strong>
                            <?= isset($meta['response_ms']) ? number_format((int) $meta['response_ms']) . ' ms' : '—' ?>
                        </strong>
                        <span class="rg-muted">
                            Response time ·
                            <?= isset($meta['page_bytes']) ? number_format((int) round($meta['page_bytes'] / 1024)) . ' KB HTML' : '' ?>
                            <?= isset($meta['links_checked']) ? ' · ' . (int) $meta['links_checked'] . ' links checked' : '' ?>
                        </span>
                    </article>
                </div>
            </div>

            <?php if ($audit['suggestions_list']): ?>
                <div class="rg-card mb-4">
                    <h2 class="h5"><i class="bi bi-lightbulb me-1"></i>Improvement Suggestions</h2>
                    <ul class="mb-0">
                        <?php foreach ($audit['suggestions_list'] as $suggestion): ?>
                            <li><?= e(is_string($suggestion) ? $suggestion : '') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="rg-card h-100">
                        <h2 class="h5 text-success"><i class="bi bi-check-circle me-1"></i>Passed Checks</h2>
                        <?php if (!$audit['passed_checks_list']): ?>
                            <p class="rg-muted mb-0">No checks passed yet — start with the suggestions above.</p>
                        <?php else: ?>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($audit['passed_checks_list'] as $check): ?>
                                    <li class="mb-3">
                                        <strong><?= e($check['label'] ?? '') ?></strong>
                                        <span class="badge text-bg-success ms-1">Pass</span>
                                        <div class="rg-muted small"><?= e($check['detail'] ?? '') ?></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="rg-card h-100">
                        <h2 class="h5 text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Issues to Fix</h2>
                        <?php if (!$audit['failed_checks_list']): ?>
                            <p class="rg-muted mb-0">Excellent — no issues were found in this audit.</p>
                        <?php else: ?>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($audit['failed_checks_list'] as $check): ?>
                                    <li class="mb-3">
                                        <strong><?= e($check['label'] ?? '') ?></strong>
                                        <span class="badge <?= ($check['status'] ?? '') === 'warn' ? 'text-bg-warning' : 'text-bg-danger' ?> ms-1">
                                            <?= ($check['status'] ?? '') === 'warn' ? 'Warning' : 'Fail' ?>
                                        </span>
                                        <div class="rg-muted small"><?= e($check['detail'] ?? '') ?></div>
                                        <div class="small"><i class="bi bi-arrow-right-circle me-1"></i><?= e($check['suggestion'] ?? '') ?></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="rg-card mt-4">
                <h2 class="h5"><i class="bi bi-lightning-charge me-1"></i>Google PageSpeed Insights</h2>
                <?php if ($pagespeed): ?>
                    <p class="rg-muted small">
                        Mobile strategy · Fetched <?= e(date('d M Y, h:i A', strtotime($pagespeed['fetched_at'] ?? $audit['created_at']))) ?>
                    </p>
                    <div class="row g-3 text-center">
                        <?php
                        $labels = [
                            'performance' => 'Performance',
                            'accessibility' => 'Accessibility',
                            'best_practices' => 'Best Practices',
                            'seo' => 'SEO',
                        ];
                        foreach ($labels as $key => $label):
                            $value = $pagespeed['scores'][$key] ?? null;
                        ?>
                            <div class="col-6 col-md-3">
                                <div class="rg-dash-stat">
                                    <strong><?= $value === null ? '—' : (int) $value ?></strong>
                                    <span class="rg-muted"><?= e($label) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php $lab = $pagespeed['lab_metrics'] ?? []; ?>
                    <?php if ($lab): ?>
                        <h3 class="h6 mt-4">Core Web Vitals and Lab Metrics</h3>
                        <ul class="rg-muted small mb-0">
                            <?php
                            $metricLabels = [
                                'largest_contentful_paint' => 'Largest Contentful Paint (LCP)',
                                'cumulative_layout_shift' => 'Cumulative Layout Shift (CLS)',
                                'total_blocking_time' => 'Total Blocking Time (TBT)',
                                'first_contentful_paint' => 'First Contentful Paint (FCP)',
                                'speed_index' => 'Speed Index',
                            ];
                            foreach ($metricLabels as $key => $label):
                                if (!empty($lab[$key]['display'])):
                            ?>
                                <li><?= e($label) ?>: <strong><?= e($lab[$key]['display']) ?></strong></li>
                            <?php endif; endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if (!empty($pagespeed['field_metrics'])): ?>
                        <p class="rg-muted small mt-3 mb-0">
                            Real-user field data (28 days):
                            <?php foreach ($pagespeed['field_metrics'] as $name => $value): ?>
                                <?= e(strtoupper(str_replace('_', ' ', $name))) ?> <?= e((string) $value) ?> ·
                            <?php endforeach; ?>
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        <?= e($pagespeedError ?: $pagespeedNotice) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($history): ?>
            <div class="rg-card mt-4">
                <h2 class="h5">Previous Audits for This Website</h2>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($history as $previous): ?>
                        <li class="d-flex justify-content-between flex-wrap gap-2 py-2 border-bottom">
                            <span>
                                <?= e(date('d M Y, h:i A', strtotime($previous['created_at']))) ?> —
                                <?php if ($previous['status'] === 'completed' && $previous['score'] !== null): ?>
                                    score <?= (int) $previous['score'] ?>/100
                                <?php else: ?>
                                    <?= e(ucfirst($previous['status'])) ?>
                                <?php endif; ?>
                            </span>
                            <a href="/user/audits/<?= (int) $previous['id'] ?>">View report</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>
