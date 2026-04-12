<div class="container-fluid p-4">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4><i class="fas fa-edit me-2"></i>Editar Viagem</h4>
            <span class="badge bg-dark fs-6">Protocolo: <?= htmlspecialchars($viagem['protocolo']) ?></span>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/viagens/view/<?= $viagem['id'] ?>" class="btn btn-outline-primary">
                <i class="fas fa-eye me-1"></i>Visualizar
            </a>
            <a href="<?= BASE_URL ?>/viagens" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Voltar
            </a>
        </div>
    </div>

    <?php if ($canEditDiaria && !$canEditAll): ?>
    <div class="alert alert-warning mb-4">
        <h6 class="alert-heading"><i class="fas fa-hand-paper me-2"></i>Fechamento da viagem (cartada final)</h6>
        <p class="mb-0 small">
            Preencha os dados da folha do motorista: <strong>Horário de Retorno Real</strong>, <strong>KM Retorno (final)</strong> e, se a viagem foi feita, <strong>Valor e Qtd. de Diárias</strong>.
            Ao salvar, você <strong>deve escolher o status</strong> da viagem (Finalizada, Cancelada, Não Concluída, Reagendamento, etc.) para registrar o que aconteceu — é a cartada final.
        </p>
    </div>
    <?php endif; ?>

    <?php
    // Facilita acesso aos valores antigos (old input) se existirem
    $oldStatus             = Flash::old('status', $viagem['status'] ?? '');
    // Unificação de interface: `liberada` vira `agendada` (no dropdown a opção `liberada`
    // não deve existir, então garantimos que o valor selecionado “converta”).
    if ($oldStatus === 'liberada') {
        $oldStatus = 'agendada';
    }
    $oldHorarioRetornoReal = Flash::old('horario_retorno_real', $viagem['horario_retorno_real'] ?? '');
    $oldKmSaida            = Flash::old('km_saida', $viagem['km_saida'] ?? '');
    $oldKmRetorno          = Flash::old('km_retorno', $viagem['km_retorno'] ?? '');
    $oldValorDiaria        = Flash::old('valor_diaria', $viagem['valor_diaria'] ?? '');
    $oldQtdDiarias         = Flash::old('qtd_diarias', $viagem['qtd_diarias'] ?? '');
    // Campo observacoes foi removido do formulário (mantido na base/legado, mas não é mais exibido/alterado)
    // Campos de agendamento (sec_agendamento / sec_ambulancia) para preservar após erro de validação
    $oldDataViagem         = Flash::old('data_viagem', $viagem['data_viagem'] ?? '');
    $oldVeiculoId          = Flash::old('veiculo_id', $viagem['veiculo_id'] ?? '');
    $oldMotoristaId        = Flash::old('motorista_id', $viagem['motorista_id'] ?? '');
    $oldOrigemBairro       = Flash::old('origem_bairro', $viagem['origem_bairro'] ?? '');
    $oldOrigemMunicipio    = Flash::old('origem_municipio', $viagem['origem_municipio'] ?? MUNICIPIO_PADRAO);
    $oldDestino            = Flash::old('destino', $viagem['destino'] ?? '');
    $oldDestinoFinalDiaria = Flash::old('destino_final_diaria', $viagem['destino_final_diaria'] ?? '');
    $oldHorarioSaidaPrevisto = Flash::old('horario_saida_previsto', $viagem['horario_saida_previsto'] ?? '');
    $oldRecados            = Flash::old('recados', $viagem['recados'] ?? '');
    $oldPacientesEdit      = Flash::old('pacientes');
    $oldServidoresEdit     = Flash::old('servidores', []);
    if (!is_array($oldServidoresEdit)) {
        $oldServidoresEdit = [];
    }
    $pacientesToShow       = (is_array($oldPacientesEdit) && !empty($oldPacientesEdit)) ? $oldPacientesEdit : $pacientes;
    $servidoresToShow      = (!empty($oldServidoresEdit) && is_array($oldServidoresEdit)) ? $oldServidoresEdit : $viagemServidores;
    $idxPrincipalDefault   = 0;
    foreach ($pacientes as $idx => $p) { if (!empty($p['is_principal'])) { $idxPrincipalDefault = $idx; break; } }
    $oldPacientePrincipalEdit = (int) Flash::old('paciente_principal', $idxPrincipalDefault);
    $idxServidorPrincipalDefault = 0;
    foreach ($viagemServidores as $idxS => $sP) { if (!empty($sP['is_principal'])) { $idxServidorPrincipalDefault = $idxS; break; } }
    $oldServidorPrincipalEdit = Flash::old('servidor_principal', $idxServidorPrincipalDefault);
    $oldServidorPrincipalEdit = ($oldServidorPrincipalEdit === null || $oldServidorPrincipalEdit === '') ? null : (int) $oldServidorPrincipalEdit;
    $oldEnfermeirasFlash = Flash::old('enfermeiras', null);
    if ($oldEnfermeirasFlash !== null) {
        if (!is_array($oldEnfermeirasFlash)) {
            $oldEnfIdsEdit = $oldEnfermeirasFlash !== '' && $oldEnfermeirasFlash !== null ? [(int) $oldEnfermeirasFlash] : [];
        } else {
            $oldEnfIdsEdit = array_values(array_filter(array_map('intval', $oldEnfermeirasFlash)));
        }
        $oldEnfermeiraIdEdit = !empty($oldEnfIdsEdit) ? (int) $oldEnfIdsEdit[0] : 0;
    } else {
        $oldEnfermeiraIdEdit = !empty($enfermeirasDaViagem[0]) ? (int) $enfermeirasDaViagem[0] : 0;
    }
    ?>

    <form method="POST" action="<?= BASE_URL ?>/viagens/update/<?= $viagem['id'] ?>" id="formViagem">
        <?= Auth::csrfField() ?>
        <input type="hidden" id="viagem_id" value="<?= $viagem['id'] ?>">
        <?php if (!$canEditAll && ($viagem['veiculo_tipo'] ?? '') === 'ambulancia' && !empty($enfermeirasDaViagem)): ?>
            <?php foreach ($enfermeirasDaViagem as $eid): ?>
                <input type="hidden" name="enfermeiras[]" value="<?= (int) $eid ?>">
            <?php endforeach; ?>
        <?php endif; ?>
        
        <!-- Alerta de conflito -->
        <div id="conflictAlert" style="display:none;"></div>

        <!-- SEÇÃO 1: Dados da Viagem -->
        <div class="form-container mb-4">
            <h5 class="form-section-title"><i class="fas fa-route me-2"></i>Dados da Viagem</h5>
            <div class="row g-3">
                <div class="col-md-2">
                    <label class="form-label fw-bold">Data <span class="text-danger">*</span></label>
                    <input type="date" name="data_viagem" id="data_viagem" class="form-control" required
                           value="<?= htmlspecialchars($oldDataViagem) ?>" <?= !$canEditAll ? 'readonly' : '' ?>>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Motorista <span class="text-danger">*</span></label>
                    <select name="motorista_id" id="motorista_id" class="form-select" required <?= !$canEditAll ? 'disabled' : '' ?>>
                        <?php foreach ($motoristas as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= (string)$m['id'] === (string)$oldMotoristaId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['nome']) ?> <?= $m['telefone'] ? '(' . htmlspecialchars($m['telefone']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Veículo <span class="text-danger">*</span></label>
                    <select name="veiculo_id" id="veiculo_id" class="form-select" required <?= !$canEditAll ? 'disabled' : '' ?>>
                        <?php foreach ($veiculos as $v): ?>
                            <option value="<?= $v['id'] ?>" data-km="<?= $v['km_atual'] ?>" data-tipo="<?= htmlspecialchars($v['tipo'] ?? '') ?>" <?= (string)$v['id'] === (string)$oldVeiculoId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($v['modelo']) ?> - <?= htmlspecialchars($v['placa']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Status <?= ($canEditDiaria && !$canEditAll) ? '<span class="text-danger">*</span>' : '' ?></label>
                    <?php if ($canEditDiaria && !$canEditAll): ?>
                        <small class="text-muted d-block">Cartada final: o que aconteceu?</small>
                    <?php endif; ?>
                    <select name="status" id="status_viagem" class="form-select" <?= (!$canEditAll && !$canEditDiaria) ? 'disabled' : '' ?> <?= ($canEditDiaria && !$canEditAll) ? 'required' : '' ?>>
                        <option value=""><?= ($canEditDiaria && !$canEditAll) ? 'Selecione o status...' : '' ?></option>
                        <?php foreach (STATUS_VIAGEM as $key => $s): ?>
                            <?php
                            // Para Cintia (sec_diaria), não exibir status operacionais/automáticos
                            if ($canEditDiaria && !$canEditAll && in_array($key, ['agendada', 'liberada', 'em_andamento'], true)) {
                                continue;
                            }
                            // Unificação (usuário leigo): esconder `liberada` do dropdown.
                            if ($key === 'liberada') {
                                continue;
                            }
                            $selected = ($oldStatus === $key) ? 'selected' : '';
                            ?>
                            <option value="<?= $key ?>" <?= $selected ?>>
                                <?= $s['label'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <?php if ($canEditAll && Auth::perfil() !== 'sec_agendamento'): ?>
            <?php $tipoVeicAtual = ($viagem['veiculo_tipo'] ?? ''); ?>
            <div class="row g-3 mt-2" id="blocoEnfermeira">
                <div class="col-md-8">
                    <label class="form-label fw-bold">Enfermeira / Técnica em Enfermagem <span id="enfermeira_required_mark" class="text-danger" style="display:<?= $tipoVeicAtual === 'ambulancia' ? 'inline' : 'none' ?>;">*</span></label>
                    <select name="enfermeiras[]" id="enfermeira_viagem_id" class="form-select" <?= $tipoVeicAtual === 'ambulancia' ? 'required' : '' ?>>
                        <option value="">-- Selecione a profissional (obrigatório se veículo for ambulância) --</option>
                        <?php foreach ($enfermeiras as $e): ?>
                            <option value="<?= (int) $e['id'] ?>" <?= (int) $oldEnfermeiraIdEdit === (int) $e['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($e['nome']) ?>
                                <?php
                                $tpE = $e['tipo_profissional'] ?? ($e['categoria'] ?? 'enfermeira');
                                $catLabelE = TIPO_PROFISSIONAL_ENFERMEIRA[$tpE] ?? CATEGORIA_ENFERMEIRA[$tpE] ?? $tpE;
                                ?>
                                [<?= htmlspecialchars($catLabelE) ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted d-block mt-1">Ao trocar o veículo para <strong>Ambulância</strong>, a escolha torna-se <strong>obrigatória</strong>.</small>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="row g-3 mt-1">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Origem - Bairro</label>
                    <input type="text" name="origem_bairro" class="form-control" 
                           value="<?= htmlspecialchars($oldOrigemBairro) ?>" <?= !$canEditAll ? 'readonly' : '' ?>>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Origem - Município</label>
                    <input type="text" name="origem_municipio" class="form-control" 
                           value="<?= htmlspecialchars($oldOrigemMunicipio) ?>" <?= !$canEditAll ? 'readonly' : '' ?>>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Destino (Rota / Intermediários)</label>
                    <input type="text" name="destino" class="form-control"
                           value="<?= htmlspecialchars($oldDestino) ?>" <?= !$canEditAll ? 'readonly' : '' ?>>
                    <small class="text-muted">Opcional: cidades onde vai passar para deixar pacientes. O destino final é selecionado abaixo.</small>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Destino (Final) <?= $canEditAll ? '<span class="text-danger">*</span>' : '' ?></label>
                    <?php $readonlyDestinoFinal = !$canEditAll ? 'disabled' : ''; ?>
                    <select name="destino_final_diaria" class="form-select" <?= $readonlyDestinoFinal ?> <?= $canEditAll ? 'required' : '' ?>>
                        <option value="">-- Selecione o destino final --</option>
                        <?php
                        $opcoesDestino = [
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
                        foreach ($opcoesDestino as $val => $label):
                        ?>
                            <option value="<?= $val ?>" <?= ($oldDestinoFinalDiaria === $val) ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!$canEditAll): ?>
                        <small class="text-muted">Somente leitura (define a diária automaticamente).</small>
                    <?php else: ?>
                        <small class="text-muted">Obrigatório: define a diária automaticamente conforme UFESP.</small>
                    <?php endif; ?>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Saída Prevista <span class="text-danger">*</span></label>
                    <input type="time" name="horario_saida_previsto" id="horario_saida_previsto" class="form-control" 
                           value="<?= htmlspecialchars($oldHorarioSaidaPrevisto) ?>" <?= !$canEditAll ? 'readonly' : '' ?> <?= $canEditAll ? 'required' : '' ?>>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Retorno Real</label>
                    <input type="time" name="horario_retorno_real" class="form-control" 
                           value="<?= htmlspecialchars($oldHorarioRetornoReal) ?>" <?= (!$canEditAll && !$canEditDiaria) ? 'readonly' : '' ?>>
                    <?php if ($canEditDiaria && !$canEditAll): ?>
                        <small class="text-muted">Dado da folha do motorista; alimente para ciência.</small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-2">
                    <label class="form-label fw-bold">KM Saída</label>
                    <input type="number" name="km_saida" id="km_saida" class="form-control" step="0.1" 
                           value="<?= htmlspecialchars($oldKmSaida) ?>" <?= (!$canEditAll && !$canEditDiaria) ? 'readonly' : '' ?>>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">KM Retorno (final) <?= ($canEditDiaria && !$canEditAll) ? '<span class="text-danger">*</span>' : '' ?></label>
                    <input type="number" name="km_retorno" id="km_retorno" class="form-control" step="0.1" 
                           value="<?= htmlspecialchars($oldKmRetorno) ?>" <?= (!$canEditAll && !$canEditDiaria) ? 'readonly' : '' ?>>
                    <?php if ($canEditDiaria && !$canEditAll): ?>
                        <small class="text-muted">Motorista anota na folha; você repassa aqui para controle do veículo.</small>
                    <?php endif; ?>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">KM Rodado</label>
                    <input type="text" id="km_rodado" class="form-control bg-light" readonly 
                           value="<?= htmlspecialchars($viagem['km_rodado'] ?? '') ?>">
                </div>
            </div>
        </div>

        <!-- SEÇÃO 2: Diária (sec_diaria e admin) -->
        <?php if ($canEditDiaria): ?>
        <div class="form-container mb-4">
            <h5 class="form-section-title"><i class="fas fa-dollar-sign me-2"></i>Diária do Motorista</h5>
            <?php if ($canEditDiaria && !$canEditAll): ?>
                <div class="alert alert-info mb-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Status obrigatório:</strong> escolha o que aconteceu com a viagem (Finalizada, Cancelada, Não Concluída, Reagendamento, etc.). 
                    Se <strong>Finalizada</strong>, preencha também Horário de Retorno Real, KM Retorno e diária (valor e quantidade). 
                    Se <strong>Cancelada</strong> ou outro, não será lançada diária.
                </div>
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Valor da Diária (R$)</label>
                    <input type="number" name="valor_diaria" class="form-control" step="0.01" 
                           value="<?= htmlspecialchars($oldValorDiaria) ?>" placeholder="0,00">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Qtd. Diárias</label>
                    <input type="number" name="qtd_diarias" class="form-control" step="0.01"
                           value="<?= htmlspecialchars($oldQtdDiarias) ?>" placeholder="0,00">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Total</label>
                    <input type="text" class="form-control bg-light" readonly 
                           value="<?= $viagem['valor_total_diaria'] ? 'R$ ' . number_format($viagem['valor_total_diaria'], 2, ',', '.') : '' ?>">
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- SEÇÃO 3: Pacientes -->
        <?php if ($canEditAll): ?>
        <div class="form-container mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="form-section-title mb-0"><i class="fas fa-users me-2"></i>Pacientes</h5>
                <button type="button" class="btn btn-success" id="btnAddPaciente">
                    <i class="fas fa-plus me-1"></i>Adicionar Paciente
                </button>
            </div>
            <p class="text-muted small mb-3">
                <i class="fas fa-info-circle me-1"></i>
                O horário da consulta de cada paciente deve ser <strong>depois</strong> do horário de saída previsto.
            </p>
            <div id="pacientesContainer">
                <?php if (!empty($pacientesToShow)): ?>
                    <?php foreach ($pacientesToShow as $i => $p): $p = is_array($p) ? $p : []; $isPrincipal = (is_array($oldPacientesEdit) && !empty($oldPacientesEdit)) ? ($oldPacientePrincipalEdit === (int)$i) : !empty($p['is_principal']); ?>
                        <div class="paciente-row <?= $isPrincipal ? 'principal' : '' ?> mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>Paciente #<?= $i + 1 ?></strong>
                                <div>
                                    <label class="form-check-label me-3">
                                        <input type="radio" name="paciente_principal" value="<?= $i ?>" 
                                               class="form-check-input" <?= $isPrincipal ? 'checked' : '' ?>>
                                        Principal
                                    </label>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-paciente">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <input type="text" name="pacientes[<?= $i ?>][nome]" class="form-control" 
                                           value="<?= htmlspecialchars($p['nome'] ?? '') ?>" placeholder="Nome" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="text" name="pacientes[<?= $i ?>][cpf_rg]" class="form-control"
                                           value="<?= htmlspecialchars($p['cpf_rg'] ?? '') ?>" placeholder="CPF/RG"
                                           maxlength="19" inputmode="numeric"
                                           <?= $isPrincipal ? 'required' : '' ?>>
                                </div>
                                <div class="col-md-2">
                                    <input type="text" name="pacientes[<?= $i ?>][telefone]" class="form-control"
                                           value="<?= htmlspecialchars($p['telefone'] ?? '') ?>" placeholder="Telefone"
                                           maxlength="20" inputmode="tel">
                                </div>
                                <div class="col-md-2">
                                    <input type="time" name="pacientes[<?= $i ?>][horario_consulta]" class="form-control" 
                                           value="<?= htmlspecialchars($p['horario_consulta'] ?? '') ?>">
                                </div>
                                <div class="col-md-2">
                                    <input type="text" name="pacientes[<?= $i ?>][ponto_espera]" class="form-control" 
                                           value="<?= htmlspecialchars($p['ponto_espera'] ?? '') ?>" placeholder="Espera">
                                </div>
                                <div class="col-md-4">
                                    <input type="text" name="pacientes[<?= $i ?>][local_consulta]" class="form-control" 
                                           value="<?= htmlspecialchars($p['local_consulta'] ?? '') ?>" placeholder="Local consulta">
                                </div>
                                <div class="col-md-2">
                                    <div class="form-check mt-2">
                                        <input type="checkbox" name="pacientes[<?= $i ?>][tem_acompanhante]" value="1" 
                                               class="form-check-input ac-check" <?= !empty($p['tem_acompanhante']) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-bold">AC</label>
                                    </div>
                                </div>
                                <div class="col-md-4 ac-field" style="display:<?= !empty($p['tem_acompanhante']) ? 'block' : 'none' ?>;">
                                    <input type="text" name="pacientes[<?= $i ?>][nome_acompanhante]" class="form-control" 
                                           value="<?= htmlspecialchars($p['nome_acompanhante'] ?? '') ?>" placeholder="Acompanhante"
                                           <?= !empty($p['tem_acompanhante']) ? 'required' : '' ?>>
                                    <input type="text"
                                           name="pacientes[<?= $i ?>][ponto_espera_acompanhante]"
                                           class="form-control mt-2"
                                           value="<?= htmlspecialchars($p['ponto_espera_acompanhante'] ?? '') ?>"
                                           placeholder="Ponto de espera do acompanhante *"
                                           <?= !empty($p['tem_acompanhante']) ? 'required' : '' ?>>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if (Auth::perfil() !== 'sec_ambulancia'): ?>
            <div class="form-container mt-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="form-section-title mb-0"><i class="fas fa-id-badge me-2"></i>Servidores Públicos</h5>
                    <button type="button" class="btn btn-warning" id="btnAddServidorPublico">
                        <i class="fas fa-plus me-1"></i>Adicionar Servidor Público
                    </button>
                </div>
                <small class="text-muted d-block mb-3">Opcional: precisa ter pelo menos 1 paciente OU 1 servidor na viagem.</small>

                <div id="servidoresContainer">
                    <?php foreach ($servidoresToShow as $i => $s): $s = is_array($s) ? $s : []; ?>
                        <?php if (!empty($s) && !empty($s['servidor_id'])): ?>
                            <div class="servidor-row <?= (($oldServidorPrincipalEdit !== null && $oldServidorPrincipalEdit === (int)$i) || ($oldServidorPrincipalEdit === null && !empty($s['is_principal']))) ? 'principal' : '' ?> mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>Servidor #<?= (int)$i + 1 ?></strong>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check m-0">
                                            <input type="radio"
                                                   class="form-check-input"
                                                   name="servidor_principal"
                                                   value="<?= (int)$i ?>"
                                                   <?= (($oldServidorPrincipalEdit !== null && $oldServidorPrincipalEdit === (int)$i) || ($oldServidorPrincipalEdit === null && !empty($s['is_principal']))) ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-semibold text-primary">Principal</label>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-servidor">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <select name="servidores[<?= (int)$i ?>][servidor_id]" class="form-select servidor-select" required>
                                            <option value="">-- Selecione o servidor --</option>
                                            <?php foreach ($servidoresPublicos as $sp): ?>
                                                <?php
                                                    $spId = (int) ($sp['id'] ?? 0);
                                                    $selected = ((int) ($s['servidor_id'] ?? 0) === $spId) ? 'selected' : '';
                                                    $telefoneSp = !empty($sp['telefone']) ? ' - ' . htmlspecialchars($sp['telefone']) : '';
                                                ?>
                                                <option value="<?= $spId ?>" <?= $selected ?>>
                                                    <?= htmlspecialchars($sp['nome'] ?? '') ?> - <?= htmlspecialchars($sp['cargo'] ?? '') ?><?= $telefoneSp ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <input type="text" name="servidores[<?= (int)$i ?>][local_espera]" class="form-control"
                                               placeholder="Local de espera *" required value="<?= htmlspecialchars($s['local_espera'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <input type="text" name="servidores[<?= (int)$i ?>][local_reuniao]" class="form-control"
                                               placeholder="Local da reunião/resolução *" required value="<?= htmlspecialchars($s['local_reuniao'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="row g-2 mt-1">
                                    <div class="col-md-4">
                                        <input type="time"
                                               name="servidores[<?= (int)$i ?>][horario_compromisso]"
                                               class="form-control"
                                               required
                                               value="<?= htmlspecialchars($s['horario_compromisso'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-8">
                                        <input type="text" name="servidores[<?= (int)$i ?>][resolucao]" class="form-control"
                                               placeholder="Resolução do problema (opcional)" value="<?= htmlspecialchars($s['resolucao'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Template de opções para montar linhas dinamicamente via JS -->
                <select id="servidores_publicos_options_template" class="d-none">
                    <option value="">-- Selecione o servidor --</option>
                    <?php foreach ($servidoresPublicos as $sp): ?>
                        <option value="<?= (int) $sp['id'] ?>">
                            <?= htmlspecialchars($sp['nome'] ?? '') ?> - <?= htmlspecialchars($sp['cargo'] ?? '') ?>
                            <?= !empty($sp['telefone']) ? ' - ' . htmlspecialchars($sp['telefone']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- SEÇÃO 4: Recados -->
        <div class="form-container mb-4">
            <h5 class="form-section-title"><i class="fas fa-comment me-2"></i>Recados</h5>
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label fw-bold">Recados</label>
                    <textarea name="recados" class="form-control" rows="3" <?= !$canEditAll ? 'readonly' : '' ?>><?= htmlspecialchars($oldRecados) ?></textarea>
                </div>
            </div>
        </div>

        <!-- Botões -->
        <div class="d-flex gap-3 mb-5">
            <button type="submit" class="btn btn-success btn-lg" id="btnSalvarViagem">
                <i class="fas fa-save me-2"></i>Salvar Alterações
            </button>
            <a href="<?= BASE_URL ?>/viagens/view/<?= $viagem['id'] ?>" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-eye me-2"></i>Visualizar
            </a>
            <?php if (($viagem['veiculo_tipo'] ?? '') === 'ambulancia' && !empty($enfermeirasDaViagem)): ?>
                <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($viagem['protocolo']) ?>?papel=motorista" class="btn btn-danger btn-lg" target="_blank">
                    <i class="fas fa-file-pdf me-2"></i>PDF Motorista
                </a>
                <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($viagem['protocolo']) ?>?papel=enfermeira" class="btn btn-outline-danger btn-lg" target="_blank">
                    <i class="fas fa-file-pdf me-2"></i>PDF Enfermeira
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($viagem['protocolo']) ?>" class="btn btn-danger btn-lg" target="_blank">
                    <i class="fas fa-file-pdf me-2"></i>PDF Motorista
                </a>
            <?php endif; ?>

            <?php if (Auth::perfil() !== 'sec_ambulancia' && !empty($viagemServidores)): ?>
                <?php foreach ($viagemServidores as $vs): ?>
                    <?php $vsId = (int) ($vs['viagem_servidor_id'] ?? 0); ?>
                    <?php if ($vsId > 0): ?>
                        <?php $nomeServidorCompleto = (string) ($vs['servidor_nome'] ?? ''); ?>
                        <?php $nomeServidorRotulo = StringHelper::primeirasPalavras($nomeServidorCompleto, 2); ?>
                        <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($viagem['protocolo']) ?>?papel=servidor&viagem_servidor_id=<?= $vsId ?>"
                           class="btn btn-outline-success btn-lg" target="_blank" title="PDF do servidor público <?= htmlspecialchars($nomeServidorCompleto) ?>">
                            <i class="fas fa-file-pdf me-2"></i>PDF Servidor <?= htmlspecialchars($nomeServidorRotulo) ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/viagens" class="btn btn-outline-secondary btn-lg">
                <i class="fas fa-arrow-left me-2"></i>Voltar
            </a>
        </div>
    </form>
</div>

<script>
function syncEnfermeiraAmbulanciaEdit() {
    var veiculoSel = document.getElementById('veiculo_id');
    var enfSel = document.getElementById('enfermeira_viagem_id');
    var mark = document.getElementById('enfermeira_required_mark');
    if (!veiculoSel || !enfSel) return;
    var opt = veiculoSel.options[veiculoSel.selectedIndex];
    var tipo = opt ? opt.getAttribute('data-tipo') : '';
    var isAmb = (tipo === 'ambulancia');
    enfSel.required = isAmb;
    if (mark) mark.style.display = isAmb ? 'inline' : 'none';
    if (!isAmb) {
        enfSel.value = '';
    }
}

var veiculoEl = document.getElementById('veiculo_id');
if (veiculoEl) {
    veiculoEl.addEventListener('change', syncEnfermeiraAmbulanciaEdit);
}

// Torna obrigatório o documento (CPF ou RG) somente do paciente marcado como principal
function syncPrincipalCpfRequired() {
    const container = document.getElementById('pacientesContainer');
    if (!container) return;

    const selected = container.querySelector('input[name="paciente_principal"]:checked');
    const idx = selected ? selected.value : null;

    container.querySelectorAll('input[name*="[cpf_rg]"]').forEach(inp => {
        inp.required = false;
    });

    if (idx !== null) {
        const target = container.querySelector('input[name="pacientes[' + idx + '][cpf_rg]"]');
        if (target) target.required = true;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    syncEnfermeiraAmbulanciaEdit();
    syncPrincipalCpfRequired();
    document.querySelectorAll('input[name="paciente_principal"]').forEach(r => {
        r.addEventListener('change', syncPrincipalCpfRequired);
    });
});
</script>
