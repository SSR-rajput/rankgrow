<section class="rg-section pt-2">
    <div class="container" style="max-width:900px">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1">
            <?= $post ? 'Edit Blog Post' : 'New Blog Post' ?>
        </h1>
        <p class="rg-muted">
            Separate paragraphs with a blank line. Start a line with
            <code>## </code> for a heading. HTML is escaped for safety.
        </p>

        <form method="post" enctype="multipart/form-data" class="rg-card"
              action="<?= $post ? '/admin/blog/' . (int) $post['id'] . '/update' : '/admin/blog' ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="post-title">Title</label>
                    <input class="form-control" id="post-title" name="title" required maxlength="255"
                           value="<?= e($post['title'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="post-slug">Slug (optional)</label>
                    <input class="form-control" id="post-slug" name="slug" maxlength="280"
                           value="<?= e($post['slug'] ?? '') ?>" placeholder="auto from title">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="post-category">Category</label>
                    <select class="form-select" id="post-category" name="blog_category_id">
                        <option value="0">No category</option>
                        <?php foreach ($blogCategories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"
                                <?= (int) ($post['blog_category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                                <?= e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="post-status">Status</label>
                    <select class="form-select" id="post-status" name="status">
                        <option value="draft" <?= ($post['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>
                            Draft
                        </option>
                        <option value="published" <?= ($post['status'] ?? '') === 'published' ? 'selected' : '' ?>>
                            Published
                        </option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="post-excerpt">Excerpt</label>
                    <textarea class="form-control" id="post-excerpt" name="excerpt" rows="2"
                              maxlength="500"><?= e($post['excerpt'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="post-body">Article Body</label>
                    <textarea class="form-control" id="post-body" name="body" rows="14"
                              required><?= e($post['body'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="post-image">
                        Featured Image <?= !empty($post['featured_image']) ? '(leave empty to keep current)' : '' ?>
                    </label>
                    <input class="form-control" id="post-image" name="featured_image" type="file"
                           accept="image/png,image/jpeg,image/webp,image/gif">
                    <?php if (!empty($post['featured_image'])): ?>
                        <img src="<?= e($post['featured_image']) ?>" alt="Current featured image"
                             class="img-fluid rounded mt-2" style="max-width:260px" loading="lazy">
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="post-seo-title">SEO Title (optional)</label>
                    <input class="form-control" id="post-seo-title" name="seo_title" maxlength="255"
                           value="<?= e($post['seo_title'] ?? '') ?>">
                    <label class="form-label mt-3" for="post-meta">Meta Description (optional)</label>
                    <textarea class="form-control" id="post-meta" name="meta_description" rows="2"
                              maxlength="320"><?= e($post['meta_description'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-rg-primary" type="submit">
                    <i class="bi bi-save me-1"></i><?= $post ? 'Save Changes' : 'Create Post' ?>
                </button>
                <a class="btn btn-rg-outline" href="/admin/blog">Back to Blog</a>
            </div>
        </form>
    </div>
</section>
