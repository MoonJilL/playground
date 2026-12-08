<?php

declare(strict_types=1);

use App\Helpers\PlayerIdentity;

$currentPlayer = PlayerIdentity::current();
$hasIdentity = $currentPlayer !== null;
$currentNickname = $hasIdentity ? (string) $currentPlayer['nickname'] : '';
?>
<div
    class="modal-backdrop"
    id="nickname-modal"
    data-nickname-modal
    role="dialog"
    aria-modal="true"
    aria-labelledby="nickname-modal-title"
    hidden
>
    <div class="modal nickname-modal px-frame">
        <div class="nickname-modal__head">
            <div>
                <span class="eyebrow">Guest Identity</span>
                <h2 id="nickname-modal-title" class="heading-card nickname-modal__title" data-nickname-modal-heading>
                    <?= $hasIdentity ? 'Update Your Nickname' : 'Who are you, Player?' ?>
                </h2>
            </div>
            <button
                type="button"
                class="btn btn--ghost btn--icon nickname-modal__close"
                data-nickname-modal-close
                aria-label="Close nickname dialog"
            >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <p class="text-sm text-muted nickname-modal__subtitle" data-nickname-modal-subtitle>
            <?= $hasIdentity
                ? 'Choose a new display name. Your stats, scores, and player ID stay the same.'
                : 'Pick a nickname to save your stats and climb the leaderboards — no email or password needed.' ?>
        </p>

        <form
            method="post"
            action="<?= e(url('/player/identity')) ?>"
            class="nickname-modal__form"
            data-player-identity-form="modal"
            novalidate
        >
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="redirect_to" value="/profile">

            <div class="form-field">
                <label for="modal-player-nickname" class="form-label">Player Nickname</label>
                <input
                    id="modal-player-nickname"
                    name="nickname"
                    type="text"
                    class="input"
                    value="<?= e($currentNickname) ?>"
                    placeholder="Enter your nickname"
                    minlength="2"
                    maxlength="24"
                    autocomplete="nickname"
                    required
                    data-nickname-input
                >
                <span class="form-hint">2–24 characters. Letters, numbers, spaces, dots, underscores, or hyphens.</span>
            </div>

            <div class="alert nickname-modal__feedback" data-form-feedback role="status" aria-live="polite" hidden></div>

            <div class="nickname-modal__actions">
                <button type="submit" class="btn btn--primary btn--block" data-submit-btn>
                    <span data-submit-label><?= $hasIdentity ? 'Save Nickname' : "Let's Play" ?></span>
                </button>
            </div>
        </form>

        <div class="nickname-modal__footer">
            <p class="text-caption">
                Saved with a secure browser cookie. Clearing cookies removes this guest session.
            </p>
            <a href="<?= e(url('/profile')) ?>" class="nickname-modal__profile-link">
                Open Player Profile &rarr;
            </a>
        </div>
    </div>
</div>
