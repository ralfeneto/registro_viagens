-- =====================================================
-- Migration: tabelas de enfermeiras e vinculo com viagens
-- =====================================================

CREATE TABLE IF NOT EXISTS enfermeiras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) DEFAULT NULL,
    tipo_profissional ENUM('enfermeira','tecnica','tecnica_enfermagem') NOT NULL DEFAULT 'enfermeira',
    status ENUM('ativo','desativado','ferias') NOT NULL DEFAULT 'ativo',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB;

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

