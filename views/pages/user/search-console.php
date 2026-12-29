<section class="rg-section pt-2">
    <div class="container" style="max-width:900px">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">Google Search Console</h1>
                <p class="rg-muted mb-0">
                    Connect a verified property to collect real keyword performance data.
                </p>
            </div>
            <a class="btn btn-rg-outline" href="/user/keywords">
                <i class="bi bi-graph-up me-1"></i>Keyword Tracking
            </a>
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
                configured on this server yet. The site administrator needs to create
                a Google OAuth client and enter the Client ID, Client Secret and
                Redirect URI in <strong>Admin &rarr; Settings &rarr; API Keys</strong>
                (or the server environment; step-by-step instructions are in the README). Until then, keywords
                can be added but no performance data will be collected — and none
                will be fabricated.
            </div>
        <?php endif; ?>

        <?php if (!empty($googleProblems)): ?>
            <div class="alert alert-warning">
                <strong>Configuration problem:</strong>
                <ul class="mb-0">
                    <?php foreach ($googleProblems as $problem): ?>
                        <li><?= e($problem) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="rg-card mb-4">
            <h2 class="h5">Connection</h2>
            <p class="rg-muted">
                RankGrow requests <strong>read-only</strong> access
                (<code>webmasters.readonly</code>) to your Search Console data.
                Your Google password is never shared with RankGrow, and you can
                disconnect at any time. Average position is reported exactly as
                Search Console defines it; it is not a live search-result rank.
            </p>
            <?php if ($connected): ?>
                <p>
                    <span class="badge text-bg-success">Connected</span>
                    <?php if (!$appKeyConfigured): ?>
                        <span class="rg-muted small">
                            Note for the administrator: set <code>APP_KEY</code> in the
                            server environment so stored Google tokens are encrypted.
                        </span>
                    <?php endif; ?>
                </p>
                <div class="d-flex gap-2 flex-wrap">
                    <form method="post" action="/user/search-console/connect" class="d-inline">
                        <?= csrf_field() ?>
                        <button class="btn btn-rg-outline btn-sm" type="submit"
                                <?= $googleConfigured ? '' : 'disabled' ?>>
                            Reconnect Google Account
                        </button>
                    </form>
                    <form method="post" action="/user/search-console/disconnect" class="d-inline"
                          data-confirm="Disconnect Google Search Console? Keyword history will be kept, but no new data will be collected.">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-danger btn-sm" type="submit">Disconnect</button>
                    </form>
                </div>
            <?php else: ?>
                <form method="post" action="/user/search-console/connect">
                    <?= csrf_field() ?>
                    <button class="btn btn-rg-primary" type="submit"
                            <?= $googleConfigured ? '' : 'disabled' ?>>
                        <i class="bi bi-google me-1"></i>Connect Google Search Console
                    </button>
                    <?php if (!$googleConfigured): ?>
                        <span class="rg-muted small ms-2">
                            Available once the administrator completes the configuration above.
                        </span>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>

        <?php $mapped = array_filter($connections, static fn (array $r): bool => !empty($r['property_url'])); ?>
        <?php if ($mapped): ?>
            <div class="rg-card mb-4">
                <h2 class="h5">Mapped Properties</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr><th>Search Console Property</th><th>RankGrow Website</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mapped as $connection): ?>
                                <tr>
                                    <td><code><?= e($connection['property_url']) ?></code></td>
                                    <td><?= e($connection['website_name'] ?? '—') ?></td>
                                    <td class="text-end">
                                        <form method="post"
                                              action="/user/search-console/<?= (int) $connection['id'] ?>/unmap"
                                              class="d-inline"
                                              data-confirm="Remove this property mapping?">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-outline-danger btn-sm" type="submit">Unmap</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($connected && $googleConfigured): ?>
            <div class="rg-card">
                <h2 class="h5">Map a Verified Property</h2>
                <?php if ($propertiesError): ?>
                    <div class="alert alert-warning"><?= e($propertiesError) ?></div>
                <?php elseif (!$properties): ?>
                    <p class="rg-muted mb-0">
                        No verified Search Console properties were found for this Google
                        account. Verify your website in
                        <a href="https://search.google.com/search-console" target="_blank" rel="noopener">
                            Google Search Console</a> first, then reconnect.
                    </p>
                <?php elseif (!$websites): ?>
                    <p class="rg-muted mb-0">
                        <a href="/submit-website">Submit your website</a> on RankGrow first,
                        then map your verified property to it.
                    </p>
                <?php else: ?>
                    <form method="post" action="/user/search-console/map" class="row g-2 align-items-end">
                        <?= csrf_field() ?>
                        <div class="col-md-5">
                            <label class="form-label" for="property_url">Verified property</label>
                            <select class="form-select" id="property_url" name="property_url" required>
                                <?php foreach ($properties as $property): ?>
                                    <option value="<?= e($property['property_url']) ?>">
                                        <?= e($property['property_url']) ?>
                                        <?= $property['permission_level'] !== ''
                                            ? '(' . e($property['permission_level']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="website_id">RankGrow website</label>
                            <select class="form-select" id="website_id" name="website_id" required>
                                <?php foreach ($websites as $website): ?>
                                    <option value="<?= (int) $website['id'] ?>">
                                        <?= e($website['name']) ?> (<?= e($website['domain']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-rg-primary w-100" type="submit">Map Property</button>
                        </div>
                    </form>
                    <p class="rg-muted small mt-2 mb-0">
                        After mapping, add keywords and use
                        <strong>Sync Search Console Data</strong> to collect performance history.
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
