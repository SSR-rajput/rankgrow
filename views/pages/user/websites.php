<section class="rg-section pt-2">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">My Websites</h1>
                <p class="rg-muted mb-0">
                    <?php if ($isAdmin): ?>
                        Admin account — no listing limit.
                    <?php else: ?>
                        <?= e($plan['name'] ?? 'Free') ?> plan:
                        <?= (int) $usedListings ?> of <?= (int) $maxListings ?>
                        listing<?= (int) $maxListings === 1 ? '' : 's' ?> used.
                        <a href="/pricing">View plans</a>
                    <?php endif; ?>
                </p>
            </div>
            <a class="btn btn-rg-primary" href="/submit-website">
                <i class="bi bi-plus-circle me-1"></i>Submit New Website
            </a>
        </div>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet.
            </div>
        <?php elseif (!$websites): ?>
            <div class="rg-empty">
                <i class="bi bi-globe2"></i>
                You have not submitted any websites yet.
                <a href="/submit-website">Submit your first website</a> to get listed.
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($websites as $website): ?>
                    <div class="col-12">
                        <article class="rg-card">
                            <div class="d-flex align-items-start gap-3 flex-wrap">
                                <?php if (!empty($website['logo_path'])): ?>
                                    <img src="<?= e($website['logo_path']) ?>"
                                         alt="<?= e($website['name']) ?> logo" class="rg-site-logo">
                                <?php else: ?>
                                    <span class="rg-site-logo rg-site-logo-fallback" aria-hidden="true">
                                        <?= e(mb_strtoupper(mb_substr($website['name'], 0, 1))) ?>
                                    </span>
                                <?php endif; ?>
                                <div class="flex-grow-1 min-w-0">
                                    <h2 class="h6 mb-1">
                                        <?= e($website['name']) ?>
                                        <?= website_status_badge($website['status']) ?>
                                        <?php if (!empty($website['is_featured'])): ?>
                                            <span class="badge rg-badge-sponsored">Sponsored</span>
                                        <?php endif; ?>
                                    </h2>
                                    <p class="rg-muted small mb-1">
                                        <?= e($website['domain']) ?>
                                        <?php if (!empty($website['category_name'])): ?>
                                            · <?= e($website['category_name']) ?>
                                        <?php endif; ?>
                                        · Submitted <?= e(date('d M Y', strtotime($website['submitted_at']))) ?>
                                        · <i class="bi bi-eye"></i> <?= number_format((int) $website['views_count']) ?> views
                                    </p>
                                    <p class="rg-muted small mb-0 rg-clamp-2">
                                        <?= e($website['short_description']) ?>
                                    </p>
                                    <?php if (!empty($website['admin_note'])
                                        && in_array($website['status'], ['rejected', 'changes_requested'], true)): ?>
                                        <div class="alert alert-<?= $website['status'] === 'rejected' ? 'danger' : 'info' ?> mt-3 mb-0 py-2">
                                            <strong><?= $website['status'] === 'rejected' ? 'Reason for rejection:' : 'Changes requested:' ?></strong>
                                            <?= e($website['admin_note']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-2 flex-wrap">
                                    <?php if ($website['status'] === 'approved'): ?>
                                        <a class="btn btn-rg-outline btn-sm"
                                           href="/website/<?= e($website['slug']) ?>">
                                            <i class="bi bi-eye me-1"></i>View Listing
                                        </a>
                                    <?php endif; ?>
                                    <?php if (in_array($website['status'], ['pending', 'approved', 'changes_requested'], true)): ?>
                                        <form method="post"
                                              action="/user/websites/<?= (int) $website['id'] ?>/audit">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-rg-outline btn-sm" type="submit">
                                                <i class="bi bi-clipboard2-pulse me-1"></i>Run SEO Audit
                                            </button>
                                        </form>
                                        <a class="btn btn-rg-outline btn-sm"
                                           href="/user/audits?website_id=<?= (int) $website['id'] ?>">
                                            <i class="bi bi-file-text me-1"></i>Audit History
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($website['status'] !== 'suspended'): ?>
                                        <a class="btn btn-rg-outline btn-sm"
                                           href="/user/websites/<?= (int) $website['id'] ?>/edit">
                                            <i class="bi bi-pencil me-1"></i>Edit
                                        </a>
                                    <?php endif; ?>
                                    <form method="post"
                                          action="/user/websites/<?= (int) $website['id'] ?>/delete"
                                          data-confirm="Delete this website submission? This cannot be undone.">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-outline-danger btn-sm" type="submit">
                                            <i class="bi bi-trash me-1"></i>Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
