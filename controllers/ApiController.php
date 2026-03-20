<?php
require_once __DIR__ . '/../models/Viagem.php';
require_once __DIR__ . '/../models/Veiculo.php';

class ApiController extends Controller {

    /** Tipos de alerta para marcar como lido */
    const TIPO_EM_ANDAMENTO = 'em_andamento';
    const TIPO_ATRASO = 'atraso';
    const TIPO_SAINDO_EM_BREVE = 'saindo_em_breve';
    const TIPO_HOJE = 'hoje';
    const TIPO_NOVO_MOTORISTA = 'novo_motorista';
    const TIPO_NOVO_VEICULO = 'novo_veiculo';

    /**
     * Verifica conflito de motorista e veículo (chamado via AJAX)
     */
    public function checkConflict() {
        $motoristaId = $_GET['motorista_id'] ?? null;
        $veiculoId   = $_GET['veiculo_id'] ?? null;
        $dataViagem  = $_GET['data_viagem'] ?? null;
        $viagemId    = !empty($_GET['viagem_id']) ? $_GET['viagem_id'] : null;

        $conflicts = [];
        $model = new Viagem();

        if ($motoristaId && $dataViagem) {
            $conflito = $model->checkMotoristaConflict($motoristaId, $dataViagem, $viagemId);
            if ($conflito) {
                $conflicts[] = [
                    'tipo'     => 'motorista',
                    'mensagem' => 'O motorista ' . $conflito['motorista_nome'] . ' já está na viagem protocolo ' . $conflito['protocolo'] . ' nesta data.',
                ];
            }
        }

        if ($veiculoId && $dataViagem) {
            $conflito = $model->checkVeiculoConflict($veiculoId, $dataViagem, $viagemId);
            if ($conflito) {
                $conflicts[] = [
                    'tipo'     => 'veiculo',
                    'mensagem' => 'O veículo placa ' . $conflito['placa'] . ' já está na viagem protocolo ' . $conflito['protocolo'] . ' nesta data.',
                ];
            }
        }

        $this->jsonResponse(['conflicts' => $conflicts]);
    }

    /**
     * Retorna alertas pendentes: cada viagem em um item; admin vê também novo motorista/veículo.
     * Monitoramento/gabinete: só viagens. Ao clicar, marca como lido e vai para a tela (viagem/motorista/veículo).
     */
    public function alertasPendentes() {
        $tipos = Auth::tiposVeiculoPermitidos();
        if (empty($tipos)) {
            $this->jsonResponse(['total' => 0, 'alertas' => []]);
        }

        $db = getConnection();
        $userId = Auth::id();
        $perfil = Auth::perfil();
        $hoje = date('Y-m-d');

        $lidos = $this->alertasLidosSet($db, $userId, $hoje);

        $placeholders = implode(',', array_fill(0, count($tipos), '?'));
        $paramsTipos = $tipos;
        $alertas = [];
        $jaViagemIds = [];

        $addViagem = function ($v, $tipo, $mensagem) use (&$alertas, &$jaViagemIds, $lidos, $hoje) {
            $vid = (int) $v['viagem_id'];
            $dataRef = isset($v['data_viagem']) ? $v['data_viagem'] : $hoje;
            $key = $tipo . '|' . $vid . '|' . $dataRef;
            if (isset($lidos[$key])) return;
            $jaViagemIds[] = $vid;
            $alertas[] = [
                'tipo'          => $tipo,
                'referencia_id' => $vid,
                'data_ref'      => $dataRef,
                'mensagem'      => $mensagem,
                'url'           => BASE_URL . '/viagens/view/' . $vid,
            ];
        };

        // 1) EM ANDAMENTO (hoje)
        $sql = "SELECT v.id as viagem_id, v.data_viagem, v.protocolo, v.destino, m.nome as motorista_nome, ve.placa
                FROM viagens v
                LEFT JOIN motoristas m ON v.motorista_id = m.id
                LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                WHERE v.status = 'em_andamento' AND v.data_viagem = CURRENT_DATE AND ve.tipo IN ({$placeholders})
                ORDER BY v.protocolo";
        $stmt = $db->prepare($sql);
        $stmt->execute($paramsTipos);
        foreach ($stmt->fetchAll() as $v) {
            $addViagem(
                $v,
                self::TIPO_EM_ANDAMENTO,
                'A viagem ' . $v['protocolo'] . ' já está em andamento — veículo ' . ($v['placa'] ?? '') .
                (empty($v['motorista_nome']) ? '' : ' (Motorista: ' . $v['motorista_nome'] . ')') .
                (empty($v['destino']) ? '' : ' para ' . $v['destino'])
            );
        }

        // 2) ATRASO
        $sql = "SELECT v.id as viagem_id, v.data_viagem, v.protocolo, v.horario_saida_previsto, m.nome as motorista_nome, ve.placa
                FROM viagens v
                LEFT JOIN motoristas m ON v.motorista_id = m.id
                LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                WHERE v.status IN ('agendada', 'liberada') AND v.data_viagem = CURRENT_DATE AND v.horario_saida_previsto IS NOT NULL
                AND v.horario_saida_previsto < CURRENT_TIME AND ve.tipo IN ({$placeholders})
                ORDER BY v.horario_saida_previsto ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($paramsTipos);
        foreach ($stmt->fetchAll() as $v) {
            $h = substr($v['horario_saida_previsto'], 0, 5);
            $addViagem($v, self::TIPO_ATRASO, 'ATRASO: ' . $v['protocolo'] . ' (' . ($v['motorista_nome'] ?? '') . ' - ' . ($v['placa'] ?? '') . ') deveria ter saído às ' . $h);
        }

        // 3) SAINDO EM BREVE
        $sql = "SELECT v.id as viagem_id, v.data_viagem, v.protocolo, v.horario_saida_previsto, m.nome as motorista_nome, ve.placa
                FROM viagens v
                LEFT JOIN motoristas m ON v.motorista_id = m.id
                LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                WHERE v.status IN ('agendada', 'liberada') AND v.data_viagem = CURRENT_DATE AND v.horario_saida_previsto IS NOT NULL
                AND v.horario_saida_previsto >= CURRENT_TIME AND v.horario_saida_previsto <= ADDTIME(CURRENT_TIME, '0:30:00')
                AND ve.tipo IN ({$placeholders})
                ORDER BY v.horario_saida_previsto ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($paramsTipos);
        foreach ($stmt->fetchAll() as $v) {
            $h = substr($v['horario_saida_previsto'], 0, 5);
            $addViagem($v, self::TIPO_SAINDO_EM_BREVE, 'SAINDO EM BREVE: ' . $v['protocolo'] . ' às ' . $h . ' – ' . ($v['motorista_nome'] ?? '') . ' / ' . ($v['placa'] ?? ''));
        }

        // 4) HOJE (agendada/liberada, lembrete)
        $sql = "SELECT v.id as viagem_id, v.data_viagem, v.protocolo, v.horario_saida_previsto, v.destino
                FROM viagens v
                LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                WHERE v.status IN ('agendada', 'liberada') AND v.data_viagem = CURRENT_DATE AND ve.tipo IN ({$placeholders})
                ORDER BY v.horario_saida_previsto ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($paramsTipos);
        foreach ($stmt->fetchAll() as $v) {
            if (in_array($v['viagem_id'], $jaViagemIds)) continue;
            $h = $v['horario_saida_previsto'] ? substr($v['horario_saida_previsto'], 0, 5) : '--:--';
            $addViagem($v, self::TIPO_HOJE, 'HOJE: ' . $v['protocolo'] . ' saída ' . $h . ' – ' . ($v['destino'] ?? ''));
        }

        // 5) Só ADMIN: novos motoristas e veículos cadastrados hoje
        if ($perfil === 'admin') {
            try {
                $stmt = $db->query("SELECT id, nome, DATE(created_at) as data_ref FROM motoristas WHERE DATE(created_at) = CURDATE() ORDER BY id DESC");
                while ($row = $stmt->fetch()) {
                    $key = self::TIPO_NOVO_MOTORISTA . '|' . $row['id'] . '|' . $row['data_ref'];
                    if (isset($lidos[$key])) continue;
                    $alertas[] = [
                        'tipo'          => self::TIPO_NOVO_MOTORISTA,
                        'referencia_id' => (int) $row['id'],
                        'data_ref'      => $row['data_ref'],
                        'mensagem'      => 'Novo motorista: ' . $row['nome'],
                        'url'           => BASE_URL . '/motoristas/view/' . $row['id'],
                    ];
                }
                $stmt = $db->query("SELECT id, modelo, placa, DATE(created_at) as data_ref FROM veiculos WHERE DATE(created_at) = CURDATE() ORDER BY id DESC");
                while ($row = $stmt->fetch()) {
                    $key = self::TIPO_NOVO_VEICULO . '|' . $row['id'] . '|' . $row['data_ref'];
                    if (isset($lidos[$key])) continue;
                    $alertas[] = [
                        'tipo'          => self::TIPO_NOVO_VEICULO,
                        'referencia_id' => (int) $row['id'],
                        'data_ref'      => $row['data_ref'],
                        'mensagem'      => 'Novo veículo: ' . $row['modelo'] . ' - ' . $row['placa'],
                        'url'           => BASE_URL . '/veiculos/view/' . $row['id'],
                    ];
                }
            } catch (\Throwable $e) {
                // tabela sem created_at ou alertas_lidos inexistente: ignora
            }
        }

        $this->jsonResponse(['total' => count($alertas), 'alertas' => $alertas]);
    }

    /**
     * Retorna set de chaves "tipo|referencia_id|data_ref" já lidas pelo usuário na data.
     */
    private function alertasLidosSet($db, $userId, $dataRef) {
        $set = [];
        try {
            $stmt = $db->prepare("SELECT tipo_alerta, referencia_id, data_ref FROM alertas_lidos WHERE usuario_id = ? AND data_ref = ?");
            $stmt->execute([$userId, $dataRef]);
            while ($row = $stmt->fetch()) {
                $set[$row['tipo_alerta'] . '|' . $row['referencia_id'] . '|' . $row['data_ref']] = true;
            }
        } catch (\Throwable $e) {
            // tabela alertas_lidos pode não existir ainda
        }
        return $set;
    }

    /**
     * Marca um alerta como lido (usuário clicou). Um a menos na contagem.
     */
    public function marcarAlertaLido() {
        $tipo = trim($_POST['tipo'] ?? $_GET['tipo'] ?? '');
        $referenciaId = (int) ($_POST['referencia_id'] ?? $_GET['referencia_id'] ?? 0);
        $dataRef = trim($_POST['data_ref'] ?? $_GET['data_ref'] ?? date('Y-m-d'));

        $tiposValidos = [self::TIPO_EM_ANDAMENTO, self::TIPO_ATRASO, self::TIPO_SAINDO_EM_BREVE, self::TIPO_HOJE, self::TIPO_NOVO_MOTORISTA, self::TIPO_NOVO_VEICULO];
        if (!in_array($tipo, $tiposValidos) || $referenciaId <= 0) {
            $this->jsonResponse(['success' => false]);
        }

        $userId = Auth::id();
        if (!$userId) {
            $this->jsonResponse(['success' => false]);
        }

        try {
            $db = getConnection();
            $stmt = $db->prepare("INSERT IGNORE INTO alertas_lidos (usuario_id, tipo_alerta, referencia_id, data_ref) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $tipo, $referenciaId, $dataRef]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false]);
        }

        $this->jsonResponse(['success' => true]);
    }

    /**
     * Retorna KM atual de um veículo (para preencher automaticamente)
     */
    public function veiculoKm() {
        $veiculoId = $_GET['veiculo_id'] ?? null;
        if (!$veiculoId) {
            $this->jsonResponse(['km_atual' => 0]);
        }

        $model = new Veiculo();
        $veiculo = $model->findById($veiculoId);
        
        $this->jsonResponse([
            'km_atual' => $veiculo ? $veiculo['km_atual'] : 0,
            'modelo'   => $veiculo ? $veiculo['modelo'] : '',
            'placa'    => $veiculo ? $veiculo['placa'] : '',
        ]);
    }
}
