<section class="rg-section pt-2">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <form method="post" action="/forgot-password" class="rg-form-card">
                    <?= csrf_field() ?>
                    <div class="text-center mb-4">
                        <span class="rg-logo" style="width:52px;height:52px;font-size:1.4rem">
                            <i class="bi bi-key"></i>
                        </span>
                        <h1 class="h4 mt-3 mb-1">Forgot Your Password?</h1>
                        <p class="rg-muted small mb-0">
                            Enter your account email and we will send you a secure
                            password reset link, valid for one hour.
                        </p>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="email">Email Address</label>
                        <input class="form-control" id="email" name="email" type="email"
                               value="<?= e(old('email')) ?>" required autocomplete="email"
                               placeholder="you@example.com">
                    </div>
                    <button class="btn btn-rg-primary w-100" type="submit">
                        Send Reset Link
                    </button>
                    <p class="rg-muted small text-center mt-3 mb-0">
                        Remembered it? <a href="/login">Back to log in</a>
                    </p>
                </form>
            </div>
        </div>
    </div>
</section>
