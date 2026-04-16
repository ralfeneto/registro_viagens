<?php
require_once __DIR__ . '/../helpers/Anexo2DadosPessoa.php';
require_once __DIR__ . '/../models/Viagem.php';
require_once __DIR__ . '/../models/ViagemPaciente.php';
require_once __DIR__ . '/../models/ViagemServidor.php';
require_once __DIR__ . '/../models/AnexoSolicitacao.php';
require_once __DIR__ . '/../models/Enfermeira.php';

class PdfController extends Controller {

    /**
     * Gera o PDF "ANEXO II - SOLICITAÇÃO DE DIÁRIA DE VIAGEM" a partir de um formulário.
     * URL: /pdf/solicitacao_diaria (POST)
     */
    public function solicitacao_diaria() {
        $this->validateCsrf();

        $tipo = strtolower(trim((string) ($_POST['tipo'] ?? '')));
        if (!in_array($tipo, ['motorista', 'enfermeira', 'servidor'], true)) {
            $tipo = 'motorista';
        }

        $pessoaId = (int) ($_POST['pessoa_id'] ?? 0);
        if ($pessoaId <= 0) {
            $this->setFlash('danger', 'Pessoa inválida para gerar o PDF.');
            $this->redirect('anexos');
        }

        $viagemId = (int) ($_POST['viagem_id'] ?? 0);
        $avulsaId = (int) ($_POST['avulsa_id'] ?? 0);
        $anexoSolicitacaoId = (int) ($_POST['anexo_solicitacao_id'] ?? 0);
        $viagem = null;
        if ($viagemId > 0) {
            if (!$this->usuarioPodeAcessarPdfDaViagem($viagemId)) {
                $this->setFlash('danger', 'Sem permissão para gerar o PDF desta viagem.');
                $this->redirect('anexos');
            }
            $model = new Viagem();
            $viagem = $model->findComplete($viagemId);
            if (!$viagem) {
                $this->setFlash('danger', 'Viagem não encontrada.');
                $this->redirect('anexos');
            }
        }

        $dados = [
            'anexo_protocolo' => trim((string) ($_POST['anexo_protocolo'] ?? '')),
            'exercicio' => trim((string) ($_POST['exercicio'] ?? date('Y'))),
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

        if ($anexoSolicitacaoId > 0) {
            $anexoSolicModel = new AnexoSolicitacao();
            $anexoSolic = $anexoSolicModel->findByIdScoped($anexoSolicitacaoId, $tipo, $pessoaId);
            if ($anexoSolic) {
                $dados['anexo_protocolo'] = (string) ($anexoSolic['protocolo'] ?? $dados['anexo_protocolo']);
            }
        }

        $sessKey = $tipo . ':' . $pessoaId . ':' . $viagemId . ':' . $avulsaId;
        $saved = $_SESSION['anexo2_rascunho'][$sessKey] ?? null;
        if (is_array($saved)) {
            $camposSessao = [
                'exercicio', 'data_solicitacao', 'solicitante', 'funcao_cargo', 'periodo',
                'inicio', 'termino', 'localidades', 'cidades', 'estados', 'objetivo',
                'despesa_diaria_solicitada', 'despesa_alimentacao_solicitada',
                'despesa_transporte_urbano_solicitada', 'despesa_passagem_solicitada',
                'despesa_total_solicitada',
            ];
            foreach ($camposSessao as $campo) {
                if (array_key_exists($campo, $saved)) {
                    $dados[$campo] = $saved[$campo];
                }
            }
        }

        $canonCargo = Anexo2DadosPessoa::funcaoCargoLinha($tipo, $pessoaId);
        if ($canonCargo !== '') {
            $dados['funcao_cargo'] = $canonCargo;
        }

        $nomeSolic = trim((string) Auth::nome());
        if ($nomeSolic === '' && Auth::check()) {
            $nomeSolic = trim((string) (Auth::user()['login'] ?? ''));
        }
        if ($nomeSolic !== '') {
            $dados['solicitante'] = $nomeSolic;
        }

        if ($dados['data_solicitacao'] === '') {
            $dados['data_solicitacao'] = date('d/m/Y');
        }

        $html = $this->gerarHtmlSolicitacaoDiaria($viagem, $tipo, $dados);

        $autoload = BASE_PATH . '/vendor/autoload.php';
        $baseNome = trim((string) ($dados['anexo_protocolo'] ?? ''));
        if ($baseNome === '') {
            $baseNome = $viagem['protocolo'] ?? ('SOLICITACAO-AVULSA-' . $pessoaId);
        }
        $filename = $baseNome . '-solicitacao-diaria.pdf';
        $acao = strtolower(trim((string) ($_POST['acao'] ?? 'visualizar')));
        $download = ($acao === 'baixar');
        if (file_exists($autoload)) {
            require_once $autoload;
            $options = new \Dompdf\Options();
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');
            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $dompdf->stream($filename, ['Attachment' => $download]);
        } else {
            echo $html;
            echo '<script>window.print();</script>';
        }
    }

    /**
     * Abre PDF pela URL com protocolo na aba (ex: .../pdf/protocolo/VG-20260310-0001)
     */
    public function protocolo($protocolo) {
        $protocolo = urldecode($protocolo ?? '');
        $protocolo = preg_replace('/[^A-Za-z0-9\-]/', '', $protocolo);
        if ($protocolo === '') {
            $this->setFlash('danger', 'Protocolo inválido.');
            $this->redirect('viagens');
        }
        $model = new Viagem();
        $viagem = $model->findOneBy('protocolo', $protocolo);
        if (!$viagem) {
            $this->setFlash('danger', 'Viagem não encontrada.');
            $this->redirect('viagens');
        }
        if (!$this->usuarioPodeAcessarPdfDaViagem((int) $viagem['id'])) {
            $this->setFlash('danger', 'Você não tem permissão para acessar o PDF desta viagem (contexto carro/van ou ambulância).');
            $this->redirect('viagens');
        }
        $papel = isset($_GET['papel']) ? strtolower(trim((string) $_GET['papel'])) : 'motorista';
        if (!in_array($papel, ['motorista', 'enfermeira', 'servidor'], true)) {
            $papel = 'motorista';
        }
        $this->outputPdf((int) $viagem['id'], $papel);
    }

    /** Mantido por compatibilidade; redireciona para URL com protocolo (aba do navegador mostra o protocolo) */
    public function viagem($id) {
        $model = new Viagem();
        $viagem = $model->findById($id);
        if (!$viagem) {
            $this->setFlash('danger', 'Viagem não encontrada.');
            $this->redirect('viagens');
        }
        if (!$this->usuarioPodeAcessarPdfDaViagem((int) $id)) {
            $this->setFlash('danger', 'Você não tem permissão para acessar o PDF desta viagem.');
            $this->redirect('viagens');
        }
        header('Location: ' . BASE_URL . '/pdf/protocolo/' . rawurlencode($viagem['protocolo']));
        exit;
    }

    /**
     * sec_agendamento só vê PDF de carro/van; sec_ambulancia só de ambulância; admin/demais veem todos
     */
    private function usuarioPodeAcessarPdfDaViagem($viagemId) {
        $model = new Viagem();
        $completa = $model->findComplete($viagemId);
        if (!$completa) {
            return false;
        }
        $tipoVeiculo = $completa['veiculo_tipo'] ?? null;
        if ($tipoVeiculo === null || $tipoVeiculo === '') {
            return true;
        }
        $permitidos = Auth::tiposVeiculoPermitidos();
        return in_array($tipoVeiculo, $permitidos, true);
    }

    private function outputPdf($viagemId, $papel = 'motorista') {
        if (!$this->usuarioPodeAcessarPdfDaViagem($viagemId)) {
            $this->setFlash('danger', 'Acesso negado ao PDF desta viagem.');
            $this->redirect('viagens');
        }
        $model = new Viagem();
        $pacienteModel = new ViagemPaciente();
        $viagemServidorModel = new ViagemServidor();

        $viagem = $model->findComplete($viagemId);
        if (!$viagem) {
            $this->setFlash('danger', 'Viagem não encontrada.');
            $this->redirect('viagens');
        }

        $enfermeiraRow = null;
        $servidorRow = null;
        $servidoresViagem = [];
        if ($papel === 'enfermeira') {
            if (($viagem['veiculo_tipo'] ?? '') !== 'ambulancia') {
                $this->setFlash('danger', 'O PDF da profissional de enfermagem só está disponível para viagens de ambulância.');
                $this->redirect('viagens/view/' . $viagemId);
            }
            $enfModel = new Enfermeira();
            $listaEnf = $enfModel->findByViagem($viagemId);
            if (empty($listaEnf)) {
                $this->setFlash('danger', 'Não há profissional de enfermagem vinculada a esta viagem.');
                $this->redirect('viagens/view/' . $viagemId);
            }
            $enfermeiraRow = $listaEnf[0];
        }

        if ($papel === 'servidor') {
            $viagemServidorId = isset($_GET['viagem_servidor_id']) ? (int) $_GET['viagem_servidor_id'] : 0;
            if ($viagemServidorId <= 0) {
                $this->setFlash('danger', 'Informe o servidor público para gerar o PDF.');
                $this->redirect('viagens/view/' . $viagemId);
            }

            $servidorRow = $viagemServidorModel->findByViagemServidorId($viagemServidorId);
            if (!$servidorRow || (int) ($servidorRow['viagem_id'] ?? 0) !== (int) $viagemId) {
                $this->setFlash('danger', 'Servidor público não encontrado para esta viagem.');
                $this->redirect('viagens/view/' . $viagemId);
            }

            // No PDF do servidor, a tabela de pacientes abaixo é opcional,
            // mas quando existir paciente na viagem deve aparecer.
            $pacientes = $pacienteModel->findByViagem($viagemId);
            $principal = $pacienteModel->getPrincipal($viagemId);
            $principal = $principal ? $principal : [];
        } else {
            $pacientes = $pacienteModel->findByViagem($viagemId);
            $principal = $pacienteModel->getPrincipal($viagemId);
            $principal = $principal ? $principal : [];

            if ($papel === 'motorista') {
                // No PDF do motorista, precisa aparecer a seção de servidores abaixo da tabela de pacientes.
                $servidoresViagem = $viagemServidorModel->findByViagem($viagemId);
            }
        }

        $html = $this->gerarHtmlFolha(
            $viagem,
            $pacientes,
            $principal,
            $papel,
            $enfermeiraRow,
            $servidorRow,
            $servidoresViagem
        );

        $autoload = BASE_PATH . '/vendor/autoload.php';
        if ($papel === 'servidor') {
            $nomeServidor = trim((string) ($servidorRow['servidor_nome'] ?? ''));
            $nomeServidorSlug = strtoupper(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $nomeServidor), '-'));
            $nomeServidorSlug = $nomeServidorSlug !== '' ? $nomeServidorSlug : 'SERVIDOR';
            $suffix = '-servidor-' . $nomeServidorSlug;
        } else {
            $suffix = ($papel === 'enfermeira') ? '-enfermeira' : '-motorista';
        }
        $filename = $viagem['protocolo'] . $suffix . '.pdf';
        if (file_exists($autoload)) {
            require_once $autoload;
            $options = new \Dompdf\Options();
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');
            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $dompdf->stream($filename, ['Attachment' => false]);
        } else {
            echo $html;
            echo '<script>window.print();</script>';
        }
    }

    private function gerarHtmlFolha($viagem, $pacientes, $principal, $papel = 'motorista', $enfermeiraRow = null, $servidorRow = null, $servidoresViagem = []) {
        $cabecalhoPath = BASE_PATH . '/imagens/cabecalho.png';
        $cabecalhoBase64 = '';
        if (file_exists($cabecalhoPath)) {
            $cabecalhoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($cabecalhoPath));
        }

        $labelsDestino = [
            'SAO PAULO'     => 'São Paulo',
            'CABREUVA'      => 'Cabreuva',
            'BOTUCATU'      => 'Botucatu',
            'BAURU'         => 'Bauru',
            'JAU'           => 'Jaú',
            'CAMPINAS'      => 'Campinas',
            'SOROCABA'      => 'Sorocaba',
            'TATUI'         => 'Tatuí',
            'ITU'           => 'Itu',
            'SALTO'         => 'Salto',
            'INDAIATUBA'    => 'Indaiatuba',
            'ITAPETININGA'  => 'Itapetininga',
            'REGISTRO'      => 'Registro',
            'CURITIBA'      => 'Curitiba',
            'ITAPEVA'       => 'Itapeva',
            'CAPAO BONITO'  => 'Capão Bonito',
        ];

        $destinoRotaText = trim((string) ($viagem['destino'] ?? ''));
        $destinoFinalCode = trim((string) ($viagem['destino_final_diaria'] ?? ''));
        $destinoFinalLabel = $destinoFinalCode !== '' ? ($labelsDestino[$destinoFinalCode] ?? $destinoFinalCode) : '';
        $destinoLabel = '-';
        if ($destinoRotaText !== '' && $destinoFinalLabel !== '') {
            $destinoLabel = $destinoRotaText . '/' . $destinoFinalLabel;
        } elseif ($destinoRotaText !== '') {
            $destinoLabel = $destinoRotaText;
        } elseif ($destinoFinalLabel !== '') {
            $destinoLabel = $destinoFinalLabel;
        }

        $dataFormatada = date('d/m/Y', strtotime($viagem['data_viagem']));
        $ano = date('Y');
        $servidorPrincipal = null;
        if (!empty($servidoresViagem) && is_array($servidoresViagem)) {
            foreach ($servidoresViagem as $srvRow) {
                if (!empty($srvRow['is_principal'])) {
                    $servidorPrincipal = $srvRow;
                    break;
                }
            }
            if ($servidorPrincipal === null) {
                $servidorPrincipal = $servidoresViagem[0];
            }
        }

        $tituloPapel = ($papel === 'enfermeira')
            ? ' (profissional de enfermagem)'
            : (($papel === 'servidor') ? ' (servidor público)' : ' (motorista)');

        $dadosViagemExtra = '';
        if ($papel === 'servidor' && $servidorRow) {
            // No PDF do servidor, dados detalhados do servidor ficam na tabela inferior
            // para evitar repetição e manter o layout alinhado com pacientes/servidores.
        } elseif ($papel === 'enfermeira' && $enfermeiraRow) {
            $dadosViagemExtra .= '<tr><th>Enfermeira</th><td>' . htmlspecialchars($enfermeiraRow['nome'] ?? '') . '</td></tr>';
        } else {
            $dadosViagemExtra .= '<tr><th>Motorista</th><td>' . htmlspecialchars($viagem['motorista_nome'] ?? '') . '</td></tr>';
        }

        $servidorNome = trim((string) ($servidorRow['servidor_nome'] ?? ''));
        if ($papel === 'servidor') {
            $legendaPrimeiraAssinatura = $servidorNome !== '' ? 'Servidor Público - ' . $servidorNome : 'Servidor Público';
        } elseif ($papel === 'enfermeira') {
            $nomeEnf = trim((string) ($enfermeiraRow['nome'] ?? ''));
            $legendaPrimeiraAssinatura = $nomeEnf !== '' ? $nomeEnf : '—';
        } else {
            $legendaPrimeiraAssinatura = 'Condutor do Veículo';
        }
        $legendaTerceiraAssinatura = ($papel === 'servidor')
            ? ''
            : (
                empty($principal['nome'] ?? '')
                    ? (!empty($servidorPrincipal['servidor_nome'] ?? '') ? 'Servidor Público' : '—')
                    : 'Paciente'
            );

        $html = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>' . htmlspecialchars($viagem['protocolo']) . ' - Registro de Viagem' . htmlspecialchars($tituloPapel) . '</title>
<style>
    @page { margin: 15mm 15mm 12mm 15mm; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9pt; line-height: 1.3; color: #000; padding-bottom: 18mm; }
    .cabecalho { text-align: center; margin-bottom: 10px; }
    .cabecalho img { max-width: 100%; max-height: 80px; }
    .protocolo { text-align: right; font-size: 8pt; color: #666; margin-bottom: 5px; }
    
    table { width: 100%; border-collapse: collapse; }
    .tabela-dados td, .tabela-dados th { 
        border: 1px solid #000; padding: 3px 5px; font-size: 8.5pt; vertical-align: top;
    }
    .tabela-dados th { background: #f0f0f0; font-weight: bold; text-align: left; }
    
    .tabela-pacientes td, .tabela-pacientes th {
        border: 1px solid #000; padding: 2px 4px; font-size: 8pt; text-align: center;
    }
    .tabela-pacientes th { background: #e0e0e0; font-weight: bold; }
    
    .recados { border: 1px solid #000; padding: 8px; margin: 10px 0; min-height: 30px; font-size: 8.5pt; text-align: center; }
    .recados-label { font-weight: bold; font-size: 8.5pt; text-align: center; }
    
    .assinatura-bloco { margin-top: 25px; text-align: center; }
    .assinatura-linha { 
        border-top: 1px solid #000;
        /* Mantem a linha dentro da coluna (~33% do A4 com margens) para nao "cortar" na borda. */
        width: 50mm;
        margin: 0 auto;
        padding-top: 5px;
    }
    .assinatura-nome { font-weight: bold; font-size: 9pt; }
    .assinatura-cargo { font-size: 8pt; text-align: center; margin-top: 1px; }
    .assinatura-data { font-size: 8.5pt; text-align: center; margin-bottom: 30px; }
    
    .confirmacao { 
        font-size: 8.5pt; text-align: justify; margin: 15px 0; 
        border: 1px solid #000; padding: 8px;
    }
    .confirmacao strong { text-decoration: underline; }
    
    .page-break { page-break-before: always; }
    
    .assinaturas-grid { margin-top: 20px; }
    .assinaturas-grid td { padding: 15px 10px 8px; text-align: center; border: none; vertical-align: bottom; }
    
    .pdf-footer {
        position: fixed;
        bottom: 1mm;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 8pt;
        line-height: 1.25;
    }
</style>
</head>
<body>';

        // Gera 2 vias (2 páginas idênticas)
        for ($via = 1; $via <= 2; $via++) {
            if ($via > 1) {
                $html .= '<div class="page-break"></div>';
            }

            $html .= '<div class="protocolo">Protocolo: ' . htmlspecialchars($viagem['protocolo']) . ' | Via ' . $via . '/2</div>';

            // Cabeçalho (timbre)
            if ($cabecalhoBase64) {
                $html .= '<div class="cabecalho"><img src="' . $cabecalhoBase64 . '"></div>';
            } else {
                $html .= '<div class="cabecalho" style="border:1px solid #ccc; padding:15px;">
                    <strong>' . APP_PREFEITURA . '</strong><br>' . APP_SECRETARIA . '
                </div>';
            }

            // Tabela superior: Dados Viagem + Dados Veículo lado a lado
            $pessoaLinhaHtml = '';
            if ($papel === 'servidor') {
                $pessoaLinhaHtml =
                    '<tr><th>Servidor</th><td>' .
                        htmlspecialchars($servidorRow['servidor_nome'] ?? '') .
                        (!empty($servidorRow['servidor_cargo']) ? ' - ' . htmlspecialchars($servidorRow['servidor_cargo'] ?? '') : '') .
                    '</td></tr>';
            } else {
                $principalNomeRaw = (string) ($principal['nome'] ?? '');
                if (trim($principalNomeRaw) === '') {
                    if (!empty($servidorPrincipal['servidor_nome'] ?? '')) {
                        $pessoaLinhaHtml = '<tr><th>Servidor</th><td>' .
                            htmlspecialchars((string) ($servidorPrincipal['servidor_nome'] ?? '')) .
                            (!empty($servidorPrincipal['servidor_cargo']) ? ' - ' . htmlspecialchars((string) ($servidorPrincipal['servidor_cargo'] ?? '')) : '') .
                            '</td></tr>';
                    } else {
                        $pessoaLinhaHtml = '<tr><th>Paciente</th><td>—</td></tr>';
                    }
                } else {
                    $principalNome = htmlspecialchars($principalNomeRaw);
                    $principalTipo = (isset($principal['cpf_rg']) && strlen(preg_replace('/\\D+/', '', (string) ($principal['cpf_rg'] ?? ''))) === 11)
                        ? 'CPF'
                        : 'RG';
                    $pessoaLinhaHtml =
                        '<tr><th>Paciente</th><td>' .
                            $principalNome .
                            ' - ' . $principalTipo .
                            ' ' . htmlspecialchars($principal['cpf_rg'] ?? '') .
                        '</td></tr>';
                }
            }

            $html .= '<table style="margin-top:8px;">
                <tr>
                    <td style="width:55%; vertical-align:top; padding-right:5px;">
                        <table class="tabela-dados">
                            <tr><th colspan="2" style="text-align:center; background:#d0d0d0;">DADOS DA VIAGEM</th></tr>
                            <tr><th style="width:35%;">Data</th><td>' . $dataFormatada . '</td></tr>
                            ' . $dadosViagemExtra . '
                            <tr><th>Destino</th><td>' . htmlspecialchars($destinoLabel) . '</td></tr>
                            <tr><th>Horário Saída</th><td>' . ($viagem['horario_saida_previsto'] ? substr($viagem['horario_saida_previsto'], 0, 5) : '____:____') . '</td></tr>
                            <tr><th>Horário Retorno</th><td>' . ($viagem['horario_retorno_real'] ? substr($viagem['horario_retorno_real'], 0, 5) : '____:____') . '</td></tr>
                            <tr><th>Diária</th><td>' . ($viagem['qtd_diarias'] ? number_format((float) $viagem['qtd_diarias'], 2, ',', '.') . ' UFESP R$ 38,42' : '________________') . '</td></tr>
                            ' . $pessoaLinhaHtml . '
                        </table>
                    </td>
                    <td style="width:45%; vertical-align:top; padding-left:5px;">
                        <table class="tabela-dados">
                            <tr><th colspan="2" style="text-align:center; background:#d0d0d0;">DADOS DO VEÍCULO</th></tr>
                            <tr><th style="width:35%;">Modelo</th><td>' . htmlspecialchars($viagem['modelo'] ?? '') . '</td></tr>
                            <tr><th>Placa</th><td><strong>' . htmlspecialchars($viagem['placa'] ?? '') . '</strong></td></tr>
                            <tr><th>KM Inicial</th><td>' . ($viagem['km_saida'] ? number_format($viagem['km_saida'], 1, ',', '.') : '________________') . '</td></tr>
                            <tr><th>KM Final</th><td>' . ($viagem['km_retorno'] ? number_format($viagem['km_retorno'], 1, ',', '.') : '________________') . '</td></tr>
                            <tr><th>R$</th><td>' . ($viagem['valor_total_diaria'] ? 'R$ ' . number_format($viagem['valor_total_diaria'], 2, ',', '.') : '________________') . '</td></tr>
                        </table>
                    </td>
                </tr>
            </table>';

            // Tabela de Pacientes
            if (!empty($pacientes)) {
                $html .= '<table class="tabela-pacientes" style="margin-top:10px;">
                    <tr>
                        <th style="width:10%;">Horário</th>
                        <th style="width:25%;">Paciente</th>
                        <th style="width:5%;">AC</th>
                        <th style="width:15%;">Espera</th>
                        <th style="width:25%;">Local Consulta</th>
                        <th style="width:12%;">Telefone</th>
                    </tr>';

                foreach ($pacientes as $p) {
                    $acMark = $p['tem_acompanhante'] ? 'XX' : '';
                    $nomeDisplay = htmlspecialchars($p['nome']);
                    if ($p['tem_acompanhante'] && $p['nome_acompanhante']) {
                        $nomeDisplay .= '<br><small>AC: ' . htmlspecialchars($p['nome_acompanhante']) . '</small>';
                    }
                    
                    $esperaDisplay = htmlspecialchars($p['ponto_espera'] ?? '');
                    if (!empty($p['tem_acompanhante'])) {
                        $esperaDisplay .= '<br><small>AC: ' . htmlspecialchars($p['ponto_espera_acompanhante'] ?? '') . '</small>';
                    }
                    
                    $html .= '<tr' . ($p['is_principal'] ? ' style="font-weight:bold;"' : '') . '>
                        <td>' . ($p['horario_consulta'] ? substr($p['horario_consulta'], 0, 5) : '') . '</td>
                        <td style="text-align:left;">' . $nomeDisplay . '</td>
                        <td>' . $acMark . '</td>
                        <td style="text-align:left;">' . $esperaDisplay . '</td>
                        <td style="text-align:left;">' . htmlspecialchars($p['local_consulta'] ?? '') . '</td>
                        <td>' . htmlspecialchars($p['telefone'] ?? '') . '</td>
                    </tr>';
                }

                $html .= '</table>';
            }

            // Tabela de servidores (PDF do motorista e do servidor)
            $servidoresParaTabela = [];
            if ($papel === 'motorista' && !empty($servidoresViagem)) {
                $servidoresParaTabela = $servidoresViagem;
            } elseif ($papel === 'servidor' && !empty($servidorRow)) {
                $servidoresParaTabela = [$servidorRow];
            }

            if (!empty($servidoresParaTabela)) {
                $html .= '<table class="tabela-pacientes" style="margin-top:10px;">
                    <tr>
                        <th style="width:12%;">Horário</th>
                        <th style="width:30%;">Servidor</th>
                        <th style="width:20%;">Espera</th>
                        <th style="width:25%;">Local da reunião/ato</th>
                        <th style="width:13%;">Telefone</th>
                    </tr>';

                foreach ($servidoresParaTabela as $s) {
                    $horarioServidor = !empty($s['horario_compromisso']) ? substr((string) $s['horario_compromisso'], 0, 5) : '';
                    $servidorNome = htmlspecialchars($s['servidor_nome'] ?? '');
                    $cargo = !empty($s['servidor_cargo']) ? '<br><small>' . htmlspecialchars($s['servidor_cargo'] ?? '') . '</small>' : '';
                    $esperaDisplay = htmlspecialchars($s['local_espera'] ?? '');
                    $localReuniaoDisplay = htmlspecialchars($s['local_reuniao'] ?? '');
                    $telefoneDisplay = htmlspecialchars($s['servidor_telefone'] ?? '');
                    $isServidorPrincipal = !empty($s['is_principal']) || $papel === 'servidor';

                    $html .= '<tr' . ($isServidorPrincipal ? ' style="font-weight:bold;"' : '') . '>
                        <td>' . htmlspecialchars($horarioServidor) . '</td>
                        <td style="text-align:left;">' . $servidorNome . $cargo . '</td>
                        <td style="text-align:left;">' . $esperaDisplay . '</td>
                        <td style="text-align:left;">' . $localReuniaoDisplay . '</td>
                        <td>' . $telefoneDisplay . '</td>
                    </tr>';
                }

                $html .= '</table>';
            }

            // Recados
            $html .= '<div class="recados-label" style="margin-top:8px;">****RECADOS****</div>';
            $html .= '<div class="recados">' . nl2br(htmlspecialchars($viagem['recados'] ?? '')) . '</div>';

            // Bloco assinatura Chefe de Transporte
            // Bloco assinatura Secretária de Saúde (Valdirene em cima)
            $html .= '<div class="assinatura-data">Barra do Chapéu-SP, _____ de________________ ' . $ano . '</div>';
            $html .= '<div class="assinatura-bloco">
                <div class="assinatura-linha"></div>
                <div class="assinatura-nome">' . SEC_SAUDE_NOME . '</div>
                <div class="assinatura-cargo">' . SEC_SAUDE_CARGO . '</div>
            </div>';

            // Texto de confirmação (entre Valdirene e Marcos)
            $html .= '<div class="confirmacao"><strong>' . TEXTO_CONFIRMACAO . '</strong></div>';

            // Bloco assinatura Chefe de Transporte (Marcos em baixo)
            $html .= '<div class="assinatura-data">Barra do Chapéu-SP, _____ de________________ ' . $ano . '</div>';
            $html .= '<div class="assinatura-bloco">
                <div class="assinatura-linha"></div>
                <div class="assinatura-nome">' . CHEFE_TRANSPORTE_NOME . '</div>
                <div class="assinatura-cargo">' . CHEFE_TRANSPORTE_CARGO . '</div>
            </div>';

            // Assinaturas
            if ($papel === 'servidor') {
                $html .= '<table class="assinaturas-grid">
                    <tr>
                        <td style="width:50%;">
                            <div class="assinatura-linha"></div>
                            <div class="assinatura-cargo">' . htmlspecialchars($legendaPrimeiraAssinatura) . '</div>
                        </td>
                        <td style="width:50%;">
                            <div class="assinatura-linha"></div>
                            <div class="assinatura-cargo">Condutor do Veículo</div>
                        </td>
                    </tr>
                </table>';
            } elseif ($papel === 'motorista') {
                $html .= '<table class="assinaturas-grid">
                    <tr>
                        <td style="width:50%;">
                            <div class="assinatura-linha"></div>
                            <div class="assinatura-cargo">' . htmlspecialchars($legendaPrimeiraAssinatura) . '</div>
                        </td>
                        <td style="width:50%;">
                            <div class="assinatura-linha"></div>
                            <div class="assinatura-cargo">' . $legendaTerceiraAssinatura . '</div>
                        </td>
                    </tr>
                </table>';
            } else {
                $html .= '<table class="assinaturas-grid">
                    <tr>
                        <td style="width:50%;">
                            <div class="assinatura-linha"></div>
                            <div class="assinatura-cargo">' . htmlspecialchars($legendaPrimeiraAssinatura) . '</div>
                        </td>
                        <td style="width:50%;">
                            <div class="assinatura-linha"></div>
                            <div class="assinatura-cargo">' . htmlspecialchars($legendaTerceiraAssinatura) . '</div>
                        </td>
                    </tr>
                </table>';
            }

            // Rodapé (1x por via/página). position:fixed garante que fique no final da folha.
            $html .= '<div class="pdf-footer"><div>' . htmlspecialchars("Rua Guido Sarti, n° 88 - CEP 18325-009 - Barra do Chapéu - SP") . '</div><div>' . htmlspecialchars("Fone (15) 3510 - 0134 - www.barradochapeu.sp.gov.br") . '</div></div>';
        }
        $html .= '</body></html>';
        return $html;
    }

    private function gerarHtmlSolicitacaoDiaria($viagem, $tipo, array $dados) {
        $texto = static function ($v) {
            return trim((string) $v);
        };

        // Heurística simples para manter 1 página sem sair do padrão do formulário:
        // ajusta tamanho de fonte e alturas das linhas conforme "densidade" do conteúdo.
        $densidade = 0;
        $densidade += mb_strlen($texto($dados['anexo_protocolo'] ?? ''));
        $densidade += mb_strlen($texto($dados['funcao_cargo'] ?? ''));
        $densidade += mb_strlen($texto($dados['periodo'] ?? ''));
        $densidade += mb_strlen($texto($dados['localidades'] ?? ''));
        $densidade += mb_strlen($texto($dados['cidades'] ?? ''));
        $densidade += mb_strlen($texto($dados['estados'] ?? ''));
        $densidade += mb_strlen($texto($dados['objetivo'] ?? ''));

        $fontPt = 8.0;
        $objLineMm = 4.2;
        $uLineMm = 8.0;
        if ($densidade > 420) {
            // Conteúdo grande: compacta.
            $fontPt = 7.0;
            $objLineMm = 3.7;
            $uLineMm = 6.0;
        } elseif ($densidade < 180) {
            // Conteúdo pequeno: expande um pouco para ocupar melhor a folha.
            $fontPt = 8.5;
            $objLineMm = 4.6;
            $uLineMm = 10.0;
        }

        $sanitizeMoney = function($v) {
            $v = trim((string) $v);
            if ($v === '') return 0.0;
            $v = str_replace(['R$', ' '], '', $v);
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
            return is_numeric($v) ? (float) $v : 0.0;
        };

        $fmtMoney = function($v) {
            return number_format((float) $v, 2, ',', '.');
        };

        $diaria = $sanitizeMoney($dados['despesa_diaria_solicitada'] ?? '');
        $alimentacao = $sanitizeMoney($dados['despesa_alimentacao_solicitada'] ?? '');
        $transporte = $sanitizeMoney($dados['despesa_transporte_urbano_solicitada'] ?? '');
        $passagem = $sanitizeMoney($dados['despesa_passagem_solicitada'] ?? '');
        $total = $diaria + $alimentacao + $transporte + $passagem;

        $objTexto = trim((string) ($dados['objetivo'] ?? ''));
        $objLinhas = preg_split("/\r\n|\n|\r/", $objTexto);
        if (!is_array($objLinhas)) {
            $objLinhas = [];
        }
        $objLinhas = array_values(array_filter(array_map('trim', $objLinhas), function($l) { return $l !== ''; }));
        while (count($objLinhas) < 4) {
            $objLinhas[] = '';
        }
        $objLinhas = array_slice($objLinhas, 0, 4);

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Anexo II - Solicitação de Diária</title>
<style>
    @page { margin: 7mm 7mm 7mm 7mm; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: ' . htmlspecialchars((string) $fontPt) . 'pt; color: #000; margin: 0; }
    .doc { border: 1px solid #000; }
    table { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
    tr { page-break-inside: avoid; }
    td, th { border: 1px solid #000; padding: 2px 4px; vertical-align: top; }
    .lbl { font-weight: bold; }
    .center { text-align: center; }
    .right { text-align: right; }
    .titre { font-weight: bold; text-align: center; font-size: 9.5pt; padding: 3px; }
    .hdr-box { width: 14mm; height: 14mm; border-right: 1px solid #000; }
    .hdr-txt { padding: 4px; font-weight: bold; font-size: 8pt; }

    /* Ajustes de altura para ocupar o rodapé sem mudar o padrão do formulário */
    .obj-line { border-bottom: 1px solid #000; min-height: ' . htmlspecialchars((string) $objLineMm) . 'mm; padding: 1px 0; margin: 0; }
    /* Dompdf trabalha melhor com medidas físicas em formulários */
    .uline { border-bottom: 1px solid #000; min-height: ' . htmlspecialchars((string) $uLineMm) . 'mm; }

    .desp-head { font-weight: bold; text-align: center; }
</style></head><body>';

        $html .= '<div class="doc">';

        $html .= '<table><tr><td class="titre" colspan="2">ANEXO II SOLICITAÇÃO DE DIÁRIA DE VIAGEM</td></tr></table>';
        $html .= '<table><tr><td class="hdr-box"></td><td class="hdr-txt">FORMULARIO PARA SOLICITAÇÃO DE DIARIA DE VIAGEM.</td></tr></table>';
        if (!empty($dados['anexo_protocolo'])) {
            $html .= '<table><tr><td class="lbl" style="width:24%;">PROTOCOLO ANEXO II:</td><td>' . htmlspecialchars($dados['anexo_protocolo']) . '</td></tr></table>';
        }

        $html .= '<table>
            <tr>
                <td class="lbl" style="width:16%;">EXERCÍCIO:</td>
                <td style="width:29%;">' . htmlspecialchars($dados['exercicio'] ?? '') . '</td>
                <td class="lbl" style="width:30%;">DATA DA SOLICITACAO:</td>
                <td style="width:25%;">' . htmlspecialchars($dados['data_solicitacao'] ?? '') . '</td>
            </tr>
            <tr>
                <td class="lbl">SOLICITANTE:</td>
                <td colspan="3">' . htmlspecialchars($dados['solicitante'] ?? '') . '</td>
            </tr>
            <tr>
                <td class="lbl">FUNÇÃO/ CARGO:</td>
                <td colspan="3">' . htmlspecialchars($dados['funcao_cargo'] ?? '') . '</td>
            </tr>
            <tr>
                <td class="lbl" colspan="4">PERIODO:</td>
            </tr>
            <tr>
                <td colspan="4">' . htmlspecialchars($dados['periodo'] ?? '') . '</td>
            </tr>
            <tr>
                <td class="lbl">INÍCIO:</td>
                <td>' . htmlspecialchars($dados['inicio'] ?? '') . '</td>
                <td class="lbl">TÉRMINO:</td>
                <td>' . htmlspecialchars($dados['termino'] ?? '') . '</td>
            </tr>
            <tr>
                <td class="lbl">LOCALIDADE(S)</td>
                <td class="lbl">CIDADE(S):</td>
                <td class="lbl" colspan="2">ESTADO(S):</td>
            </tr>
            <tr>
                <td>' . htmlspecialchars($dados['localidades'] ?? '') . '</td>
                <td>' . htmlspecialchars($dados['cidades'] ?? '') . '</td>
                <td colspan="2">' . htmlspecialchars($dados['estados'] ?? '') . '</td>
            </tr>';

        if (is_array($viagem) && isset($viagem['qtd_diarias']) && (float) $viagem['qtd_diarias'] > 0) {
            $qtdD = (float) $viagem['qtd_diarias'];
            $html .= '<tr>
                <td class="lbl">QTD. DIARIAS:</td>
                <td colspan="3">' . $fmtMoney($qtdD) . '</td>
            </tr>';
        }

        $html .= '<tr>
                <td class="lbl" colspan="4">OBJETIVO:</td>
            </tr>
            <tr>
                <td colspan="4">';

        foreach ($objLinhas as $linha) {
            $html .= '<div class="obj-line">' . htmlspecialchars($linha) . '</div>';
        }

        $html .= '</td></tr></table>';

        $rotuloDiaria = 'Diária';
        if (is_array($viagem) && isset($viagem['qtd_diarias']) && (float) $viagem['qtd_diarias'] > 0) {
            $rotuloDiaria = 'Diária (Qtd. ' . $fmtMoney((float) $viagem['qtd_diarias']) . ' conforme folha de viagem)';
        }

        $html .= '<table>
            <tr><td class="desp-head" colspan="3">DESPESAS</td></tr>
            <tr>
                <th class="lbl" style="width:52%;">TIPO DE DESPESA</th>
                <th class="lbl center" style="width:24%;">Valor Solicitado</th>
                <th class="lbl center" style="width:24%;">Valor Aprovado</th>
            </tr>
            <tr>
                <td>' . htmlspecialchars($rotuloDiaria) . '</td>
                <td class="right">' . $fmtMoney($diaria) . '</td>
                <td></td>
            </tr>
            <tr>
                <td>Alimentação</td>
                <td class="right">' . $fmtMoney($alimentacao) . '</td>
                <td></td>
            </tr>
            <tr>
                <td>Transporte Urbano</td>
                <td class="right">' . $fmtMoney($transporte) . '</td>
                <td></td>
            </tr>
            <tr>
                <td>Passagem</td>
                <td class="right">' . $fmtMoney($passagem) . '</td>
                <td></td>
            </tr>
            <tr>
                <td class="lbl">Total</td>
                <td class="right lbl">' . $fmtMoney($total) . '</td>
                <td></td>
            </tr>
        </table>';

        $html .= '<table>
            <tr><td class="lbl" colspan="2">APROVAÇÃO:</td></tr>
            <tr>
                <td class="lbl" style="width:22%;">DATA:</td>
                <td><div class="uline"></div></td>
            </tr>
            <tr>
                <td class="lbl">CARIMBO/ASSINATURA:</td>
                <td><div class="uline"></div></td>
            </tr>
        </table>';

        $html .= '<table>
            <tr><td class="lbl" colspan="2">VISTO DEP. ____________</td></tr>
            <tr>
                <td class="lbl" style="width:22%;">DATA:</td>
                <td><div class="uline"></div></td>
            </tr>
            <tr>
                <td class="lbl">CARIMBO/ASSINATURA:</td>
                <td><div class="uline"></div></td>
            </tr>
        </table>';

        $html .= '</div></body></html>';
        return $html;
    }
}
