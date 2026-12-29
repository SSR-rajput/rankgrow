<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1"><i class="bi bi-grid me-2"></i>Categories</h1>
        <p class="rg-muted">Directory categories shown on the homepage, Explore filter and submission form.</p>

        <div class="rg-card mb-4">
            <h2 class="h6">Add Category</h2>
            <form method="post" action="/admin/categories" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <div class="col-md-3">
                    <label class="form-label" for="new-name">Name</label>
                    <input class="form-control" id="new-name" name="name" required maxlength="100"
                           placeholder="e.g. Technology">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="new-slug">Slug (optional)</label>
                    <input class="form-control" id="new-slug" name="slug" maxlength="120"
                           placeholder="auto from name">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="new-description">Description</label>
                    <input class="form-control" id="new-description" name="description" maxlength="500">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="new-icon">Icon</label>
                    <input class="form-control" id="new-icon" name="icon" maxlength="60"
                           placeholder="bi-laptop">
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="new-sort">Sort</label>
                    <input class="form-control" id="new-sort" name="sort_order" type="number" value="0">
                </div>
                <div class="col-md-1">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="new-active"
                               name="is_active" value="1" checked>
                        <label class="form-check-label" for="new-active">Active</label>
                    </div>
                </div>
                <div class="col-12">
                    <button class="btn btn-rg-primary btn-sm" type="submit">
                        <i class="bi bi-plus-circle me-1"></i>Add Category
                    </button>
                </div>
            </form>
        </div>

        <div class="rg-card p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th><th>Slug</th><th>Description</th><th>Icon</th>
                            <th>Sort</th><th>Websites</th><th>Active</th><th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td colspan="8" class="p-0">
                                <form method="post"
                                      action="/admin/categories/<?= (int) $category['id'] ?>/update"
                                      class="row g-2 align-items-center px-3 py-2">
                                    <?= csrf_field() ?>
                                    <div class="col-md-2">
                                        <input class="form-control form-control-sm" name="name"
                                               value="<?= e($category['name']) ?>" required maxlength="100"
                                               aria-label="Category name">
                                    </div>
                                    <div class="col-md-2">
                                        <input class="form-control form-control-sm" name="slug"
                                               value="<?= e($category['slug']) ?>" maxlength="120"
                                               aria-label="Category slug">
                                    </div>
                                    <div class="col-md-3">
                                        <input class="form-control form-control-sm" name="description"
                                               value="<?= e($category['description'] ?? '') ?>" maxlength="500"
                                               aria-label="Category description">
                                    </div>
                                    <div class="col-md-1">
                                        <input class="form-control form-control-sm" name="icon"
                                               value="<?= e($category['icon'] ?? '') ?>" maxlength="60"
                                               aria-label="Category icon">
                                    </div>
                                    <div class="col-md-1">
                                        <input class="form-control form-control-sm" name="sort_order"
                                               type="number" value="<?= (int) $category['sort_order'] ?>"
                                               aria-label="Sort order">
                                    </div>
                                    <div class="col-md-1 small">
                                        <?= number_format((int) $category['website_count']) ?> site(s)
                                    </div>
                                    <div class="col-md-1">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox"
                                                   name="is_active" value="1"
                                                   id="active-<?= (int) $category['id'] ?>"
                                                   <?= !empty($category['is_active']) ? 'checked' : '' ?>>
                                            <label class="form-check-label small"
                                                   for="active-<?= (int) $category['id'] ?>">Active</label>
                                        </div>
                                    </div>
                                    <div class="col-md-1 text-end">
                                        <button class="btn btn-rg-primary btn-sm" type="submit">Save</button>
                                    </div>
                                </form>
                                <form method="post"
                                      action="/admin/categories/<?= (int) $category['id'] ?>/delete"
                                      class="px-3 pb-2 text-end"
                                      data-confirm="Delete this category? Websites in it will become uncategorised.">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-outline-danger btn-sm" type="submit">
                                        <i class="bi bi-trash me-1"></i>Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
