-- Registro interno de solicitações de Anexo II (avulsas), sem vínculo com viagem.
-- O campo motivo fica apenas no sistema (não entra no PDF).

CREATE TABLE IF NOT EXISTS anexo_solicitacoes_avulsas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_by INT NOT NULL,
    tipo ENUM('motorista','enfermeira','servidor') NOT NULL,
    pessoa_id INT NOT NULL,
    motivo TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_tipo_pessoa (tipo, pessoa_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;
