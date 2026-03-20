-- Tabela para registrar alertas que o usuário já visualizou (clicou).
-- Assim o contador e a lista só mostram o que ainda não foi visto.
-- Cada viagem/motorista/veículo aparece uma vez por tipo de alerta por dia.

CREATE TABLE IF NOT EXISTS alertas_lidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo_alerta VARCHAR(30) NOT NULL COMMENT 'em_andamento, atraso, saindo_em_breve, hoje, novo_motorista, novo_veiculo',
    referencia_id INT NOT NULL COMMENT 'viagem_id, motorista_id ou veiculo_id',
    data_ref DATE NOT NULL COMMENT 'data da viagem ou data do cadastro',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    UNIQUE KEY uq_alerta (usuario_id, tipo_alerta, referencia_id, data_ref),
    INDEX idx_usuario_data (usuario_id, data_ref)
) ENGINE=InnoDB;
