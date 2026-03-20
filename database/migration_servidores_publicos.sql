-- =====================================================
-- Migration: SERVIDORES PÚBLICOS
-- Cria as tabelas:
--  - servidores_publicos (mestre)
--  - viagem_servidores (vinculo com N:N por viagem)
--
-- Execute no MySQL manualmente em bases que já existem.
-- Ex.: execute este arquivo pelo phpMyAdmin.
-- =====================================================

CREATE TABLE IF NOT EXISTS servidores_publicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) DEFAULT NULL,
    cargo VARCHAR(150) DEFAULT NULL,
    status ENUM('ativo','desativado','ferias') NOT NULL DEFAULT 'ativo',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS viagem_servidores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    viagem_id INT NOT NULL,
    servidor_id INT NOT NULL,
    ordem INT NOT NULL DEFAULT 0,
    is_principal TINYINT(1) NOT NULL DEFAULT 0,
    local_espera VARCHAR(150) DEFAULT NULL,
    local_reuniao VARCHAR(150) DEFAULT NULL,
    horario_compromisso TIME DEFAULT NULL,
    resolucao VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (viagem_id) REFERENCES viagens(id) ON DELETE CASCADE,
    FOREIGN KEY (servidor_id) REFERENCES servidores_publicos(id) ON DELETE CASCADE,
    UNIQUE KEY uq_viagem_servidor (viagem_id, servidor_id),
    INDEX idx_viagem (viagem_id),
    INDEX idx_servidor (servidor_id)
) ENGINE=InnoDB;

