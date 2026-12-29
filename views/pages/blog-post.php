<section class="rg-section pt-2">
    <div class="container" style="max-width:820px">
        <?php if (!empty($post['category_name'])): ?>
            <span class="badge rg-badge-category mb-2"><?= e($post['category_name']) ?></span>
        <?php endif; ?>
        <h1 class="rg-section-title"><?= e($post['title']) ?></h1>
        <p class="rg-muted small">
            <?= e(date('d M Y', strtotime($post['published_at']))) ?>
            <?php if (!empty($post['author_name'])): ?>
                · By <?= e($post['author_name']) ?>
            <?php endif; ?>
            · <?= number_format((int) $post['views_count']) ?> views
        </p>
        <?php if (!empty($post['featured_image'])): ?>
            <img src="<?= e($post['featured_image']) ?>" alt="<?= e($post['title']) ?>"
                 class="img-fluid rounded mb-4" loading="lazy">
        <?php endif; ?>
        <?php if (!empty($post['excerpt'])): ?>
            <p class="lead"><?= e($post['excerpt']) ?></p>
        <?php endif; ?>
        <article class="rg-card">
            <?php foreach (preg_split('/\r\n\r\n|\n\n/', trim($post['body'])) as $paragraph): ?>
                <?php if (str_starts_with(trim($paragraph), '## ')): ?>
                    <h2 class="h5 mt-3"><?= e(trim(substr(trim($paragraph), 3))) ?></h2>
                <?php else: ?>
                    <p><?= nl2br(e(trim($paragraph))) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
        </article>
        <p class="mt-4">
            <a class="btn btn-rg-outline btn-sm" href="/blog">
                <i class="bi bi-arrow-left me-1"></i>Back to Blog
            </a>
        </p>
    </div>
</section>
