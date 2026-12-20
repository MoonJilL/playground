<?php

declare(strict_types=1);

use App\Helpers\BombPartyAccess;
use App\Helpers\BombPartyConfig;
use App\Helpers\BombPartyLanguage;

/**
 * Bomb Party multiplayer lobby + arena (Phase 9E-2 redesign).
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
$maxPlayers = BombPartyAccess::maxPlayersPerRoom();
$startingLives = BombPartyConfig::startingLives();
$roomLanguages = BombPartyLanguage::labels();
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
        data-starting-lives="<?= e((string) $startingLives) ?>"
        data-module-version="<?= e((string) ($bombPartyModuleVersion ?? '')) ?>"
    >
        <header class="bp-hero">
            <span class="bp-hero__kicker">
                <span class="bp-hero__kicker-dot" aria-hidden="true"></span>
                Multiplayer Party
            </span>
            <h1 id="bp-title" class="heading-display bp-hero__title">Bomb Party</h1>
            <p class="bp-hero__tagline">Susun kata, jangan sampai bom meledak.</p>
            <p class="text-sm text-muted bp-hero__sub">
                Public rooms for 2-8 players. Choose Indonesian or English when you create a room and lock it for the match.
                Everyone brings <?= e((string) $startingLives) ?> lives to the table: type a word in the room's language
                that contains the prompt before the fuse runs out, and don't be the last one holding the bomb.
            </p>
        </header>

        <div class="bp-alert alert alert--danger" data-bp-error role="alert" hidden></div>

        <div class="bp-grid">
            <!-- Entry panel: create or join -->
            <div class="bp-panel bp-entry surface-card" data-bp-entry>
                <div class="bp-entry__head">
                    <span class="bp-entry__icon" aria-hidden="true">
                        <span></span><span></span><span></span>
                    </span>
                    <h2 class="heading-card">Play with Friends</h2>
                </div>
                <p class="text-sm text-muted bp-entry__lead">
                    Create a public room and share the 6-digit code, or join a public room from the list or with a code.
                </p>

                <div class="bp-identity-note alert alert--info" data-bp-identity-note <?= $hasIdentity ? 'hidden' : '' ?>>
                    Set a nickname first so friends can recognize you.
                    <button type="button" class="btn btn--secondary btn--sm" data-bp-set-nickname>Set Nickname</button>
                </div>

                <div class="bp-create-options">
                    <label class="form-label" for="bp-language-select">Room language</label>
                    <select id="bp-language-select" class="select" data-bp-language-select>
                        <?php foreach ($roomLanguages as $code => $name): ?>
                            <option value="<?= e($code) ?>" <?= $code === BombPartyLanguage::DEFAULT ? 'selected' : '' ?>><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-hint bp-create-options__hint">
                        Prompts and dictionary checks use this language for every match in the room.
                    </p>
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

            <!-- Available Rooms -->
            <div class="bp-panel bp-room-list surface-card" data-bp-room-list>
                <div class="bp-room-list__head">
                    <h2 class="heading-card">Available Rooms</h2>
                    <div class="bp-room-list__tools">
                        <span class="bp-room-list__count" data-bp-room-list-count>0</span>
                        <button type="button" class="btn btn--ghost btn--sm" data-bp-room-list-refresh>Refresh</button>
                    </div>
                </div>
                <div class="bp-room-list__empty" data-bp-room-list-empty hidden>
                    <span class="badge badge--secondary">No active rooms</span>
                    <p class="text-muted text-center">No public rooms are waiting right now. Create a new room and share its code!</p>
                </div>
                <ul class="bp-room-list__items" data-bp-room-list-items></ul>
            </div>

            <!-- Room panel -->
            <div class="bp-panel bp-room surface-card" data-bp-room hidden>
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

            <!-- Arena panel (Phase 9E-2 "Pixel-Arcade Party") -->
            <section class="bp-panel bp-arena" data-bp-arena hidden aria-label="Bomb Party arena">
                <div class="bp-arena__bg" aria-hidden="true">
                    <span class="bp-arena__bg-glow"></span>
                    <span class="bp-arena__bg-grid"></span>
                </div>

                <header class="bp-arena__head bp-arena__topbar">
                    <div class="bp-arena__brand">
                        <span class="bp-arena__logo" aria-hidden="true">
                            <span class="bp-arena__logo-bomb"></span>
                        </span>
                        <div class="bp-arena__room">
                            <span class="eyebrow">Room</span>
                            <p class="bp-room__code bp-room__code--sm" data-bp-arena-code>------</p>
                        </div>
                    </div>
                    <div class="bp-arena__meta">
                        <span class="bp-arena__chip bp-arena__chip--turn" data-bp-turn-no>Turn —</span>
                        <span class="bp-arena__chip bp-arena__chip--alive" data-bp-alive>0 alive</span>
                        <span class="bp-arena__chip bp-arena__chip--streak" data-bp-streak hidden></span>
                    </div>
                </header>

                <!-- Result state -->
                <div class="bp-arena__result bp-result" data-bp-result hidden>
                    <div class="bp-result__confetti" aria-hidden="true">
                        <span></span><span></span><span></span><span></span><span></span><span></span>
                        <span></span><span></span><span></span><span></span><span></span><span></span>
                    </div>
                    <div class="bp-result__crest" aria-hidden="true">
                        <span class="bp-result__burst"></span>
                        <span class="bp-result__medal">★</span>
                    </div>
                    <p class="bp-result__eyebrow" data-bp-result-eyebrow>Match complete</p>
                    <h2 class="bp-arena__result-title bp-result__title" data-bp-result-title></h2>
                    <p class="bp-arena__result-sub bp-result__sub" data-bp-result-sub></p>

                    <ul class="bp-result__board" data-bp-result-board aria-label="Final placements"></ul>

                    <div class="bp-rematch" data-bp-rematch hidden>
                        <p class="bp-rematch__status" data-bp-rematch-status aria-live="polite"></p>
                        <p class="bp-rematch__timer text-caption" data-bp-rematch-timer></p>
                        <div class="bp-rematch__actions">
                            <button type="button" class="btn btn--accent btn--block" data-bp-rematch-request hidden>Rematch</button>
                            <button type="button" class="btn btn--primary btn--block" data-bp-rematch-ready hidden>I'm Ready</button>
                        </div>
                    </div>

                    <button type="button" class="btn btn--secondary btn--block bp-result__leave" data-bp-result-leave>Back to Lobby</button>
                </div>

                <!-- Live match area -->
                <div class="bp-arena__grid" data-bp-arena-grid>
                    <div class="bp-arena__main">
                        <div class="bp-arena__turn bp-stage" data-bp-turn data-bp-stage data-bp-phase="idle">
                            <div class="bp-stage__head">
                                <div class="bp-stage__who">
                                    <span class="bp-stage__avatar-slot" data-bp-turn-avatar aria-hidden="true"></span>
                                    <div class="bp-stage__who-text">
                                        <p class="bp-stage__phase-label" data-bp-phase-label>Get ready</p>
                                        <p class="bp-arena__turn-who bp-stage__turn-who" data-bp-turn-who aria-live="polite"></p>
                                    </div>
                                </div>
                                <div class="bp-stage__timer-wrap">
                                    <span class="bp-stage__timer-label">Fuse</span>
                                    <span class="bp-arena__timer bp-stage__timer" data-bp-timer>--</span>
                                </div>
                            </div>

                            <div class="bp-stage__playfield">
                                <div class="bp-bomb" data-bp-bomb aria-hidden="true">
                                    <span class="bp-bomb__glow"></span>
                                    <span class="bp-bomb__fuse">
                                        <span class="bp-bomb__spark"></span>
                                    </span>
                                    <span class="bp-bomb__body">
                                        <span class="bp-bomb__shine"></span>
                                        <span class="bp-bomb__face">
                                            <span class="bp-bomb__eye bp-bomb__eye--left"></span>
                                            <span class="bp-bomb__eye bp-bomb__eye--right"></span>
                                            <span class="bp-bomb__mouth"></span>
                                        </span>
                                    </span>
                                    <span class="bp-bomb__cap"></span>
                                    <span class="bp-bomb__burst"></span>
                                </div>

                                <div class="bp-stage__prompt-wrap">
                                    <span class="bp-stage__prompt-label">Contains the letters</span>
                                    <p class="bp-arena__prompt bp-stage__prompt" data-bp-prompt>??</p>
                                    <span class="bp-stage__prompt-hint" data-bp-prompt-hint>A word in the room language</span>
                                </div>
                            </div>

                            <div class="bp-stage__fuse">
                                <div
                                    class="bp-stage__fuse-track"
                                    role="progressbar"
                                    aria-label="Bomb fuse"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-valuenow="100"
                                    data-bp-fuse-progress
                                >
                                    <span class="bp-arena__fuse-bar bp-stage__fuse-bar" data-bp-fuse-bar></span>
                                    <span class="bp-stage__fuse-pips" aria-hidden="true"></span>
                                </div>
                            </div>

                            <div class="bp-stage__countdown" data-bp-countdown hidden aria-hidden="true">
                                <span class="bp-stage__countdown-kicker">Get ready</span>
                                <span class="bp-stage__countdown-num" data-bp-countdown-num>5</span>
                            </div>

                            <div class="bp-stage__fx" data-bp-fx aria-hidden="true"></div>
                        </div>

                        <!-- Waiting / spectator / eliminated notice -->
                        <div class="bp-arena__notice" data-bp-notice hidden role="status">
                            <span class="bp-arena__notice-icon" aria-hidden="true">!</span>
                            <p class="bp-arena__notice-text" data-bp-notice-text></p>
                        </div>

                        <!-- Answer dock -->
                        <form class="bp-arena__form bp-answer" data-bp-word-form novalidate hidden>
                            <div class="bp-answer__head">
                                <label class="bp-answer__label" for="bp-word-input">Your word</label>
                                <span class="bp-answer__tag" data-bp-answer-tag>Contains the prompt</span>
                            </div>
                            <div class="bp-arena__form-row bp-answer__row">
                                <input
                                    id="bp-word-input"
                                    class="input bp-arena__input bp-answer__input"
                                    type="text"
                                    maxlength="32"
                                    autocomplete="off"
                                    autocapitalize="off"
                                    autocorrect="off"
                                    spellcheck="false"
                                    enterkeyhint="send"
                                    data-bp-word-input
                                >
                                <button type="submit" class="btn btn--primary bp-answer__submit" data-bp-word-submit>Submit</button>
                            </div>
                            <p class="form-hint bp-answer__hint">A real word in the room language that contains the prompt letters.</p>
                            <p class="bp-arena__feedback bp-answer__feedback" data-bp-word-feedback aria-live="polite"></p>
                        </form>

                        <!-- Word history / feed -->
                        <div class="bp-arena__history bp-feed">
                            <div class="bp-feed__head">
                                <h2 class="heading-card bp-room__heading bp-feed__title">Word feed</h2>
                                <span class="bp-feed__badge">This match</span>
                            </div>
                            <ul class="bp-word-list bp-feed__list" data-bp-word-list></ul>
                            <p class="bp-word-empty bp-feed__empty text-caption" data-bp-word-empty hidden>No words accepted yet — be the first!</p>
                        </div>
                    </div>

                    <!-- Player rail -->
                    <aside class="bp-arena__rail bp-arena__players" aria-label="Players in this match">
                        <div class="bp-arena__rail-head">
                            <h2 class="heading-card bp-room__heading bp-arena__rail-title">Players</h2>
                            <span class="bp-arena__rail-sub">Last one standing wins</span>
                        </div>
                        <ul class="bp-player-list bp-arena__player-list" data-bp-arena-player-list></ul>
                        <div class="bp-arena__rail-foot">
                            <button type="button" class="btn btn--ghost btn--sm btn--block" data-bp-arena-leave>Leave Room</button>
                            <p class="bp-poll-note text-caption" data-bp-arena-poll-note aria-live="polite"></p>
                        </div>
                    </aside>
                </div>

                <p class="bp-sr-only" data-bp-sr-status aria-live="polite"></p>
            </section>
        </div>

        <div class="bp-rules surface-card">
            <div class="bp-rules__head">
                <span class="bp-rules__eyebrow">Quick Guide</span>
                <h2 class="heading-card bp-rules__title">How a Match Works</h2>
            </div>
            <ol class="bp-rules__list text-sm text-muted">
                <li>Host starts the match when at least 2 players are in the room. Everyone starts with <?= e((string) $startingLives) ?> lives.</li>
                <li>The first turn starts with a short Get Ready countdown. Every later turn opens for answers immediately.</li>
                <li>Each turn shows a 2-3 letter prompt. Type a word in the room's language (Indonesian or English) that contains it before the fuse burns out. The last 5 seconds tick down as a warning, then the bomb explodes if time runs out.</li>
                <li>Every consecutive correct answer heats up your next fuse - it gets 1.5 seconds shorter per streak (down to a 6 second floor). A timeout resets your streak.</li>
                <li>If the fuse burns out, that player loses a life. At zero lives they are out - the last player standing wins.</li>
                <li>The first player is chosen at random by the server for every match and rematch.</li>
            </ol>
            <p class="bp-rules__note text-caption">
                Reconnect note: your room access follows this browser's guest cookie. Clearing cookies
                or switching browsers means you cannot return as the same player.
            </p>
        </div>
    </div>
</section>
