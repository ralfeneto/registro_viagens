-- Reverte migration_viagem_rota_estimativa (remove colunas de estimativa de rota em viagens).
-- Execute no MySQL/MariaDB da base registro_viagens se você já tiver rodado aquela migration.

ALTER TABLE viagens
    DROP COLUMN rota_estimativa_provedor,
    DROP COLUMN rota_estimativa_em,
    DROP COLUMN rota_snapshot_json,
    DROP COLUMN rota_duracao_estimada_min,
    DROP COLUMN rota_km_estimado;
