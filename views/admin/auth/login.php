<?php

declare(strict_types=1);

/**
 * @var bool $hasNoAdmins
 * @var bool $setupAvailable
 * @var array<string, mixed>|null $flash
 * @var string|null $error
 * @var string $oldUsername
 */
$noAdmins = !empty($hasNoAdmins);
$canSetup = !empty($setupAvailable);
$flashData = isset($flash) && is_array($flash) ? $flash : null;
$errorMsg = isset($error) && is_string($error) ? $error : '';
$usernameVal = $oldUsername ?? '';
?>
<section class="surface-card admin-auth-card" aria-labelledby="admin-login-title">
    <div class="admin-auth-card__brand">
        <span class="admin-brand__mark" aria-hidden="true"><?= function_exists('pg_pixel_svg') ? pg_pixel_svg('logo-mark') : 'P' ?></span>
        <div>
            <span class="eyebrow">Playground Admin</span>
            <h1 id="admin-login-title" class="heading-section">CEO Sign In</h1>
        </div>
    </div>

    <p class="text-sm text-muted">
        Sign in with your administrator credentials to manage games, categories, players, and score moderation.
    </p>

    <?php if ($flashData !== null && !empty($flashData['message'])): ?>
        <div class="alert <?= ($flashData['type'] ?? '') === 'success' ? 'alert--success' : 'alert--danger' ?>" role="status">
            <?= e((string) $flashData['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMsg !== ''): ?>
        <div class="alert alert--danger" role="alert"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <?php if ($noAdmins): ?>
        <div class="alert alert--info">
            <div>
                <strong>No CEO account exists yet.</strong>
                <?php if ($canSetup): ?>
                    Complete the one-time setup using your server setup token:
                    <a href="<?= e(url('/admin/setup')) ?>" class="admin-inline-link">Go to Initial CEO Setup &rarr;</a>
                <?php else: ?>
                    Configure <code>PLAYGROUND_ADMIN_SETUP_TOKEN</code> or <code>config/admin-setup.local.php</code>, then visit <code>/admin/setup</code>.
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/admin/login')) ?>" class="admin-auth-form">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

        <div class="form-field">
            <label for="admin-username" class="form-label">Username</label>
            <input
                id="admin-username"
                name="username"
                type="text"
                class="input"
                value="<?= e($usernameVal) ?>"
                autocomplete="username"
                required
                autofocus
            >
        </div>

        <div class="form-field">
            <label for="admin-password" class="form-label">Password</label>
            <input
                id="admin-password"
                name="password"
                type="password"
                class="input"
                autocomplete="current-password"
                required
            >
        </div>

        <button type="submit" class="btn btn--primary btn--block">Sign In as CEO</button>
    </form>

    <div class="admin-auth-card__footer">
        <a href="<?= e(url('/')) ?>" class="text-caption">&larr; Return to Playground</a>
    </div>
</section>
