<?php
require_once __DIR__ . '/../helpers/Anexo2DadosPessoa.php';
require_once __DIR__ . '/../models/Motorista.php';
require_once __DIR__ . '/../models/Enfermeira.php';
require_once __DIR__ . '/../models/ServidorPublico.php';
require_once __DIR__ . '/../models/Viagem.php';
require_once __DIR__ . '/../models/ViagemServidor.php';
require_once __DIR__ . '/../models/AnexoSolicitacao.php';
require_once __DIR__ . '/../models/AnexoSolicitacaoAvulsa.php';

class AnexoController extends Controller {
    private $motoristaModel;
    private $enfermeiraModel;
    private $servidorModel;
    private $viagemModel;
    private $viagemServidorModel;
    private $anexoSolicitacaoModel;
    private $anexoSolicitacaoAvulsaModel;

    public function __construct() {
        $this->motoristaModel = new Motorista();
        $this->enfermeiraModel = new Enfermeira();
        $this->servidorModel = new ServidorPublico();
        $this->viagemModel = new Viagem();
        $this->viagemServidorModel = new ViagemServidor();
        $this->anexoSolicitacaoModel = new AnexoSolicitacao();
        $this->anexoSolicitacaoAvulsaModel = new AnexoSolicitacaoAvulsa();
    }

    public function index() {
        $motoristas = $this->motoristaModel->findAll('nome ASC');
        $enfermeiras = $this->enfermeiraModel->findAll('nome ASC');
        $servidores = $this->servidorModel->findAll('nome ASC');

        $this->render('anexos/index', [
            'motoristas' => $motoristas,
            'enfermeiras' => $enfermeiras,
            'servidores' => $servidores,
            'flash' => $this->getFlash(),
        ]);
    }

    public function pessoa() {
        $tipo = strtolower(trim((string) ($_GET['tipo'] ?? '')));
        $id = (int) ($_GET['id'] ?? 0);

        if (!in_array($tipo, ['motorista', 'enfermeira', 'servidor'], true) || $id <= 0) {
            $this->setFlash('danger', 'Pessoa inválida.');
            $this->redirect('anexos');
        }

        $pessoa = null;
        $titulo = '';
        $viagens = [];

        if ($tipo === 'motorista') {
            $pessoa = $this->motoristaModel->findById($id);
            $titulo = 'Motorista';
            $viagens = $this->viagemModel->query(
                "SELECT v.*, ve.modelo, ve.placa, ve.tipo as veiculo_tipo
                 FROM viagens v
                 LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                 WHERE v.motorista_id = ?
                 ORDER BY v.data_viagem DESC, v.id DESC
                 LIMIT 200",
                [$id]
            );
        } elseif ($tipo === 'enfermeira') {
            $pessoa = $this->enfermeiraModel->findById($id);
            $titulo = 'Enfermeira';
            $viagens = $this->enfermeiraModel->findViagensByEnfermeira($id);
        } else {
            $pessoa = $this->servidorModel->findById($id);
            $titulo = 'Servidor público';
            $viagens = $this->viagemModel->query(
                "SELECT v.*, ve.modelo, ve.placa, ve.tipo as veiculo_tipo,
                        m.nome as motorista_nome,
                        vs.id as viagem_servidor_id,
                        vs.local_reuniao, vs.resolucao
                 FROM viagem_servidores vs
                 JOIN viagens v ON vs.viagem_id = v.id
                 LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                 LEFT JOIN motoristas m ON v.motorista_id = m.id
                 WHERE vs.servidor_id = ?
                 ORDER BY v.data_viagem DESC, v.id DESC
                 LIMIT 200",
                [$id]
            );
        }

        if (!$pessoa) {
            $this->setFlash('danger', 'Pessoa não encontrada.');
            $this->redirect('anexos');
        }

        $anexosMap = [];
        try {
            foreach ($this->anexoSolicitacaoModel->findByPessoa($tipo, $id) as $anexo) {
                $chave = ((string) ($anexo['natureza'] ?? '')) === 'avulsa'
                    ? 'avulsa:' . (int) ($anexo['avulsa_id'] ?? 0)
                    : 'viagem:' . (int) ($anexo['viagem_id'] ?? 0);
                $anexosMap[$chave] = $anexo;
            }
        } catch (\PDOException $e) {
            $anexosMap = [];
        }

        $registros = [];
        foreach ($viagens as $v) {
            $viagemId = (int) ($v['id'] ?? 0);
            $anexo = $anexosMap['viagem:' . $viagemId] ?? null;
            $v['anexo_protocolo'] = (string) ($anexo['protocolo'] ?? '');
            $v['anexo_solicitacao_id'] = (int) ($anexo['id'] ?? 0);
            $v['registro_tipo'] = 'viagem';
            $registros[] = $v;
        }

        try {
            $avulsas = $this->viagemModel->query(
                "SELECT a.*, s.id AS anexo_solicitacao_id, s.protocolo AS anexo_protocolo
                 FROM anexo_solicitacoes_avulsas a
                 LEFT JOIN anexo_solicitacoes s ON s.avulsa_id = a.id
                 WHERE a.tipo = ? AND a.pessoa_id = ?
                 ORDER BY a.created_at DESC, a.id DESC",
                [$tipo, $id]
            );
            foreach ($avulsas as $avulsa) {
                $avulsa['registro_tipo'] = 'avulsa';
                $registros[] = $avulsa;
            }
        } catch (\PDOException $e) {
            // Mantém a tela acessível enquanto a migration nova não for aplicada.
        }

        usort($registros, function ($a, $b) {
            $dataA = strtotime((string) ($a['created_at'] ?? $a['data_viagem'] ?? '1970-01-01')) ?: 0;
            $dataB = strtotime((string) ($b['created_at'] ?? $b['data_viagem'] ?? '1970-01-01')) ?: 0;
            return $dataB <=> $dataA;
        });

        $this->render('anexos/pessoa', [
            'tipo' => $tipo,
            'titulo' => $titulo,
            'pessoa' => $pessoa,
            'registros' => $registros,
            'flash' => $this->getFlash(),
        ]);
    }

    public function solicitacao_avulsa() {
        $tipo = strtolower(trim((string) ($_GET['tipo'] ?? '')));
        $pessoaId = (int) ($_GET['id'] ?? ($_GET['pessoa_id'] ?? 0));

        if (!in_array($tipo, ['motorista', 'enfermeira', 'servidor'], true) || $pessoaId <= 0) {
            $this->setFlash('danger', 'Pessoa inválida.');
            $this->redirect('anexos');
        }

        $pessoaNome = '';
        $tituloPessoa = '';
        if ($tipo === 'motorista') {
            $p = $this->motoristaModel->findById($pessoaId);
            $tituloPessoa = 'Motorista';
            $pessoaNome = (string) ($p['nome'] ?? '');
        } elseif ($tipo === 'enfermeira') {
            $p = $this->enfermeiraModel->findById($pessoaId);
            $tituloPessoa = 'Enfermeira';
            $pessoaNome = (string) ($p['nome'] ?? '');
        } else {
            $p = $this->servidorModel->findById($pessoaId);
            $tituloPessoa = 'Servidor público';
            $pessoaNome = (string) ($p['nome'] ?? '');
        }

        if ($pessoaNome === '') {
            $this->setFlash('danger', 'Pessoa não encontrada.');
            $this->redirect('anexos');
        }

        $this->render('anexos/avulsa_motivo', [
            'tipo' => $tipo,
            'pessoaId' => $pessoaId,
            'pessoaNome' => $pessoaNome,
            'tituloPessoa' => $tituloPessoa,
            'flash' => $this->getFlash(),
        ]);
    }

    public function solicitacao_avulsa_store() {
        $this->validateCsrf();

        $tipo = strtolower(trim((string) ($_POST['tipo'] ?? '')));
        $pessoaId = (int) ($_POST['pessoa_id'] ?? 0);
        $motivo = trim((string) ($_POST['motivo'] ?? ''));

        if (!in_array($tipo, ['motorista', 'enfermeira', 'servidor'], true) || $pessoaId <= 0) {
            $this->setFlash('danger', 'Dados inválidos.');
            $this->redirect('anexos');
        }

        if ($motivo === '' || mb_strlen($motivo) < 8) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', 'Descreva o motivo da solicitação avulsa (mínimo 8 caracteres).');
            $this->redirect('anexos/solicitacao_avulsa?tipo=' . rawurlencode($tipo) . '&id=' . $pessoaId);
        }

        $uid = (int) Auth::id();
        if ($uid <= 0) {
            $this->setFlash('danger', 'Sessão inválida.');
            $this->redirect('auth/login');
        }

        try {
            $avulsaId = $this->anexoSolicitacaoAvulsaModel->registrar($uid, $tipo, $pessoaId, $motivo);
            $anexo = $this->anexoSolicitacaoModel->findOrCreateAvulsa($uid, $tipo, $pessoaId, $avulsaId);
        } catch (\PDOException $e) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', 'Não foi possível registrar a solicitação avulsa. Execute no MySQL os arquivos <code>database/migration_anexo_solicitacao_avulsa.sql</code> e <code>database/migration_anexo_solicitacoes.sql</code> e tente novamente.');
            $this->redirect('anexos/solicitacao_avulsa?tipo=' . rawurlencode($tipo) . '&id=' . $pessoaId);
        }

        $protocolo = (string) ($anexo['protocolo'] ?? '');
        $msg = 'Registro interno criado. Preencha o Anexo II abaixo (o motivo não entra no PDF).';
        if ($protocolo !== '') {
            $msg .= ' Protocolo do avulso: <strong>' . htmlspecialchars($protocolo) . '</strong>.';
        }
        $this->setFlash('success', $msg);
        $this->redirect('anexos/solicitacao?tipo=' . rawurlencode($tipo) . '&pessoa_id=' . $pessoaId . '&viagem_id=0&avulsa_id=' . (int) $avulsaId);
    }

    public function solicitacao() {
        $tipo = strtolower(trim((string) ($_GET['tipo'] ?? '')));
        $pessoaId = (int) ($_GET['pessoa_id'] ?? 0);
        $viagemId = (int) ($_GET['viagem_id'] ?? 0);
        $avulsaId = (int) ($_GET['avulsa_id'] ?? 0);
        $this->renderSolicitacaoForm($tipo, $pessoaId, $viagemId, $avulsaId);
    }

    public function salvar() {
        $this->validateCsrf();

        $tipo = strtolower(trim((string) ($_POST['tipo'] ?? '')));
        $pessoaId = (int) ($_POST['pessoa_id'] ?? 0);
        $viagemId = (int) ($_POST['viagem_id'] ?? 0);
        $avulsaId = (int) ($_POST['avulsa_id'] ?? 0);
        $anexoSolicitacaoId = (int) ($_POST['anexo_solicitacao_id'] ?? 0);
        $motivoAvulso = trim((string) ($_POST['motivo_avulso'] ?? ''));

        if (!in_array($tipo, ['motorista', 'enfermeira', 'servidor'], true) || $pessoaId <= 0 || $viagemId < 0) {
            $this->setFlash('danger', 'Não foi possível salvar (dados inválidos).');
            $this->redirect('anexos');
        }

        if ($anexoSolicitacaoId > 0) {
            $anexoSolic = $this->anexoSolicitacaoModel->findByIdScoped($anexoSolicitacaoId, $tipo, $pessoaId);
            if (!$anexoSolic) {
                $this->setFlash('danger', 'Protocolo do Anexo II inválido para esta pessoa.');
                $this->redirect('anexos');
            }
        }

        if ($viagemId === 0 && $avulsaId > 0) {
            $avulsa = $this->anexoSolicitacaoAvulsaModel->findByIdScoped($avulsaId, $tipo, $pessoaId);
            if (!$avulsa) {
                $this->setFlash('danger', 'Solicitação avulsa não encontrada.');
                $this->redirect('anexos');
            }
            if ($motivoAvulso === '' || mb_strlen($motivoAvulso) < 8) {
                $this->setFlash('danger', 'Descreva o motivo da solicitação avulsa com pelo menos 8 caracteres.');
                $this->redirect('anexos/solicitacao?tipo=' . rawurlencode($tipo) . '&pessoa_id=' . $pessoaId . '&viagem_id=0&avulsa_id=' . $avulsaId);
            }
            $this->anexoSolicitacaoAvulsaModel->atualizarMotivo($avulsaId, $motivoAvulso);
        }

        $rascunho = [
            'exercicio' => trim((string) ($_POST['exercicio'] ?? '')),
            'data_solicitacao' => trim((string) ($_POST['data_solicitacao'] ?? '')),
            'solicitante' => trim((string) ($_POST['solicitante'] ?? '')),
            'funcao_cargo' => trim((string) ($_POST['funcao_cargo'] ?? '')),
            'periodo' => trim((string) ($_POST['periodo'] ?? '')),
            'inicio' => trim((string) ($_POST['inicio'] ?? '')),
            'termino' => trim((string) ($_POST['termino'] ?? '')),
            'localidades' => trim((string) ($_POST['localidades'] ?? '')),
            'cidades' => trim((string) ($_POST['cidades'] ?? '')),
            'estados' => trim((string) ($_POST['estados'] ?? '')),
            'objetivo' => trim((string) ($_POST['objetivo'] ?? '')),
            'despesa_diaria_solicitada' => trim((string) ($_POST['despesa_diaria_solicitada'] ?? '')),
            'despesa_alimentacao_solicitada' => trim((string) ($_POST['despesa_alimentacao_solicitada'] ?? '')),
            'despesa_transporte_urbano_solicitada' => trim((string) ($_POST['despesa_transporte_urbano_solicitada'] ?? '')),
            'despesa_passagem_solicitada' => trim((string) ($_POST['despesa_passagem_solicitada'] ?? '')),
            'despesa_total_solicitada' => trim((string) ($_POST['despesa_total_solicitada'] ?? '')),
        ];
        $canonCargo = Anexo2DadosPessoa::funcaoCargoLinha($tipo, $pessoaId);
        if ($canonCargo !== '') {
            $rascunho['funcao_cargo'] = $canonCargo;
        }
        $nomeSolic = trim((string) Auth::nome());
        if ($nomeSolic === '' && Auth::check()) {
            $nomeSolic = trim((string) (Auth::user()['login'] ?? ''));
        }
        if ($nomeSolic !== '') {
            $rascunho['solicitante'] = $nomeSolic;
        }
        $rascunho['despesa_total_solicitada'] = self::somaDespesasAnexo2Formatada($rascunho);
        $_SESSION['anexo2_rascunho'][$this->rascunhoKey($tipo, $pessoaId, $viagemId, $avulsaId)] = $rascunho;

        $this->setFlash('success', 'Alterações salvas. O PDF (Visualizar / Baixar) usará esta versão.');
        $url = 'anexos/solicitacao?tipo=' . rawurlencode($tipo) . '&pessoa_id=' . $pessoaId . '&viagem_id=' . $viagemId . '&saved=1';
        if ($avulsaId > 0) {
            $url .= '&avulsa_id=' . $avulsaId;
        }
        $this->redirect($url);
    }

    /** @deprecated Mantido por compatibilidade de links antigos; use salvar(). */
    public function salvar_rascunho() {
        $this->salvar();
    }

    private function rascunhoKey($tipo, $pessoaId, $viagemId, $avulsaId = 0) {
        return $tipo . ':' . (int) $pessoaId . ':' . (int) $viagemId . ':' . (int) $avulsaId;
    }

    /**
     * Soma Diária + Alimentação + Transporte + Passagem (valores BR no array) e devolve string formatada.
     */
    private static function somaDespesasAnexo2Formatada(array $rascunho) {
        $parse = function ($v) {
            $v = trim((string) $v);
            if ($v === '') {
                return 0.0;
            }
            $v = str_replace(['R$', ' '], '', $v);
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
            return is_numeric($v) ? (float) $v : 0.0;
        };
        $s = $parse($rascunho['despesa_diaria_solicitada'] ?? '')
            + $parse($rascunho['despesa_alimentacao_solicitada'] ?? '')
            + $parse($rascunho['despesa_transporte_urbano_solicitada'] ?? '')
            + $parse($rascunho['despesa_passagem_solicitada'] ?? '');
        return number_format($s, 2, ',', '.');
    }

    private function renderSolicitacaoForm($tipo, $pessoaId, $viagemId, $avulsaId = 0) {
        if (!in_array($tipo, ['motorista', 'enfermeira', 'servidor'], true) || $pessoaId <= 0 || $viagemId < 0) {
            $this->setFlash('danger', 'Parâmetros inválidos.');
            $this->redirect('anexos');
        }

        $pessoa = null;
        $pessoaNome = '';
        $pessoaCargo = '';
        $viagemServidorId = 0;
        $viagem = null;
        $solicitacaoAvulsa = null;
        $anexoSolicitacao = null;

        if ($tipo === 'motorista') {
            $pessoa = $this->motoristaModel->findById($pessoaId);
            $pessoaNome = (string) ($pessoa['nome'] ?? '');
            $pessoaCargo = 'Motorista';
        } elseif ($tipo === 'enfermeira') {
            $pessoa = $this->enfermeiraModel->findById($pessoaId);
            $pessoaNome = (string) ($pessoa['nome'] ?? '');
            $pessoaCargo = 'Enfermeira';
        } else {
            $pessoa = $this->servidorModel->findById($pessoaId);
            $pessoaNome = (string) ($pessoa['nome'] ?? '');
            $pessoaCargo = trim((string) ($pessoa['cargo'] ?? ''));
            $pessoaCargo = $pessoaCargo !== '' ? $pessoaCargo : 'Servidor público';
        }

        if (!$pessoa) {
            $this->setFlash('danger', 'Pessoa não encontrada.');
            $this->redirect('anexos');
        }

        if ($viagemId > 0) {
            $viagem = $this->viagemModel->findComplete($viagemId);
            if (!$viagem) {
                $this->setFlash('danger', 'Viagem não encontrada.');
                $this->redirect('anexos');
            }

            if ($tipo === 'motorista' && (int) ($viagem['motorista_id'] ?? 0) !== (int) $pessoaId) {
                $this->setFlash('danger', 'Esta viagem não pertence a este motorista.');
                $this->redirect('anexos');
            }

            if ($tipo === 'enfermeira') {
                if (!$this->enfermeiraModel->viagemEnfermeirasTableExists()) {
                    $this->setFlash('danger', 'Não há vínculo de enfermeira com viagem nesta base.');
                    $this->redirect('anexos');
                }
                $chk = $this->viagemModel->query(
                    "SELECT 1 FROM viagem_enfermeiras WHERE viagem_id = ? AND enfermeira_id = ? LIMIT 1",
                    [$viagemId, $pessoaId]
                );
                if (empty($chk)) {
                    $this->setFlash('danger', 'Esta viagem não está vinculada a esta enfermeira.');
                    $this->redirect('anexos');
                }
            }

            if ($tipo === 'servidor') {
                $rows = $this->viagemServidorModel->query(
                    "SELECT id FROM viagem_servidores WHERE viagem_id = ? AND servidor_id = ? LIMIT 1",
                    [$viagemId, $pessoaId]
                );
                $viagemServidorId = (int) (($rows[0]['id'] ?? 0));
                if ($viagemServidorId <= 0) {
                    $this->setFlash('danger', 'Este servidor não está vinculado a esta viagem.');
                    $this->redirect('anexos');
                }
            }

            try {
                $anexoSolicitacao = $this->anexoSolicitacaoModel->findOrCreateVinculada((int) Auth::id(), $tipo, $pessoaId, $viagemId);
            } catch (\PDOException $e) {
                $this->setFlash('danger', 'Não foi possível gerar o protocolo do Anexo II. Execute no MySQL o arquivo <code>database/migration_anexo_solicitacoes.sql</code> e tente novamente.');
                $this->redirect('anexos/pessoa?tipo=' . rawurlencode($tipo) . '&id=' . $pessoaId);
            }
        } else {
            if ($avulsaId > 0) {
                $solicitacaoAvulsa = $this->anexoSolicitacaoAvulsaModel->findByIdScoped($avulsaId, $tipo, $pessoaId);
            }
            if (!$solicitacaoAvulsa) {
                $solicitacaoAvulsa = $this->anexoSolicitacaoAvulsaModel->findUltimaPorPessoa($tipo, $pessoaId);
                $avulsaId = (int) ($solicitacaoAvulsa['id'] ?? 0);
            }
            if (!$solicitacaoAvulsa) {
                $this->setFlash('danger', 'Solicitação avulsa não encontrada para esta pessoa.');
                $this->redirect('anexos/pessoa?tipo=' . rawurlencode($tipo) . '&id=' . $pessoaId);
            }

            try {
                $anexoSolicitacao = $this->anexoSolicitacaoModel->findOrCreateAvulsa((int) Auth::id(), $tipo, $pessoaId, (int) $solicitacaoAvulsa['id']);
            } catch (\PDOException $e) {
                $this->setFlash('danger', 'Não foi possível gerar o protocolo do Anexo II avulso. Execute no MySQL o arquivo <code>database/migration_anexo_solicitacoes.sql</code> e tente novamente.');
                $this->redirect('anexos/pessoa?tipo=' . rawurlencode($tipo) . '&id=' . $pessoaId);
            }
        }

        $dataSolicitacao = date('d/m/Y');
        $inicio = '';
        $termino = '';
        $localidade = '';
        $cidade = '';
        $estado = '';
        $objetivo = '';
        $valorDiariaSolicitado = 0.0;

        if ($viagem) {
            if (!empty($viagem['data_viagem'])) {
                $inicio = date('d/m/Y', strtotime($viagem['data_viagem']));
            }
            $termino = $inicio;
            $localidade = trim((string) ($viagem['destino'] ?? ''));
            // Para melhorar a experiência no Anexo II: quando há viagem vinculada,
            // preenche "Cidade(s)" a partir do destino do registro de viagem.
            $cidade = trim((string) ($viagem['destino'] ?? ''));
            if ($cidade === '') {
                $cidade = trim((string) ($viagem['destino_final_diaria'] ?? ''));
            }
            $valorDiariaSolicitado = (float) ($viagem['valor_total_diaria'] ?? 0);
        }

        if ($tipo === 'servidor') {
            $objetivo = 'Atividade administrativa (detalhar objetivo).';
        } elseif ($tipo === 'enfermeira') {
            $objetivo = 'Acompanhamento em ambulância (detalhar objetivo).';
        } else {
            $objetivo = 'Transporte/viagem (detalhar objetivo).';
        }

        $form = [
            'exercicio' => date('Y'),
            'data_solicitacao' => $dataSolicitacao,
            'solicitante' => (string) (Auth::user()['nome'] ?? ''),
            'funcao_cargo' => Anexo2DadosPessoa::funcaoCargoLinha($tipo, $pessoaId) ?: ($pessoaCargo . ' — ' . $pessoaNome),
            'periodo' => '',
            'inicio' => $inicio,
            'termino' => $termino,
            'localidades' => $localidade,
            'cidades' => $cidade,
            'estados' => $estado,
            'objetivo' => $objetivo,
            'despesa_diaria_solicitada' => $valorDiariaSolicitado > 0 ? number_format($valorDiariaSolicitado, 2, ',', '.') : '',
            'despesa_alimentacao_solicitada' => '',
            'despesa_transporte_urbano_solicitada' => '',
            'despesa_passagem_solicitada' => '',
            'despesa_total_solicitada' => '',
        ];

        $k = $this->rascunhoKey($tipo, $pessoaId, $viagemId, (int) ($solicitacaoAvulsa['id'] ?? 0));
        if (!empty($_SESSION['anexo2_rascunho'][$k]) && is_array($_SESSION['anexo2_rascunho'][$k])) {
            $form = array_merge($form, $_SESSION['anexo2_rascunho'][$k]);
        }
        $canonCargo = Anexo2DadosPessoa::funcaoCargoLinha($tipo, $pessoaId);
        if ($canonCargo !== '') {
            $form['funcao_cargo'] = $canonCargo;
        }
        $nomeSolic = trim((string) Auth::nome());
        if ($nomeSolic === '' && Auth::check()) {
            $nomeSolic = trim((string) (Auth::user()['login'] ?? ''));
        }
        if ($nomeSolic !== '') {
            $form['solicitante'] = $nomeSolic;
        }
        $form['despesa_total_solicitada'] = self::somaDespesasAnexo2Formatada($form);

        $this->render('anexos/solicitacao_form', [
            'tipo' => $tipo,
            'pessoaId' => $pessoaId,
            'pessoaNome' => $pessoaNome,
            'pessoaCargo' => $pessoaCargo,
            'viagem' => $viagem,
            'viagemServidorId' => $viagemServidorId,
            'solicitacaoAvulsa' => $solicitacaoAvulsa,
            'anexoSolicitacao' => $anexoSolicitacao,
            'form' => $form,
            'flash' => $this->getFlash(),
        ]);
    }
}

