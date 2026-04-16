<?php
require_once __DIR__ . '/../core/Model.php';

class AnexoSolicitacaoAvulsa extends Model {
    protected $table = 'anexo_solicitacoes_avulsas';

    public function registrar($createdBy, $tipo, $pessoaId, $motivo) {
        $id = $this->insert([
            'created_by' => (int) $createdBy,
            'tipo'       => $tipo,
            'pessoa_id'  => (int) $pessoaId,
            'motivo'     => $motivo,
        ]);
        Logger::registrar('criar', 'anexo_solicitacoes_avulsas', (int) $id, null, [
            'tipo' => $tipo,
            'pessoa_id' => (int) $pessoaId,
        ]);
        return (int) $id;
    }

    public function findByIdScoped($id, $tipo, $pessoaId) {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM {$this->table}
             WHERE id = ? AND tipo = ? AND pessoa_id = ?
             LIMIT 1"
        );
        $stmt->execute([(int) $id, $tipo, (int) $pessoaId]);
        return $stmt->fetch();
    }

    public function findUltimaPorPessoa($tipo, $pessoaId) {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM {$this->table}
             WHERE tipo = ? AND pessoa_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT 1"
        );
        $stmt->execute([$tipo, (int) $pessoaId]);
        return $stmt->fetch();
    }

    public function atualizarMotivo($id, $motivo) {
        $ok = $this->update((int) $id, [
            'motivo' => trim((string) $motivo),
        ]);

        if ($ok) {
            Logger::registrar('editar', $this->table, (int) $id, null, []);
        }

        return $ok;
    }
}
