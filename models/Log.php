<?php
require_once __DIR__ . '/../core/Model.php';

class LogModel extends Model {
    protected $table = 'logs';

    public function findFiltered($filters = [], $limit = 50) {
        $sql = "SELECT l.*, u.nome as usuario_nome, u.login as usuario_login
                FROM logs l
                LEFT JOIN usuarios u ON l.usuario_id = u.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['usuario_id'])) {
            $sql .= " AND l.usuario_id = ?";
            $params[] = $filters['usuario_id'];
        }

        if (!empty($filters['acao'])) {
            $sql .= " AND l.acao = ?";
            $params[] = $filters['acao'];
        }

        if (!empty($filters['tabela'])) {
            $sql .= " AND l.tabela = ?";
            $params[] = $filters['tabela'];
        }

        if (!empty($filters['data_inicio'])) {
            $sql .= " AND DATE(l.created_at) >= ?";
            $params[] = $filters['data_inicio'];
        }

        if (!empty($filters['data_fim'])) {
            $sql .= " AND DATE(l.created_at) <= ?";
            $params[] = $filters['data_fim'];
        }

        $sql .= " ORDER BY l.created_at DESC LIMIT " . intval($limit);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getUltimos($limit = 20) {
        return $this->findFiltered([], $limit);
    }
}
