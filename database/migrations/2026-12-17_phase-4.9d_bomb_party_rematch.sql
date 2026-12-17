-- PLAYGROUND PHASE 4.9d MIGRATION
-- Bomb Party rematch: a per-room rematch request expiry.
--
-- Additive migration for existing databases. Fresh installs get the same
-- column from database/schema.sql. Does not alter any single-player table,
-- Phase 4.8 table, or Phase 5.1 table.
--
-- `bp_rooms.rematch_expires_at` is NULL when no rematch is pending. The host
-- opens a rematch window by setting it to now + rematch ttl; players then
-- declare ready (reusing bp_room_players.ready) and the next match starts
-- automatically once every eligible player is ready or the window expires.
--
-- Idempotent on MySQL and MariaDB: the column is added only when missing.
-- Do not run against production without a reviewed deployment plan.

SET NAMES utf8mb4;

SET @bp_rematch_column_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_rooms'
      AND COLUMN_NAME = 'rematch_expires_at'
);

SET @bp_rematch_sql := IF(
    @bp_rematch_column_exists = 0,
    'ALTER TABLE `bp_rooms` ADD COLUMN `rematch_expires_at` DATETIME(3) NULL DEFAULT NULL AFTER `active_match_id`',
    'SELECT 1'
);

PREPARE bp_rematch_stmt FROM @bp_rematch_sql;
EXECUTE bp_rematch_stmt;
DEALLOCATE PREPARE bp_rematch_stmt;