-- PLAYGROUND DATABASE SCHEMA
-- Database: playground_db
-- Engine: InnoDB
-- Charset: utf8mb4
--
-- Import this file after selecting/creating database `playground_db`.
-- No default admin account is created by this schema.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `bp_words`;
DROP TABLE IF EXISTS `bp_turns`;
DROP TABLE IF EXISTS `bp_match_players`;
DROP TABLE IF EXISTS `bp_matches`;
DROP TABLE IF EXISTS `bp_player_stats`;
DROP TABLE IF EXISTS `bp_room_players`;
DROP TABLE IF EXISTS `bp_rooms`;
DROP TABLE IF EXISTS `bp_prompts`;
DROP TABLE IF EXISTS `bp_dictionary`;
DROP TABLE IF EXISTS `admin_audit_logs`;
DROP TABLE IF EXISTS `admin_sessions`;
DROP TABLE IF EXISTS `game_reviews`;
DROP TABLE IF EXISTS `scores`;
DROP TABLE IF EXISTS `score_submissions`;
DROP TABLE IF EXISTS `games`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `players`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `players` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nickname` VARCHAR(24) NOT NULL,
    `guest_token_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `last_seen_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_players_guest_token_hash` (`guest_token_hash`),
    KEY `idx_players_nickname` (`nickname`),
    KEY `idx_players_last_seen_at` (`last_seen_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(80) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_slug` (`slug`),
    KEY `idx_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `games` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NULL DEFAULT NULL,
    `title` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(140) NOT NULL,
    `description` TEXT NOT NULL,
    `instructions` TEXT NOT NULL,
    `controls` TEXT NOT NULL,
    `thumbnail` VARCHAR(255) NULL DEFAULT NULL,
    `game_path` VARCHAR(255) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_games_slug` (`slug`),
    KEY `idx_games_category_id` (`category_id`),
    KEY `idx_games_active_sort` (`is_active`, `sort_order`),
    KEY `idx_games_featured_active` (`is_featured`, `is_active`),
    CONSTRAINT `fk_games_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admins` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(60) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `display_name` VARCHAR(100) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `last_login_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`),
    KEY `idx_admins_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `scores` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `player_id` BIGINT UNSIGNED NOT NULL,
    `game_id` INT UNSIGNED NOT NULL,
    `score` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `duration_seconds` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_scores_player_created` (`player_id`, `created_at`),
    KEY `idx_scores_player_game_score` (`player_id`, `game_id`, `score`),
    KEY `idx_scores_game_score_created` (`game_id`, `score`, `created_at`),
    KEY `idx_scores_created_at` (`created_at`),
    CONSTRAINT `fk_scores_player`
        FOREIGN KEY (`player_id`) REFERENCES `players` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_scores_game`
        FOREIGN KEY (`game_id`) REFERENCES `games` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `score_submissions` (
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

CREATE TABLE `game_reviews` (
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

CREATE TABLE `admin_sessions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` INT UNSIGNED NOT NULL,
    `session_token_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_used_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admin_sessions_token_hash` (`session_token_hash`),
    KEY `idx_admin_sessions_admin_expires` (`admin_id`, `expires_at`),
    KEY `idx_admin_sessions_expires_at` (`expires_at`),
    CONSTRAINT `fk_admin_sessions_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin_audit_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` INT UNSIGNED NOT NULL,
    `action` VARCHAR(64) NOT NULL,
    `entity_type` VARCHAR(40) NOT NULL,
    `entity_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `description` VARCHAR(255) NOT NULL,
    `metadata_json` TEXT NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_admin_audit_admin_created` (`admin_id`, `created_at`),
    KEY `idx_admin_audit_entity` (`entity_type`, `entity_id`),
    KEY `idx_admin_audit_created_at` (`created_at`),
    CONSTRAINT `fk_admin_audit_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Bomb Party multiplayer (Phase 4.9a)
-- Details: docs/BOMB_PARTY_ARCHITECTURE.md
-- ---------------------------------------------------------------------------

CREATE TABLE `bp_rooms` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` CHAR(6) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `host_player_id` BIGINT UNSIGNED NOT NULL,
    `status` ENUM('waiting', 'playing', 'finished', 'abandoned', 'expired') NOT NULL DEFAULT 'waiting',
    `max_players` TINYINT UNSIGNED NOT NULL DEFAULT 8,
    `language` VARCHAR(10) NOT NULL DEFAULT 'id',
    `active_match_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `rematch_expires_at` DATETIME(3) NULL DEFAULT NULL,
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

CREATE TABLE `bp_room_players` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `room_id` BIGINT UNSIGNED NOT NULL,
    `player_id` BIGINT UNSIGNED NOT NULL,
    `role` ENUM('player', 'spectator') NOT NULL DEFAULT 'player',
    `status` ENUM('active', 'eliminated', 'left') NOT NULL DEFAULT 'active',
    `ready` TINYINT(1) NOT NULL DEFAULT 0,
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

CREATE TABLE `bp_matches` (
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

CREATE TABLE `bp_turns` (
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

CREATE TABLE `bp_words` (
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

CREATE TABLE `bp_match_players` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `match_id` BIGINT UNSIGNED NOT NULL,
    `player_id` BIGINT UNSIGNED NOT NULL,
    `seat_no` TINYINT UNSIGNED NOT NULL,
    `status` ENUM('alive', 'eliminated', 'winner') NOT NULL DEFAULT 'alive',
    `placement` TINYINT UNSIGNED NULL DEFAULT NULL,
    `eliminated_reason` ENUM('timeout', 'left', 'abandoned') NULL DEFAULT NULL,
    `words_valid` INT UNSIGNED NOT NULL DEFAULT 0,
    `lives_remaining` TINYINT UNSIGNED NOT NULL DEFAULT 3,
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

CREATE TABLE `bp_player_stats` (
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

CREATE TABLE `bp_dictionary` (
    `word` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `word_len` TINYINT UNSIGNED NOT NULL,
    `is_common` TINYINT(1) NOT NULL DEFAULT 0,
    `language` VARCHAR(10) NOT NULL DEFAULT 'id',
    PRIMARY KEY (`word`, `language`),
    KEY `idx_bp_dictionary_len` (`word_len`),
    KEY `idx_bp_dictionary_language_word` (`language`, `word`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bp_prompts` (
    `prompt` VARCHAR(3) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `word_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `language` VARCHAR(10) NOT NULL DEFAULT 'id',
    `updated_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`prompt`, `language`),
    KEY `idx_bp_prompts_active_count` (`is_active`, `word_count`),
    KEY `idx_bp_prompts_language_active_count` (`language`, `is_active`, `word_count`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
