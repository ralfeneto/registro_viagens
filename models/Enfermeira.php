<?php
require_once __DIR__ . '/../core/Model.php';

class Enfermeira extends Model {
    protected $table = 'enfermeiras';

    /**
     * Verifica se a tabela de vínculo viagem ↔ enfermeira existe (evita fatal error em bases antigas).
     */
    public function viagemEnfermeirasTableExists() {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'viagem_enfermeiras'");
            $row = $stmt ? $stmt->fetch(\PDO::FETCH_NUM) : false;
            $cache = !empty($row);
        } catch (\Throwable $e) {
            $cache = false;
        }
        return $cache;
    }

    /**
     * Lista para tela de índice (CRUD).
     * Por enquanto, para manter simples, mostramos todas as enfermeiras.
     */
    public function findAllFiltradoPorPerfil() {
        return $this->findAll('nome ASC');
    }

    /**
     * Enfermeiras ativas para montar viagem de ambulância.
     */
    public function findAtivos() {
        return $this->query("SELECT * FROM enfermeiras WHERE status = 'ativo' ORDER BY nome ASC");
    }

    /**
     * Busca enfermeiras vinculadas a uma viagem (ordena por ordem e nome).
     */
    public function findByViagem($viagemId) {
        if (!$this->viagemEnfermeirasTableExists()) {
            return [];
        }
        $sql = "SELECT e.*, ve.ordem
                FROM viagem_enfermeiras ve
                JOIN enfermeiras e ON ve.enfermeira_id = e.id
                WHERE ve.viagem_id = ?
                ORDER BY ve.ordem ASC, e.nome ASC";

        return $this->query($sql, [$viagemId]);
    }

    /**
     * Retorna somente IDs das enfermeiras vinculadas à viagem.
     */
    public function findIdsByViagem($viagemId) {
        if (!$this->viagemEnfermeirasTableExists()) {
            return [];
        }
        $rows = $this->query(
            "SELECT enfermeira_id FROM viagem_enfermeiras WHERE viagem_id = ? ORDER BY ordem ASC",
            [$viagemId]
        );
        $ids = [];
        foreach ($rows as $r) {
            $ids[] = (int) $r['enfermeira_id'];
        }
        return $ids;
    }

    /**
     * Remove todos os vínculos de enfermeiras de uma viagem.
     */
    public function deleteVinculosByViagem($viagemId) {
        if (!$this->viagemEnfermeirasTableExists()) {
            return;
        }
        $stmt = $this->db->prepare("DELETE FROM viagem_enfermeiras WHERE viagem_id = ?");
        $stmt->execute([(int) $viagemId]);
    }

    /**
     * Substitui a lista de enfermeiras de uma viagem por uma nova lista.
     * $enfermeiraIds: array de IDs (inteiros) na ordem desejada.
     */
    public function setEnfermeirasDaViagem($viagemId, array $enfermeiraIds) {
        if (!$this->viagemEnfermeirasTableExists()) {
            return;
        }
        $this->deleteVinculosByViagem($viagemId);

        if (empty($enfermeiraIds)) {
            return;
        }

        $insert = $this->db->prepare(
            "INSERT INTO viagem_enfermeiras (viagem_id, enfermeira_id, ordem) VALUES (?, ?, ?)"
        );

        foreach ($enfermeiraIds as $ordem => $enfermeiraId) {
            $insert->execute([(int) $viagemId, (int) $enfermeiraId, (int) $ordem]);
        }
    }

    public function createEnfermeira($data) {
        $id = $this->insert($data);
        Logger::registrar('criar', 'enfermeiras', $id, null, $data);
        return $id;
    }

    public function updateEnfermeira($id, $data) {
        $anterior = $this->findById($id);
        $this->update($id, $data);
        Logger::registrar('editar', 'enfermeiras', $id, $anterior, $data);
    }

    public function deleteEnfermeira($id) {
        $anterior = $this->findById($id);
        $this->delete($id);
        Logger::registrar('excluir', 'enfermeiras', $id, $anterior);
    }

    /**
     * Retorna viagens vinculadas a esta enfermeira.
     * Usado apenas para telas de visualização (view).
     */
    public function findViagensByEnfermeira($enfermeiraId) {
        if (!$this->viagemEnfermeirasTableExists()) {
            return [];
        }
        $sql = "SELECT v.*, ve.placa, ve.modelo,
                       m.nome as motorista_nome,
                       v.destino
                FROM viagem_enfermeiras vef
                JOIN viagens v ON vef.viagem_id = v.id
                LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                LEFT JOIN motoristas m ON v.motorista_id = m.id
                WHERE vef.enfermeira_id = ?
                ORDER BY v.data_viagem DESC, v.id DESC
                LIMIT 50";

        return $this->query($sql, [(int) $enfermeiraId]);
    }
}

