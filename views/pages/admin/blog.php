<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
            <h1 class="rg-section-title mb-0"><i class="bi bi-journal-text me-2"></i>Blog Posts</h1>
            <a class="btn btn-rg-primary" href="/admin/blog/new">
                <i class="bi bi-plus-circle me-1"></i>New Post
            </a>
        </div>
        <p class="rg-muted">Published posts appear on the public blog and in the sitemap.</p>

        <ul class="nav nav-pills rg-pills my-3">
            <?php foreach (['all' => 'All', 'published' => 'Published', 'draft' => 'Drafts'] as $value => $label): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $selectedStatus === $value ? 'active' : '' ?>"
                       href="/admin/blog?status=<?= e($value) ?>"><?= e($label) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if ($posts): ?>
            <div class="rg-card p-0 overflow-hidden mb-4">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr><th>Title</th><th>Category</th><th>Status</th><th>Views</th><th>Updated</th><th class="text-end">Actions</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td>
                                    <strong><?= e($post['title']) ?></strong><br>
                                    <span class="rg-muted small">/blog/<?= e($post['slug']) ?></span>
                                </td>
                                <td class="small"><?= e($post['category_name'] ?? '—') ?></td>
                                <td>
                                    <span class="badge <?= $post['status'] === 'published' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                        <?= e(ucfirst($post['status'])) ?>
                                    </span>
                                </td>
                                <td><?= number_format((int) $post['views_count']) ?></td>
                                <td class="small"><?= e(time_ago($post['updated_at'])) ?></td>
                                <td class="text-end">
                                    <?php if ($post['status'] === 'published'): ?>
                                        <a class="btn btn-rg-outline btn-sm" href="/blog/<?= e($post['slug']) ?>">View</a>
                                    <?php endif; ?>
                                    <a class="btn btn-rg-outline btn-sm"
                                       href="/admin/blog/<?= (int) $post['id'] ?>/edit">Edit</a>
                                    <form method="post" class="d-inline"
                                          action="/admin/blog/<?= (int) $post['id'] ?>/delete"
                                          data-confirm="Delete this blog post permanently?">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?= pagination_links($pagination) ?>
        <?php else: ?>
            <div class="rg-empty my-4">
                <i class="bi bi-journal-text"></i>
                No blog posts yet. Write your first SEO guide.
            </div>
        <?php endif; ?>

        <div class="rg-card mt-4">
            <h2 class="h6">Blog Categories</h2>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <?php foreach ($blogCategories as $category): ?>
                    <span class="badge rg-badge-category d-inline-flex align-items-center gap-2">
                        <?= e($category['name']) ?> (<?= (int) $category['post_count'] ?>)
                        <form method="post" class="d-inline"
                              action="/admin/blog-categories/<?= (int) $category['id'] ?>/delete"
                              data-confirm="Delete this blog category? Posts will become uncategorised.">
                            <?= csrf_field() ?>
                            <button class="btn btn-link btn-sm text-danger p-0" type="submit"
                                    aria-label="Delete category <?= e($category['name']) ?>">
                                <i class="bi bi-x-circle"></i>
                            </button>
                        </form>
                    </span>
                <?php endforeach; ?>
            </div>
            <form method="post" action="/admin/blog-categories" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <div class="col-md-4">
                    <label class="form-label" for="blog-cat-name">New Category Name</label>
                    <input class="form-control" id="blog-cat-name" name="name" required maxlength="100">
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="blog-cat-description">Description</label>
                    <input class="form-control" id="blog-cat-description" name="description" maxlength="500">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-rg-primary" type="submit">
                        <i class="bi bi-plus-circle me-1"></i>Add Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
