<?php
require_once __DIR__ . '/../core/Model.php';

class Veiculo extends Model {
    protected $table = 'veiculos';

    public function findByTipos($tipos, $orderBy = 'modelo ASC') {
        $placeholders = implode(',', array_fill(0, count($tipos), '?'));
        $stmt = $this->db->prepare("SELECT * FROM veiculos WHERE tipo IN ({$placeholders}) ORDER BY {$orderBy}");
        $stmt->execute($tipos);
        return $stmt->fetchAll();
    }

    public function findDisponiveis($tipos = null) {
        $sql = "SELECT * FROM veiculos WHERE status IN ('disponivel')";
        $params = [];
        
        if ($tipos) {
            $placeholders = implode(',', array_fill(0, count($tipos), '?'));
            $sql .= " AND tipo IN ({$placeholders})";
            $params = $tipos;
        }
        
        $sql .= " ORDER BY modelo ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function placaExists($placa, $excludeId = null) {
        $sql = "SELECT COUNT(*) as total FROM veiculos WHERE placa = ?";
        $params = [$placa];
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'] > 0;
    }

    public function countByStatus($tipos = null) {
        $sql = "SELECT status, COUNT(*) as total FROM veiculos";
        $params = [];
        if ($tipos) {
            $placeholders = implode(',', array_fill(0, count($tipos), '?'));
            $sql .= " WHERE tipo IN ({$placeholders})";
            $params = $tipos;
        }
        $sql .= " GROUP BY status";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
        
        $counts = ['disponivel' => 0, 'em_viagem' => 0, 'manutencao' => 0, 'inativo' => 0];
        foreach ($results as $r) {
            $counts[$r['status']] = $r['total'];
        }
        return $counts;
    }

    public function createVeiculo($data) {
        $id = $this->insert($data);
        Logger::registrar('criar', 'veiculos', $id, null, $data);
        return $id;
    }

    public function updateVeiculo($id, $data) {
        $anterior = $this->findById($id);
        $this->update($id, $data);
        Logger::registrar('editar', 'veiculos', $id, $anterior, $data);
    }

    public function deleteVeiculo($id) {
        $anterior = $this->findById($id);
        $this->delete($id);
        Logger::registrar('excluir', 'veiculos', $id, $anterior);
    }
}
