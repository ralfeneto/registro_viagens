<?php
require_once __DIR__ . '/../models/Viagem.php';
require_once __DIR__ . '/../models/ViagemPaciente.php';
require_once __DIR__ . '/../models/Veiculo.php';
require_once __DIR__ . '/../models/Motorista.php';
require_once __DIR__ . '/../models/Enfermeira.php';
require_once __DIR__ . '/../models/ServidorPublico.php';
require_once __DIR__ . '/../models/ViagemServidor.php';

class ViagemController extends Controller {

    private $model;
    private $pacienteModel;
    private $enfermeiraModel;

    public function __construct() {
        $this->model = new Viagem();
        $this->pacienteModel = new ViagemPaciente();
        $this->enfermeiraModel = new Enfermeira();
    }

    /**
     * Detecta violação UNIQUE (viagem_id, servidor_id) em viagem_servidores (nome do índice varia por instalação).
     */
    private function isMensagemDuplicataServidorViagem($message) {
        $m = strtolower((string) $message);
        if (stripos($m, 'uq_viagem_servidor') !== false) {
            return true;
        }
        if (stripos($m, 'duplicate') !== false && stripos($m, 'viagem_servidor') !== false) {
            return true;
        }
        return false;
    }

    public function index() {
        $tipos = Auth::tiposVeiculoPermitidos();
        $perfil = Auth::perfil();

        $filters = [
            'status'      => $_GET['status'] ?? '',
            'data_inicio' => $_GET['data_inicio'] ?? '',
            'data_fim'    => $_GET['data_fim'] ?? '',
            'protocolo'   => $_GET['protocolo'] ?? '',
        ];

        $viagens = $this->model->findFiltered($tipos, $filters);

        $viagensPendentesCintia = [];
        $viagensConcluidasCintia = [];
        if ($perfil === 'sec_diaria') {
            foreach ($viagens as $v) {
                if ($this->viagemPendenteFechamentoCintia($v)) {
                    $viagensPendentesCintia[] = $v;
                } else {
                    $viagensConcluidasCintia[] = $v;
                }
            }
        }

        $this->render('viagens/index', [
            'viagens'                 => $viagens,
            'filters'                 => $filters,
            'viagensPendentesCintia'  => $viagensPendentesCintia,
            'viagensConcluidasCintia' => $viagensConcluidasCintia,
        ]);
    }

    /**
     * Para sec_diaria: viagem ainda precisa de ação (fechamento, status, KM, diária).
     */
    private function viagemPendenteFechamentoCintia($v) {
        // Para a listagem da Cintia, consideramos também as etapas operacionais como "aguardando fechamento".
        // (A seleção de status intermediário continua bloqueada no formulário de edição.)
        if (in_array($v['status'], ['agendada', 'liberada', 'em_andamento'], true)) {
            return true;
        }

        if ($v['status'] === 'finalizada') {
            $semKmRetorno = empty($v['km_retorno']);
            $semDiaria = ((float) ($v['valor_total_diaria'] ?? 0)) <= 0;
            return $semKmRetorno || $semDiaria;
        }
        $statusSemDiaria = ['cancelada', 'nao_concluida', 'reagendamento', 'desmarcada'];
        if (in_array($v['status'], $statusSemDiaria, true)) {
            $temDiaria = !empty($v['valor_total_diaria']) && (float) $v['valor_total_diaria'] > 0;
            return $temDiaria;
        }
        return false;
    }

    public function create() {
        if (!Permissions::canEditViagem()) {
            $this->setFlash('danger', 'Sem permissão para criar viagens.');
            $this->redirect('viagens');
        }

        $tipos = Auth::tiposVeiculoPermitidos();
        $veiculoModel = new Veiculo();
        $motoristaModel = new Motorista();
        $servidorModel = new ServidorPublico();

        $this->render('viagens/create', [
            'veiculos'   => $veiculoModel->findByTipos($tipos),
            'motoristas' => $motoristaModel->findAtivos(),
            'enfermeiras'=> $this->enfermeiraModel->findAtivos(),
            'servidoresPublicos' => $servidorModel->findAtivos(),
        ]);
    }

    public function store() {
        $this->validateCsrf();

        if (!Permissions::canEditViagem()) {
            $this->setFlash('danger', 'Sem permissão.');
            $this->redirect('viagens');
        }

        $data = [
            'data_viagem'           => $_POST['data_viagem'] ?? '',
            'veiculo_id'            => $_POST['veiculo_id'] ?? '',
            'motorista_id'          => $_POST['motorista_id'] ?? '',
            'origem_bairro'         => $_POST['origem_bairro'] ?? null,
            'origem_municipio'      => $_POST['origem_municipio'] ?? MUNICIPIO_PADRAO,
            'destino'               => $_POST['destino'] ?? '',
            'destino_final_diaria'  => $_POST['destino_final_diaria'] ?? '',
            'rota_retorno'          => null,
            'horario_saida_previsto'   => !empty($_POST['horario_saida_previsto']) ? $_POST['horario_saida_previsto'] : null,
            'km_saida'              => !empty($_POST['km_saida']) ? $_POST['km_saida'] : null,
            'recados'               => $_POST['recados'] ?? null,
            'observacoes'           => null,
            'status'                => 'agendada',
        ];

        $enfermeiraIdsParaSalvar = null;

        // Validação básica
        if (empty($data['data_viagem']) || empty($data['veiculo_id']) || empty($data['motorista_id'])) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', 'Preencha todos os campos obrigatórios: Data, Veículo e Motorista.');
            $this->redirect('viagens/create');
        }
        if (empty($_POST['horario_saida_previsto'])) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', 'O Horário de Saída Previsto é obrigatório (secretaria de agendamento e ambulância).');
            $this->redirect('viagens/create');
        }

        // Destino final para diária obrigatório para admin/agendamento/ambulância
        $perfil = Auth::perfil();
        if (in_array($perfil, ['admin', 'sec_agendamento', 'sec_ambulancia'], true)) {
            $destinoFinal = trim((string) $data['destino_final_diaria']);
            $opcoesValidas = [
                'SAO PAULO','CABREUVA','BOTUCATU','BAURU','JAU','CAMPINAS',
                'SOROCABA','TATUI','ITU','SALTO','INDAIATUBA','ITAPETININGA',
                'REGISTRO','CURITIBA','ITAPEVA','CAPAO BONITO','BARRETOS',
            ];
            if ($destinoFinal === '' || !in_array($destinoFinal, $opcoesValidas, true)) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'Selecione o Destino final para diária conforme a tabela de UFESP.');
                $this->redirect('viagens/create');
            }
        }

        // Motorista x tipo de veículo (ambulância só com motorista de ambulância; carro/van não com motorista só ambulância)
        $veiculoModel = new Veiculo();
        $motoristaModel = new Motorista();
        $veiculo = $veiculoModel->findById($data['veiculo_id']);
        $apenasAmb = $motoristaModel->isApenasAmbulancia($data['motorista_id']);
        if ($veiculo && $apenasAmb !== null) {
            if ($veiculo['tipo'] === 'ambulancia' && !$apenasAmb) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'Viagem de ambulância deve usar motorista cadastrado como exclusivo de ambulância.');
                $this->redirect('viagens/create');
            }
            if (in_array($veiculo['tipo'], ['carro', 'van'], true) && $apenasAmb) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'Motorista exclusivo de ambulância não pode ser usado em viagem de carro/van.');
                $this->redirect('viagens/create');
            }
        }

        // Ambulância: exige exatamente 1 enfermeira/técnica vinculada (ativa).
        if ($veiculo && $veiculo['tipo'] === 'ambulancia') {
            $enfermeirasPost = $_POST['enfermeiras'] ?? [];
            if (!is_array($enfermeirasPost)) {
                $enfermeirasPost = [];
            }

            $enfermeiraIds = [];
            foreach ($enfermeirasPost as $eid) {
                $enfermeiraIds[] = (int) $eid;
            }
            $enfermeiraIds = array_values(array_unique(array_filter($enfermeiraIds)));

            if (count($enfermeiraIds) !== 1) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'Toda viagem de ambulância precisa ter exatamente uma enfermeira ou técnica em enfermagem selecionada.');
                $this->redirect('viagens/create');
            }

            $enfRow = $this->enfermeiraModel->findById($enfermeiraIds[0]);
            if (!$enfRow || ($enfRow['status'] ?? '') !== 'ativo') {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'Selecione uma profissional de enfermagem ativa para a viagem de ambulância.');
                $this->redirect('viagens/create');
            }

            $enfermeiraIdsParaSalvar = $enfermeiraIds;

            // Conflito: a mesma enfermeira não pode estar alocada em outra viagem (ambulância) no mesmo dia.
            // Mantém a mesma regra de status usada em conflitos de motorista/veículo.
            $conflitoEnfermeira = $this->model->checkEnfermeiraConflict($enfermeiraIds[0], $data['data_viagem']);
            if ($conflitoEnfermeira) {
                Flash::setOldInput($_POST);
                $nomeEnf = $conflitoEnfermeira['enfermeira_nome'] ?? 'a profissional';
                $prot = $conflitoEnfermeira['protocolo'] ?? '';
                $this->setFlash('danger', 'A enfermeira ' . htmlspecialchars($nomeEnf) . ' já está alocada na viagem ' . htmlspecialchars($prot) . ' nesta data.');
                $this->redirect('viagens/create');
            }
        } else {
            // Se não é ambulância, não salva vínculos.
            $enfermeiraIdsParaSalvar = [];
        }

        // Pré-calcula e grava a diária já no agendamento (Bruno), com base no destino final + tipo do veículo
        if (!empty($data['destino_final_diaria']) && $veiculo && !empty($veiculo['tipo'])) {
            $sug = $this->model->sugerirDiariaPorDestinoFinal($data['destino_final_diaria'], $veiculo['tipo']);
            if ($sug) {
                $data['valor_diaria'] = (float) $sug['valor_diaria'];
                $data['qtd_diarias'] = (float) $sug['qtd_diarias'];
                $data['valor_total_diaria'] = (float) $sug['valor_total_diaria'];
            }
        }

        // Verifica conflitos
        $conflitoMotorista = $this->model->checkMotoristaConflict($data['motorista_id'], $data['data_viagem']);
        if ($conflitoMotorista) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', 'O motorista já está alocado na viagem ' . $conflitoMotorista['protocolo'] . ' nesta data.');
            $this->redirect('viagens/create');
        }

        $conflitoVeiculo = $this->model->checkVeiculoConflict($data['veiculo_id'], $data['data_viagem']);
        if ($conflitoVeiculo) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', 'O veículo placa ' . $conflitoVeiculo['placa'] . ' já está alocado na viagem ' . $conflitoVeiculo['protocolo'] . ' nesta data.');
            $this->redirect('viagens/create');
        }

        // Validação de quem participa da viagem:
        // - Demais perfis: pelo menos 1 paciente OU 1 servidor público.
        // - sec_ambulancia: apenas pacientes (servidor público não entra na regra de negócio).
        $pacientesPost = $_POST['pacientes'] ?? [];
        $servidoresPost = $_POST['servidores'] ?? [];
        $principalIndex = (int) ($_POST['paciente_principal'] ?? 0);
        $servidorPrincipalIndex = isset($_POST['servidor_principal']) ? (int) $_POST['servidor_principal'] : null;

        // Secretaria de ambulância: não usa servidor público na viagem (foco em enfermeiras + pacientes).
        if ($perfil === 'sec_ambulancia') {
            $servidoresPost = [];
            $servidorPrincipalIndex = null;
        }

        $temPacientes = false;
        foreach ($pacientesPost as $p) {
            if (!empty(trim((string) ($p['nome'] ?? '')))) {
                $temPacientes = true;
                break;
            }
        }

        $temServidores = false;
        foreach ($servidoresPost as $s) {
            if (!empty((int) ($s['servidor_id'] ?? 0))) {
                $temServidores = true;
                break;
            }
        }

        if ($perfil === 'sec_ambulancia') {
            if (!$temPacientes) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'A viagem precisa ter pelo menos 1 paciente.');
                $this->redirect('viagens/create');
            }
        } elseif (!$temPacientes && !$temServidores) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', 'A viagem precisa ter pelo menos 1 paciente (principal) OU 1 servidor público.');
            $this->redirect('viagens/create');
        }

        // Valida servidores públicos (quando existir).
        if ($temServidores) {
            $servidorModel = new ServidorPublico();
            $idsAtivos = array_map(function($sp) {
                return (int) ($sp['id'] ?? 0);
            }, $servidorModel->findAtivos());

            foreach ($servidoresPost as $i => $s) {
                $servidorId = (int) ($s['servidor_id'] ?? 0);
                if ($servidorId <= 0) {
                    continue;
                }
                if (!in_array($servidorId, $idsAtivos, true)) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Servidor público selecionado (#' . ($i + 1) . ') não está ativo ou é inválido.');
                    $this->redirect('viagens/create');
                }

                $localEspera = trim((string) ($s['local_espera'] ?? ''));
                $localReuniao = trim((string) ($s['local_reuniao'] ?? ''));
                $horarioCompromisso = trim((string) ($s['horario_compromisso'] ?? ''));
                $resolucao = trim((string) ($s['resolucao'] ?? '')); // opcional (não exibimos no PDF por enquanto)

                if ($horarioCompromisso === '') {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Informe o horário do compromisso do servidor público #' . ($i + 1) . '.');
                    $this->redirect('viagens/create');
                }

                if ($localEspera === '') {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Informe o local de espera do servidor público #' . ($i + 1) . '.');
                    $this->redirect('viagens/create');
                }
                if ($localReuniao === '') {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Informe o local da reunião/resolução do servidor público #' . ($i + 1) . '.');
                    $this->redirect('viagens/create');
                }
            }

            $idsServidorUnicos = [];
            foreach ($servidoresPost as $i => $s) {
                $sid = (int) ($s['servidor_id'] ?? 0);
                if ($sid <= 0) {
                    continue;
                }
                if (isset($idsServidorUnicos[$sid])) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'O mesmo servidor público não pode ser informado mais de uma vez (linhas #' . ($idsServidorUnicos[$sid] + 1) . ' e #' . ($i + 1) . '). Altere ou remova a duplicata.');
                    $this->redirect('viagens/create');
                }
                $idsServidorUnicos[$sid] = (int) $i;
            }

            // Se não houver pacientes, exige um servidor principal válido.
            if (!$temPacientes) {
                if ($servidorPrincipalIndex === null || !isset($servidoresPost[$servidorPrincipalIndex])) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Selecione o servidor principal da viagem.');
                    $this->redirect('viagens/create');
                }
                $srvPrincipalId = (int) ($servidoresPost[$servidorPrincipalIndex]['servidor_id'] ?? 0);
                if ($srvPrincipalId <= 0) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Servidor principal inválido. Selecione um servidor válido.');
                    $this->redirect('viagens/create');
                }
            }
        }

        // Valida pacientes (somente se existirem pacientes na submissão).
        if ($temPacientes) {
            // CPF do paciente principal (CPF ou RG - mas documento não pode ficar vazio)
            $principalDoc = trim((string) ($pacientesPost[$principalIndex]['cpf_rg'] ?? ''));
            if ($principalDoc === '') {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'Informe o documento do paciente principal (CPF ou RG).');
                $this->redirect('viagens/create');
            }
            $principalDigits = preg_replace('/\D+/', '', $principalDoc);
            if (strlen($principalDigits) === 11 && !Validator::isValidCPF($principalDigits)) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'CPF inválido informado para o paciente principal.');
                $this->redirect('viagens/create');
            }

            // Demais pacientes: se preencher e tiver cara de CPF (11 dígitos), valida; caso contrário aceita como RG/texto.
            foreach ($pacientesPost as $i => $p) {
                if ((int) $i === $principalIndex) {
                    continue;
                }
                $doc = trim((string) ($p['cpf_rg'] ?? ''));
                if ($doc === '') {
                    continue;
                }
                $digits = preg_replace('/\D+/', '', $doc);
                if (strlen($digits) === 11 && !Validator::isValidCPF($digits)) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'CPF inválido informado para o paciente #' . ($i + 1) . '.');
                    $this->redirect('viagens/create');
                }
            }

            // Acompanhante: se AC estiver marcado, exige nome e ponto de espera do acompanhante
            foreach ($pacientesPost as $i => $p) {
                $nomePaciente = trim((string) ($p['nome'] ?? ''));
                if ($nomePaciente === '') {
                    continue;
                }
                if (empty($p['tem_acompanhante'])) {
                    continue;
                }

                $nomeAc = trim((string) ($p['nome_acompanhante'] ?? ''));
                if ($nomeAc === '') {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Informe o nome do acompanhante para o paciente #' . ($i + 1) . '.');
                    $this->redirect('viagens/create');
                }

                $pontoAc = trim((string) ($p['ponto_espera_acompanhante'] ?? ''));
                if ($pontoAc === '') {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Informe o ponto de espera do acompanhante para o paciente #' . ($i + 1) . '.');
                    $this->redirect('viagens/create');
                }
            }

            // Horário de consulta do paciente deve ser maior que o de saída prevista
            $saidaPrevista = isset($data['horario_saida_previsto']) ? substr(trim($data['horario_saida_previsto']), 0, 5) : '';
            if ($saidaPrevista !== '') {
                foreach ($pacientesPost as $i => $p) {
                    $hc = trim((string) ($p['horario_consulta'] ?? ''));
                    if ($hc !== '' && substr($hc, 0, 5) <= $saidaPrevista) {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'O horário da consulta do paciente deve ser depois do horário de saída previsto (ex.: consulta 13h, saída prevista no mínimo por volta de 9h30 para ~4h de viagem).');
                        $this->redirect('viagens/create');
                    }
                }
            }
        }

        try {
            $viagemId = $this->model->createViagem($data);
        } catch (\PDOException $e) {
            Flash::setOldInput($_POST);
            $isProtocoloDuplicado = ((int) $e->getCode() === 23000) && (stripos((string) $e->getMessage(), 'protocolo') !== false);
            if ($isProtocoloDuplicado) {
                $this->setFlash('danger', 'Outro cadastro foi salvo quase ao mesmo tempo e gerou conflito de protocolo. Tente salvar novamente.');
            } else {
                $this->setFlash('danger', 'Não foi possível salvar a viagem agora. Verifique os dados e tente novamente.');
            }
            $this->redirect('viagens/create');
        }

        // Salva servidores e pacientes (mantém coerência caso usuário tenha removido todos).
        $viagemServidorModel = new ViagemServidor();
        try {
            $viagemServidorModel->saveServidores($viagemId, $servidoresPost, $servidorPrincipalIndex);
        } catch (\PDOException $e) {
            Flash::setOldInput($_POST);
            if ((int) $e->getCode() === 23000 && $this->isMensagemDuplicataServidorViagem($e->getMessage())) {
                $this->setFlash('danger', 'Não é possível registrar o mesmo servidor público duas vezes nesta viagem. Verifique as linhas de servidores e remova a duplicata.');
            } else {
                $this->setFlash('danger', 'Não foi possível salvar os servidores da viagem. Verifique os dados e tente novamente.');
            }
            $this->redirect('viagens/create');
        }
        $this->pacienteModel->savePacientes($viagemId, $pacientesPost, $principalIndex);

        // Salva vínculos de enfermeiras (ambulância define >= 1).
        if (is_array($enfermeiraIdsParaSalvar)) {
            $this->enfermeiraModel->setEnfermeirasDaViagem($viagemId, $enfermeiraIdsParaSalvar);
        }

        $this->setFlash('success', 'Viagem cadastrada com sucesso! Protocolo: ' . $this->model->findById($viagemId)['protocolo']);
        $this->redirect('viagens/view/' . $viagemId);
    }

    public function edit($id) {
        $viagem = $this->model->findComplete($id);
        if (!$viagem) {
            $this->setFlash('danger', 'Viagem não encontrada.');
            $this->redirect('viagens');
        }

        // sec_diaria pode editar apenas campos de diária em viagens finalizadas
        $perfil = Auth::perfil();
        $canEditAll = in_array($perfil, ['admin', 'sec_agendamento', 'sec_ambulancia']);
        $canEditDiaria = Permissions::canEditDiaria();

        $tipos = Auth::tiposVeiculoPermitidos();
        $veiculoModel = new Veiculo();
        $motoristaModel = new Motorista();
        $enfermeirasDaViagem = $this->enfermeiraModel->findIdsByViagem($id);
        $servidorModel = new ServidorPublico();
        $viagemServidorModel = new ViagemServidor();

        $this->render('viagens/edit', [
            'viagem'       => $viagem,
            'pacientes'    => $this->pacienteModel->findByViagem($id),
            'veiculos'     => $veiculoModel->findByTipos($tipos),
            'motoristas'   => $motoristaModel->findAtivos(),
            'canEditAll'   => $canEditAll,
            'canEditDiaria' => $canEditDiaria,
            'enfermeiras'  => $this->enfermeiraModel->findAtivos(),
            'enfermeirasDaViagem' => $enfermeirasDaViagem,
            'servidoresPublicos' => $servidorModel->findAtivos(),
            'viagemServidores' => $viagemServidorModel->findByViagem($id),
        ]);
    }

    public function update($id) {
        $this->validateCsrf();

        $viagem = $this->model->findById($id);
        if (!$viagem) {
            $this->setFlash('danger', 'Viagem não encontrada.');
            $this->redirect('viagens');
        }

        $perfil = Auth::perfil();
        $data = [];
        $enfermeiraIdsParaSalvar = null;

        // Admin e secretarias de agendamento: editam tudo
        if (in_array($perfil, ['admin', 'sec_agendamento', 'sec_ambulancia'])) {
            $data = [
                'data_viagem'           => $_POST['data_viagem'] ?? $viagem['data_viagem'],
                'veiculo_id'            => $_POST['veiculo_id'] ?? $viagem['veiculo_id'],
                'motorista_id'          => $_POST['motorista_id'] ?? $viagem['motorista_id'],
                'origem_bairro'         => $_POST['origem_bairro'] ?? null,
                'origem_municipio'      => $_POST['origem_municipio'] ?? MUNICIPIO_PADRAO,
                'destino'               => $_POST['destino'] ?? $viagem['destino'],
                'destino_final_diaria'  => $_POST['destino_final_diaria'] ?? ($viagem['destino_final_diaria'] ?? ''),
                'rota_retorno'          => null,
                'horario_saida_previsto'   => !empty($_POST['horario_saida_previsto']) ? $_POST['horario_saida_previsto'] : null,
                'horario_retorno_real'     => !empty($_POST['horario_retorno_real']) ? $_POST['horario_retorno_real'] : null,
                'km_saida'              => !empty($_POST['km_saida']) ? $_POST['km_saida'] : null,
                'km_retorno'            => !empty($_POST['km_retorno']) ? $_POST['km_retorno'] : null,
                'recados'               => $_POST['recados'] ?? null,
                'observacoes'           => null,
                'status'                => $_POST['status'] ?? $viagem['status'],
            ];
            if (empty($_POST['horario_saida_previsto'])) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'O Horário de Saída Previsto é obrigatório (agendamento e ambulância).');
                $this->redirect('viagens/edit/' . $id);
            }

            // Destino final para diária obrigatório para admin/agendamento/ambulância
            $destinoFinal = trim((string) ($data['destino_final_diaria'] ?? ''));
            $opcoesValidas = [
                'SAO PAULO','CABREUVA','BOTUCATU','BAURU','JAU','CAMPINAS',
                'SOROCABA','TATUI','ITU','SALTO','INDAIATUBA','ITAPETININGA',
                'REGISTRO','CURITIBA','ITAPEVA','CAPAO BONITO','BARRETOS',
            ];
            if ($destinoFinal === '' || !in_array($destinoFinal, $opcoesValidas, true)) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'Selecione o Destino final para diária conforme a tabela de UFESP.');
                $this->redirect('viagens/edit/' . $id);
            }

            // Calcula km rodado
            if (!empty($data['km_saida']) && !empty($data['km_retorno'])) {
                if ($data['km_retorno'] < $data['km_saida']) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'KM de retorno não pode ser menor que KM de saída.');
                    $this->redirect('viagens/edit/' . $id);
                }
                $data['km_rodado'] = $data['km_retorno'] - $data['km_saida'];
            }

            // Motorista x tipo de veículo
            $veiculoModel = new Veiculo();
            $motoristaModel = new Motorista();
            $veiculo = $veiculoModel->findById($data['veiculo_id']);
            $apenasAmb = $motoristaModel->isApenasAmbulancia($data['motorista_id']);
            if ($veiculo && $apenasAmb !== null) {
                if ($veiculo['tipo'] === 'ambulancia' && !$apenasAmb) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Viagem de ambulância deve usar motorista cadastrado como exclusivo de ambulância.');
                    $this->redirect('viagens/edit/' . $id);
                }
                if (in_array($veiculo['tipo'], ['carro', 'van'], true) && $apenasAmb) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Motorista exclusivo de ambulância não pode ser usado em viagem de carro/van.');
                    $this->redirect('viagens/edit/' . $id);
                }
            }

            // Ambulância: exige exatamente 1 enfermeira/técnica vinculada (ativa).
            if ($veiculo && $veiculo['tipo'] === 'ambulancia') {
                $enfermeirasPost = $_POST['enfermeiras'] ?? [];
                if (!is_array($enfermeirasPost)) {
                    $enfermeirasPost = [];
                }

                $enfermeiraIds = [];
                foreach ($enfermeirasPost as $eid) {
                    $enfermeiraIds[] = (int) $eid;
                }
                $enfermeiraIds = array_values(array_unique(array_filter($enfermeiraIds)));

                if (count($enfermeiraIds) !== 1) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Toda viagem de ambulância precisa ter exatamente uma enfermeira ou técnica em enfermagem selecionada.');
                    $this->redirect('viagens/edit/' . $id);
                }

                $enfRowEd = $this->enfermeiraModel->findById($enfermeiraIds[0]);
                if (!$enfRowEd || ($enfRowEd['status'] ?? '') !== 'ativo') {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Selecione uma profissional de enfermagem ativa para a viagem de ambulância.');
                    $this->redirect('viagens/edit/' . $id);
                }

                $enfermeiraIdsParaSalvar = $enfermeiraIds;

                // Conflito: mesma enfermeira não pode ter outra viagem ambulância no mesmo dia (exclui esta viagem na edição).
                $conflitoEnfermeiraEd = $this->model->checkEnfermeiraConflict($enfermeiraIds[0], $data['data_viagem'], $id);
                if ($conflitoEnfermeiraEd) {
                    Flash::setOldInput($_POST);
                    $nomeEnfEd = $conflitoEnfermeiraEd['enfermeira_nome'] ?? 'a profissional';
                    $protEd = $conflitoEnfermeiraEd['protocolo'] ?? '';
                    $this->setFlash('danger', 'A enfermeira ' . htmlspecialchars($nomeEnfEd) . ' já está alocada na viagem ' . htmlspecialchars($protEd) . ' nesta data.');
                    $this->redirect('viagens/edit/' . $id);
                }
            } else {
                // Se trocou para carro/van, limpa vínculos.
                $enfermeiraIdsParaSalvar = [];
            }

            // Verifica conflitos (excluindo esta viagem)
            $conflitoMotorista = $this->model->checkMotoristaConflict($data['motorista_id'], $data['data_viagem'], $id);
            if ($conflitoMotorista) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'O motorista já está alocado na viagem ' . $conflitoMotorista['protocolo'] . ' nesta data.');
                $this->redirect('viagens/edit/' . $id);
            }

            $conflitoVeiculo = $this->model->checkVeiculoConflict($data['veiculo_id'], $data['data_viagem'], $id);
            if ($conflitoVeiculo) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'O veículo já está alocado na viagem ' . $conflitoVeiculo['protocolo'] . ' nesta data.');
                $this->redirect('viagens/edit/' . $id);
            }

            // Quem participa: demais perfis = paciente OU servidor; ambulância = só pacientes (servidor público ignorado na regra).
            $pacientesPost = $_POST['pacientes'] ?? [];
            $servidoresPost = $_POST['servidores'] ?? [];
            $principalIndex = (int) ($_POST['paciente_principal'] ?? 0);
            $servidorPrincipalIndex = isset($_POST['servidor_principal']) ? (int) $_POST['servidor_principal'] : null;

            // Secretaria de ambulância não edita servidores na viagem; não validar POST nem apagar vínculos no save.
            if ($perfil === 'sec_ambulancia') {
                $servidoresPost = [];
                $servidorPrincipalIndex = null;
            }

            $temPacientes = false;
            foreach ($pacientesPost as $p) {
                if (!empty(trim((string) ($p['nome'] ?? '')))) {
                    $temPacientes = true;
                    break;
                }
            }

            $temServidores = false;
            foreach ($servidoresPost as $s) {
                if (!empty((int) ($s['servidor_id'] ?? 0))) {
                    $temServidores = true;
                    break;
                }
            }

            if ($perfil === 'sec_ambulancia') {
                if (!$temPacientes) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'A viagem precisa ter pelo menos 1 paciente.');
                    $this->redirect('viagens/edit/' . $id);
                }
            } elseif (!$temPacientes && !$temServidores) {
                Flash::setOldInput($_POST);
                $this->setFlash('danger', 'A viagem precisa ter pelo menos 1 paciente (principal) OU 1 servidor público.');
                $this->redirect('viagens/edit/' . $id);
            }

            // Valida servidores públicos (quando existir).
            if ($temServidores) {
                $servidorModel = new ServidorPublico();
                $idsAtivos = array_map(function($sp) {
                    return (int) ($sp['id'] ?? 0);
                }, $servidorModel->findAtivos());

                foreach ($servidoresPost as $i => $s) {
                    $servidorId = (int) ($s['servidor_id'] ?? 0);
                    if ($servidorId <= 0) {
                        continue;
                    }

                    if (!in_array($servidorId, $idsAtivos, true)) {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Servidor público selecionado (#' . ($i + 1) . ') não está ativo ou é inválido.');
                        $this->redirect('viagens/edit/' . $id);
                    }

                    $localEspera = trim((string) ($s['local_espera'] ?? ''));
                    $localReuniao = trim((string) ($s['local_reuniao'] ?? ''));
                    $horarioCompromisso = trim((string) ($s['horario_compromisso'] ?? ''));
                    $resolucao = trim((string) ($s['resolucao'] ?? '')); // opcional (não exibimos no PDF por enquanto)

                    if ($horarioCompromisso === '') {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Informe o horário do compromisso do servidor público #' . ($i + 1) . '.');
                        $this->redirect('viagens/edit/' . $id);
                    }

                    if ($localEspera === '') {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Informe o local de espera do servidor público #' . ($i + 1) . '.');
                        $this->redirect('viagens/edit/' . $id);
                    }
                    if ($localReuniao === '') {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Informe o local da reunião/resolução do servidor público #' . ($i + 1) . '.');
                        $this->redirect('viagens/edit/' . $id);
                    }
                }

                if (!$temPacientes) {
                    if ($servidorPrincipalIndex === null || !isset($servidoresPost[$servidorPrincipalIndex])) {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Selecione o servidor principal da viagem.');
                        $this->redirect('viagens/edit/' . $id);
                    }
                    $srvPrincipalId = (int) ($servidoresPost[$servidorPrincipalIndex]['servidor_id'] ?? 0);
                    if ($srvPrincipalId <= 0) {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Servidor principal inválido. Selecione um servidor válido.');
                        $this->redirect('viagens/edit/' . $id);
                    }
                }
            }

            // Valida pacientes (somente se existirem pacientes na submissão).
            if ($temPacientes) {
                // CPF do paciente principal (CPF ou RG - documento não pode ficar vazio)
                $principalDoc = trim((string) ($pacientesPost[$principalIndex]['cpf_rg'] ?? ''));
                if ($principalDoc === '') {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Informe o documento do paciente principal (CPF ou RG).');
                    $this->redirect('viagens/edit/' . $id);
                }
                $principalDigits = preg_replace('/\D+/', '', $principalDoc);
                if (strlen($principalDigits) === 11 && !Validator::isValidCPF($principalDigits)) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'CPF inválido informado para o paciente principal.');
                    $this->redirect('viagens/edit/' . $id);
                }

                // Demais pacientes: valida CPF apenas quando parecer CPF (11 dígitos).
                foreach ($pacientesPost as $i => $p) {
                    if ((int) $i === $principalIndex) {
                        continue;
                    }
                    $doc = trim((string) ($p['cpf_rg'] ?? ''));
                    if ($doc === '') {
                        continue;
                    }
                    $digits = preg_replace('/\D+/', '', $doc);
                    if (strlen($digits) === 11 && !Validator::isValidCPF($digits)) {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'CPF inválido informado para o paciente #' . ($i + 1) . '.');
                        $this->redirect('viagens/edit/' . $id);
                    }
                }

                // Acompanhante: se AC estiver marcado, exige nome e ponto de espera do acompanhante
                foreach ($pacientesPost as $i => $p) {
                    $nomePaciente = trim((string) ($p['nome'] ?? ''));
                    if ($nomePaciente === '') {
                        continue;
                    }
                    if (empty($p['tem_acompanhante'])) {
                        continue;
                    }

                    $nomeAc = trim((string) ($p['nome_acompanhante'] ?? ''));
                    if ($nomeAc === '') {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Informe o nome do acompanhante para o paciente #' . ($i + 1) . '.');
                        $this->redirect('viagens/edit/' . $id);
                    }

                    $pontoAc = trim((string) ($p['ponto_espera_acompanhante'] ?? ''));
                    if ($pontoAc === '') {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Informe o ponto de espera do acompanhante para o paciente #' . ($i + 1) . '.');
                        $this->redirect('viagens/edit/' . $id);
                    }
                }

                // Horário de consulta do paciente deve ser maior que o de saída prevista
                $saidaPrevista = isset($data['horario_saida_previsto']) ? substr(trim($data['horario_saida_previsto']), 0, 5) : '';
                if ($saidaPrevista !== '') {
                    foreach ($pacientesPost as $p) {
                        $hc = trim((string) ($p['horario_consulta'] ?? ''));
                        if ($hc !== '' && substr($hc, 0, 5) <= $saidaPrevista) {
                            Flash::setOldInput($_POST);
                            $this->setFlash('danger', 'O horário da consulta do paciente deve ser depois do horário de saída previsto (a viagem leva tempo até o local da consulta).');
                            $this->redirect('viagens/edit/' . $id);
                        }
                    }
                }
            }

            // Salva vínculos de servidores (admin/agendamento). Ambulância não altera viagem_servidores aqui (saveServidores apagaria tudo).
            if ($perfil !== 'sec_ambulancia') {
                $viagemServidorModel = new ViagemServidor();
                try {
                    $viagemServidorModel->saveServidores($id, $servidoresPost, $servidorPrincipalIndex);
                } catch (\PDOException $e) {
                    Flash::setOldInput($_POST);
                    if ((int) $e->getCode() === 23000 && $this->isMensagemDuplicataServidorViagem($e->getMessage())) {
                        $this->setFlash('danger', 'Não é possível registrar o mesmo servidor público duas vezes nesta viagem. Verifique as linhas de servidores e remova a duplicata.');
                    } else {
                        $this->setFlash('danger', 'Não foi possível salvar os servidores da viagem. Verifique os dados e tente novamente.');
                    }
                    $this->redirect('viagens/edit/' . $id);
                }
            }
            $this->pacienteModel->savePacientes($id, $pacientesPost, $principalIndex);

            // Se finalizou, atualiza km do veículo
            if ($data['status'] === 'finalizada' && !empty($data['km_retorno'])) {
                $veiculoModel = new Veiculo();
                $veiculoModel->update($data['veiculo_id'], ['km_atual' => $data['km_retorno'], 'status' => 'disponivel']);
            }

            // Se em_andamento, marca veículo como em_viagem
            if ($data['status'] === 'em_andamento') {
                $veiculoModel = new Veiculo();
                $veiculoModel->update($data['veiculo_id'], ['status' => 'em_viagem']);
            }

            // Recalcula e grava a diária sempre que agendamento/admin editar (já deixa pronto para a Cintia)
            if (!empty($data['destino_final_diaria']) && $veiculo && !empty($veiculo['tipo'])) {
                $sug = $this->model->sugerirDiariaPorDestinoFinal($data['destino_final_diaria'], $veiculo['tipo']);
                if ($sug) {
                    $data['valor_diaria'] = (float) $sug['valor_diaria'];
                    $data['qtd_diarias'] = (float) $sug['qtd_diarias'];
                    $data['valor_total_diaria'] = (float) $sug['valor_total_diaria'];
                }
            }
        }

        // Sec diária: admin tem bypass (qualquer status); Cintia (sec_diaria) segue regra da cartada final
        if (Permissions::canEditDiaria()) {
            if (Auth::isAdmin()) {
                // Admin (master): pode mudar para qualquer status para resolver problemas no sistema
                $data['status'] = trim($_POST['status'] ?? $viagem['status']);
                if (!isset(STATUS_VIAGEM[$data['status']])) {
                    $data['status'] = $viagem['status'];
                }
                $data['horario_saida_real']   = !empty($_POST['horario_saida_real']) ? $_POST['horario_saida_real'] : null;
                $data['horario_retorno_real'] = !empty($_POST['horario_retorno_real']) ? $_POST['horario_retorno_real'] : null;
                $data['km_saida']  = !empty($_POST['km_saida']) ? $_POST['km_saida'] : $viagem['km_saida'];
                $data['km_retorno'] = !empty($_POST['km_retorno']) ? $_POST['km_retorno'] : null;
                if (!empty($data['km_saida']) && !empty($data['km_retorno'])) {
                    if ((float) $data['km_retorno'] < (float) $data['km_saida']) {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'KM de retorno não pode ser menor que KM de saída.');
                        $this->redirect('viagens/edit/' . $id);
                    }
                    $data['km_rodado'] = (float) $data['km_retorno'] - (float) $data['km_saida'];
                }
                if ($data['status'] === 'finalizada') {
                    $data['valor_diaria'] = !empty($_POST['valor_diaria']) ? (float) $_POST['valor_diaria'] : null;
                    $data['qtd_diarias'] = !empty($_POST['qtd_diarias']) ? (float) $_POST['qtd_diarias'] : null;
                    $data['valor_total_diaria'] = ($data['valor_diaria'] && $data['qtd_diarias']) ? $data['valor_diaria'] * $data['qtd_diarias'] : null;
                    if (!empty($data['km_retorno'])) {
                        $veiculoModel = new Veiculo();
                        $veiculoModel->update($viagem['veiculo_id'], ['km_atual' => $data['km_retorno'], 'status' => 'disponivel']);
                    }
                } else {
                    $data['valor_diaria'] = null;
                    $data['qtd_diarias'] = null;
                    $data['valor_total_diaria'] = null;
                }
                $data['observacoes'] = null;
            } else {
                // Sec_diaria (Cintia): status obrigatório (cartada final), sem liberada, etc.
                $statusDiaria = trim($_POST['status'] ?? '');
                if (empty($statusDiaria) || !isset(STATUS_VIAGEM[$statusDiaria])) {
                    Flash::setOldInput($_POST);
                    $this->setFlash('danger', 'Informe o status da viagem (finalizada, cancelada, etc.) antes de salvar. Você precisa dar a cartada final.');
                    $this->redirect('viagens/edit/' . $id);
                }
                // Cintia (sec_diaria) só deve registrar a cartada final.
                $statusIntermediarios = ['agendada', 'liberada', 'em_andamento'];
                if (in_array($statusDiaria, $statusIntermediarios, true)) {
                    Flash::setOldInput($_POST);
                    $this->setFlash(
                        'danger',
                        'O status de etapa operacional (Agendada/Liberada ou Em Andamento) é automático pelo sistema. ' .
                        'Escolha um status final (Finalizada, Cancelada, Não Concluída, Reagendamento, etc.).'
                    );
                    $this->redirect('viagens/edit/' . $id);
                }
                $data['status'] = $statusDiaria;
                $data['horario_retorno_real'] = !empty($_POST['horario_retorno_real']) ? $_POST['horario_retorno_real'] : null;
                $data['km_saida']  = !empty($_POST['km_saida']) ? $_POST['km_saida'] : $viagem['km_saida'];
                $data['km_retorno'] = !empty($_POST['km_retorno']) ? $_POST['km_retorno'] : null;
                if (!empty($data['km_saida']) && !empty($data['km_retorno'])) {
                    if ((float) $data['km_retorno'] < (float) $data['km_saida']) {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'KM de retorno não pode ser menor que KM de saída.');
                        $this->redirect('viagens/edit/' . $id);
                    }
                    $data['km_rodado'] = (float) $data['km_retorno'] - (float) $data['km_saida'];
                }
                if ($statusDiaria === 'finalizada') {
                    if (empty($_POST['horario_retorno_real'])) {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Para viagem finalizada, preencha o Horário de Retorno Real (dado da folha do motorista).');
                        $this->redirect('viagens/edit/' . $id);
                    }
                    if (empty($_POST['km_retorno'])) {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Para viagem finalizada, preencha o KM Retorno (final) para controle do veículo.');
                        $this->redirect('viagens/edit/' . $id);
                    }
                    // Se não vier preenchido no POST, usa o que já está gravado na viagem (pré-calculado pelo agendamento)
                    $valDiaria = !empty($_POST['valor_diaria']) ? (float) $_POST['valor_diaria'] : (float) ($viagem['valor_diaria'] ?? 0);
                    $qtdDiaria = !empty($_POST['qtd_diarias']) ? (float) $_POST['qtd_diarias'] : (float) ($viagem['qtd_diarias'] ?? 0);

                    // Se ainda não tiver, tenta recalcular pelo destino final + tipo do veículo
                    if ($valDiaria <= 0 || $qtdDiaria <= 0) {
                        try {
                            $veiculoModel = new Veiculo();
                            $veiculo = $veiculoModel->findById($viagem['veiculo_id']);
                            $veiculoTipo = $veiculo['tipo'] ?? null;
                            $sug = (!empty($viagem['destino_final_diaria']) && $veiculoTipo)
                                ? $this->model->sugerirDiariaPorDestinoFinal($viagem['destino_final_diaria'], $veiculoTipo)
                                : null;
                        } catch (\Throwable $e) {
                            $sug = null;
                        }
                        if ($sug) {
                            $valDiaria = (float) $sug['valor_diaria'];
                            $qtdDiaria = (float) $sug['qtd_diarias'];
                        }
                    }

                    if ($valDiaria <= 0 || $qtdDiaria <= 0) {
                        Flash::setOldInput($_POST);
                        $this->setFlash('danger', 'Para viagem finalizada, a diária precisa estar calculada (destino final) ou preenchida manualmente.');
                        $this->redirect('viagens/edit/' . $id);
                    }
                    $data['valor_diaria'] = $valDiaria;
                    $data['qtd_diarias'] = $qtdDiaria;
                    $data['valor_total_diaria'] = $valDiaria * $qtdDiaria;
                    if (!empty($data['km_retorno'])) {
                        $veiculoModel = new Veiculo();
                        $veiculoModel->update($viagem['veiculo_id'], ['km_atual' => $data['km_retorno'], 'status' => 'disponivel']);
                    }
                } else {
                    // Se não finalizou, apaga diária (não deve bloquear o “visto” da Cintia)
                    $data['valor_diaria'] = null;
                    $data['qtd_diarias'] = null;
                    $data['valor_total_diaria'] = null;
                }
                $data['observacoes'] = null;
            }
        }

        $this->model->updateViagem($id, $data);

        // Atualiza vínculos de enfermeiras quando a viagem foi editada (criação de ambulância e/ou troca para carro/van).
        if (is_array($enfermeiraIdsParaSalvar)) {
            $this->enfermeiraModel->setEnfermeirasDaViagem($id, $enfermeiraIdsParaSalvar);
        }
        $this->setFlash('success', 'Viagem atualizada com sucesso!');
        $this->redirect('viagens/view/' . $id);
    }

    public function view($id) {
        $viagem = $this->model->findComplete($id);
        if (!$viagem) {
            $this->setFlash('danger', 'Viagem não encontrada.');
            $this->redirect('viagens');
        }

        $pacientes = $this->pacienteModel->findByViagem($id);

        // Histórico de status
        $historico = $this->model->query(
            "SELECT h.*, u.nome as usuario_nome FROM viagem_status_historico h 
             LEFT JOIN usuarios u ON h.usuario_id = u.id 
             WHERE h.viagem_id = ? ORDER BY h.created_at DESC",
            [$id]
        );

        $enfermeirasViagem = $this->enfermeiraModel->findByViagem($id);
        $viagemServidorModel = new ViagemServidor();
        $servidoresViagem = $viagemServidorModel->findByViagem($id);

        $this->render('viagens/view', [
            'viagem'             => $viagem,
            'pacientes'          => $pacientes,
            'historico'          => $historico,
            'enfermeirasViagem'  => $enfermeirasViagem,
            'servidoresViagem'   => $servidoresViagem,
        ]);
    }

    public function delete($id) {
        if (!Auth::isAdmin()) {
            $this->setFlash('danger', 'Apenas o administrador pode excluir viagens.');
            $this->redirect('viagens');
        }

        $viagem = $this->model->findById($id);
        if ($viagem) {
            Logger::registrar('excluir', 'viagens', $id, $viagem);
            $this->model->delete($id);
            $this->setFlash('success', 'Viagem excluída.');
        }
        
        $this->redirect('viagens');
    }
}
