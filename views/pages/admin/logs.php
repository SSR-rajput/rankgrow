<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1"><i class="bi bi-list-check me-2"></i>Audit Logs</h1>
        <p class="rg-muted">
            Every administrator decision is recorded here.
            <?= number_format((int) $pagination['total']) ?> log entr(ies).
        </p>

        <form method="get" action="/admin/logs" class="row g-2 my-3" role="search">
            <div class="col-md-6">
                <input type="search" name="q" class="form-control"
                       placeholder="Search action, entity or admin email…"
                       value="<?= e($query) ?>" aria-label="Search audit logs">
            </div>
            <div class="col-md-2">
                <button class="btn btn-rg-primary w-100" type="submit">
                    <i class="bi bi-search me-1"></i>Search
                </button>
            </div>
        </form>

        <?php if ($logs): ?>
            <div class="rg-card p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr><th>When</th><th>Admin</th><th>Action</th><th>Entity</th><th>Details</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="small text-nowrap">
                                    <?= e(date('d M Y, h:i A', strtotime($log['created_at']))) ?>
                                </td>
                                <td class="small">
                                    <?= e($log['admin_name'] ?? 'System') ?><br>
                                    <span class="rg-muted"><?= e($log['admin_email'] ?? '') ?></span>
                                </td>
                                <td><code><?= e($log['action']) ?></code></td>
                                <td class="small">
                                    <?= e($log['entity_type'] ?? '—') ?>
                                    <?php if (!empty($log['entity_id'])): ?>
                                        #<?= (int) $log['entity_id'] ?>
                                    <?php endif; ?>
                                </td>
                                <td class="small rg-muted">
                                    <?php
                                    $details = json_decode($log['details'] ?? 'null', true);
                                    if (is_array($details)) {
                                        $pairs = [];
                                        foreach ($details as $key => $value) {
                                            $pairs[] = $key . ': ' . (is_array($value)
                                                ? implode(', ', $value)
                                                : (string) $value);
                                        }
                                        echo e(implode(' · ', $pairs));
                                    }
                                    ?>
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
                <i class="bi bi-list-check"></i>
                No audit log entries found.
            </div>
        <?php endif; ?>
    </div>
</section>
