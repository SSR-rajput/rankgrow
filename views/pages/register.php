<section class="rg-section pt-2">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <form method="post" action="/register" class="rg-form-card">
                    <?= csrf_field() ?>
                    <div class="text-center mb-4">
                        <span class="rg-logo" style="width:52px;height:52px;font-size:1.4rem">
                            <i class="bi bi-graph-up-arrow"></i>
                        </span>
                        <h1 class="h4 mt-3 mb-1">Create Your Account</h1>
                        <p class="rg-muted small mb-0">
                            Start free — one website listing included.
                        </p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="name">Full Name</label>
                        <input class="form-control" id="name" name="name" type="text"
                               value="<?= e(old('name')) ?>" maxlength="100" required
                               autocomplete="name" placeholder="Your full name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email Address</label>
                        <input class="form-control" id="email" name="email" type="email"
                               value="<?= e(old('email')) ?>" maxlength="190" required
                               autocomplete="email" placeholder="you@example.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group">
                            <input class="form-control" id="password" name="password" type="password"
                                   required autocomplete="new-password" minlength="8"
                                   placeholder="At least 8 characters">
                            <button class="btn btn-rg-outline" type="button"
                                    data-toggle-password="#password" aria-label="Show password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirmation">Confirm Password</label>
                        <input class="form-control" id="password_confirmation"
                               name="password_confirmation" type="password" required
                               autocomplete="new-password" minlength="8"
                               placeholder="Repeat your password">
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="agree_terms"
                               name="agree_terms" value="1" required>
                        <label class="form-check-label rg-muted small" for="agree_terms">
                            I agree to the <a href="/terms" target="_blank">Terms and Conditions</a>
                            and <a href="/privacy-policy" target="_blank">Privacy Policy</a>.
                        </label>
                    </div>
                    <button class="btn btn-rg-primary w-100" type="submit">Create Free Account</button>
                    <p class="rg-muted small text-center mt-3 mb-0">
                        Already have an account? <a href="/login">Log in</a>
                    </p>
                </form>
            </div>
        </div>
    </div>
</section>
