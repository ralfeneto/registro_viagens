<div class="container-fluid p-4">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <h4><i class="fas fa-plus-circle me-2"></i>Nova Viagem</h4>
        <a href="<?= BASE_URL ?>/viagens" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>Voltar
        </a>
    </div>

    <?php
    $oldDataViagem = Flash::old('data_viagem', date('Y-m-d'));
    $oldVeiculoId = Flash::old('veiculo_id', '');
    $oldMotoristaId = Flash::old('motorista_id', '');
    $oldOrigemBairro = Flash::old('origem_bairro', '');
    $oldOrigemMunicipio = Flash::old('origem_municipio', MUNICIPIO_PADRAO);
    $oldDestino = Flash::old('destino', '');
    $oldDestinoFinalDiaria = Flash::old('destino_final_diaria', '');
    $oldHorarioSaida = Flash::old('horario_saida_previsto', '');
    $oldKmSaida = Flash::old('km_saida', '');
    $oldRecados = Flash::old('recados', '');
    $oldPacientes = Flash::old('pacientes');
    $oldServidores = Flash::old('servidores', []);
    if (!is_array($oldServidores)) {
        $oldServidores = [];
    }
    if (!is_array($oldPacientes) || empty($oldPacientes)) {
        $oldPacientes = [['nome'=>'','cpf_rg'=>'','telefone'=>'','horario_consulta'=>'','ponto_espera'=>'','local_consulta'=>'','tem_acompanhante'=>'','nome_acompanhante'=>'','ponto_espera_acompanhante'=>'']];
    }
    $oldPacientePrincipal = (int) Flash::old('paciente_principal', 0);
    $oldServidorPrincipal = Flash::old('servidor_principal', null);
    $oldServidorPrincipal = ($oldServidorPrincipal === null || $oldServidorPrincipal === '') ? null : (int) $oldServidorPrincipal;
    $oldEnfermeirasPost = Flash::old('enfermeiras', []);
    if (!is_array($oldEnfermeirasPost)) {
        $oldEnfermeirasPost = $oldEnfermeirasPost !== '' && $oldEnfermeirasPost !== null ? [(int) $oldEnfermeirasPost] : [];
    }
    $oldEnfermeiraId = !empty($oldEnfermeirasPost) ? (int) reset($oldEnfermeirasPost) : 0;
    $oldVeiculoTipo = '';
    foreach ($veiculos as $vv) {
        if ((string) ($vv['id'] ?? '') === (string) $oldVeiculoId) {
            $oldVeiculoTipo = $vv['tipo'] ?? '';
            break;
        }
    }
    $mostrarBlocoEnfermeiraViagem = Auth::perfil() !== 'sec_agendamento';
    ?>
    <form method="POST" action="<?= BASE_URL ?>/viagens/store" id="formViagem">
        <?= Auth::csrfField() ?>
        
        <!-- Alerta de conflito -->
        <div id="conflictAlert" style="display:none;"></div>

        <!-- SEÇÃO 1: Dados da Viagem -->
        <div class="form-container mb-4">
            <h5 class="form-section-title"><i class="fas fa-route me-2"></i>Dados da Viagem</h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Data da Viagem <span class="text-danger">*</span></label>
                    <input type="date" name="data_viagem" id="data_viagem" class="form-control form-control-lg" required 
                           value="<?= htmlspecialchars($oldDataViagem) ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-bold">Motorista <span class="text-danger">*</span></label>
                    <select name="motorista_id" id="motorista_id" class="form-select form-select-lg" required>
                        <option value="">-- Selecione o motorista --</option>
                        <?php foreach ($motoristas as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= (string)$m['id'] === (string)$oldMotoristaId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['nome']) ?> 
                                <?= $m['telefone'] ? '(' . htmlspecialchars($m['telefone']) . ')' : '' ?>
                                [<?= htmlspecialchars($m['carteira_categoria'] ?? '') ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Veículo <span class="text-danger">*</span></label>
                    <select name="veiculo_id" id="veiculo_id" class="form-select form-select-lg" required>
                        <option value="">-- Selecione o veículo --</option>
                        <?php foreach ($veiculos as $v): ?>
                            <option value="<?= $v['id'] ?>" data-km="<?= $v['km_atual'] ?>" data-tipo="<?= htmlspecialchars($v['tipo'] ?? '') ?>" <?= (string)$v['id'] === (string)$oldVeiculoId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($v['modelo']) ?> - <?= htmlspecialchars($v['placa']) ?> 
                                (KM: <?= number_format($v['km_atual'], 1, ',', '.') ?>)
                                [<?= TIPOS_VEICULO[$v['tipo']] ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <?php if ($mostrarBlocoEnfermeiraViagem): ?>
            <div class="row g-3 mt-2" id="blocoEnfermeira">
                <div class="col-md-8">
                    <label class="form-label fw-bold">Enfermeira / Técnica em Enfermagem <span id="enfermeira_required_mark" class="text-danger" style="display:<?= $oldVeiculoTipo === 'ambulancia' ? 'inline' : 'none' ?>;">*</span></label>
                    <select name="enfermeiras[]" id="enfermeira_viagem_id" class="form-select form-select-lg" <?= $oldVeiculoTipo === 'ambulancia' ? 'required' : '' ?>>
                        <option value="">-- Selecione a profissional (obrigatório se veículo for ambulância) --</option>
                        <?php foreach ($enfermeiras as $e): ?>
                            <option value="<?= (int) $e['id'] ?>" <?= (int) $oldEnfermeiraId === (int) $e['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($e['nome']) ?>
                                <?php
                                $tp = $e['tipo_profissional'] ?? ($e['categoria'] ?? 'enfermeira');
                                $catLabel = TIPO_PROFISSIONAL_ENFERMEIRA[$tp] ?? CATEGORIA_ENFERMEIRA[$tp] ?? $tp;
                                ?>
                                [<?= htmlspecialchars($catLabel) ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted d-block mt-1">Ao escolher <strong>Ambulância</strong> no veículo, a escolha passa a ser <strong>obrigatória</strong> (uma profissional por viagem).</small>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="row g-3 mt-1">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Origem - Bairro de busca</label>
                    <input type="text" name="origem_bairro" class="form-control" placeholder="Ex: Bairro do Turvo" value="<?= htmlspecialchars($oldOrigemBairro) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Origem - Município</label>
                    <input type="text" name="origem_municipio" class="form-control" value="<?= htmlspecialchars($oldOrigemMunicipio) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Destino (Rota / Intermediários)</label>
                    <input type="text" name="destino" class="form-control form-control-lg"
                           placeholder="Ex: Itapetininga / Sorocaba" value="<?= htmlspecialchars($oldDestino) ?>">
                    <small class="text-muted">Opcional: cidades onde vai passar para deixar pacientes. O destino final é selecionado abaixo.</small>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Destino (Final) <span class="text-danger">*</span></label>
                    <select name="destino_final_diaria" class="form-select" required>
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
                            // 'BARRETOS'    => 'Barretos', // por enquanto deixamos para depois
                        ];
                        foreach ($opcoesDestino as $val => $label):
                        ?>
                            <option value="<?= $val ?>" <?= ($oldDestinoFinalDiaria === $val) ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Obrigatório: define a diária automaticamente conforme UFESP.</small>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Horário Saída Previsto <span class="text-danger">*</span></label>
                    <input type="time" name="horario_saida_previsto" class="form-control" required value="<?= htmlspecialchars($oldHorarioSaida) ?>">
                    <small class="text-muted">Obrigatório para controle (agenda e ambulância).</small>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">KM Saída</label>
                    <input type="number" name="km_saida" id="km_saida" class="form-control" step="0.1" placeholder="0.0" value="<?= htmlspecialchars($oldKmSaida) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">KM Rodado</label>
                    <input type="text" id="km_rodado" class="form-control bg-light" readonly placeholder="Calculado automaticamente">
                </div>
            </div>
        </div>

        <!-- SEÇÃO 2: Pacientes -->
        <div class="form-container mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="form-section-title mb-0"><i class="fas fa-users me-2"></i>Pacientes</h5>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-success" id="btnAddPaciente">
                        <i class="fas fa-plus me-1"></i>Adicionar Paciente
                    </button>
                    <?php if (Auth::perfil() !== 'sec_ambulancia'): ?>
                    <button type="button" class="btn btn-warning" id="btnAddServidorPublico">
                        <i class="fas fa-plus me-1"></i>Adicionar Servidor Público
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <p class="text-muted small mb-3">
                <i class="fas fa-info-circle me-1"></i>
                O horário da consulta de cada paciente deve ser <strong>depois</strong> do horário de saída previsto (ex.: consulta 13h → saída prevista até 9h30 para ~4h de viagem).
            </p>
            <div id="pacientesContainer">
                <?php foreach ($oldPacientes as $i => $p): $p = is_array($p) ? $p : []; ?>
                <div class="paciente-row <?= $oldPacientePrincipal === (int)$i ? 'principal' : '' ?> mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Paciente #<?= $i + 1 ?></strong>
                        <div>
                            <label class="form-check-label me-3">
                                <input type="radio" name="paciente_principal" value="<?= $i ?>" class="form-check-input" <?= $oldPacientePrincipal === (int)$i ? 'checked' : '' ?>>
                                Principal
                            </label>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-paciente">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input type="text" name="pacientes[<?= $i ?>][nome]" class="form-control" placeholder="Nome do paciente *" required value="<?= htmlspecialchars($p['nome'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="pacientes[<?= $i ?>][cpf_rg]" class="form-control"
                                   placeholder="CPF/RG" maxlength="19" inputmode="numeric"
                                   <?= ((int) $oldPacientePrincipal === (int) $i) ? 'required' : '' ?>
                                   value="<?= htmlspecialchars($p['cpf_rg'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="pacientes[<?= $i ?>][telefone]" class="form-control"
                                   placeholder="Telefone *" required maxlength="20" inputmode="tel"
                                   value="<?= htmlspecialchars($p['telefone'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="time" name="pacientes[<?= $i ?>][horario_consulta]" class="form-control" required value="<?= htmlspecialchars($p['horario_consulta'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="pacientes[<?= $i ?>][ponto_espera]" class="form-control" placeholder="Ponto de espera *" required value="<?= htmlspecialchars($p['ponto_espera'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="pacientes[<?= $i ?>][local_consulta]" class="form-control" placeholder="Local da consulta *" required value="<?= htmlspecialchars($p['local_consulta'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <div class="form-check mt-2">
                                <input type="checkbox" name="pacientes[<?= $i ?>][tem_acompanhante]" value="1" class="form-check-input ac-check" <?= !empty($p['tem_acompanhante']) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-bold">AC</label>
                            </div>
                        </div>
                        <div class="col-md-4 ac-field" style="display:<?= !empty($p['tem_acompanhante']) ? 'block' : 'none' ?>;">
                            <input type="text" name="pacientes[<?= $i ?>][nome_acompanhante]" class="form-control" placeholder="Nome do acompanhante" value="<?= htmlspecialchars($p['nome_acompanhante'] ?? '') ?>"
                                   <?= !empty($p['tem_acompanhante']) ? 'required' : '' ?>>
                            <input type="text"
                                   name="pacientes[<?= $i ?>][ponto_espera_acompanhante]"
                                   class="form-control mt-2"
                                   placeholder="Ponto de espera do acompanhante *"
                                   value="<?= htmlspecialchars($p['ponto_espera_acompanhante'] ?? '') ?>"
                                   <?= !empty($p['tem_acompanhante']) ? 'required' : '' ?>>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (Auth::perfil() !== 'sec_ambulancia'): ?>
            <div class="form-container mt-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="form-section-title mb-0"><i class="fas fa-id-badge me-2"></i>Servidores Públicos</h5>
                    <small class="text-muted">Opcional: precisa ter pelo menos 1 paciente OU 1 servidor na viagem.</small>
                </div>
                <div id="servidoresContainer">
                    <?php foreach ($oldServidores as $i => $s): $s = is_array($s) ? $s : []; ?>
                        <?php if (!empty($s)): ?>
                            <div class="servidor-row <?= (($oldServidorPrincipal !== null && $oldServidorPrincipal === (int)$i) || ($oldServidorPrincipal === null && !empty($s['is_principal']))) ? 'principal' : '' ?> mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>Servidor #<?= (int)$i + 1 ?></strong>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check m-0">
                                            <input type="radio"
                                                   class="form-check-input"
                                                   name="servidor_principal"
                                                   value="<?= (int)$i ?>"
                                                   <?= (($oldServidorPrincipal !== null && $oldServidorPrincipal === (int)$i) || ($oldServidorPrincipal === null && !empty($s['is_principal']))) ? 'checked' : '' ?>>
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
                                                    $selected = (isset($s['servidor_id']) && (int) $s['servidor_id'] === $spId) ? 'selected' : '';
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

        <!-- SEÇÃO 3: Recados -->
        <div class="form-container mb-4">
            <h5 class="form-section-title"><i class="fas fa-comment me-2"></i>Recados</h5>
            <textarea name="recados" class="form-control" rows="3" placeholder="Recados para o motorista (opcional)"><?= htmlspecialchars($oldRecados) ?></textarea>
        </div>

        <!-- Botões -->
        <div class="d-flex gap-3 mb-5">
            <button type="submit" class="btn btn-success btn-lg" id="btnSalvarViagem">
                <i class="fas fa-save me-2"></i>Salvar Viagem
            </button>
            <a href="<?= BASE_URL ?>/viagens" class="btn btn-outline-secondary btn-lg">
                <i class="fas fa-arrow-left me-2"></i>Voltar
            </a>
        </div>
    </form>
</div>

<script>
// Auto-preenche KM ao selecionar veículo + exige enfermeira só para ambulância
function syncEnfermeiraAmbulanciaCreate() {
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

document.getElementById('veiculo_id').addEventListener('change', function() {
    var selected = this.options[this.selectedIndex];
    var km = selected.getAttribute('data-km');
    if (km) {
        document.getElementById('km_saida').value = km;
    }
    syncEnfermeiraAmbulanciaCreate();
});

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
    syncEnfermeiraAmbulanciaCreate();
    syncPrincipalCpfRequired();
    document.querySelectorAll('input[name="paciente_principal"]').forEach(r => {
        r.addEventListener('change', syncPrincipalCpfRequired);
    });
});
</script>
