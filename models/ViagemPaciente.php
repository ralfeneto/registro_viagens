<?php
require_once __DIR__ . '/../core/Model.php';

class ViagemPaciente extends Model {
    protected $table = 'viagem_pacientes';

    public function findByViagem($viagemId) {
        return $this->query(
            "SELECT * FROM viagem_pacientes WHERE viagem_id = ? ORDER BY ordem ASC",
            [$viagemId]
        );
    }

    public function getPrincipal($viagemId) {
        $stmt = $this->db->prepare(
            "SELECT * FROM viagem_pacientes WHERE viagem_id = ? AND is_principal = 1 LIMIT 1"
        );
        $stmt->execute([$viagemId]);
        return $stmt->fetch();
    }

    public function savePacientes($viagemId, $pacientes, $principalIndex = 0) {
        // Remove pacientes anteriores
        $this->execute("DELETE FROM viagem_pacientes WHERE viagem_id = ?", [$viagemId]);

        foreach ($pacientes as $i => $p) {
            if (empty($p['nome'])) continue;

            $this->insert([
                'viagem_id'         => $viagemId,
                'nome'              => $p['nome'],
                'cpf_rg'            => $p['cpf_rg'] ?? null,
                'telefone'          => $p['telefone'] ?? null,
                'ponto_espera'      => $p['ponto_espera'] ?? null,
                'local_consulta'    => $p['local_consulta'] ?? null,
                'horario_consulta'  => !empty($p['horario_consulta']) ? $p['horario_consulta'] : null,
                'tem_acompanhante'  => !empty($p['tem_acompanhante']) ? 1 : 0,
                'nome_acompanhante' => $p['nome_acompanhante'] ?? null,
                'ponto_espera_acompanhante' => !empty($p['tem_acompanhante']) ? ($p['ponto_espera_acompanhante'] ?? null) : null,
                'is_principal'      => ($i == $principalIndex) ? 1 : 0,
                'ordem'             => $i,
            ]);
        }
    }
}
