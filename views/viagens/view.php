<div class="container-fluid p-4">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4><i class="fas fa-eye me-2"></i>Viagem: <?= htmlspecialchars($viagem['protocolo']) ?></h4>
            <?php $status = STATUS_VIAGEM[$viagem['status']] ?? ['label' => $viagem['status'], 'cor' => 'secondary']; ?>
            <span class="badge badge-<?= $viagem['status'] ?> fs-6"><?= $status['label'] ?></span>
        </div>
        <div class="d-flex gap-2">
            <?php if (Permissions::canEditViagem()): ?>
                <a href="<?= BASE_URL ?>/viagens/edit/<?= $viagem['id'] ?>" class="btn btn-info">
                    <i class="fas fa-edit me-1"></i>Editar
                </a>
            <?php endif; ?>
            <?php if (($viagem['veiculo_tipo'] ?? '') === 'ambulancia' && !empty($enfermeirasViagem)): ?>
                <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($viagem['protocolo']) ?>?papel=motorista" class="btn btn-danger" target="_blank" title="Folha para diária do motorista">
                    <i class="fas fa-file-pdf me-1"></i>PDF Motorista
                </a>
                <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($viagem['protocolo']) ?>?papel=enfermeira" class="btn btn-outline-danger" target="_blank" title="Folha para diária da profissional de enfermagem">
                    <i class="fas fa-file-pdf me-1"></i>PDF Enfermeira
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($viagem['protocolo']) ?>" class="btn btn-danger" target="_blank">
                    <i class="fas fa-file-pdf me-1"></i>PDF Motorista
                </a>
            <?php endif; ?>

            <?php if (!empty($servidoresViagem)): ?>
                <?php foreach ($servidoresViagem as $vs): ?>
                    <?php $vsId = (int) ($vs['viagem_servidor_id'] ?? 0); ?>
                    <?php if ($vsId > 0): ?>
                        <?php $nomeServidorCompleto = (string) ($vs['servidor_nome'] ?? ''); ?>
                        <?php $nomeServidorRotulo = StringHelper::primeirasPalavras($nomeServidorCompleto, 2); ?>
                        <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($viagem['protocolo']) ?>?papel=servidor&viagem_servidor_id=<?= $vsId ?>"
                           class="btn btn-outline-success" target="_blank" title="PDF do servidor público <?= htmlspecialchars($nomeServidorCompleto) ?>">
                            <i class="fas fa-file-pdf me-1"></i>PDF Servidor <?= htmlspecialchars($nomeServidorRotulo) ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (Auth::isAdmin()): ?>
                <a href="<?= BASE_URL ?>/viagens/delete/<?= $viagem['id'] ?>" class="btn btn-outline-danger"
                   onclick="return confirm('Tem certeza que deseja EXCLUIR esta viagem?')">
                    <i class="fas fa-trash me-1"></i>Excluir
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/viagens" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Voltar
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Coluna esquerda: Dados da Viagem -->
        <div class="col-md-6">
            <div class="form-container">
                <h5 class="form-section-title"><i class="fas fa-route me-2"></i>Dados da Viagem</h5>
                <?php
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
                ?>
                <table class="table table-sm">
                    <tr><th width="40%">Protocolo</th><td><strong><?= htmlspecialchars($viagem['protocolo']) ?></strong></td></tr>
                    <tr><th>Data</th><td><?= date('d/m/Y', strtotime($viagem['data_viagem'])) ?></td></tr>
                    <tr><th>Motorista</th><td><?= htmlspecialchars($viagem['motorista_nome'] ?? '-') ?> <?= $viagem['motorista_telefone'] ? '(' . htmlspecialchars($viagem['motorista_telefone']) . ')' : '' ?></td></tr>
                    <?php if (!empty($enfermeirasViagem)): ?>
                    <tr><th>Profissional de enfermagem</th><td>
                        <?php foreach ($enfermeirasViagem as $ev): ?>
                            <?php
                            $tpV = $ev['tipo_profissional'] ?? ($ev['categoria'] ?? 'enfermeira');
                            $catLab = TIPO_PROFISSIONAL_ENFERMEIRA[$tpV] ?? CATEGORIA_ENFERMEIRA[$tpV] ?? $tpV;
                            ?>
                            <div><strong><?= htmlspecialchars($ev['nome']) ?></strong>
                                <span class="text-muted">(<?= htmlspecialchars($catLab) ?>)</span>
                                <?= !empty($ev['telefone']) ? ' — ' . htmlspecialchars($ev['telefone']) : '' ?>
                            </div>
                        <?php endforeach; ?>
                    </td></tr>
                    <?php endif; ?>
                    <tr><th>Origem</th><td><?= htmlspecialchars($viagem['origem_bairro'] ? $viagem['origem_bairro'] . ' → ' : '') ?><?= htmlspecialchars($viagem['origem_municipio'] ?? '-') ?></td></tr>
                    <tr><th>Destino</th><td><strong><?= htmlspecialchars($destinoLabel) ?></strong></td></tr>
                    <tr><th>Horário Saída Previsto</th><td><?= $viagem['horario_saida_previsto'] ? substr($viagem['horario_saida_previsto'], 0, 5) : '-' ?></td></tr>
                    <tr><th>Horário Retorno Real</th><td><?= $viagem['horario_retorno_real'] ? substr($viagem['horario_retorno_real'], 0, 5) : '-' ?></td></tr>
                    <tr><th>Recados</th><td><?= nl2br(htmlspecialchars($viagem['recados'] ?? '-')) ?></td></tr>
                    <tr><th>Cadastrado por</th><td><?= htmlspecialchars($viagem['criado_por_nome'] ?? '-') ?></td></tr>
                    <tr><th>Cadastrado em</th><td><?= date('d/m/Y H:i', strtotime($viagem['created_at'])) ?></td></tr>
                </table>
            </div>
        </div>

        <!-- Coluna direita: Veículo + Diária -->
        <div class="col-md-6">
            <div class="form-container mb-4">
                <h5 class="form-section-title"><i class="fas fa-car me-2"></i>Dados do Veículo</h5>
                <table class="table table-sm">
                    <tr><th width="40%">Modelo</th><td><?= htmlspecialchars($viagem['modelo'] ?? '-') ?></td></tr>
                    <tr><th>Placa</th><td><strong><?= htmlspecialchars($viagem['placa'] ?? '-') ?></strong></td></tr>
                    <tr><th>Tipo</th><td><?= TIPOS_VEICULO[$viagem['veiculo_tipo']] ?? $viagem['veiculo_tipo'] ?></td></tr>
                    <tr><th>KM Saída</th><td><?= $viagem['km_saida'] ? number_format($viagem['km_saida'], 1, ',', '.') : '-' ?></td></tr>
                    <tr><th>KM Retorno</th><td><?= $viagem['km_retorno'] ? number_format($viagem['km_retorno'], 1, ',', '.') : '-' ?></td></tr>
                    <tr><th>KM Rodado</th><td><strong><?= $viagem['km_rodado'] ? number_format($viagem['km_rodado'], 1, ',', '.') . ' km' : '-' ?></strong></td></tr>
                </table>
            </div>

            <div class="form-container">
                <h5 class="form-section-title"><i class="fas fa-dollar-sign me-2"></i>Diária</h5>
                <table class="table table-sm">
                    <tr><th width="40%">Valor Diária</th><td><?= $viagem['valor_diaria'] ? 'R$ ' . number_format($viagem['valor_diaria'], 2, ',', '.') : 'Não preenchido' ?></td></tr>
                    <tr><th>Qtd. Diárias</th><td><?= $viagem['qtd_diarias'] ?? '-' ?></td></tr>
                    <tr><th>Total</th><td><strong><?= $viagem['valor_total_diaria'] ? 'R$ ' . number_format($viagem['valor_total_diaria'], 2, ',', '.') : '-' ?></strong></td></tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Pacientes -->
    <div class="form-container mt-4">
        <h5 class="form-section-title"><i class="fas fa-users me-2"></i>Pacientes</h5>
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Paciente</th>
                        <th>CPF/RG</th>
                        <th>Telefone</th>
                        <th>Horário</th>
                        <th>Espera</th>
                        <th>Local Consulta</th>
                        <th>AC</th>
                        <th>Acompanhante</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pacientes)): ?>
                        <tr><td colspan="9" class="text-muted text-center">Nenhum paciente cadastrado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pacientes as $p): ?>
                            <tr class="<?= $p['is_principal'] ? 'principal-highlight' : '' ?>">
                                <td>
                                    <?= $p['is_principal'] ? '<span class="badge bg-primary">Principal</span>' : $p['ordem'] + 1 ?>
                                </td>
                                <td><strong><?= htmlspecialchars($p['nome']) ?></strong></td>
                                <td><?= htmlspecialchars($p['cpf_rg'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($p['telefone'] ?? '-') ?></td>
                                <td><?= $p['horario_consulta'] ? substr($p['horario_consulta'], 0, 5) : '-' ?></td>
                                <td>
                                    <?= htmlspecialchars($p['ponto_espera'] ?? '-') ?>
                                    <?php if (!empty($p['tem_acompanhante'])): ?>
                                        <br><small>AC: <?= htmlspecialchars($p['ponto_espera_acompanhante'] ?? '-') ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($p['local_consulta'] ?? '-') ?></td>
                                <td><?= $p['tem_acompanhante'] ? '<span class="badge bg-warning text-dark">XX</span>' : '-' ?></td>
                                <td><?= htmlspecialchars($p['nome_acompanhante'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($servidoresViagem)): ?>
    <?php
    // Linha principal: só o que está gravado em is_principal (evita “sempre o 1º” quando o rádio era outro).
    $principalServidorIdxView = null;
    foreach ($servidoresViagem as $ii => $sv) {
        if ((int) ($sv['is_principal'] ?? 0) === 1) {
            $principalServidorIdxView = (int) $ii;
            break;
        }
    }
    // Legado: vários servidores sem ninguém marcado — não inventar principal; um único servidor é tratado como referência.
    if ($principalServidorIdxView === null && count($servidoresViagem) === 1) {
        $principalServidorIdxView = 0;
    }
    ?>
    <!-- Servidores Públicos -->
    <div class="form-container mt-4">
        <h5 class="form-section-title"><i class="fas fa-id-badge me-2"></i>Servidores Públicos</h5>
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Servidor</th>
                        <th>Cargo</th>
                        <th>Telefone</th>
                        <th>Horário</th>
                        <th>Espera</th>
                        <th>Local da reunião/ato</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($servidoresViagem as $idx => $s): ?>
                        <?php $isPrincipalServidorRow = ((int) $idx === $principalServidorIdxView); ?>
                        <tr class="<?= $isPrincipalServidorRow ? 'principal-highlight' : '' ?>">
                            <td>
                                <?= $isPrincipalServidorRow ? '<span class="badge bg-primary">Principal</span>' : ((int) $idx + 1) ?>
                            </td>
                            <td><strong><?= htmlspecialchars($s['servidor_nome'] ?? '-') ?></strong></td>
                            <td><?= htmlspecialchars($s['servidor_cargo'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($s['servidor_telefone'] ?? '-') ?></td>
                            <td><?= !empty($s['horario_compromisso']) ? substr((string) $s['horario_compromisso'], 0, 5) : '-' ?></td>
                            <td><?= htmlspecialchars($s['local_espera'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($s['local_reuniao'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Histórico de Status -->
    <div class="form-container mt-4">
        <h5 class="form-section-title"><i class="fas fa-history me-2"></i>Histórico de Status</h5>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Data/Hora</th>
                        <th>De</th>
                        <th>Para</th>
                        <th>Usuário</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historico as $h): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></td>
                            <td>
                                <?php if ($h['status_anterior']): ?>
                                    <span class="badge badge-<?= $h['status_anterior'] ?>"><?= STATUS_VIAGEM[$h['status_anterior']]['label'] ?? $h['status_anterior'] ?></span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-<?= $h['status_novo'] ?>"><?= STATUS_VIAGEM[$h['status_novo']]['label'] ?? $h['status_novo'] ?></span></td>
                            <td><?= htmlspecialchars($h['usuario_nome'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
