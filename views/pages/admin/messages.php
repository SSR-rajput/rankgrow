<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1"><i class="bi bi-envelope me-2"></i>Contact Messages</h1>
        <p class="rg-muted"><?= number_format((int) $pagination['total']) ?> message(s).</p>

        <ul class="nav nav-pills rg-pills my-3">
            <?php foreach (['all' => 'All', 'unread' => 'Unread', 'read' => 'Read',
                            'replied' => 'Replied', 'archived' => 'Archived'] as $value => $label): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $selectedStatus === $value ? 'active' : '' ?>"
                       href="/admin/messages?status=<?= e($value) ?>"><?= e($label) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if ($messages): ?>
            <div class="rg-card p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr><th>From</th><th>Subject</th><th>Status</th><th>Received</th><th></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($messages as $message): ?>
                            <tr>
                                <td>
                                    <strong><?= e($message['name']) ?></strong><br>
                                    <span class="rg-muted small"><?= e($message['email']) ?></span>
                                </td>
                                <td><?= e($message['subject']) ?></td>
                                <td>
                                    <span class="badge <?= $message['status'] === 'unread' ? 'text-bg-warning' : 'text-bg-secondary' ?>">
                                        <?= e(ucfirst($message['status'])) ?>
                                    </span>
                                </td>
                                <td class="small"><?= e(time_ago($message['created_at'])) ?></td>
                                <td class="text-end">
                                    <a class="btn btn-rg-outline btn-sm"
                                       href="/admin/messages/<?= (int) $message['id'] ?>">Read</a>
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
                <i class="bi bi-envelope"></i>
                No messages in this state.
            </div>
        <?php endif; ?>
    </div>
</section>
