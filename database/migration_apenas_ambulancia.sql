-- Execute no MySQL se o banco já existir (adiciona coluna para motoristas exclusivos de ambulância)
USE registro_viagens;

ALTER TABLE motoristas
ADD COLUMN apenas_ambulancia TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = so sec ambulancia' AFTER status;
