-- PLAYGROUND PHASE 4.9a MIGRATION
-- Bomb Party foundation: multiplayer rooms, matches, turns, words, dictionary,
-- prompts, and player statistics.
--
-- Additive migration for existing databases. Fresh installs get the same tables
-- from database/schema.sql. This migration does not alter any single-player
-- table, Phase 4.8 table, or Phase 5.1 table.
--
-- Safe to run more than once: every table uses CREATE TABLE IF NOT EXISTS.
-- Do not run against production without a reviewed deployment plan.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `bp_rooms` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` CHAR(6) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `host_player_id` BIGINT UNSIGNED NOT NULL,
    `status` ENUM('waiting', 'playing', 'finished', 'abandoned', 'expired') NOT NULL DEFAULT 'waiting',
    `max_players` TINYINT UNSIGNED NOT NULL DEFAULT 8,
    `active_match_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `state_version` INT UNSIGNED NOT NULL DEFAULT 0,
    `last_activity_at` DATETIME(3) NOT NULL,
    `expires_at` DATETIME(3) NOT NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bp_rooms_code` (`code`),
    KEY `idx_bp_rooms_status_expires` (`status`, `expires_at`),
    KEY `idx_bp_rooms_host` (`host_player_id`),
    CONSTRAINT `fk_bp_rooms_host`
        FOREIGN KEY (`host_player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bp_room_players` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `room_id` BIGINT UNSIGNED NOT NULL,
    `player_id` BIGINT UNSIGNED NOT NULL,
    `role` ENUM('player', 'spectator') NOT NULL DEFAULT 'player',
    `status` ENUM('active', 'eliminated', 'left') NOT NULL DEFAULT 'active',
    `seat_no` TINYINT UNSIGNED NULL DEFAULT NULL,
    `joined_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `last_seen_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bp_room_players_room_player` (`room_id`, `player_id`),
    UNIQUE KEY `uq_bp_room_players_room_seat` (`room_id`, `seat_no`),
    KEY `idx_bp_room_players_player` (`player_id`, `status`),
    KEY `idx_bp_room_players_room_role` (`room_id`, `role`, `status`),
    CONSTRAINT `fk_bp_room_players_room`
        FOREIGN KEY (`room_id`) REFERENCES `bp_rooms` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_bp_room_players_player`
        FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bp_matches` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `room_id` BIGINT UNSIGNED NOT NULL,
    `status` ENUM('playing', 'finished', 'abandoned') NOT NULL DEFAULT 'playing',
    `current_turn_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `current_player_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `alive_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `turn_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `winner_player_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `settings_json` TEXT NOT NULL,
    `started_at` DATETIME(3) NOT NULL,
    `expires_at` DATETIME(3) NOT NULL,
    `finished_at` DATETIME(3) NULL DEFAULT NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    KEY `idx_bp_matches_room` (`room_id`, `id`),
    KEY `idx_bp_matches_status_updated` (`status`, `updated_at`),
    CONSTRAINT `fk_bp_matches_room`
        FOREIGN KEY (`room_id`) REFERENCES `bp_rooms` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_bp_matches_current_player`
        FOREIGN KEY (`current_player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    CONSTRAINT `fk_bp_matches_winner`
        FOREIGN KEY (`winner_player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bp_turns` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `match_id` BIGINT UNSIGNED NOT NULL,
    `turn_no` INT UNSIGNED NOT NULL,
    `player_id` BIGINT UNSIGNED NOT NULL,
    `prompt` VARCHAR(3) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `status` ENUM('active', 'completed', 'expired', 'skipped') NOT NULL DEFAULT 'active',
    `created_at` DATETIME(3) NOT NULL,
    `ready_at` DATETIME(3) NOT NULL,
    `fuse_ms` INT UNSIGNED NOT NULL,
    `bomb_deadline_at` DATETIME(3) NOT NULL,
    `hard_deadline_at` DATETIME(3) NOT NULL,
    `resolved_at` DATETIME(3) NULL DEFAULT NULL,
    `resolution` ENUM('word', 'timeout', 'left', 'match_end') NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bp_turns_match_turn` (`match_id`, `turn_no`),
    KEY `idx_bp_turns_match_status` (`match_id`, `status`),
    KEY `idx_bp_turns_due` (`status`, `hard_deadline_at`),
    KEY `idx_bp_turns_player` (`player_id`, `created_at`),
    CONSTRAINT `fk_bp_turns_match`
        FOREIGN KEY (`match_id`) REFERENCES `bp_matches` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_bp_turns_player`
        FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bp_words` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `match_id` BIGINT UNSIGNED NOT NULL,
    `turn_id` BIGINT UNSIGNED NOT NULL,
    `player_id` BIGINT UNSIGNED NOT NULL,
    `word` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `client_action_id` CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bp_words_match_word` (`match_id`, `word`),
    UNIQUE KEY `uq_bp_words_turn_player` (`turn_id`, `player_id`),
    UNIQUE KEY `uq_bp_words_player_action` (`player_id`, `client_action_id`),
    KEY `idx_bp_words_match_created` (`match_id`, `created_at`),
    CONSTRAINT `fk_bp_words_match`
        FOREIGN KEY (`match_id`) REFERENCES `bp_matches` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_bp_words_turn`
        FOREIGN KEY (`turn_id`) REFERENCES `bp_turns` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_bp_words_player`
        FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bp_match_players` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `match_id` BIGINT UNSIGNED NOT NULL,
    `player_id` BIGINT UNSIGNED NOT NULL,
    `seat_no` TINYINT UNSIGNED NOT NULL,
    `status` ENUM('alive', 'eliminated', 'winner') NOT NULL DEFAULT 'alive',
    `placement` TINYINT UNSIGNED NULL DEFAULT NULL,
    `eliminated_reason` ENUM('timeout', 'left', 'abandoned') NULL DEFAULT NULL,
    `words_valid` INT UNSIGNED NOT NULL DEFAULT 0,
    `eliminated_at` DATETIME(3) NULL DEFAULT NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bp_match_players_match_player` (`match_id`, `player_id`),
    UNIQUE KEY `uq_bp_match_players_match_seat` (`match_id`, `seat_no`),
    KEY `idx_bp_match_players_match_placement` (`match_id`, `placement`),
    KEY `idx_bp_match_players_player` (`player_id`, `match_id`),
    CONSTRAINT `fk_bp_match_players_match`
        FOREIGN KEY (`match_id`) REFERENCES `bp_matches` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_bp_match_players_player`
        FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bp_player_stats` (
    `player_id` BIGINT UNSIGNED NOT NULL,
    `matches_played` INT UNSIGNED NOT NULL DEFAULT 0,
    `wins` INT UNSIGNED NOT NULL DEFAULT 0,
    `eliminations` INT UNSIGNED NOT NULL DEFAULT 0,
    `words_valid` INT UNSIGNED NOT NULL DEFAULT 0,
    `best_placement` TINYINT UNSIGNED NULL DEFAULT NULL,
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`player_id`),
    KEY `idx_bp_player_stats_leaderboard` (`wins`, `words_valid`),
    CONSTRAINT `fk_bp_player_stats_player`
        FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bp_dictionary` (
    `word` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `word_len` TINYINT UNSIGNED NOT NULL,
    `is_common` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`word`),
    KEY `idx_bp_dictionary_len` (`word_len`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bp_prompts` (
    `prompt` VARCHAR(3) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `word_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`prompt`),
    KEY `idx_bp_prompts_active_count` (`is_active`, `word_count`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
