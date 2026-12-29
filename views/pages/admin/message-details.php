<section class="rg-section pt-2">
    <div class="container" style="max-width:820px">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1"><?= e($message['subject']) ?></h1>
        <p class="rg-muted">
            From <strong><?= e($message['name']) ?></strong>
            &lt;<?= e($message['email']) ?>&gt; ·
            <?= e(date('d M Y, h:i A', strtotime($message['created_at']))) ?> ·
            Status: <strong><?= e(ucfirst($message['status'])) ?></strong>
        </p>
        <article class="rg-card">
            <p class="mb-0"><?= nl2br(e($message['message'])) ?></p>
        </article>
        <div class="d-flex gap-2 flex-wrap mt-4">
            <a class="btn btn-rg-primary btn-sm"
               href="mailto:<?= e($message['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $message['subject'])) ?>">
                <i class="bi bi-reply me-1"></i>Reply by Email
            </a>
            <?php foreach (['read' => 'Mark Read', 'replied' => 'Mark Replied', 'archived' => 'Archive'] as $value => $label): ?>
                <?php if ($message['status'] !== $value): ?>
                    <form method="post" action="/admin/messages/<?= (int) $message['id'] ?>/status" class="d-inline">
                        <?= csrf_field() ?>
                        <button class="btn btn-rg-outline btn-sm" type="submit"
                                name="status" value="<?= e($value) ?>"><?= e($label) ?></button>
                    </form>
                <?php endif; ?>
            <?php endforeach; ?>
            <form method="post" action="/admin/messages/<?= (int) $message['id'] ?>/delete" class="d-inline"
                  data-confirm="Delete this message permanently?">
                <?= csrf_field() ?>
                <button class="btn btn-outline-danger btn-sm" type="submit">
                    <i class="bi bi-trash me-1"></i>Delete
                </button>
            </form>
            <a class="btn btn-rg-outline btn-sm" href="/admin/messages">Back to Messages</a>
        </div>
    </div>
</section>
