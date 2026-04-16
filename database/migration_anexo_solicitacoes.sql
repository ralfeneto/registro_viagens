-- Protocolo próprio e auditável para o Anexo II.
-- Mantém separação entre o registro de viagem e a solicitação de diária.

CREATE TABLE IF NOT EXISTS anexo_solicitacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_by INT NOT NULL,
    tipo ENUM('motorista','enfermeira','servidor') NOT NULL,
    pessoa_id INT NOT NULL,
    viagem_id INT NULL,
    avulsa_id INT NULL,
    natureza ENUM('vinculada','avulsa') NOT NULL,
    protocolo VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_anexo_solicitacoes_protocolo (protocolo),
    UNIQUE KEY uq_anexo_solicitacoes_viagem (tipo, pessoa_id, viagem_id),
    UNIQUE KEY uq_anexo_solicitacoes_avulsa (avulsa_id),
    INDEX idx_anexo_solicitacoes_pessoa (tipo, pessoa_id, natureza, created_at),
    INDEX idx_anexo_solicitacoes_viagem (viagem_id),
    CONSTRAINT fk_anexo_solicitacoes_created_by FOREIGN KEY (created_by) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_anexo_solicitacoes_viagem FOREIGN KEY (viagem_id) REFERENCES viagens(id) ON DELETE CASCADE,
    CONSTRAINT fk_anexo_solicitacoes_avulsa FOREIGN KEY (avulsa_id) REFERENCES anexo_solicitacoes_avulsas(id) ON DELETE CASCADE
) ENGINE=InnoDB;
