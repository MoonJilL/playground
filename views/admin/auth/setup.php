<?php

declare(strict_types=1);

/**
 * @var bool $setupConfigured
 * @var string|null $error
 * @var array<string, string> $old
 */
$isConfigured = !empty($setupConfigured);
$errorMsg = isset($error) && is_string($error) ? $error : '';
$oldData = isset($old) && is_array($old) ? $old : [];
?>
<section class="surface-card admin-auth-card" aria-labelledby="admin-setup-title">
    <div class="admin-auth-card__brand">
        <span class="admin-brand__mark" aria-hidden="true"><?= function_exists('pg_pixel_svg') ? pg_pixel_svg('logo-mark') : 'P' ?></span>
        <div>
            <span class="eyebrow">One-Time Setup</span>
            <h1 id="admin-setup-title" class="heading-section">Create CEO Account</h1>
        </div>
    </div>

    <p class="text-sm text-muted">
        Create the first administrator account (Role: <strong>CEO</strong>). Once created, this setup page is permanently disabled.
    </p>

    <?php if ($errorMsg !== ''): ?>
        <div class="alert alert--danger" role="alert"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <?php if (!$isConfigured): ?>
        <div class="alert alert--warning">
            <div>
                <strong>Setup token not configured.</strong> Set <code>PLAYGROUND_ADMIN_SETUP_TOKEN</code> in your environment or copy <code>config/admin-setup.example.php</code> to <code>config/admin-setup.local.php</code> with a SHA-256 <code>token_hash</code>.
            </div>
        </div>
    <?php else: ?>
        <form method="post" action="<?= e(url('/admin/setup')) ?>" class="admin-auth-form">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <div class="form-field">
                <label for="setup-token" class="form-label">One-Time Setup Token</label>
                <input
                    id="setup-token"
                    name="setup_token"
                    type="password"
                    class="input"
                    autocomplete="off"
                    required
                >
            </div>

            <div class="form-field">
                <label for="setup-username" class="form-label">CEO Username</label>
                <input
                    id="setup-username"
                    name="username"
                    type="text"
                    class="input"
                    value="<?= e((string) ($oldData['username'] ?? '')) ?>"
                    minlength="3"
                    maxlength="60"
                    required
                >
            </div>

            <div class="form-field">
                <label for="setup-display" class="form-label">Display Name</label>
                <input
                    id="setup-display"
                    name="display_name"
                    type="text"
                    class="input"
                    value="<?= e((string) ($oldData['display_name'] ?? '')) ?>"
                    minlength="2"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-field">
                <label for="setup-password" class="form-label">Password (min 10 characters)</label>
                <input
                    id="setup-password"
                    name="password"
                    type="password"
                    class="input"
                    minlength="10"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="form-field">
                <label for="setup-password-confirm" class="form-label">Confirm Password</label>
                <input
                    id="setup-password-confirm"
                    name="password_confirm"
                    type="password"
                    class="input"
                    minlength="10"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn--primary btn--block">Create CEO Account</button>
        </form>
    <?php endif; ?>

    <div class="admin-auth-card__footer">
        <a href="<?= e(url('/admin/login')) ?>" class="text-caption">&larr; Back to Admin Sign In</a>
    </div>
</section>
