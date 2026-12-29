<section class="rg-section pt-2">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <?php if (!$tokenValid): ?>
                    <div class="rg-form-card text-center">
                        <span class="rg-logo" style="width:52px;height:52px;font-size:1.4rem">
                            <i class="bi bi-exclamation-triangle"></i>
                        </span>
                        <h1 class="h4 mt-3">Link Invalid or Expired</h1>
                        <p class="rg-muted">
                            This password reset link is invalid or has expired.
                            Please request a new one.
                        </p>
                        <a class="btn btn-rg-primary" href="/forgot-password">
                            Request a New Reset Link
                        </a>
                    </div>
                <?php else: ?>
                    <form method="post" action="/reset-password" class="rg-form-card">
                        <?= csrf_field() ?>
                        <input type="hidden" name="token" value="<?= e($token) ?>">
                        <div class="text-center mb-4">
                            <span class="rg-logo" style="width:52px;height:52px;font-size:1.4rem">
                                <i class="bi bi-shield-lock"></i>
                            </span>
                            <h1 class="h4 mt-3 mb-1">Choose a New Password</h1>
                            <p class="rg-muted small mb-0">At least 8 characters long.</p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">New Password</label>
                            <div class="input-group">
                                <input class="form-control" id="password" name="password" type="password"
                                       required autocomplete="new-password" minlength="8"
                                       placeholder="New password">
                                <button class="btn btn-rg-outline" type="button"
                                        data-toggle-password="#password" aria-label="Show password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="password_confirmation">Confirm New Password</label>
                            <input class="form-control" id="password_confirmation"
                                   name="password_confirmation" type="password" required
                                   autocomplete="new-password" minlength="8"
                                   placeholder="Repeat your new password">
                        </div>
                        <button class="btn btn-rg-primary w-100" type="submit">Reset Password</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
