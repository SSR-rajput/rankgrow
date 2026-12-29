<section class="rg-section pt-2">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <form method="post" action="/login" class="rg-form-card">
                    <?= csrf_field() ?>
                    <div class="text-center mb-4">
                        <span class="rg-logo" style="width:52px;height:52px;font-size:1.4rem">
                            <i class="bi bi-graph-up-arrow"></i>
                        </span>
                        <h1 class="h4 mt-3 mb-1">Welcome Back</h1>
                        <p class="rg-muted small mb-0">Log in to your RankGrow account.</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email Address</label>
                        <input class="form-control" id="email" name="email" type="email"
                               value="<?= e(old('email')) ?>" required autocomplete="email"
                               placeholder="you@example.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group">
                            <input class="form-control" id="password" name="password" type="password"
                                   required autocomplete="current-password" placeholder="Your password">
                            <button class="btn btn-rg-outline" type="button"
                                    data-toggle-password="#password" aria-label="Show password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="rg-muted small">New to RankGrow?
                            <a href="/register">Create an account</a>
                        </span>
                        <a class="small" href="/forgot-password">Forgot password?</a>
                    </div>
                    <button class="btn btn-rg-primary w-100" type="submit">Log In</button>
                </form>
            </div>
        </div>
    </div>
</section>
