-- =============================================================================
-- Normalização: corrigir valor legado `tecnica_enfermagem` -> `tecnica`
-- Execute apenas quando fizer sentido no seu ambiente.
--
-- Objetivo
-- - O dropdown do sistema passa a exibir apenas uma opção "Técnica em Enfermagem".
-- - Para manter consistência com registros antigos que podem ter
--   `enfermeiras.tipo_profissional = 'tecnica_enfermagem'`,
--   este script converte para `tecnica`.
-- =============================================================================

USE registro_viagens;

-- Verifica se a coluna existe antes de atualizar (compatibilidade com bases antigas)
SET @col_tipo := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'enfermeiras'
      AND COLUMN_NAME = 'tipo_profissional'
);

SET @sql := IF(
    @col_tipo > 0,
    "UPDATE enfermeiras
     SET tipo_profissional = 'tecnica'
     WHERE tipo_profissional = 'tecnica_enfermagem'",
    "SELECT 1"
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

