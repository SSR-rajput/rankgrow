<?php
/**
 * Shared website submission / edit form.
 * Expects: $categories, $website (null for a new submission),
 * $formAction, $submitLabel.
 */
$isEdit = !empty($website);
$value = static function (string $key) use ($website): string {
    $old = old($key);
    if ($old !== '') {
        return $old;
    }
    return isset($website[$key]) ? (string) $website[$key] : '';
};
$selectedCategory = old('category_id') !== ''
    ? (int) old('category_id')
    : (int) ($website['category_id'] ?? 0);
?>
<form method="post" action="<?= e($formAction) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php /* Honeypot: hidden from real users, bots that fill it are rejected. */ ?>
    <div class="d-none" aria-hidden="true">
        <label for="company_website">Company Website</label>
        <input type="text" id="company_website" name="company_website"
               tabindex="-1" autocomplete="off">
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="name">Website Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" required
                   maxlength="190" value="<?= e($value('name')) ?>"
                   placeholder="For example: Example Company">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="url">Website URL <span class="text-danger">*</span></label>
            <input type="url" class="form-control" id="url" name="url" required
                   maxlength="500" value="<?= e($value('url')) ?>"
                   placeholder="https://example.com">
            <div class="form-text rg-muted">Only public http:// or https:// websites can be listed.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="category_id">Category <span class="text-danger">*</span></label>
            <select class="form-select" id="category_id" name="category_id" required>
                <option value="">Choose a category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"
                        <?= $selectedCategory === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="contact_email">Contact Email <span class="text-danger">*</span></label>
            <input type="email" class="form-control" id="contact_email" name="contact_email"
                   required maxlength="190"
                   value="<?= e($value('contact_email') !== '' ? $value('contact_email') : (current_user()['email'] ?? '')) ?>"
                   placeholder="you@example.com">
            <div class="form-text rg-muted">Used by our review team. It is not shown publicly.</div>
        </div>
        <div class="col-12">
            <label class="form-label" for="short_description">Short Description <span class="text-danger">*</span></label>
            <textarea class="form-control" id="short_description" name="short_description"
                      rows="2" required minlength="20" maxlength="300"
                      placeholder="One or two sentences about what your website offers (20–300 characters)."><?= e($value('short_description')) ?></textarea>
        </div>
        <div class="col-12">
            <label class="form-label" for="long_description">Detailed Description</label>
            <textarea class="form-control" id="long_description" name="long_description"
                      rows="5" maxlength="5000"
                      placeholder="Tell visitors more about your services, audience and what makes your website useful."><?= e($value('long_description')) ?></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="keywords">Keywords</label>
            <input type="text" class="form-control" id="keywords" name="keywords"
                   maxlength="500" value="<?= e($value('keywords')) ?>"
                   placeholder="seo tools, website audit, growth">
            <div class="form-text rg-muted">Up to 10 keywords, separated by commas.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="logo">Website Logo</label>
            <input type="file" class="form-control" id="logo" name="logo"
                   accept="image/png,image/jpeg,image/webp,image/gif">
            <div class="form-text rg-muted">PNG, JPEG, WebP or GIF, maximum 8 MB. Large images are resized automatically.</div>
            <?php if ($isEdit && !empty($website['logo_path'])): ?>
                <div class="d-flex align-items-center gap-2 mt-2">
                    <img src="<?= e($website['logo_path']) ?>" alt="Current logo"
                         class="rg-site-logo" style="width:40px;height:40px">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remove_logo"
                               name="remove_logo" value="1">
                        <label class="form-check-label" for="remove_logo">Remove current logo</label>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="alert alert-info mt-4 mb-0">
        <i class="bi bi-info-circle me-1"></i>
        Every submission is reviewed before it goes live. Approved websites appear in the
        public directory; if changes are needed, you will see the reason under My Websites.
        <?php if ($isEdit): ?>
            Saving changes sends the listing back to <strong>Pending Approval</strong>.
        <?php endif; ?>
    </div>

    <div class="d-flex gap-2 flex-wrap mt-4">
        <button type="submit" class="btn btn-rg-primary">
            <i class="bi bi-send me-1"></i><?= e($submitLabel) ?>
        </button>
        <a class="btn btn-rg-outline" href="/user/websites">Cancel</a>
    </div>
</form>
