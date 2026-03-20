<?php
require_once __DIR__ . '/../core/Model.php';

class Viagem extends Model {
    protected $table = 'viagens';

    /**
     * Sugere valores de diária com base no destino_final_diaria + tipo do veículo.
     * Retorna ['valor_diaria' => float, 'qtd_diarias' => float, 'valor_total_diaria' => float] ou null.
     */
    public function sugerirDiariaPorDestinoFinal($destinoFinalDiaria, $veiculoTipo) {
        $destinoFinalDiaria = trim((string) $destinoFinalDiaria);
        $veiculoTipo = trim((string) $veiculoTipo);
        if ($destinoFinalDiaria === '' || $veiculoTipo === '') {
            return null;
        }

        // Normaliza cidade para MAIÚSCULAS sem acentos (compatível com chaves de ROTAS_UFESP)
        $semAcento = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $destinoFinalDiaria);
        if ($semAcento === false) {
            $semAcento = $destinoFinalDiaria;
        }
        $cidade = strtoupper(trim(preg_replace('/\s+/', ' ', $semAcento)));

        if (!defined('ROTAS_UFESP') || !isset(ROTAS_UFESP[$cidade]) || !isset(ROTAS_UFESP[$cidade][$veiculoTipo])) {
            return null;
        }

        $qtdUfesp = (float) ROTAS_UFESP[$cidade][$veiculoTipo];
        if ($qtdUfesp <= 0) {
            return null;
        }

        $valorUnitario = (float) UFESP_ATUAL;
        $valorTotal = $valorUnitario * $qtdUfesp;

        return [
            'valor_diaria'       => $valorUnitario,
            'qtd_diarias'        => $qtdUfesp,
            'valor_total_diaria' => $valorTotal,
        ];
    }

    /**
     * Gera protocolo único por dia: VG-YYYYMMDD-N (N = 1, 2, 3... sequencial no dia)
     */
    public function gerarProtocolo($data) {
        $dataFormatada = str_replace('-', '', $data);
        $prefixo = 'VG-' . $dataFormatada . '-';
        $stmt = $this->db->prepare("
            SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(protocolo, '-', -1) AS UNSIGNED)), 0) AS max_seq
            FROM viagens
            WHERE data_viagem = ?
              AND protocolo LIKE ?
        ");
        $stmt->execute([$data, $prefixo . '%']);
        $maxSeq = (int) ($stmt->fetch()['max_seq'] ?? 0);
        return $prefixo . ($maxSeq + 1);
    }

    /**
     * Busca viagens com filtro por tipo de veículo (conforme perfil)
     */
    public function findFiltered($tipos = null, $filters = [], $orderBy = 'v.data_viagem DESC, v.id DESC') {
        $sql = "SELECT v.*, ve.modelo, ve.placa, ve.tipo as veiculo_tipo, m.nome as motorista_nome,
                       u.nome as criado_por_nome
                FROM viagens v
                LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                LEFT JOIN motoristas m ON v.motorista_id = m.id
                LEFT JOIN usuarios u ON v.created_by = u.id
                WHERE 1=1";
        $params = [];

        if ($tipos) {
            $placeholders = implode(',', array_fill(0, count($tipos), '?'));
            $sql .= " AND ve.tipo IN ({$placeholders})";
            $params = array_merge($params, $tipos);
        }

        if (!empty($filters['status'])) {
            $sql .= " AND v.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['data_inicio'])) {
            $sql .= " AND v.data_viagem >= ?";
            $params[] = $filters['data_inicio'];
        }

        if (!empty($filters['data_fim'])) {
            $sql .= " AND v.data_viagem <= ?";
            $params[] = $filters['data_fim'];
        }

        if (!empty($filters['protocolo'])) {
            $sql .= " AND v.protocolo LIKE ?";
            $params[] = '%' . $filters['protocolo'] . '%';
        }

        if (!empty($filters['motorista_id'])) {
            $sql .= " AND v.motorista_id = ?";
            $params[] = $filters['motorista_id'];
        }

        if (!empty($filters['veiculo_id'])) {
            $sql .= " AND v.veiculo_id = ?";
            $params[] = $filters['veiculo_id'];
        }

        $sql .= " ORDER BY {$orderBy}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Busca viagem completa com joins
     */
    public function findComplete($id) {
        $stmt = $this->db->prepare("
            SELECT v.*, ve.modelo, ve.placa, ve.tipo as veiculo_tipo, ve.km_atual as veiculo_km,
                   m.nome as motorista_nome, m.telefone as motorista_telefone,
                   uc.nome as criado_por_nome, ue.nome as editado_por_nome
            FROM viagens v
            LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
            LEFT JOIN motoristas m ON v.motorista_id = m.id
            LEFT JOIN usuarios uc ON v.created_by = uc.id
            LEFT JOIN usuarios ue ON v.updated_by = ue.id
            WHERE v.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Verifica conflito de motorista na mesma data
     */
    public function checkMotoristaConflict($motoristaId, $data, $excludeViagemId = null) {
        $sql = "SELECT v.id, v.protocolo, m.nome as motorista_nome 
                FROM viagens v 
                JOIN motoristas m ON v.motorista_id = m.id
                WHERE v.motorista_id = ? AND v.data_viagem = ? 
                AND v.status IN ('agendada','liberada','em_andamento')";
        $params = [$motoristaId, $data];

        if ($excludeViagemId) {
            $sql .= " AND v.id != ?";
            $params[] = $excludeViagemId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /**
     * Verifica conflito de veículo na mesma data
     */
    public function checkVeiculoConflict($veiculoId, $data, $excludeViagemId = null) {
        $sql = "SELECT v.id, v.protocolo, ve.placa 
                FROM viagens v 
                JOIN veiculos ve ON v.veiculo_id = ve.id
                WHERE v.veiculo_id = ? AND v.data_viagem = ? 
                AND v.status IN ('agendada','liberada','em_andamento')";
        $params = [$veiculoId, $data];

        if ($excludeViagemId) {
            $sql .= " AND v.id != ?";
            $params[] = $excludeViagemId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /**
     * Verifica conflito de enfermeira na mesma data (somente ambulância).
     * Se a viagem anterior estiver em status operacional, bloqueia.
     *
     * Retorna array com: id, protocolo, enfermeira_nome ou null se não houver conflito.
     */
    public function checkEnfermeiraConflict($enfermeiraId, $data, $excludeViagemId = null) {
        try {
            $sql = "SELECT v.id, v.protocolo, e.nome AS enfermeira_nome
                    FROM viagens v
                    JOIN viagem_enfermeiras ve_enf ON ve_enf.viagem_id = v.id
                    JOIN enfermeiras e ON ve_enf.enfermeira_id = e.id
                    WHERE ve_enf.enfermeira_id = ? AND v.data_viagem = ?
                      AND v.status IN ('agendada','liberada','em_andamento')";

            $params = [(int) $enfermeiraId, $data];

            if (!empty($excludeViagemId)) {
                $sql .= " AND v.id != ?";
                $params[] = (int) $excludeViagemId;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch();
        } catch (\Throwable $e) {
            // Evita fatal error caso a tabela vínculo ainda não exista.
            return null;
        }
    }

    /**
     * Conta viagens por status
     */
    public function countByStatus($tipos = null) {
        $sql = "SELECT v.status, COUNT(*) as total FROM viagens v";
        $params = [];
        
        if ($tipos) {
            $sql .= " JOIN veiculos ve ON v.veiculo_id = ve.id";
            $placeholders = implode(',', array_fill(0, count($tipos), '?'));
            $sql .= " WHERE ve.tipo IN ({$placeholders})";
            $params = $tipos;
        }
        
        $sql .= " GROUP BY v.status";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * KM rodados no mês
     */
    public function kmRodadosMes($tipos = null) {
        $sql = "SELECT COALESCE(SUM(v.km_rodado), 0) as total FROM viagens v";
        $params = [];
        
        if ($tipos) {
            $sql .= " JOIN veiculos ve ON v.veiculo_id = ve.id";
            $placeholders = implode(',', array_fill(0, count($tipos), '?'));
            $sql .= " WHERE ve.tipo IN ({$placeholders}) AND";
            $params = $tipos;
        } else {
            $sql .= " WHERE";
        }
        
        $sql .= " MONTH(v.data_viagem) = MONTH(CURRENT_DATE) AND YEAR(v.data_viagem) = YEAR(CURRENT_DATE)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'];
    }

    /**
     * Viagens de hoje
     */
    public function viagensHoje($tipos = null) {
        $sql = "SELECT COUNT(*) as total FROM viagens v";
        $params = [];
        
        if ($tipos) {
            $sql .= " JOIN veiculos ve ON v.veiculo_id = ve.id";
            $placeholders = implode(',', array_fill(0, count($tipos), '?'));
            $sql .= " WHERE ve.tipo IN ({$placeholders}) AND";
            $params = $tipos;
        } else {
            $sql .= " WHERE";
        }
        
        $sql .= " v.data_viagem = CURRENT_DATE";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'];
    }

    /**
     * Conta viagens do mês atual filtradas por tipo de veículo (dashboard por perfil)
     */
    public function countMesPorTipos($tipos = null) {
        $sql = "SELECT COUNT(*) as total FROM viagens v";
        $params = [];
        if ($tipos) {
            $sql .= " JOIN veiculos ve ON v.veiculo_id = ve.id";
            $placeholders = implode(',', array_fill(0, count($tipos), '?'));
            $sql .= " WHERE ve.tipo IN ({$placeholders}) AND";
            $params = $tipos;
        } else {
            $sql .= " WHERE";
        }
        $sql .= " MONTH(v.data_viagem) = MONTH(CURRENT_DATE) AND YEAR(v.data_viagem) = YEAR(CURRENT_DATE)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Últimas viagens
     */
    public function ultimasViagens($limit = 10, $tipos = null) {
        return $this->findFiltered($tipos, [], 'v.created_at DESC');
    }

    public function createViagem($data) {
        $data['created_by'] = Auth::id();
        $tentativas = 0;
        $maxTentativas = 5;

        do {
            $tentativas++;
            $data['protocolo'] = $this->gerarProtocolo($data['data_viagem']);
            try {
                $id = $this->insert($data);

                // Registra histórico de status
                $this->registrarStatusChange($id, null, $data['status'] ?? 'agendada');
                Logger::registrar('criar', 'viagens', $id, null, $data);
                return $id;
            } catch (\PDOException $e) {
                $isProtocoloDuplicado = ((int) $e->getCode() === 23000) && (stripos((string) $e->getMessage(), 'protocolo') !== false);
                if (!$isProtocoloDuplicado || $tentativas >= $maxTentativas) {
                    throw $e;
                }
            }
        } while ($tentativas < $maxTentativas);

        throw new \RuntimeException('Não foi possível gerar protocolo único para a viagem.');
    }

    public function updateViagem($id, $data) {
        $anterior = $this->findById($id);
        $data['updated_by'] = Auth::id();
        
        // Se mudou status, registra histórico
        if (isset($data['status']) && $anterior && $data['status'] !== $anterior['status']) {
            $this->registrarStatusChange($id, $anterior['status'], $data['status']);
        }
        
        $this->update($id, $data);
        Logger::registrar('editar', 'viagens', $id, $anterior, $data);
    }

    private function registrarStatusChange($viagemId, $statusAnterior, $statusNovo) {
        $this->execute(
            "INSERT INTO viagem_status_historico (viagem_id, status_anterior, status_novo, usuario_id) VALUES (?, ?, ?, ?)",
            [$viagemId, $statusAnterior, $statusNovo, Auth::id()]
        );
    }
}
