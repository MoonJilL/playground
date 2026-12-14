-- PLAYGROUND PHASE 5.1 MIGRATION
-- Score submission idempotency (remediation G2)
--
-- Additive migration for existing databases. Fresh installs get the same table
-- from database/schema.sql. Do not run against production without backup and a
-- reviewed deployment plan.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `score_submissions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `play_nonce` CHAR(32) NOT NULL,
    `payload_hash` CHAR(64) NOT NULL,
    `player_id` BIGINT UNSIGNED NOT NULL,
    `game_id` INT UNSIGNED NOT NULL,
    `score_id` BIGINT UNSIGNED NOT NULL,
    `response_json` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_score_submissions_nonce` (`play_nonce`),
    KEY `idx_score_submissions_player_created` (`player_id`, `created_at`),
    KEY `idx_score_submissions_game_created` (`game_id`, `created_at`),
    CONSTRAINT `fk_score_submissions_player`
        FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_score_submissions_game`
        FOREIGN KEY (`game_id`) REFERENCES `games` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
