-- PLAYGROUND PHASE 9E-2 MIGRATION
-- Bomb Party lives: each match participant starts with a configurable number
-- of lives and loses one life on a turn timeout (eliminated at zero).
--
-- Additive migration for existing databases. Fresh installs get the same
-- column from database/schema.sql. Does not alter the dictionary, prompts,
-- room/match timing tables, or any single-player table.
--
-- Idempotent on MySQL and MariaDB: the column is added only when missing.
-- Do not run against production without a reviewed deployment plan.

SET NAMES utf8mb4;

SET @bp_lives_column_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_match_players'
      AND COLUMN_NAME = 'lives_remaining'
);

SET @bp_lives_sql := IF(
    @bp_lives_column_exists = 0,
    'ALTER TABLE `bp_match_players` ADD COLUMN `lives_remaining` TINYINT UNSIGNED NOT NULL DEFAULT 3 AFTER `words_valid`',
    'DO 0'
);

PREPARE bp_lives_stmt FROM @bp_lives_sql;
EXECUTE bp_lives_stmt;
DEALLOCATE PREPARE bp_lives_stmt;

-- Existing rows created before Phase 9E-2 receive the default 3 lives from
-- the column default. No historical match/word/stats data is rewritten.
