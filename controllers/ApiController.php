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
    /** Secretaria de diárias: visão ampliada de viagens (andamento em outras datas, próximas, finalizadas). */
    const TIPO_DIARIA_ANDAMENTO = 'diaria_andamento';
    const TIPO_DIARIA_PROXIMA = 'diaria_proxima';
    const TIPO_DIARIA_FINALIZADA = 'diaria_finalizada';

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

        $lidos = $this->alertasLidosSet($db, $userId);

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
            if (in_array((int) $v['viagem_id'], array_map('intval', $jaViagemIds), true)) continue;
            $h = $v['horario_saida_previsto'] ? substr($v['horario_saida_previsto'], 0, 5) : '--:--';
            $addViagem($v, self::TIPO_HOJE, 'HOJE: ' . $v['protocolo'] . ' saída ' . $h . ' – ' . ($v['destino'] ?? ''));
        }

        // 4b) SEC_DIARIA: em andamento em outras datas, próximas e finalizadas recentes (tudo que o perfil acompanha)
        if ($perfil === 'sec_diaria') {
            $fmtD = static function ($d) {
                if (empty($d)) {
                    return '';
                }
                $t = strtotime((string) $d);
                return $t ? date('d/m/Y', $t) : '';
            };

            $idsJa = array_values(array_unique(array_map('intval', $jaViagemIds)));
            $notIn = '';
            if (!empty($idsJa)) {
                $notIn = ' AND v.id NOT IN (' . implode(',', $idsJa) . ')';
            }

            $sql = "SELECT v.id as viagem_id, v.data_viagem, v.protocolo, v.destino, m.nome as motorista_nome, ve.placa
                    FROM viagens v
                    LEFT JOIN motoristas m ON v.motorista_id = m.id
                    LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                    WHERE v.status = 'em_andamento' AND ve.tipo IN ({$placeholders}) {$notIn}
                    ORDER BY v.data_viagem DESC, v.protocolo ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute($paramsTipos);
            foreach ($stmt->fetchAll() as $v) {
                $dTxt = $fmtD($v['data_viagem'] ?? '');
                $addViagem(
                    $v,
                    self::TIPO_DIARIA_ANDAMENTO,
                    'Em andamento: ' . $v['protocolo'] . ($dTxt !== '' ? ' (dia ' . $dTxt . ')' : '') .
                    ' — ' . ($v['placa'] ?? '') .
                    (empty($v['motorista_nome']) ? '' : ' — ' . $v['motorista_nome']) .
                    (empty($v['destino']) ? '' : ' → ' . $v['destino'])
                );
            }

            $sql = "SELECT v.id as viagem_id, v.data_viagem, v.protocolo, v.destino, v.horario_saida_previsto
                    FROM viagens v
                    LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                    WHERE v.status IN ('agendada', 'liberada')
                    AND v.data_viagem > CURDATE()
                    AND v.data_viagem <= DATE_ADD(CURDATE(), INTERVAL 14 DAY)
                    AND ve.tipo IN ({$placeholders})
                    ORDER BY v.data_viagem ASC, v.horario_saida_previsto ASC
                    LIMIT 35";
            $stmt = $db->prepare($sql);
            $stmt->execute($paramsTipos);
            foreach ($stmt->fetchAll() as $v) {
                $dTxt = $fmtD($v['data_viagem'] ?? '');
                $h = $v['horario_saida_previsto'] ? substr($v['horario_saida_previsto'], 0, 5) : '--:--';
                $addViagem(
                    $v,
                    self::TIPO_DIARIA_PROXIMA,
                    'Próxima viagem: ' . $v['protocolo'] . ' em ' . $dTxt . ' saída ' . $h . ' – ' . ($v['destino'] ?? '')
                );
            }

            $sql = "SELECT v.id as viagem_id, v.data_viagem, v.protocolo, v.destino
                    FROM viagens v
                    LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                    WHERE v.status = 'finalizada'
                    AND v.data_viagem >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
                    AND v.data_viagem <= CURDATE()
                    AND ve.tipo IN ({$placeholders})
                    ORDER BY v.data_viagem DESC, v.protocolo DESC
                    LIMIT 30";
            $stmt = $db->prepare($sql);
            $stmt->execute($paramsTipos);
            foreach ($stmt->fetchAll() as $v) {
                $dTxt = $fmtD($v['data_viagem'] ?? '');
                $addViagem(
                    $v,
                    self::TIPO_DIARIA_FINALIZADA,
                    'Finalizada: ' . $v['protocolo'] . ' em ' . $dTxt . (empty($v['destino']) ? '' : ' – ' . $v['destino'])
                );
            }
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
     * Retorna set de chaves "tipo|referencia_id|data_ref" já lidas (janela ampla para data_ref da viagem).
     */
    private function alertasLidosSet($db, $userId) {
        $set = [];
        try {
            $stmt = $db->prepare(
                "SELECT tipo_alerta, referencia_id, data_ref FROM alertas_lidos
                 WHERE usuario_id = ?
                 AND data_ref BETWEEN DATE_SUB(CURDATE(), INTERVAL 400 DAY) AND DATE_ADD(CURDATE(), INTERVAL 400 DAY)"
            );
            $stmt->execute([$userId]);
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

        $tiposValidos = [
            self::TIPO_EM_ANDAMENTO, self::TIPO_ATRASO, self::TIPO_SAINDO_EM_BREVE, self::TIPO_HOJE,
            self::TIPO_NOVO_MOTORISTA, self::TIPO_NOVO_VEICULO,
            self::TIPO_DIARIA_ANDAMENTO, self::TIPO_DIARIA_PROXIMA, self::TIPO_DIARIA_FINALIZADA,
        ];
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

    /**
     * Sugere UF (estado) a partir do nome da cidade (OpenStreetMap Nominatim, Brasil).
     * GET /api/cidadeUf?q=São Paulo
     */
    public function cidadeUf() {
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            $this->jsonResponse(['ok' => false, 'message' => 'Informe a cidade'], 400);
        }

        $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
            'q'                => $q . ', Brasil',
            'format'           => 'json',
            'limit'            => 3,
            'addressdetails'   => 1,
            'countrycodes'     => 'br',
            'accept-language'  => 'pt-BR',
        ]);

        $headers = "User-Agent: RegistroViagens/1.0 (secretaria saude; contato prefeitura)\r\nAccept: application/json\r\n";
        $ctx = stream_context_create([
            'http' => [
                'header'  => $headers,
                'timeout' => 10,
            ],
        ]);

        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            $this->jsonResponse(['ok' => false, 'message' => 'Não foi possível consultar o serviço de localização.']);
        }

        $rows = json_decode($raw, true);
        if (!is_array($rows) || empty($rows)) {
            $this->jsonResponse(['ok' => false, 'message' => 'Cidade não encontrada. Ajuste o nome e tente de novo.']);
        }

        $uf = null;
        foreach ($rows as $row) {
            $addr = $row['address'] ?? [];
            if (!empty($addr['ISO3166-2-lvl4']) && preg_match('/^BR-([A-Z]{2})$/i', (string) $addr['ISO3166-2-lvl4'], $m)) {
                $uf = strtoupper($m[1]);
                break;
            }
            if (!empty($addr['state'])) {
                $uf = self::nomeEstadoParaUf((string) $addr['state']);
                if ($uf) {
                    break;
                }
            }
        }

        if (!$uf) {
            $this->jsonResponse(['ok' => false, 'message' => 'UF não identificada para esta cidade.']);
        }

        $this->jsonResponse([
            'ok' => true,
            'uf' => $uf,
            'label' => $rows[0]['display_name'] ?? $q,
        ]);
    }

    private static function nomeEstadoParaUf($nome) {
        $nome = trim($nome);
        $map = [
            'Acre' => 'AC', 'Alagoas' => 'AL', 'Amapá' => 'AP', 'Amazonas' => 'AM',
            'Bahia' => 'BA', 'Ceará' => 'CE', 'Distrito Federal' => 'DF', 'Espírito Santo' => 'ES',
            'Goiás' => 'GO', 'Maranhão' => 'MA', 'Mato Grosso' => 'MT', 'Mato Grosso do Sul' => 'MS',
            'Minas Gerais' => 'MG', 'Pará' => 'PA', 'Paraíba' => 'PB', 'Paraná' => 'PR',
            'Pernambuco' => 'PE', 'Piauí' => 'PI', 'Rio de Janeiro' => 'RJ', 'Rio Grande do Norte' => 'RN',
            'Rio Grande do Sul' => 'RS', 'Rondônia' => 'RO', 'Roraima' => 'RR', 'Santa Catarina' => 'SC',
            'São Paulo' => 'SP', 'Sergipe' => 'SE', 'Tocantins' => 'TO',
        ];
        if (isset($map[$nome])) {
            return $map[$nome];
        }
        $sem = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome);
        if ($sem !== false) {
            foreach ($map as $k => $v) {
                $ks = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $k);
                if ($ks !== false && strcasecmp(trim($ks), trim($sem)) === 0) {
                    return $v;
                }
            }
        }
        return null;
    }
}
