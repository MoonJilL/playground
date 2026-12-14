-- PLAYGROUND PHASE 4.8 MIGRATION
-- Game Rating & Review System
--
-- Additive migration for existing databases.
-- Fresh installs get the same table from database/schema.sql.
--
-- Apply once with phpMyAdmin or MySQL CLI before deploying the Phase 4.8 code.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `game_reviews` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `game_id` INT UNSIGNED NOT NULL,
    `player_id` BIGINT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `review_text` VARCHAR(500) NULL DEFAULT NULL,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_game_reviews_game_player` (`game_id`, `player_id`),
    KEY `idx_game_reviews_game_visible_created` (`game_id`, `is_visible`, `created_at`),
    KEY `idx_game_reviews_player_created` (`player_id`, `created_at`),
    KEY `idx_game_reviews_visible_created` (`is_visible`, `created_at`),
    CONSTRAINT `fk_game_reviews_game`
        FOREIGN KEY (`game_id`) REFERENCES `games` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_game_reviews_player`
        FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
