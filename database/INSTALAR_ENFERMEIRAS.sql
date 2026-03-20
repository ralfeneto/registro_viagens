-- =============================================================================
-- Instalação / correção: módulo Enfermeiras + vínculo com viagens
-- Execute este arquivo UMA VEZ no banco `registro_viagens` (phpMyAdmin ou mysql CLI).
-- Corrige: tabela viagem_enfermeiras ausente, garante colunas `telefone` e `tipo_profissional` em enfermeiras.
-- =============================================================================

USE registro_viagens;

-- Tabela de vínculo N:N (viagem ↔ profissional de enfermagem)
CREATE TABLE IF NOT EXISTS viagem_enfermeiras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    viagem_id INT NOT NULL,
    enfermeira_id INT NOT NULL,
    ordem INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (viagem_id) REFERENCES viagens(id) ON DELETE CASCADE,
    FOREIGN KEY (enfermeira_id) REFERENCES enfermeiras(id) ON DELETE CASCADE,
    UNIQUE KEY uq_viagem_enfermeira (viagem_id, enfermeira_id),
    INDEX idx_viagem (viagem_id),
    INDEX idx_enfermeira (enfermeira_id)
) ENGINE=InnoDB;

-- Coluna telefone (algumas bases antigas podem não ter a coluna telefone)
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
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Coluna tipo_profissional (fonte de verdade)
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
SET @tipo_added := (@col_tipo = 0);

SET @sql := IF(
    @col_tipo = 0,
    "ALTER TABLE enfermeiras ADD COLUMN tipo_profissional ENUM('enfermeira','tecnica','tecnica_enfermagem') NOT NULL DEFAULT 'enfermeira'",
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Se o tipo_profissional foi criado agora e existe categoria legada, copiar/normalizar valores.
SET @sql := IF(
    @tipo_added = 1 AND @col_categoria > 0,
    "UPDATE enfermeiras
     SET tipo_profissional = CASE
        WHEN categoria='tecnica_enfermagem' THEN 'tecnica'
        WHEN categoria='tecnica' THEN 'tecnica'
        WHEN categoria='enfermeira' THEN 'enfermeira'
        ELSE 'enfermeira'
     END
     WHERE categoria IS NOT NULL",
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
