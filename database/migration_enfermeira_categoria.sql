-- =====================================================
-- OBSOLETO (não recomendado)
-- Migration legado: categoria profissional (Enfermeira / Técnica em Enfermagem)
-- A aplicação passou a usar `tipo_profissional` (fonte de verdade).
-- =====================================================

SET @col := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'enfermeiras'
      AND COLUMN_NAME = 'categoria'
);
SET @sql := IF(
    @col = 0,
    "ALTER TABLE enfermeiras ADD COLUMN categoria ENUM('enfermeira','tecnica_enfermagem') NOT NULL DEFAULT 'enfermeira'",
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
