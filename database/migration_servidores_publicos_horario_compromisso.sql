-- =====================================================
-- Migration: VIAGEM_SERVIDORES HORARIO_COMPROMISSO
-- Adiciona a coluna `horario_compromisso` em `viagem_servidores`
-- para bases que já existem (DB legado).
-- =====================================================

-- Para MySQL 5.7+:
SET @col_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'viagem_servidores'
      AND COLUMN_NAME = 'horario_compromisso'
);

SET @sql := IF(@col_exists = 0,
    'ALTER TABLE viagem_servidores ADD COLUMN horario_compromisso TIME DEFAULT NULL',
    'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

