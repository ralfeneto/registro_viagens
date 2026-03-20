<?php
require_once __DIR__ . '/../core/Model.php';

class ViagemServidor extends Model {
    protected $table = 'viagem_servidores';
    private $colunasCache = null;

    private function getColunasTabela() {
        if (is_array($this->colunasCache)) {
            return $this->colunasCache;
        }
        $rows = $this->query(
            "SELECT COLUMN_NAME
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?",
            [$this->table]
        );
        $cols = [];
        foreach ($rows as $r) {
            $nome = (string) ($r['COLUMN_NAME'] ?? '');
            if ($nome !== '') {
                $cols[$nome] = true;
            }
        }
        $this->colunasCache = $cols;
        return $cols;
    }

    private function hasColuna($nome) {
        $cols = $this->getColunasTabela();
        return !empty($cols[$nome]);
    }

    /**
     * Retorna todos os vínculos de servidores com uma viagem.
     * Inclui dados do cadastro mestre para exibir na UI e no PDF.
     */
    public function findByViagem($viagemId) {
        $isPrincipalExpr = $this->hasColuna('is_principal') ? 'vs.is_principal' : '0 AS is_principal';
        $horarioExpr = $this->hasColuna('horario_compromisso') ? 'vs.horario_compromisso' : 'NULL AS horario_compromisso';

        return $this->query(
            "SELECT
                vs.id AS viagem_servidor_id,
                vs.viagem_id,
                vs.servidor_id,
                vs.ordem,
                {$isPrincipalExpr},
                vs.local_espera,
                vs.local_reuniao,
                {$horarioExpr},
                vs.resolucao,
                s.nome AS servidor_nome,
                s.telefone AS servidor_telefone,
                s.cargo AS servidor_cargo,
                s.status AS servidor_status
            FROM viagem_servidores vs
            LEFT JOIN servidores_publicos s ON s.id = vs.servidor_id
            WHERE vs.viagem_id = ?
            ORDER BY vs.ordem ASC, vs.id ASC",
            [$viagemId]
        );
    }

    /**
     * Retorna exatamente uma linha de vínculo (usada pelo PDF de um servidor específico).
     */
    public function findByViagemServidorId($viagemServidorId) {
        $isPrincipalExpr = $this->hasColuna('is_principal') ? 'vs.is_principal' : '0 AS is_principal';
        $horarioExpr = $this->hasColuna('horario_compromisso') ? 'vs.horario_compromisso' : 'NULL AS horario_compromisso';

        $rows = $this->query(
            "SELECT
                vs.id AS viagem_servidor_id,
                vs.viagem_id,
                vs.servidor_id,
                vs.ordem,
                {$isPrincipalExpr},
                vs.local_espera,
                vs.local_reuniao,
                {$horarioExpr},
                vs.resolucao,
                s.nome AS servidor_nome,
                s.telefone AS servidor_telefone,
                s.cargo AS servidor_cargo,
                s.status AS servidor_status
            FROM viagem_servidores vs
            LEFT JOIN servidores_publicos s ON s.id = vs.servidor_id
            WHERE vs.id = ?",
            [(int) $viagemServidorId]
        );
        return $rows ? $rows[0] : null;
    }

    /**
     * Salva os vínculos de servidores em uma viagem.
     * Remove os vínculos anteriores e insere os novos.
     */
    public function saveServidores($viagemId, $servidores, $principalIndex = null) {
        $this->execute("DELETE FROM viagem_servidores WHERE viagem_id = ?", [$viagemId]);
        $temIsPrincipal = $this->hasColuna('is_principal');
        $temHorarioCompromisso = $this->hasColuna('horario_compromisso');

        if (!is_array($servidores)) {
            $servidores = [];
        }

        // Marca principal pelo servidor_id da linha do rádio (índice do POST), não pela chave do foreach.
        $principalServidorId = 0;
        if ($principalIndex !== null) {
            $pi = (int) $principalIndex;
            if (array_key_exists($pi, $servidores) && is_array($servidores[$pi])) {
                $principalServidorId = (int) ($servidores[$pi]['servidor_id'] ?? 0);
            }
        }

        $ordem = 0;
        foreach ($servidores as $row) {
            if (!is_array($row)) {
                continue;
            }
            $servidorId = (int) ($row['servidor_id'] ?? 0);
            if ($servidorId <= 0) {
                continue;
            }

            $dataInsert = [
                'viagem_id'        => (int) $viagemId,
                'servidor_id'      => $servidorId,
                'ordem'            => $ordem,
                'local_espera'    => isset($row['local_espera']) && $row['local_espera'] !== '' ? $row['local_espera'] : null,
                'local_reuniao'   => isset($row['local_reuniao']) && $row['local_reuniao'] !== '' ? $row['local_reuniao'] : null,
                'resolucao'       => isset($row['resolucao']) && $row['resolucao'] !== '' ? $row['resolucao'] : null,
            ];
            if ($temIsPrincipal) {
                $dataInsert['is_principal'] = ($principalServidorId > 0 && $servidorId === $principalServidorId) ? 1 : 0;
            }
            if ($temHorarioCompromisso) {
                $dataInsert['horario_compromisso'] = isset($row['horario_compromisso']) && $row['horario_compromisso'] !== '' ? $row['horario_compromisso'] : null;
            }

            $this->insert($dataInsert);
            $ordem++;
        }
    }
}

