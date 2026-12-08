<?php

declare(strict_types=1);

/**
 * @var array<string, mixed> $score
 * @var array<int, array<string, mixed>> $auditLogs
 */
$sc = $score ?? [];
$sId = (int) ($sc['id'] ?? 0);
$auditList = $auditLogs ?? [];
$ts = strtotime((string) ($sc['created_at'] ?? '') . ' UTC');
$dateStr = $ts !== false ? gmdate('M j, Y · H:i:s', $ts) . ' UTC' : '—';
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow">Score Moderation</span>
        <h1 class="heading-section">Score #<?= e((string) $sId) ?></h1>
        <p class="text-sm text-muted">
            Player: <strong><?= e((string) $sc['player_nickname']) ?></strong> &bull;
            Game: <strong><?= e((string) $sc['game_title']) ?></strong>
        </p>
    </div>
    <div class="admin-page-head__actions">
        <a href="<?= e(url('/admin/scores')) ?>" class="btn btn--secondary">&larr; Back to Scores</a>
    </div>
</div>

<div class="admin-two-col">
    <section class="surface-card admin-panel" aria-labelledby="score-detail-heading">
        <h2 id="score-detail-heading" class="heading-card">Score Details</h2>

        <dl class="admin-detail-list">
            <div class="admin-detail-list__row">
                <dt>Score ID</dt>
                <dd>#<?= e((string) $sId) ?></dd>
            </div>
            <div class="admin-detail-list__row">
                <dt>Player</dt>
                <dd>
                    <a href="<?= e(url('/admin/players/' . (int) $sc['player_id'])) ?>" class="admin-link-primary">
                        <?= e((string) $sc['player_nickname']) ?> (#<?= e((string) $sc['player_id']) ?>)
                    </a>
                </dd>
            </div>
            <div class="admin-detail-list__row">
                <dt>Game</dt>
                <dd><?= e((string) $sc['game_title']) ?></dd>
            </div>
            <div class="admin-detail-list__row">
                <dt>Current Score</dt>
                <dd class="admin-num"><?= e(number_format((int) $sc['score'])) ?></dd>
            </div>
            <div class="admin-detail-list__row">
                <dt>Duration</dt>
                <dd><?= e(format_duration((int) $sc['duration_seconds'])) ?> (<?= e((string) $sc['duration_seconds']) ?>s)</dd>
            </div>
            <div class="admin-detail-list__row">
                <dt>Recorded At</dt>
                <dd><?= e($dateStr) ?></dd>
            </div>
        </dl>
    </section>

    <section class="surface-card admin-panel" aria-labelledby="score-moderate-heading">
        <h2 id="score-moderate-heading" class="heading-card">Moderate or Delete Score</h2>
        <p class="text-sm text-muted">
            Every change or deletion requires a reason and is permanently logged in the audit trail.
        </p>

        <form method="post" action="<?= e(url('/admin/scores/' . $sId . '/moderate')) ?>" class="admin-form">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <div class="form-field">
                <label for="moderate-score-val" class="form-label">Adjusted Score *</label>
                <input
                    id="moderate-score-val"
                    name="score"
                    type="number"
                    min="0"
                    max="1000000000"
                    class="input"
                    value="<?= e((string) $sc['score']) ?>"
                    required
                >
            </div>

            <div class="form-field">
                <label for="moderate-reason" class="form-label">Moderation Reason *</label>
                <input
                    id="moderate-reason"
                    name="reason"
                    type="text"
                    class="input"
                    minlength="3"
                    maxlength="200"
                    placeholder="e.g. Corrected anomalous score value"
                    required
                >
            </div>

            <button type="submit" class="btn btn--primary">Save Moderated Score</button>
        </form>

        <div class="admin-danger-zone">
            <h3 class="admin-danger-zone__title">Remove Invalid Score</h3>
            <form
                method="post"
                action="<?= e(url('/admin/scores/' . $sId . '/delete')) ?>"
                class="admin-form"
                data-confirm-form
                data-confirm-title="Delete Score #<?= e((string) $sId) ?>?"
                data-confirm-message="Delete this score permanently? An audit log snapshot will be preserved."
            >
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <div class="form-field">
                    <label for="delete-reason" class="form-label">Deletion Reason</label>
                    <input
                        id="delete-reason"
                        name="reason"
                        type="text"
                        class="input"
                        maxlength="200"
                        value="Invalid score removed after review"
                    >
                </div>
                <button type="submit" class="btn btn--danger">Delete Score</button>
            </form>
        </div>
    </section>
</div>

<section class="surface-card admin-panel" aria-labelledby="score-entity-audit">
    <h2 id="score-entity-audit" class="heading-card">Audit History for Score #<?= e((string) $sId) ?></h2>
    <?php if (!empty($auditList)): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Time (UTC)</th>
                        <th scope="col">Admin</th>
                        <th scope="col">Action</th>
                        <th scope="col">Description</th>
                        <th scope="col">Metadata</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auditList as $log): ?>
                        <tr>
                            <td data-label="Time" class="text-muted"><?= e((string) $log['created_at']) ?></td>
                            <td data-label="Admin"><?= e((string) $log['admin_name']) ?></td>
                            <td data-label="Action"><span class="badge badge--neutral"><?= e((string) $log['action']) ?></span></td>
                            <td data-label="Description"><?= e((string) $log['description']) ?></td>
                            <td data-label="Metadata"><code><?= e((string) ($log['metadata_json'] ?? '—')) ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state admin-empty">
            <p class="text-muted">No moderation events have been recorded for this score yet.</p>
        </div>
    <?php endif; ?>
</section>
