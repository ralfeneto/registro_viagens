-- =====================================================
-- Unifica status Agendada/Liberada
-- =====================================================
-- Objetivo: eliminar uso prático de `liberada` e tratar
-- tudo como `agendada`, para simplificar o fluxo do usuário.
--
-- Recomendação: antes de aplicar, faça backup.
--
-- O arquivo NÃO altera o ENUM (por enquanto). Apenas normaliza
-- os dados existentes.
-- =====================================================

-- 1) Normaliza viagens atuais
UPDATE viagens
SET status = 'agendada'
WHERE status = 'liberada';

-- 2) Normaliza histórico de status (para manter consistente no histórico)
UPDATE viagem_status_historico
SET status_anterior = 'agendada'
WHERE status_anterior = 'liberada';

UPDATE viagem_status_historico
SET status_novo = 'agendada'
WHERE status_novo = 'liberada';

