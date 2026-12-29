<section class="rg-section pt-2">
    <div class="container">
        <h1 class="rg-section-title">RankGrow Blog</h1>
        <p class="rg-muted">SEO guides, growth strategies and product updates.</p>

        <?php if ($posts): ?>
            <div class="row g-3 mt-2">
                <?php foreach ($posts as $post): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="rg-card h-100">
                            <?php if (!empty($post['featured_image'])): ?>
                                <img src="<?= e($post['featured_image']) ?>"
                                     alt="<?= e($post['title']) ?>"
                                     class="img-fluid rounded mb-3" loading="lazy">
                            <?php endif; ?>
                            <?php if (!empty($post['category_name'])): ?>
                                <span class="badge rg-badge-category align-self-start mb-2">
                                    <?= e($post['category_name']) ?>
                                </span>
                            <?php endif; ?>
                            <h2 class="h6"><a class="rg-card-title" href="/blog/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a></h2>
                            <p class="rg-muted small rg-clamp-2"><?= e($post['excerpt'] ?? '') ?></p>
                            <span class="rg-muted small mt-auto">
                                <?= e(date('d M Y', strtotime($post['published_at']))) ?>
                                <?php if (!empty($post['author_name'])): ?>
                                    · <?= e($post['author_name']) ?>
                                <?php endif; ?>
                            </span>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="rg-empty mt-4">
                <i class="bi bi-journal-text"></i>
                No articles published yet. Our first SEO guides are on the way —
                meanwhile, <a href="/seo-tools">explore the SEO tools</a> or
                <a href="/submit-website">submit your website</a>.
            </div>
        <?php endif; ?>
    </div>
</section>
