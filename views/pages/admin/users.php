<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1"><i class="bi bi-people me-2"></i>Manage Users</h1>
        <p class="rg-muted"><?= number_format((int) $pagination['total']) ?> registered user(s).</p>

        <form method="get" action="/admin/users" class="row g-2 my-3" role="search">
            <div class="col-md-6">
                <input type="search" name="q" class="form-control"
                       placeholder="Search by name or email…"
                       value="<?= e($query) ?>" aria-label="Search users">
            </div>
            <div class="col-md-2">
                <button class="btn btn-rg-primary w-100" type="submit">
                    <i class="bi bi-search me-1"></i>Search
                </button>
            </div>
        </form>

        <?php if ($users): ?>
            <div class="rg-card p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>User</th><th>Role</th><th>Status</th>
                                <th>Websites</th><th>Joined</th><th>Last Login</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($users as $row): ?>
                            <tr>
                                <td>
                                    <strong><?= e($row['name']) ?></strong><br>
                                    <span class="rg-muted small"><?= e($row['email']) ?></span>
                                </td>
                                <td>
                                    <?php if ($row['role'] === 'admin'): ?>
                                        <span class="badge text-bg-primary">Admin</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">User</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $row['status'] === 'active' ? 'text-bg-success' : 'text-bg-danger' ?>">
                                        <?= e(ucfirst($row['status'])) ?>
                                    </span>
                                </td>
                                <td><?= number_format((int) $row['website_count']) ?></td>
                                <td class="small"><?= e(date('d M Y', strtotime($row['created_at']))) ?></td>
                                <td class="small"><?= $row['last_login_at'] ? e(time_ago($row['last_login_at'])) : 'Never' ?></td>
                                <td class="text-end">
                                    <a class="btn btn-rg-outline btn-sm"
                                       href="/admin/users/<?= (int) $row['id'] ?>">Manage</a>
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
                <i class="bi bi-people"></i>
                No users found<?= $query !== '' ? ' for “' . e($query) . '”' : '' ?>.
            </div>
        <?php endif; ?>
    </div>
</section>
