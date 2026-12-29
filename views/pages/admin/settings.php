<section class="rg-section pt-2">
    <div class="container" style="max-width:900px">
        <?php require BASE_PATH . '/views/components/admin-nav.php'; ?>
        <h1 class="rg-section-title mb-1">
            <i class="bi bi-gear me-2"></i>Settings &amp; API Keys
        </h1>
        <p class="rg-muted">
            Enter your API keys here — no server files to edit. Values saved here
            apply immediately and override the server environment. Secret keys are
            stored server-side only and are shown masked; they are never sent back
            to the browser in full.
        </p>

        <div class="rg-card mb-4">
            <h2 class="h5"><i class="bi bi-qr-code me-2"></i>UPI Payment Settings</h2>
            <p class="rg-muted small">
                Your UPI QR code is the primary payment method and needs no API key.
                Status:
                <?php if ($upiConfigured): ?>
                    <span class="badge text-bg-success">Configured</span>
                <?php else: ?>
                    <span class="badge text-bg-warning">Not configured yet</span>
                <?php endif; ?>
            </p>
            <a class="btn btn-rg-outline btn-sm" href="/admin/payment-settings">
                Open UPI QR Settings
            </a>
        </div>

        <form method="post" action="/admin/settings/api-keys" class="rg-card">
            <?= csrf_field() ?>
            <h2 class="h5 mb-1"><i class="bi bi-key me-2"></i>API Keys</h2>
            <p class="rg-muted small mb-4">
                Leave a field empty to keep its current value. Tick
                <strong>Clear</strong> to remove the value saved here (the server
                environment value, if any, will then apply).
                <?php if (!$appKeyConfigured): ?>
                    <br><strong>Recommended:</strong> set <code>APP_KEY</code> in the server
                    environment so secret keys saved here are encrypted in the database.
                <?php endif; ?>
            </p>

            <?php
            $groups = [
                'Google PageSpeed Insights (SEO audit scores)' => ['pagespeed_api_key'],
                'Google Search Console OAuth (keyword data)' => [
                    'google_oauth_client_id', 'google_oauth_client_secret', 'google_oauth_redirect_uri',
                ],
                'Razorpay (optional secondary payments)' => [
                    'razorpay_key_id', 'razorpay_key_secret', 'razorpay_webhook_secret',
                ],
            ];
            foreach ($groups as $groupLabel => $groupFields):
            ?>
                <h3 class="h6 mt-4 mb-3"><?= e($groupLabel) ?></h3>
                <?php foreach ($groupFields as $field): $info = $fields[$field]; ?>
                    <div class="mb-3">
                        <label class="form-label" for="field-<?= e($field) ?>">
                            <?= e($info['label']) ?>
                            <?php if ($info['configured']): ?>
                                <span class="badge text-bg-success ms-1">Configured</span>
                                <span class="rg-muted small">
                                    (<?= $info['source'] === 'admin' ? 'saved in admin panel' : 'from server environment' ?>)
                                </span>
                            <?php elseif (!empty($info['unreadable'])): ?>
                                <span class="badge text-bg-danger ms-1">Saved but unreadable</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary ms-1">Not configured</span>
                            <?php endif; ?>
                        </label>
                        <?php if (!empty($info['unreadable'])): ?>
                            <div class="alert alert-danger small py-2">
                                A value is saved here but cannot be read back (it was
                                encrypted with a different APP_KEY). Please enter it again.
                            </div>
                        <?php elseif (!empty($info['formatWarning'])): ?>
                            <div class="alert alert-warning small py-2">
                                <?= e($info['formatWarning']) ?>
                            </div>
                        <?php endif; ?>
                        <div class="input-group">
                            <input class="form-control" id="field-<?= e($field) ?>"
                                   name="<?= e($field) ?>"
                                   type="<?= $info['secret'] ? 'password' : 'text' ?>"
                                   autocomplete="off" spellcheck="false"
                                   placeholder="<?= $info['configured']
                                       ? 'Current: ' . e($info['masked']) . ' — enter a new value to replace'
                                       : 'Paste your ' . e($info['label']) ?>">
                            <?php if ($info['source'] === 'admin'): ?>
                                <label class="input-group-text" title="Remove the value saved in the admin panel">
                                    <input class="form-check-input mt-0 me-1" type="checkbox"
                                           name="clear_<?= e($field) ?>" value="1">
                                    Clear
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>

            <div class="alert alert-info small mt-4">
                <strong>Where to get these keys:</strong>
                PageSpeed and Google OAuth keys come from the Google Cloud Console
                (free, no card). Razorpay keys come from your Razorpay Dashboard.
                Step-by-step instructions are in the README. Never share secret
                keys with anyone.
            </div>

            <button class="btn btn-rg-primary" type="submit">
                <i class="bi bi-save me-1"></i>Save API Keys
            </button>
        </form>

        <div class="rg-card mt-4">
            <h2 class="h5"><i class="bi bi-clipboard2-check me-2"></i>Test Integrations</h2>
            <p class="rg-muted small">
                Press Test after saving. PageSpeed makes a real call to Google with
                the saved key and shows Google's actual error if it fails.
                Search Console checks the saved Client ID, Secret and Redirect URI.
                Your keys are never shown or sent anywhere except Google.
            </p>
            <?php if (!empty($googleProblems)): ?>
                <div class="alert alert-warning small">
                    <strong>Search Console check:</strong>
                    <ul class="mb-0">
                        <?php foreach ($googleProblems as $problem): ?>
                            <li><?= e($problem) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <p class="rg-muted small">
                Authorized redirect URI in Google Cloud Console must be exactly:<br>
                <code><?= e($expectedRedirectUri) ?></code>
            </p>
            <div class="d-flex gap-2 flex-wrap">
                <form method="post" action="/admin/settings/api-test" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="which" value="pagespeed">
                    <button class="btn btn-rg-outline btn-sm" type="submit">
                        <i class="bi bi-speedometer2 me-1"></i>Test PageSpeed API
                    </button>
                </form>
                <form method="post" action="/admin/settings/api-test" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="which" value="google_oauth">
                    <button class="btn btn-rg-outline btn-sm" type="submit">
                        <i class="bi bi-google me-1"></i>Test Search Console OAuth
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
