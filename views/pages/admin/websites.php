<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">
                    <i class="bi bi-shield-lock me-2"></i>Website Submissions
                </h1>
                <p class="rg-muted mb-0">Review, approve, reject or request changes on submissions.</p>
            </div>
            <a class="btn btn-rg-outline" href="/admin">Admin Dashboard</a>
        </div>

        <?php
        $tabs = [
            'pending' => 'Pending Approval',
            'changes_requested' => 'Changes Requested',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'suspended' => 'Suspended',
            'all' => 'All',
        ];
        $total = array_sum($statusCounts);
        ?>
        <ul class="nav nav-pills flex-wrap gap-2 mb-4">
            <?php foreach ($tabs as $key => $label): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $selectedStatus === $key ? 'active' : '' ?>"
                       href="/admin/websites?status=<?= e($key) ?>">
                        <?= e($label) ?>
                        <span class="badge text-bg-light ms-1">
                            <?= number_format($key === 'all' ? $total : ($statusCounts[$key] ?? 0)) ?>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <form method="get" action="/admin/websites" class="row g-2 mb-4" role="search">
            <input type="hidden" name="status" value="<?= e($selectedStatus) ?>">
            <div class="col-md-9">
                <input type="search" name="q" class="form-control"
                       placeholder="Search by website name, domain or owner email…"
                       value="<?= e($query) ?>" aria-label="Search submissions">
            </div>
            <div class="col-md-3">
                <button class="btn btn-rg-primary w-100" type="submit">
                    <i class="bi bi-search me-1"></i>Search
                </button>
            </div>
        </form>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet.
            </div>
        <?php elseif (!$websites): ?>
            <div class="rg-empty">
                <i class="bi bi-inbox"></i>
                No submissions found for this filter.
            </div>
        <?php else: ?>
            <div class="rg-card p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Website</th>
                                <th scope="col">Owner</th>
                                <th scope="col">Category</th>
                                <th scope="col">Status</th>
                                <th scope="col">Submitted</th>
                                <th scope="col" class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($websites as $website): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($website['logo_path'])): ?>
                                                <img src="<?= e($website['logo_path']) ?>" alt=""
                                                     class="rg-site-logo" style="width:36px;height:36px">
                                            <?php endif; ?>
                                            <div class="min-w-0">
                                                <strong class="d-block text-truncate"><?= e($website['name']) ?></strong>
                                                <span class="rg-muted small"><?= e($website['domain']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?= e($website['owner_name'] ?? '') ?>
                                        <span class="rg-muted small d-block"><?= e($website['owner_email'] ?? '') ?></span>
                                    </td>
                                    <td><?= e($website['category_name'] ?? '—') ?></td>
                                    <td><?= website_status_badge($website['status']) ?></td>
                                    <td><?= e(date('d M Y', strtotime($website['submitted_at']))) ?></td>
                                    <td class="text-end">
                                        <a class="btn btn-rg-primary btn-sm"
                                           href="/admin/websites/<?= (int) $website['id'] ?>">
                                            Review
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
