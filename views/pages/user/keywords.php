<section class="rg-section pt-2">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">Keyword Tracking</h1>
                <p class="rg-muted mb-0">
                    <?= e($plan['name'] ?? 'Free') ?> plan:
                    <?= (int) $keywordCount ?> of
                    <?= $keywordLimit === null ? 'unlimited' : (int) $keywordLimit ?>
                    tracked keywords used.
                    <a href="/pricing">View plans</a>
                </p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <form method="post" action="/user/keywords/sync" class="d-inline">
                    <?= csrf_field() ?>
                    <button class="btn btn-rg-primary" type="submit">
                        <i class="bi bi-arrow-repeat me-1"></i>Sync Search Console Data
                    </button>
                </form>
                <a class="btn btn-rg-outline" href="/user/search-console">
                    <i class="bi bi-google me-1"></i>Search Console
                </a>
            </div>
        </div>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning">
                <strong>Setup required:</strong> the database is not connected yet.
            </div>
        <?php endif; ?>

        <?php if (!$googleConfigured): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-1"></i>
                <strong>Configuration required:</strong> Google Search Console is not
                configured on this server yet, so keyword performance data cannot be
                collected. You can still add keywords below; they will start
                collecting clicks, impressions, CTR and average position once the
                site administrator adds the Google OAuth credentials and you connect
                your verified property. No data is ever fabricated.
            </div>
        <?php elseif (!$searchConsoleConnected): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-1"></i>
                Connect your verified Google Search Console property to collect real
                clicks, impressions, CTR and average position for your keywords.
                <a href="/user/search-console">Connect Search Console</a>
            </div>
        <?php elseif (empty($mappedProperties)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-1"></i>
                Google Search Console is connected. Map a verified property to your
                website to start collecting keyword data.
                <a href="/user/search-console">Map a property</a>
            </div>
        <?php endif; ?>

        <p class="rg-muted small">
            Performance data comes only from Google Search Console for properties
            you verified. <strong>Average position</strong> is reported exactly as
            Search Console defines it — it is not a live search-result rank.
            RankGrow never scrapes Google and never guarantees rankings.
        </p>

        <div class="rg-card mb-4">
            <h2 class="h5">Add a Keyword</h2>
            <?php if (!$websites): ?>
                <p class="rg-muted mb-0">
                    You have no websites yet.
                    <a href="/submit-website">Submit your website</a> first, then track its keywords.
                </p>
            <?php else: ?>
                <form method="post" action="/user/keywords" class="row g-2 align-items-end">
                    <?= csrf_field() ?>
                    <div class="col-md-4">
                        <label class="form-label" for="website_id">Website</label>
                        <select class="form-select" id="website_id" name="website_id" required>
                            <?php foreach ($websites as $website): ?>
                                <option value="<?= (int) $website['id'] ?>"
                                    <?= $websiteFilter === (int) $website['id'] ? 'selected' : '' ?>>
                                    <?= e($website['name']) ?> (<?= e($website['domain']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="keyword">Keyword</label>
                        <input class="form-control" type="text" id="keyword" name="keyword"
                               maxlength="255" required placeholder="e.g. best seo tools india">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="device">Device</label>
                        <select class="form-select" id="device" name="device">
                            <option value="all">All devices</option>
                            <option value="desktop">Desktop</option>
                            <option value="mobile">Mobile</option>
                            <option value="tablet">Tablet</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="country">Country</label>
                        <input class="form-control" type="text" id="country" name="country"
                               maxlength="2" placeholder="IN">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-rg-primary w-100" type="submit">
                            <i class="bi bi-plus-circle me-1"></i>Add Keyword
                        </button>
                    </div>
                </form>
                <p class="rg-muted small mt-2 mb-0">
                    Country is an optional 2-letter code (for example IN or US).
                    Leave it blank for all countries.
                </p>
            <?php endif; ?>
        </div>

        <div class="rg-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h2 class="h5 mb-0">Tracked Keywords</h2>
                <?php if ($websites): ?>
                    <form method="get" action="/user/keywords" class="d-flex gap-2">
                        <select class="form-select form-select-sm" name="website" aria-label="Filter by website">
                            <option value="">All websites</option>
                            <?php foreach ($websites as $website): ?>
                                <option value="<?= (int) $website['id'] ?>"
                                    <?= $websiteFilter === (int) $website['id'] ? 'selected' : '' ?>>
                                    <?= e($website['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-rg-outline btn-sm" type="submit">Filter</button>
                    </form>
                <?php endif; ?>
            </div>

            <?php if (!$keywords): ?>
                <div class="rg-empty">
                    <i class="bi bi-graph-up"></i>
                    No keywords tracked yet. Add your first keyword above.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Keyword</th>
                                <th>Website</th>
                                <th>Search Console<br>Average Position</th>
                                <th>Clicks</th>
                                <th>Impressions</th>
                                <th>CTR</th>
                                <th>Last Checked</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($keywords as $keyword): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($keyword['keyword']) ?></strong>
                                        <span class="rg-muted small d-block">
                                            <?= e(ucfirst($keyword['device'])) ?>
                                            <?= !empty($keyword['country']) ? '· ' . e($keyword['country']) : '' ?>
                                        </span>
                                    </td>
                                    <td><?= e($keyword['website_name']) ?></td>
                                    <td>
                                        <?php if ($keyword['latest_position'] !== null): ?>
                                            <?= e(number_format((float) $keyword['latest_position'], 1)) ?>
                                            <?php if ($keyword['previous_position'] !== null):
                                                $change = (float) $keyword['previous_position']
                                                    - (float) $keyword['latest_position']; ?>
                                                <?php if (abs($change) >= 0.05): ?>
                                                    <span class="<?= $change > 0 ? 'text-success' : 'text-danger' ?> small">
                                                        <?= $change > 0 ? '▲' : '▼' ?>
                                                        <?= e(number_format(abs($change), 1)) ?>
                                                    </span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="rg-muted">No data yet</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $keyword['latest_clicks'] !== null
                                        ? number_format((int) $keyword['latest_clicks']) : '—' ?></td>
                                    <td><?= $keyword['latest_impressions'] !== null
                                        ? number_format((int) $keyword['latest_impressions']) : '—' ?></td>
                                    <td><?= $keyword['latest_ctr'] !== null
                                        ? e(number_format((float) $keyword['latest_ctr'] * 100, 1)) . '%' : '—' ?></td>
                                    <td>
                                        <?= !empty($keyword['latest_checked_on'])
                                            ? e(date('d M Y', strtotime($keyword['latest_checked_on'])))
                                            : '<span class="rg-muted">Never</span>' ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <a class="btn btn-rg-outline btn-sm"
                                           href="/user/keywords/<?= (int) $keyword['id'] ?>">History</a>
                                        <form method="post"
                                              action="/user/keywords/<?= (int) $keyword['id'] ?>/delete"
                                              class="d-inline"
                                              data-confirm="Remove this keyword from tracking?">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
