-- PLAYGROUND PHASE BOMB PARTY DICTIONARY PRIMARY KEY MIGRATION
-- Change bp_dictionary primary key from `word` to `(word, language)` so the
-- same word can exist in multiple languages (e.g. "email" in Indonesian
-- and English).
--
-- Additive migration for existing databases. Does not modify or delete
-- any existing data.
--
-- Idempotent on MySQL and MariaDB: each step is guarded by information_schema
-- checks. Do not run against production without a reviewed deployment plan.

SET NAMES utf8mb4;

-- Step 1: Drop the existing PRIMARY KEY on `word` (if it exists).
-- MySQL stores the PRIMARY KEY under the name 'PRIMARY' in information_schema.
SET @bp_dict_pk_exists := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_dictionary'
      AND CONSTRAINT_TYPE = 'PRIMARY KEY'
);

SET @bp_dict_pk_drop_sql := IF(
    @bp_dict_pk_exists = 1,
    'ALTER TABLE `bp_dictionary` DROP PRIMARY KEY',
    'DO 0'
);

PREPARE bp_dict_pk_drop_stmt FROM @bp_dict_pk_drop_sql;
EXECUTE bp_dict_pk_drop_stmt;
DEALLOCATE PREPARE bp_dict_pk_drop_stmt;

-- Step 2: Add composite PRIMARY KEY (word, language).
-- Guard against already-existing composite key.
SET @bp_dict_composite_pk_exists := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_dictionary'
      AND INDEX_NAME = 'PRIMARY'
      AND SEQ_IN_INDEX = 1
      AND COLUMN_NAME = 'word'
      AND (
          SELECT COUNT(*)
          FROM information_schema.STATISTICS s2
          WHERE s2.TABLE_SCHEMA = DATABASE()
            AND s2.TABLE_NAME = 'bp_dictionary'
            AND s2.INDEX_NAME = 'PRIMARY'
            AND s2.COLUMN_NAME = 'language'
      ) > 0
);

SET @bp_dict_composite_pk_sql := IF(
    @bp_dict_composite_pk_exists = 0,
    'ALTER TABLE `bp_dictionary` ADD PRIMARY KEY (`word`, `language`)',
    'DO 0'
);

PREPARE bp_dict_composite_pk_stmt FROM @bp_dict_composite_pk_sql;
EXECUTE bp_dict_composite_pk_stmt;
DEALLOCATE PREPARE bp_dict_composite_pk_stmt;

-- Step 3: Verify the change.
SELECT INDEX_NAME, COLUMN_NAME, SEQ_IN_INDEX
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'bp_dictionary'
  AND INDEX_NAME = 'PRIMARY'
ORDER BY SEQ_IN_INDEX;
