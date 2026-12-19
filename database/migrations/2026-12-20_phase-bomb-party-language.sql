-- PLAYGROUND PHASE BOMB PARTY LANGUAGE MIGRATION
-- Bomb Party room language: each room is tagged with a game language
-- ('id' = Indonesian, 'en' = English). Dictionary and prompt lookups
-- respect the room language so all players in a room use the same word list.
--
-- Additive migration for existing databases. Fresh installs get the same
-- columns from database/schema.sql.
--
-- Idempotent on MySQL and MariaDB: each column is added only when missing.
-- Do not run against production without a reviewed deployment plan.

SET NAMES utf8mb4;

-- bp_rooms.language: room language tag (default 'id' for existing rooms).
SET @bp_rooms_language_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_rooms'
      AND COLUMN_NAME = 'language'
);

SET @bp_rooms_language_sql := IF(
    @bp_rooms_language_exists = 0,
    'ALTER TABLE `bp_rooms` ADD COLUMN `language` VARCHAR(10) NOT NULL DEFAULT \'id\' AFTER `max_players`',
    'DO 0'
);

PREPARE bp_rooms_language_stmt FROM @bp_rooms_language_sql;
EXECUTE bp_rooms_language_stmt;
DEALLOCATE PREPARE bp_rooms_language_stmt;

-- bp_dictionary.language: dictionary language tag (default 'id').
SET @bp_dictionary_language_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_dictionary'
      AND COLUMN_NAME = 'language'
);

SET @bp_dictionary_language_sql := IF(
    @bp_dictionary_language_exists = 0,
    'ALTER TABLE `bp_dictionary` ADD COLUMN `language` VARCHAR(10) NOT NULL DEFAULT \'id\' AFTER `is_common`',
    'DO 0'
);

PREPARE bp_dictionary_language_stmt FROM @bp_dictionary_language_sql;
EXECUTE bp_dictionary_language_stmt;
DEALLOCATE PREPARE bp_dictionary_language_stmt;

-- Index for dictionary lookups by language + word (idempotent).
SET @bp_dict_lang_word_idx_exists := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_dictionary'
      AND INDEX_NAME = 'idx_bp_dictionary_language_word'
);

SET @bp_dict_lang_word_idx_sql := IF(
    @bp_dict_lang_word_idx_exists = 0,
    'CREATE INDEX idx_bp_dictionary_language_word ON bp_dictionary (language, word)',
    'DO 0'
);

PREPARE bp_dict_lang_word_idx_stmt FROM @bp_dict_lang_word_idx_sql;
EXECUTE bp_dict_lang_word_idx_stmt;
DEALLOCATE PREPARE bp_dict_lang_word_idx_stmt;

-- bp_prompts.language: prompt language tag (default 'id').
SET @bp_prompts_language_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_prompts'
      AND COLUMN_NAME = 'language'
);

SET @bp_prompts_language_sql := IF(
    @bp_prompts_language_exists = 0,
    'ALTER TABLE `bp_prompts` ADD COLUMN `language` VARCHAR(10) NOT NULL DEFAULT \'id\' AFTER `is_active`',
    'DO 0'
);

PREPARE bp_prompts_language_stmt FROM @bp_prompts_language_sql;
EXECUTE bp_prompts_language_stmt;
DEALLOCATE PREPARE bp_prompts_language_stmt;

-- Index for prompt selection by language (idempotent).
SET @bp_prompt_lang_idx_exists := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_prompts'
      AND INDEX_NAME = 'idx_bp_prompts_language_active_count'
);

SET @bp_prompt_lang_idx_sql := IF(
    @bp_prompt_lang_idx_exists = 0,
    'CREATE INDEX idx_bp_prompts_language_active_count ON bp_prompts (language, is_active, word_count)',
    'DO 0'
);

PREPARE bp_prompt_lang_idx_stmt FROM @bp_prompt_lang_idx_sql;
EXECUTE bp_prompt_lang_idx_stmt;
DEALLOCATE PREPARE bp_prompt_lang_idx_stmt;

-- Existing rooms/dictionary/prompts keep the default 'id' (Indonesian).
-- No existing data is modified or deleted.
