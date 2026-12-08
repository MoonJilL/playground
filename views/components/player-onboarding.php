<?php

declare(strict_types=1);

/**
 * @var string $redirectTo
 * @var array<string, mixed>|null $flash
 * @var string $heading
 * @var string $subheading
 */
$redirectTarget = $redirectTo ?? '/profile';
$flashData = isset($flash) && is_array($flash) ? $flash : null;
$flashType = $flashData['type'] ?? '';
$flashMessage = isset($flashData['message']) ? (string) $flashData['message'] : '';
$oldNickname = isset($flashData['old_nickname']) ? (string) $flashData['old_nickname'] : '';
$titleText = $heading ?? 'Who are you, Player?';
$subtitleText = $subheading ?? 'Pick a nickname to create your guest profile — no email or password needed.';
?>
<section class="player-hero player-hero--onboarding" aria-labelledby="onboarding-title">
    <div class="el-decor-layer" aria-hidden="true">
        <span class="el-sprite player-hero__sun el-sprite--drift el-sprite--hide-mobile">
            <?= function_exists('pg_pixel_svg') ? pg_pixel_svg('light-sun') : '' ?>
        </span>
        <span class="el-sprite player-hero__spark-1 el-sprite--twinkle el-sprite--hide-mobile">
            <?= function_exists('pg_pixel_svg') ? pg_pixel_svg('light-spark') : '' ?>
        </span>
        <span class="el-sprite player-hero__beam el-sprite--float-slow el-sprite--hide-tablet">
            <?= function_exists('pg_pixel_svg') ? pg_pixel_svg('light-beam') : '' ?>
        </span>
    </div>
    <div class="container player-hero__container">
        <div class="onboarding-grid">
            <div class="surface-card onboarding-card px-frame" data-hero-anim>
                <span class="el-badge">
                    <span class="el-badge__dot" aria-hidden="true"></span>
                    <span>Light Realm // Guest Identity</span>
                </span>
                <h1 id="onboarding-title" class="heading-section onboarding-card__title"><?= e($titleText) ?></h1>
                <p class="text-lead onboarding-card__desc"><?= e($subtitleText) ?></p>

                <form
                    method="post"
                    action="<?= e(url('/player/identity')) ?>"
                    class="onboarding-form"
                    data-player-identity-form="onboarding"
                    novalidate
                >
                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="redirect_to" value="<?= e($redirectTarget) ?>">

                    <div class="form-field">
                        <label for="onboarding-nickname" class="form-label">Nickname</label>
                        <input
                            id="onboarding-nickname"
                            name="nickname"
                            type="text"
                            class="input<?= $flashType === 'error' ? ' is-invalid' : '' ?>"
                            value="<?= e($oldNickname) ?>"
                            placeholder="Enter your nickname"
                            minlength="2"
                            maxlength="24"
                            autocomplete="nickname"
                            required
                            data-nickname-input
                        >
                        <span class="form-hint">2–24 characters. Letters, numbers, spaces, dots, underscores, or hyphens. Nicknames do not need to be unique.</span>
                    </div>

                    <?php if ($flashMessage !== ''): ?>
                        <div
                            class="alert <?= $flashType === 'success' ? 'alert--success' : 'alert--danger' ?>"
                            data-form-feedback
                            role="status"
                            aria-live="polite"
                        >
                            <?= e($flashMessage) ?>
                        </div>
                    <?php else: ?>
                        <div class="alert" data-form-feedback role="status" aria-live="polite" hidden></div>
                    <?php endif; ?>

                    <div class="onboarding-form__actions">
                        <button type="submit" class="btn btn--primary btn--lg" data-submit-btn>
                            <span data-submit-label>Let's Play</span>
                        </button>
                        <a href="<?= e(url('/games')) ?>" class="btn btn--ghost">Browse Games</a>
                    </div>
                </form>

                <p class="text-caption onboarding-card__note">
                    Your guest profile is linked to a secure HttpOnly browser cookie. Clearing browser cookies will remove this local guest session.
                </p>
            </div>

            <aside class="onboarding-perks" aria-label="Guest profile highlights">
                <div class="surface-card onboarding-perk">
                    <span class="badge badge--primary">Instant Setup</span>
                    <h2 class="heading-card">No Account Required</h2>
                    <p class="text-sm text-muted">
                        Jump straight in with just a nickname. No email verification, no passwords, and no sign-up walls.
                    </p>
                </div>

                <div class="surface-card onboarding-perk">
                    <span class="badge badge--accent">Persistent ID</span>
                    <h2 class="heading-card">Rename Anytime</h2>
                    <p class="text-sm text-muted">
                        Update your display nickname whenever you want while keeping the same Player ID and score history.
                    </p>
                </div>

                <div class="surface-card onboarding-perk">
                    <span class="badge badge--secondary">Personal Stats</span>
                    <h2 class="heading-card">Track Every Run</h2>
                    <p class="text-sm text-muted">
                        See your total plays, best scores across games, and full chronological match history.
                    </p>
                </div>
            </aside>
        </div>
    </div>
</section>
