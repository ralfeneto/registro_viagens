-- =====================================================
-- Migration: VIAGEM_SERVIDORES IS_PRINCIPAL
-- Adiciona a coluna `is_principal` em `viagem_servidores`
-- para bases já existentes.
-- =====================================================

SET @col_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'viagem_servidores'
      AND COLUMN_NAME = 'is_principal'
);

SET @sql := IF(@col_exists = 0,
    'ALTER TABLE viagem_servidores ADD COLUMN is_principal TINYINT(1) NOT NULL DEFAULT 0 AFTER ordem',
    'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

