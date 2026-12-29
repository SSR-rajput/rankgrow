<section class="rg-section pt-2">
    <div class="container">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">Review Submission</h1>
                <p class="rg-muted mb-0">
                    Status: <?= website_status_badge($website['status']) ?>
                    · Submitted <?= e(date('d M Y, h:i A', strtotime($website['submitted_at']))) ?>
                </p>
            </div>
            <a class="btn btn-rg-outline" href="/admin/websites?status=pending">
                <i class="bi bi-arrow-left me-1"></i>Back to Queue
            </a>
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <article class="rg-card h-100">
                    <div class="d-flex align-items-start gap-3 flex-wrap">
                        <?php if (!empty($website['logo_path'])): ?>
                            <img src="<?= e($website['logo_path']) ?>"
                                 alt="<?= e($website['name']) ?> logo"
                                 class="rg-site-logo" style="width:72px;height:72px">
                        <?php else: ?>
                            <span class="rg-site-logo rg-site-logo-fallback"
                                  style="width:72px;height:72px;font-size:1.8rem" aria-hidden="true">
                                <?= e(mb_strtoupper(mb_substr($website['name'], 0, 1))) ?>
                            </span>
                        <?php endif; ?>
                        <div class="flex-grow-1 min-w-0">
                            <h2 class="h4 mb-1"><?= e($website['name']) ?></h2>
                            <p class="rg-muted mb-2">
                                <a href="<?= e($website['url']) ?>" target="_blank"
                                   rel="ugc nofollow noopener"><?= e($website['url']) ?></a>
                            </p>
                            <?php if (!empty($website['category_name'])): ?>
                                <span class="badge rg-badge-category"><?= e($website['category_name']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($website['is_featured'])): ?>
                                <span class="badge rg-badge-sponsored">Sponsored</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <h3 class="h6 mt-4">Short Description</h3>
                    <p class="rg-muted"><?= e($website['short_description']) ?></p>

                    <?php if (!empty($website['long_description'])): ?>
                        <h3 class="h6 mt-4">Detailed Description</h3>
                        <p class="rg-muted"><?= nl2br(e($website['long_description'])) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($website['keywords'])): ?>
                        <h3 class="h6 mt-4">Keywords</h3>
                        <p class="mb-0">
                            <?php foreach (explode(',', $website['keywords']) as $keyword): ?>
                                <span class="badge rg-badge-category me-1"><?= e(trim($keyword)) ?></span>
                            <?php endforeach; ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($website['admin_note'])): ?>
                        <div class="alert alert-info mt-4 mb-0">
                            <strong>Previous admin note:</strong> <?= e($website['admin_note']) ?>
                        </div>
                    <?php endif; ?>
                </article>
            </div>

            <div class="col-lg-4">
                <article class="rg-card mb-3">
                    <h2 class="h6">Owner</h2>
                    <dl class="row small mb-0">
                        <dt class="col-5 rg-muted">Name</dt>
                        <dd class="col-7"><?= e($website['owner_name'] ?? '—') ?></dd>
                        <dt class="col-5 rg-muted">Account Email</dt>
                        <dd class="col-7 text-break"><?= e($website['owner_email'] ?? '—') ?></dd>
                        <dt class="col-5 rg-muted">Contact Email</dt>
                        <dd class="col-7 text-break"><?= e($website['contact_email']) ?></dd>
                        <dt class="col-5 rg-muted">Domain</dt>
                        <dd class="col-7"><?= e($website['domain']) ?></dd>
                        <dt class="col-5 rg-muted">Views</dt>
                        <dd class="col-7"><?= number_format((int) $website['views_count']) ?></dd>
                        <dt class="col-5 rg-muted">Verified</dt>
                        <dd class="col-7"><?= !empty($website['is_verified']) ? 'Yes' : 'No' ?></dd>
                    </dl>
                    <?php if ($website['status'] === 'approved'): ?>
                        <a class="btn btn-rg-outline btn-sm mt-3"
                           href="/website/<?= e($website['slug']) ?>">
                            <i class="bi bi-eye me-1"></i>View Public Listing
                        </a>
                    <?php endif; ?>
                </article>

                <article class="rg-card">
                    <h2 class="h6">Review Decision</h2>

                    <form method="post"
                          action="/admin/websites/<?= (int) $website['id'] ?>/approve"
                          class="mb-3"
                          data-confirm="Approve this website and publish it in the directory?">
                        <?= csrf_field() ?>
                        <button class="btn btn-success w-100" type="submit">
                            <i class="bi bi-patch-check me-1"></i>Approve and Publish
                        </button>
                    </form>

                    <form method="post"
                          action="/admin/websites/<?= (int) $website['id'] ?>/request-changes"
                          class="mb-3">
                        <?= csrf_field() ?>
                        <label class="form-label" for="changes_reason">Request Changes</label>
                        <textarea class="form-control mb-2" id="changes_reason" name="reason"
                                  rows="3" required minlength="5" maxlength="1000"
                                  placeholder="Explain what the owner should update."></textarea>
                        <button class="btn btn-info w-100" type="submit">
                            <i class="bi bi-pencil-square me-1"></i>Request Changes
                        </button>
                    </form>

                    <form method="post"
                          action="/admin/websites/<?= (int) $website['id'] ?>/reject"
                          data-confirm="Reject this submission? The owner will see your reason.">
                        <?= csrf_field() ?>
                        <label class="form-label" for="reject_reason">Reject Submission</label>
                        <textarea class="form-control mb-2" id="reject_reason" name="reason"
                                  rows="3" required minlength="5" maxlength="1000"
                                  placeholder="Explain why this submission is rejected."></textarea>
                        <button class="btn btn-outline-danger w-100" type="submit">
                            <i class="bi bi-x-circle me-1"></i>Reject
                        </button>
                    </form>
                </article>

                <article class="rg-card mt-3">
                    <h2 class="h6">Featured &amp; Suspension</h2>
                    <p class="rg-muted small">
                        Featured:
                        <strong><?= !empty($website['is_featured'])
                            ? 'Yes' . (!empty($website['featured_until'])
                                ? ' until ' . e(date('d M Y', strtotime($website['featured_until'])))
                                : ' (until removed)')
                            : 'No' ?></strong>
                    </p>
                    <?php if ($website['status'] === 'approved' && empty($website['is_featured'])): ?>
                        <form method="post" class="row g-2 align-items-end mb-3"
                              action="/admin/websites/<?= (int) $website['id'] ?>/feature">
                            <?= csrf_field() ?>
                            <input type="hidden" name="featured" value="1">
                            <div class="col-6">
                                <label class="form-label" for="feature-days">Days (0 = until removed)</label>
                                <input class="form-control" id="feature-days" name="days"
                                       type="number" min="0" max="365" value="7">
                            </div>
                            <div class="col-6">
                                <button class="btn btn-rg-primary w-100" type="submit">
                                    <i class="bi bi-star me-1"></i>Feature Listing
                                </button>
                            </div>
                        </form>
                    <?php elseif (!empty($website['is_featured'])): ?>
                        <form method="post" class="mb-3"
                              action="/admin/websites/<?= (int) $website['id'] ?>/feature"
                              data-confirm="Remove featured placement from this listing?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="featured" value="0">
                            <button class="btn btn-rg-outline w-100" type="submit">
                                <i class="bi bi-star me-1"></i>Remove Featured
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($website['status'] === 'suspended'): ?>
                        <form method="post"
                              action="/admin/websites/<?= (int) $website['id'] ?>/unsuspend"
                              data-confirm="Lift the suspension on this listing?">
                            <?= csrf_field() ?>
                            <button class="btn btn-success w-100" type="submit">
                                <i class="bi bi-check-circle me-1"></i>Lift Suspension
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="post"
                              action="/admin/websites/<?= (int) $website['id'] ?>/suspend"
                              data-confirm="Suspend this listing and remove it from the directory?">
                            <?= csrf_field() ?>
                            <label class="form-label" for="suspend_reason">Suspend Listing</label>
                            <textarea class="form-control mb-2" id="suspend_reason" name="reason"
                                      rows="2" maxlength="1000"
                                      placeholder="Reason shown to the owner (optional)."></textarea>
                            <button class="btn btn-outline-danger w-100" type="submit">
                                <i class="bi bi-slash-circle me-1"></i>Suspend
                            </button>
                        </form>
                    <?php endif; ?>
                </article>
            </div>
        </div>
    </div>
</section>
