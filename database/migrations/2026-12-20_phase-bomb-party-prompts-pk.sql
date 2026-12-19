-- PLAYGROUND PHASE BOMB PARTY PROMPTS PRIMARY KEY MIGRATION
-- Change bp_prompts primary key from `prompt` to `(prompt, language)` so the
-- same prompt can exist in multiple languages (e.g. "ab" in Indonesian
-- and English).
--
-- Additive migration for existing databases. Does not modify or delete
-- any existing data.
--
-- Idempotent on MySQL and MariaDB: each step is guarded by information_schema
-- checks. Do not run against production without a reviewed deployment plan.

SET NAMES utf8mb4;

-- Step 1: Drop the existing PRIMARY KEY on `prompt` (if it exists).
SET @bp_prompt_pk_exists := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_prompts'
      AND CONSTRAINT_TYPE = 'PRIMARY KEY'
);

SET @bp_prompt_pk_drop_sql := IF(
    @bp_prompt_pk_exists = 1,
    'ALTER TABLE `bp_prompts` DROP PRIMARY KEY',
    'DO 0'
);

PREPARE bp_prompt_pk_drop_stmt FROM @bp_prompt_pk_drop_sql;
EXECUTE bp_prompt_pk_drop_stmt;
DEALLOCATE PREPARE bp_prompt_pk_drop_stmt;

-- Step 2: Add composite PRIMARY KEY (prompt, language).
SET @bp_prompt_composite_pk_exists := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'bp_prompts'
      AND INDEX_NAME = 'PRIMARY'
      AND SEQ_IN_INDEX = 1
      AND COLUMN_NAME = 'prompt'
      AND (
          SELECT COUNT(*)
          FROM information_schema.STATISTICS s2
          WHERE s2.TABLE_SCHEMA = DATABASE()
            AND s2.TABLE_NAME = 'bp_prompts'
            AND s2.INDEX_NAME = 'PRIMARY'
            AND s2.COLUMN_NAME = 'language'
      ) > 0
);

SET @bp_prompt_composite_pk_sql := IF(
    @bp_prompt_composite_pk_exists = 0,
    'ALTER TABLE `bp_prompts` ADD PRIMARY KEY (`prompt`, `language`)',
    'DO 0'
);

PREPARE bp_prompt_composite_pk_stmt FROM @bp_prompt_composite_pk_sql;
EXECUTE bp_prompt_composite_pk_stmt;
DEALLOCATE PREPARE bp_prompt_composite_pk_stmt;

-- Step 3: Verify the change.
SELECT INDEX_NAME, COLUMN_NAME, SEQ_IN_INDEX
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'bp_prompts'
  AND INDEX_NAME = 'PRIMARY'
ORDER BY SEQ_IN_INDEX;
