<section class="rg-section pt-2">
    <div class="container" style="max-width:760px">
        <h1 class="rg-section-title mb-1">Account Settings</h1>
        <p class="rg-muted mb-4">
            Signed in as <?= e($user['name']) ?> · <?= e($user['email']) ?> ·
            Role: <?= e(ucfirst($user['role'])) ?>
        </p>

        <div class="rg-card mb-4">
            <h2 class="h5">Profile</h2>
            <p class="rg-muted small">Enter your current password to save profile changes.</p>
            <form method="post" action="/user/settings">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="name">Full name</label>
                    <input class="form-control" type="text" id="name" name="name"
                           value="<?= e($user['name']) ?>" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email address</label>
                    <input class="form-control" type="email" id="email" name="email"
                           value="<?= e($user['email']) ?>" maxlength="190" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="profile_current_password">Current password</label>
                    <input class="form-control" type="password" id="profile_current_password"
                           name="current_password" autocomplete="current-password" required>
                </div>
                <button class="btn btn-rg-primary" type="submit">
                    <i class="bi bi-check-circle me-1"></i>Save Profile
                </button>
            </form>
        </div>

        <div class="rg-card">
            <h2 class="h5">Change Password</h2>
            <p class="rg-muted small">Use at least 8 characters. You will stay signed in on this device.</p>
            <form method="post" action="/user/settings/password">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="current_password">Current password</label>
                    <input class="form-control" type="password" id="current_password"
                           name="current_password" autocomplete="current-password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="new_password">New password</label>
                    <input class="form-control" type="password" id="new_password"
                           name="new_password" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="new_password_confirmation">Confirm new password</label>
                    <input class="form-control" type="password" id="new_password_confirmation"
                           name="new_password_confirmation" autocomplete="new-password" minlength="8" required>
                </div>
                <button class="btn btn-rg-primary" type="submit">
                    <i class="bi bi-shield-lock me-1"></i>Change Password
                </button>
            </form>
        </div>

        <p class="mt-4">
            <a href="/user/dashboard"><i class="bi bi-arrow-left me-1"></i>Back to Dashboard</a>
        </p>
    </div>
</section>
