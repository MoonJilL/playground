-- PLAYGROUND PHASE 4.9b MIGRATION
-- Bomb Party lobby: ready state for room members.
--
-- Additive migration for existing databases. Fresh installs get the same
-- column from database/schema.sql. Does not alter any single-player table,
-- Phase 4.8 table, or Phase 5.1 table.
--
-- Idempotent on MySQL and MariaDB: the column is added only when missing.
-- Do not run against production without a reviewed deployment plan.

SET NAMES utf8mb4;

SET @bp_ready_column_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_room_players'
      AND COLUMN_NAME = 'ready'
);

SET @bp_ready_sql := IF(
    @bp_ready_column_exists = 0,
    'ALTER TABLE `bp_room_players` ADD COLUMN `ready` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`',
    'SELECT 1'
);

PREPARE bp_ready_stmt FROM @bp_ready_sql;
EXECUTE bp_ready_stmt;
DEALLOCATE PREPARE bp_ready_stmt;
