-- =============================================================================
-- Migration opcional: remover coluna `categoria` (legado) das enfermeiras
-- Execute apenas quando você tiver certeza que a aplicação já está usando
-- `tipo_profissional` (fonte de verdade) e que o deploy ocorreu.
--
-- Objetivos:
-- 1) Garantir que `telefone` e `tipo_profissional` existam
-- 2) Se `categoria` existir, normalizar `tipo_profissional` a partir dela
-- 3) Fazer DROP da coluna `categoria` (somente se existir)
-- =============================================================================

USE registro_viagens;

-- 1) Garantir `telefone`
SET @col_telefone := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'enfermeiras'
      AND COLUMN_NAME = 'telefone'
);

SET @sql := IF(
    @col_telefone = 0,
    "ALTER TABLE enfermeiras ADD COLUMN telefone VARCHAR(20) DEFAULT NULL",
    "SELECT 1"
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2) Garantir `tipo_profissional`
SET @col_tipo := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'enfermeiras'
      AND COLUMN_NAME = 'tipo_profissional'
);

SET @col_categoria := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'enfermeiras'
      AND COLUMN_NAME = 'categoria'
);

SET @sql := IF(
    @col_tipo = 0,
    "ALTER TABLE enfermeiras ADD COLUMN tipo_profissional ENUM('enfermeira','tecnica','tecnica_enfermagem') NOT NULL DEFAULT 'enfermeira'",
    "SELECT 1"
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3) Normalizar `tipo_profissional` a partir do legado `categoria` (se existir)
SET @sql := IF(
    @col_categoria > 0,
    "UPDATE enfermeiras
     SET tipo_profissional = CASE
        WHEN categoria IN ('tecnica','tecnica_enfermagem') THEN 'tecnica'
        WHEN categoria = 'enfermeira' THEN 'enfermeira'
        ELSE 'enfermeira'
     END
     WHERE categoria IS NOT NULL
       AND tipo_profissional = 'enfermeira'",
    "SELECT 1"
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 4) Remover `categoria` (apenas se existir)
SET @sql := IF(
    @col_categoria > 0,
    "ALTER TABLE enfermeiras DROP COLUMN categoria",
    "SELECT 1"
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

