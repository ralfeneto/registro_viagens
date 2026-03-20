-- =====================================================
-- Sistema de Controle de Viagens
-- Prefeitura Municipal de Barra do Chapéu
-- Secretaria Municipal de Saúde
-- =====================================================

CREATE DATABASE IF NOT EXISTS registro_viagens
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE registro_viagens;

-- =====================================================
-- 1. USUARIOS
-- =====================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    login VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) DEFAULT NULL,
    senha VARCHAR(255) NOT NULL,
    perfil ENUM('admin','sec_agendamento','sec_ambulancia','sec_diaria','gabinete','sec_monitoramento') NOT NULL,
    status ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
    ultimo_acesso DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_perfil (perfil),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- =====================================================
-- 2. VEICULOS
-- =====================================================
CREATE TABLE IF NOT EXISTS veiculos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    modelo VARCHAR(100) NOT NULL,
    placa VARCHAR(10) NOT NULL UNIQUE,
    km_atual DECIMAL(10,1) NOT NULL DEFAULT 0,
    tipo ENUM('carro','van','ambulancia') NOT NULL,
    status ENUM('disponivel','em_viagem','manutencao','inativo') NOT NULL DEFAULT 'disponivel',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tipo (tipo),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- =====================================================
-- 3. MOTORISTAS
-- =====================================================
CREATE TABLE IF NOT EXISTS motoristas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) DEFAULT NULL,
    carteira_categoria VARCHAR(20) DEFAULT NULL,
    viaja TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('ativo','desativado','ferias') NOT NULL DEFAULT 'ativo',
    apenas_ambulancia TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = só aparece para sec. ambulância',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- =====================================================
-- 4. VIAGENS
-- =====================================================
CREATE TABLE IF NOT EXISTS viagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    protocolo VARCHAR(20) NOT NULL UNIQUE,
    data_viagem DATE NOT NULL,
    veiculo_id INT NOT NULL,
    motorista_id INT NOT NULL,
    origem_bairro VARCHAR(150) DEFAULT NULL,
    origem_municipio VARCHAR(150) NOT NULL DEFAULT 'Barra do Chapéu',
    destino VARCHAR(255) NOT NULL,
    rota_retorno VARCHAR(255) DEFAULT NULL,
    horario_saida_previsto TIME DEFAULT NULL,
    horario_saida_real TIME DEFAULT NULL,
    horario_retorno_real TIME DEFAULT NULL,
    km_saida DECIMAL(10,1) DEFAULT NULL,
    km_retorno DECIMAL(10,1) DEFAULT NULL,
    km_rodado DECIMAL(10,1) DEFAULT NULL,
    valor_diaria DECIMAL(10,2) DEFAULT NULL,
    qtd_diarias DECIMAL(5,2) DEFAULT NULL,
    valor_total_diaria DECIMAL(10,2) DEFAULT NULL,
    recados TEXT DEFAULT NULL,
    observacoes TEXT DEFAULT NULL,
    status ENUM('agendada','liberada','em_andamento','finalizada','cancelada','nao_concluida','desmarcada','reagendamento') NOT NULL DEFAULT 'agendada',
    created_by INT DEFAULT NULL,
    updated_by INT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (veiculo_id) REFERENCES veiculos(id),
    FOREIGN KEY (motorista_id) REFERENCES motoristas(id),
    FOREIGN KEY (created_by) REFERENCES usuarios(id),
    FOREIGN KEY (updated_by) REFERENCES usuarios(id),
    INDEX idx_protocolo (protocolo),
    INDEX idx_data (data_viagem),
    INDEX idx_status (status),
    INDEX idx_veiculo (veiculo_id),
    INDEX idx_motorista (motorista_id)
) ENGINE=InnoDB;

-- =====================================================
-- 5. VIAGEM_PACIENTES
-- =====================================================
CREATE TABLE IF NOT EXISTS viagem_pacientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    viagem_id INT NOT NULL,
    nome VARCHAR(150) NOT NULL,
    cpf_rg VARCHAR(20) DEFAULT NULL,
    telefone VARCHAR(20) DEFAULT NULL,
    ponto_espera VARCHAR(150) DEFAULT NULL,
    local_consulta VARCHAR(150) DEFAULT NULL,
    horario_consulta TIME DEFAULT NULL,
    tem_acompanhante TINYINT(1) NOT NULL DEFAULT 0,
    nome_acompanhante VARCHAR(150) DEFAULT NULL,
    ponto_espera_acompanhante VARCHAR(150) DEFAULT NULL,
    is_principal TINYINT(1) NOT NULL DEFAULT 0,
    ordem INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (viagem_id) REFERENCES viagens(id) ON DELETE CASCADE,
    INDEX idx_viagem (viagem_id)
) ENGINE=InnoDB;

-- =====================================================
-- Migration: coluna ponto de espera do acompanhante
-- (mantém compatibilidade com bases já existentes)
-- =====================================================
SET @col := (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'viagem_pacientes'
      AND COLUMN_NAME = 'ponto_espera_acompanhante'
);
SET @sql := IF(
    @col = 0,
    'ALTER TABLE viagem_pacientes ADD COLUMN ponto_espera_acompanhante VARCHAR(150) DEFAULT NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- =====================================================
-- 6. VIAGEM_STATUS_HISTORICO
-- =====================================================
CREATE TABLE IF NOT EXISTS viagem_status_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    viagem_id INT NOT NULL,
    status_anterior VARCHAR(30) DEFAULT NULL,
    status_novo VARCHAR(30) NOT NULL,
    usuario_id INT DEFAULT NULL,
    observacao TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (viagem_id) REFERENCES viagens(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_viagem (viagem_id)
) ENGINE=InnoDB;

-- =====================================================
-- 7. ALERTAS
-- =====================================================
CREATE TABLE IF NOT EXISTS alertas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    viagem_id INT NOT NULL,
    tipo ENUM('atraso_saida','atraso_retorno') NOT NULL,
    mensagem TEXT NOT NULL,
    lido TINYINT(1) NOT NULL DEFAULT 0,
    usuario_destino_id INT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (viagem_id) REFERENCES viagens(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_destino_id) REFERENCES usuarios(id),
    INDEX idx_usuario_lido (usuario_destino_id, lido)
) ENGINE=InnoDB;

-- =====================================================
-- 8. LOGS
-- =====================================================
CREATE TABLE IF NOT EXISTS logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT DEFAULT NULL,
    acao ENUM('criar','editar','excluir','login','logout','status_change') NOT NULL,
    tabela VARCHAR(50) DEFAULT NULL,
    registro_id INT DEFAULT NULL,
    dados_anteriores JSON DEFAULT NULL,
    dados_novos JSON DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_usuario (usuario_id),
    INDEX idx_tabela (tabela),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- =====================================================
-- 9. TOKENS DE RECUPERACAO DE SENHA
-- =====================================================
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    usado TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_token (token)
) ENGINE=InnoDB;

-- =====================================================
-- 10. ENFERMEIRAS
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

-- =====================================================
-- 11. VIAGEM_ENFERMEIRAS (vinculo N:N)
-- =====================================================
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

-- =====================================================
-- 12. SERVIDORES PÚBLICOS (mestre)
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

-- =====================================================
-- 13. VIAGEM_SERVIDORES (vinculo N:N)
-- =====================================================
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
