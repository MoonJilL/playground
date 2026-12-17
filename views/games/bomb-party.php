<?php

declare(strict_types=1);

use App\Helpers\BombPartyConfig;

/**
 * Bomb Party multiplayer lobby (Phase 4.9b).
 *
 * @var array<string, mixed>|null $player
 * @var string $initialRoomCode
 * @var bool $initialRoomIsMember
 */
$initialRoomCode = isset($initialRoomCode) && is_string($initialRoomCode) ? $initialRoomCode : '';
$initialRoomIsMember = !empty($initialRoomIsMember);
$player = $player ?? null;
$hasIdentity = is_array($player);

$pollLobby = (int) BombPartyConfig::get('poll.lobby_ms', 4000);
$backoffValues = array_values((array) BombPartyConfig::get('poll.lobby_backoff_ms', [8000, 15000]));
$backoffAfter = array_values((array) BombPartyConfig::get('poll.lobby_backoff_after_seconds', [60, 180]));
$minPlayers = (int) BombPartyConfig::get('limits.min_players_to_start', 2);
$maxPlayers = (int) BombPartyConfig::get('limits.max_players_per_room', 8);
?>

<section class="bp-lobby-section" aria-labelledby="bp-title">
    <div
        class="container bp-lobby"
        data-bp-root
        data-initial-room="<?= e($initialRoomCode) ?>"
        data-initial-member="<?= $initialRoomIsMember ? '1' : '0' ?>"
        data-has-identity="<?= $hasIdentity ? '1' : '0' ?>"
        data-poll-lobby="<?= e((string) $pollLobby) ?>"
        data-poll-backoff-1="<?= e((string) ($backoffValues[0] ?? 8000)) ?>"
        data-poll-backoff-2="<?= e((string) ($backoffValues[1] ?? 15000)) ?>"
        data-poll-backoff-after-1="<?= e((string) ($backoffAfter[0] ?? 60)) ?>"
        data-poll-backoff-after-2="<?= e((string) ($backoffAfter[1] ?? 180)) ?>"
        data-poll-spectator="<?= e((string) BombPartyConfig::get('poll.spectator_ms', 12000)) ?>"
        data-min-players="<?= e((string) $minPlayers) ?>"
        data-max-players="<?= e((string) $maxPlayers) ?>"
    >
        <header class="bp-hero">
            <span class="badge badge--accent">Multiplayer Party</span>
            <h1 id="bp-title" class="heading-display bp-hero__title">Bomb Party</h1>
            <p class="bp-hero__tagline">Susun kata, jangan sampai bom meledak.</p>
            <p class="text-sm text-muted bp-hero__sub">
                Private rooms for 2–8 players. Every player gets a turn with a letter prompt:
                type one Indonesian word containing it before the fuse burns out.
            </p>
        </header>

        <div class="bp-alert alert alert--danger" data-bp-error role="alert" hidden></div>

        <div class="bp-grid">
            <!-- Entry panel: create or join -->
            <div class="bp-panel surface-card" data-bp-entry>
                <h2 class="heading-card">Play with Friends</h2>
                <p class="text-sm text-muted">
                    Create a private room and share the 6-digit code, or join with a code.
                </p>

                <div class="bp-identity-note alert alert--info" data-bp-identity-note <?= $hasIdentity ? 'hidden' : '' ?>>
                    Set a nickname first so friends can recognize you.
                    <button type="button" class="btn btn--secondary btn--sm" data-bp-set-nickname>Set Nickname</button>
                </div>

                <button type="button" class="btn btn--primary btn--lg btn--block" data-bp-create>
                    Create Room
                </button>

                <form class="bp-join-form" data-bp-join-form novalidate>
                    <label class="form-label" for="bp-code-input">Join with a room code</label>
                    <div class="bp-join-row">
                        <input
                            id="bp-code-input"
                            class="input bp-code-input"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="6"
                            pattern="\d{6}"
                            placeholder="482913"
                            data-bp-code-input
                        >
                        <button type="submit" class="btn btn--secondary" data-bp-join>Join</button>
                    </div>
                    <span class="form-hint">Ask the host for the 6-digit code.</span>
                </form>
            </div>

            <!-- Room panel -->
            <div class="bp-panel surface-card bp-room" data-bp-room hidden>
                <div class="bp-room__head">
                    <div>
                        <span class="eyebrow">Room Code</span>
                        <p class="bp-room__code" data-bp-room-code aria-live="polite">------</p>
                    </div>
                    <div class="bp-room__copy">
                        <button type="button" class="btn btn--secondary btn--sm" data-bp-copy-code>Copy Code</button>
                        <button type="button" class="btn btn--ghost btn--sm" data-bp-copy-link>Copy Link</button>
                    </div>
                </div>

                <p class="bp-room__status" data-bp-room-status aria-live="polite">Waiting for players…</p>

                <div class="bp-room__body">
                    <div class="bp-room__members">
                        <h2 class="heading-card bp-room__heading">
                            Players <span class="bp-count" data-bp-player-count>0</span>/<span data-bp-max-players>8</span>
                        </h2>
                        <ul class="bp-player-list" data-bp-player-list></ul>

                        <div data-bp-spectator-wrap hidden>
                            <h2 class="heading-card bp-room__heading">
                                Spectators <span class="bp-count" data-bp-spectator-count>0</span>
                            </h2>
                            <ul class="bp-player-list bp-player-list--spectator" data-bp-spectator-list></ul>
                        </div>
                    </div>

                    <aside class="bp-room__side">
                        <button type="button" class="btn btn--primary btn--block" data-bp-ready>I'm Ready</button>
                        <button type="button" class="btn btn--accent btn--block" data-bp-start hidden>Start Match</button>
                        <button type="button" class="btn btn--secondary btn--block" data-bp-close hidden>Close Room</button>
                        <button type="button" class="btn btn--ghost btn--block" data-bp-leave>Leave Room</button>
                        <p class="bp-hint text-caption" data-bp-start-hint></p>
                        <p class="bp-poll-note text-caption" data-bp-poll-note aria-live="polite">Checking for updates…</p>
                    </aside>
                </div>

                <div class="bp-spectator-note alert alert--info" data-bp-spectator-note hidden>
                    You are spectating this room. You can watch player and ready changes, but you cannot ready up.
                </div>
            </div>

            <!-- Arena panel (Phase 4.9c) -->
            <div class="bp-panel surface-card bp-arena" data-bp-arena hidden>
                <div class="bp-arena__head">
                    <div>
                        <span class="eyebrow">Room</span>
                        <p class="bp-room__code bp-room__code--sm" data-bp-arena-code>------</p>
                    </div>
                    <div class="bp-arena__meta">
                        <span class="bp-arena__chip" data-bp-turn-no>Turn 1</span>
                        <span class="bp-arena__chip" data-bp-alive>0 alive</span>
                    </div>
                </div>

                <!-- Active turn -->
                <div class="bp-arena__turn" data-bp-turn hidden>
                    <p class="bp-arena__turn-who" data-bp-turn-who aria-live="polite"></p>
                    <div class="bp-arena__prompt-wrap">
                        <span class="eyebrow">Prompt</span>
                        <p class="bp-arena__prompt" data-bp-prompt>??</p>
                    </div>
                    <div class="bp-arena__timer-wrap">
                        <span class="bp-arena__timer" data-bp-timer>--</span>
                        <div class="bp-arena__fuse" aria-hidden="true">
                            <span class="bp-arena__fuse-bar" data-bp-fuse-bar></span>
                        </div>
                    </div>
                </div>

                <!-- Waiting / spectator / eliminated notice -->
                <div class="bp-arena__notice" data-bp-notice hidden>
                    <p class="bp-arena__notice-text" data-bp-notice-text></p>
                </div>

                <!-- Word form -->
                <form class="bp-arena__form" data-bp-word-form novalidate hidden>
                    <label class="form-label" for="bp-word-input">Your word</label>
                    <div class="bp-arena__form-row">
                        <input
                            id="bp-word-input"
                            class="input bp-arena__input"
                            type="text"
                            maxlength="32"
                            autocomplete="off"
                            autocapitalize="off"
                            autocorrect="off"
                            spellcheck="false"
                            data-bp-word-input
                        >
                        <button type="submit" class="btn btn--primary" data-bp-word-submit>Submit</button>
                    </div>
                    <p class="form-hint">A real Indonesian word that contains the prompt letters.</p>
                    <p class="bp-arena__feedback" data-bp-word-feedback aria-live="polite"></p>
                </form>

                <!-- Match result -->
                <div class="bp-arena__result" data-bp-result hidden>
                    <p class="bp-arena__result-title" data-bp-result-title></p>
                    <p class="bp-arena__result-sub" data-bp-result-sub></p>

                    <div class="bp-rematch" data-bp-rematch hidden>
                        <p class="bp-rematch__status" data-bp-rematch-status aria-live="polite"></p>
                        <p class="bp-rematch__timer text-caption" data-bp-rematch-timer></p>
                        <button type="button" class="btn btn--accent btn--block" data-bp-rematch-request hidden>Rematch</button>
                        <button type="button" class="btn btn--primary btn--block" data-bp-rematch-ready hidden>I'm Ready</button>
                    </div>

                    <button type="button" class="btn btn--secondary btn--block" data-bp-result-leave>Back to Lobby</button>
                </div>

                <!-- Word history -->
                <div class="bp-arena__history">
                    <h2 class="heading-card bp-room__heading">Words This Match</h2>
                    <ul class="bp-word-list" data-bp-word-list></ul>
                    <p class="bp-word-empty text-caption" data-bp-word-empty hidden>No words accepted yet.</p>
                </div>

                <!-- Players -->
                <div class="bp-arena__players">
                    <h2 class="heading-card bp-room__heading">Players</h2>
                    <ul class="bp-player-list" data-bp-arena-player-list></ul>
                </div>

                <div class="bp-room__side">
                    <button type="button" class="btn btn--ghost btn--block" data-bp-arena-leave>Leave Room</button>
                    <p class="bp-poll-note text-caption" data-bp-arena-poll-note aria-live="polite"></p>
                </div>
            </div>
        </div>

        <div class="bp-rules surface-card">
            <h2 class="heading-card">How a Match Works</h2>
            <ol class="bp-rules__list text-sm text-muted">
                <li>Host starts the match when at least 2 players are in the room.</li>
                <li>Each turn shows a 2–3 letter prompt. Type an Indonesian word that contains it.</li>
                <li>The fuse is scheduled by the server. If it burns out, that player is eliminated.</li>
                <li>The last player standing wins.</li>
            </ol>
            <p class="text-caption">
                Reconnect note: your room access follows this browser's guest cookie. Clearing cookies
                or switching browsers means you cannot return as the same player.
            </p>
        </div>
    </div>
</section>
