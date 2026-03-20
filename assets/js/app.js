/**
 * Sistema de Controle de Viagens - JavaScript principal
 */

document.addEventListener('DOMContentLoaded', function() {
    initSidebar();
    initAlertas();
    initKmCalculation();
    initConflictCheck();
    initPacientes();
    initServidoresPublicos();
    initMotoristaTelefone();
});

// =====================================================
// Função utilitária: formatação de telefone brasileiro
// =====================================================
function formatTelefone(value) {
    const maxLen = 20;
    let digits = (value || '').replace(/\D+/g, '');
    if (digits.length > 11) {
        digits = digits.slice(0, 11);
    }
    let formatted = digits;
    if (digits.length >= 2) {
        const ddd = digits.slice(0, 2);
        let rest = digits.slice(2);
        if (rest.length > 5) {
            const primeiraParte = rest.length === 9 ? rest.slice(0, 5) : rest.slice(0, 4);
            const segundaParte = rest.slice(primeiraParte.length);
            formatted = '(' + ddd + ')' + primeiraParte + (segundaParte ? '-' + segundaParte : '');
        } else {
            formatted = '(' + ddd + ')' + rest;
        }
    }
    return formatted.slice(0, maxLen);
}

// =====================================================
// SIDEBAR TOGGLE (mobile)
// =====================================================
function initSidebar() {
    const btn = document.getElementById('btnToggleSidebar');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (btn && sidebar) {
        btn.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }
}

// =====================================================
// ALERTAS (cada viagem/evento em um item; clique marca como lido e abre a tela)
// =====================================================
function initAlertas() {
    const badge = document.querySelector('.badge-alertas');
    const lista = document.getElementById('listaAlertas');
    if (!badge || !lista) return;

    function renderAlertas(alertas) {
        if (alertas.length === 0) {
            badge.style.display = 'none';
            lista.innerHTML = '<span class="text-muted">Nenhum alerta</span>';
            return;
        }
        badge.style.display = 'inline';
        badge.textContent = alertas.length;
        lista.innerHTML = '';
        alertas.forEach(function(a) {
            var url = a.url || (BASE_URL + '/viagens/view/' + (a.referencia_id || a.viagem_id));
            var item = document.createElement('a');
            item.className = 'dropdown-item small alerta-item';
            item.href = url;
            item.setAttribute('data-tipo', a.tipo || '');
            item.setAttribute('data-referencia-id', String(a.referencia_id || a.viagem_id || ''));
            item.setAttribute('data-data-ref', a.data_ref || '');
            item.innerHTML = '<i class="fas fa-bell text-primary me-1"></i>' + (a.mensagem || '');
            lista.appendChild(item);
        });

        lista.querySelectorAll('.alerta-item').forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                var self = this;
                var tipo = this.getAttribute('data-tipo');
                var refId = this.getAttribute('data-referencia-id');
                var dataRef = this.getAttribute('data-data-ref');
                var url = this.getAttribute('href');

                self.remove();
                var rest = lista.querySelectorAll('.alerta-item');
                if (rest.length === 0) {
                    badge.style.display = 'none';
                    lista.innerHTML = '<span class="text-muted">Nenhum alerta</span>';
                } else {
                    badge.textContent = rest.length;
                }

                var formData = new FormData();
                formData.append('tipo', tipo);
                formData.append('referencia_id', refId);
                formData.append('data_ref', dataRef || new Date().toISOString().slice(0, 10));
                fetch(BASE_URL + '/api/marcarAlertaLido', { method: 'POST', body: formData }).catch(function() {});

                window.location.href = url;
            });
        });
    }

    function checkAlertas() {
        fetch(BASE_URL + '/api/alertasPendentes')
            .then(r => r.json())
            .then(data => {
                renderAlertas(data.alertas || []);
            })
            .catch(function() {});
    }

    checkAlertas();
    setInterval(checkAlertas, 60000);
}

// =====================================================
// CALCULO KM RODADO
// =====================================================
function initKmCalculation() {
    const kmSaida = document.getElementById('km_saida');
    const kmRetorno = document.getElementById('km_retorno');
    const kmRodado = document.getElementById('km_rodado');

    if (!kmSaida || !kmRetorno || !kmRodado) return;

    function calcularKm() {
        const saida = parseFloat(kmSaida.value) || 0;
        const retorno = parseFloat(kmRetorno.value) || 0;

        if (retorno > 0 && retorno < saida) {
            kmRetorno.classList.add('is-invalid');
            kmRodado.value = '';
        } else {
            kmRetorno.classList.remove('is-invalid');
            if (retorno >= saida && saida > 0) {
                kmRodado.value = (retorno - saida).toFixed(1);
            } else {
                kmRodado.value = '';
            }
        }
    }

    kmSaida.addEventListener('input', calcularKm);
    kmRetorno.addEventListener('input', calcularKm);
}

// =====================================================
// VERIFICACAO DE CONFLITO MOTORISTA/PLACA (AJAX)
// =====================================================
function initConflictCheck() {
    const motoristaSelect = document.getElementById('motorista_id');
    const veiculoSelect = document.getElementById('veiculo_id');
    const dataViagem = document.getElementById('data_viagem');
    const conflictDiv = document.getElementById('conflictAlert');
    const submitBtn = document.getElementById('btnSalvarViagem');

    if (!motoristaSelect || !veiculoSelect || !dataViagem) return;

    function checkConflict() {
        const motorista = motoristaSelect.value;
        const veiculo = veiculoSelect.value;
        const data = dataViagem.value;
        const viagemId = document.getElementById('viagem_id')?.value || '';

        if (!motorista || !veiculo || !data) return;

        fetch(BASE_URL + '/api/checkConflict?motorista_id=' + motorista + 
              '&veiculo_id=' + veiculo + '&data_viagem=' + data + '&viagem_id=' + viagemId)
            .then(r => r.json())
            .then(function(data) {
                if (conflictDiv) {
                    if (data.conflicts && data.conflicts.length > 0) {
                        let html = '';
                        data.conflicts.forEach(function(c) {
                            html += '<div class="conflict-alert mb-2">' +
                                '<i class="fas fa-exclamation-triangle me-2"></i>' + 
                                c.mensagem + '</div>';
                        });
                        conflictDiv.innerHTML = html;
                        conflictDiv.style.display = 'block';
                        if (submitBtn) submitBtn.disabled = true;
                    } else {
                        conflictDiv.innerHTML = '';
                        conflictDiv.style.display = 'none';
                        if (submitBtn) submitBtn.disabled = false;
                    }
                }
            })
            .catch(function() {});
    }

    motoristaSelect.addEventListener('change', checkConflict);
    veiculoSelect.addEventListener('change', checkConflict);
    dataViagem.addEventListener('change', checkConflict);
}

// =====================================================
// PACIENTES DINAMICOS
// =====================================================
function initPacientes() {
    const container = document.getElementById('pacientesContainer');
    const btnAdd = document.getElementById('btnAddPaciente');

    if (!container || !btnAdd) return;

    btnAdd.addEventListener('click', function() {
        const index = container.querySelectorAll('.paciente-row').length;
        addPacienteRow(index);
    });

    container.addEventListener('change', function(e) {
        if (e.target.classList.contains('ac-check')) {
            const row = e.target.closest('.paciente-row');
            const acField = row.querySelector('.ac-field');
            if (acField) {
                acField.style.display = e.target.checked ? 'block' : 'none';
                const nomeAcInput = acField.querySelector('input[name*="[nome_acompanhante]"]');
                const pontoAcInput = acField.querySelector('input[name*="[ponto_espera_acompanhante]"]');
                if (nomeAcInput) {
                    nomeAcInput.required = !!e.target.checked;
                }
                if (pontoAcInput) {
                    pontoAcInput.required = !!e.target.checked;
                }
            }
        }

        if (e.target && e.target.name === 'paciente_principal') {
            syncPacientesPrincipalVisual();
        }
    });

    container.addEventListener('click', function(e) {
        if (e.target.closest('.btn-remove-paciente')) {
            const rows = container.querySelectorAll('.paciente-row');
            const servidoresContainer = document.getElementById('servidoresContainer');
            const servidoresQtd = servidoresContainer ? servidoresContainer.querySelectorAll('.servidor-row').length : 0;

            // Regra: se existir servidor na viagem, permite remover o último paciente.
            if (rows.length > 1 || (rows.length === 1 && servidoresQtd > 0)) {
                e.target.closest('.paciente-row').remove();
                reindexPacientes();
            }
        }
    });

    // Máscara de telefone para pacientes
    container.addEventListener('input', function(e) {
        const target = e.target;
        if (!target.name || target.name.indexOf('[telefone]') === -1) return;
        target.value = formatTelefone(target.value);
    });

    syncPacientesPrincipalVisual();
}

function addPacienteRow(index) {
    const container = document.getElementById('pacientesContainer');
    const html = `
        <div class="paciente-row mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong>Paciente #${index + 1}</strong>
                <div>
                    <label class="form-check-label me-3">
                        <input type="radio" name="paciente_principal" value="${index}" class="form-check-input">
                        Principal
                    </label>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-paciente">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="row g-2">
                <div class="col-md-4">
                    <input type="text" name="pacientes[${index}][nome]" class="form-control" placeholder="Nome do paciente *" required>
                </div>
                <div class="col-md-2">
                    <input type="text" name="pacientes[${index}][cpf_rg]" class="form-control" placeholder="CPF/RG" maxlength="19" inputmode="numeric">
                </div>
                <div class="col-md-2">
                    <input type="text" name="pacientes[${index}][telefone]" class="form-control" placeholder="Telefone *" required maxlength="20" inputmode="tel">
                </div>
                <div class="col-md-2">
                    <input type="time" name="pacientes[${index}][horario_consulta]" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <input type="text" name="pacientes[${index}][ponto_espera]" class="form-control" placeholder="Ponto de espera *" required>
                </div>
                <div class="col-md-4">
                    <input type="text" name="pacientes[${index}][local_consulta]" class="form-control" placeholder="Local da consulta *" required>
                </div>
                <div class="col-md-2">
                    <div class="form-check mt-2">
                        <input type="checkbox" name="pacientes[${index}][tem_acompanhante]" value="1" class="form-check-input ac-check">
                        <label class="form-check-label">AC</label>
                    </div>
                </div>
                <div class="col-md-4 ac-field" style="display:none;">
                    <input type="text" name="pacientes[${index}][nome_acompanhante]" class="form-control" placeholder="Nome do acompanhante">
                    <input type="text"
                           name="pacientes[${index}][ponto_espera_acompanhante]"
                           class="form-control mt-2"
                           placeholder="Ponto de espera do acompanhante *">
                </div>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    const hasPrincipal = !!container.querySelector('input[name="paciente_principal"]:checked');
    if (!hasPrincipal) {
        const addedRow = container.querySelectorAll('.paciente-row')[container.querySelectorAll('.paciente-row').length - 1];
        const radio = addedRow ? addedRow.querySelector('input[name="paciente_principal"]') : null;
        if (radio) radio.checked = true;
    }
    syncPacientesPrincipalVisual();
}

function reindexPacientes() {
    const rows = document.querySelectorAll('.paciente-row');
    rows.forEach(function(row, i) {
        row.querySelector('strong').textContent = 'Paciente #' + (i + 1);
        row.querySelectorAll('input[name], select[name]').forEach(function(input) {
            const name = input.getAttribute('name');
            if (name) {
                input.setAttribute('name', name.replace(/pacientes\[\d+\]/, 'pacientes[' + i + ']'));
            }
        });
        const radio = row.querySelector('input[type=radio]');
        if (radio) radio.value = i;
    });
    if (!document.querySelector('input[name="paciente_principal"]:checked') && rows.length > 0) {
        const firstRadio = rows[0].querySelector('input[name="paciente_principal"]');
        if (firstRadio) firstRadio.checked = true;
    }
    syncPacientesPrincipalVisual();
}

// =====================================================
// SERVIDORES PÚBLICOS DINAMICOS
// =====================================================
function initServidoresPublicos() {
    const container = document.getElementById('servidoresContainer');
    const btnAdd = document.getElementById('btnAddServidorPublico');
    if (!container || !btnAdd) return;

    // Garante índices corretos e um principal marcado ao carregar.
    reindexServidores();

    btnAdd.addEventListener('click', function() {
        const index = container.querySelectorAll('.servidor-row').length;
        addServidorRow(index);
    });

    container.addEventListener('click', function(e) {
        if (e.target.closest('.btn-remove-servidor')) {
            const rowEl = e.target.closest('.servidor-row');
            if (rowEl) {
                rowEl.remove();
                reindexServidores();
            }
        }
    });

    container.addEventListener('change', function(e) {
        if (e.target && e.target.name === 'servidor_principal') {
            syncServidoresPrincipalVisual();
        }
        if (e.target && e.target.classList.contains('servidor-select')) {
            syncServidorSelectExclusivity();
        }
    });

    syncServidorSelectExclusivity();
    syncServidoresPrincipalVisual();
}

function addServidorRow(index) {
    const container = document.getElementById('servidoresContainer');
    const optionsTemplate = document.getElementById('servidores_publicos_options_template');
    if (!container || !optionsTemplate) return;

    const html = `
        <div class="servidor-row mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong>Servidor #${index + 1}</strong>
                <div class="d-flex align-items-center gap-2">
                    <div class="form-check m-0">
                        <input type="radio" class="form-check-input" name="servidor_principal" value="${index}">
                        <label class="form-check-label fw-semibold text-primary">Principal</label>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-servidor">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <div class="row g-2">
                <div class="col-md-4">
                    <select name="servidores[${index}][servidor_id]" class="form-select servidor-select" required>
                        <!-- options serão preenchidas logo abaixo -->
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="servidores[${index}][local_espera]" class="form-control"
                           placeholder="Local de espera *" required>
                </div>
                <div class="col-md-4">
                    <input type="text" name="servidores[${index}][local_reuniao]" class="form-control"
                           placeholder="Local da reunião/resolução *" required>
                </div>
            </div>

            <div class="row g-2 mt-1">
                <div class="col-md-4">
                    <input type="time" name="servidores[${index}][horario_compromisso]" class="form-control" required>
                </div>
                <div class="col-md-8">
                    <input type="text" name="servidores[${index}][resolucao]" class="form-control"
                           placeholder="Resolução do problema (opcional)">
                </div>
            </div>
        </div>`;

    container.insertAdjacentHTML('beforeend', html);

    // Preenche opções do select
    const rows = container.querySelectorAll('.servidor-row');
    const rowEl = rows[rows.length - 1];
    if (rowEl) {
        const select = rowEl.querySelector('select.servidor-select');
        if (select) {
            select.innerHTML = optionsTemplate.innerHTML;
        }
        const hasPrincipal = !!container.querySelector('input[name="servidor_principal"]:checked');
        if (!hasPrincipal) {
            const radio = rowEl.querySelector('input[name="servidor_principal"]');
            if (radio) radio.checked = true;
        }
    }
    syncServidorSelectExclusivity();
    syncServidoresPrincipalVisual();
}

function reindexServidores() {
    const rows = document.querySelectorAll('.servidor-row');
    rows.forEach(function(row, i) {
        row.querySelector('strong').textContent = 'Servidor #' + (i + 1);
        row.querySelectorAll('input[name], select[name]').forEach(function(input) {
            const name = input.getAttribute('name');
            if (name) {
                input.setAttribute('name', name.replace(/servidores\[\d+\]/, 'servidores[' + i + ']'));
            }
        });
        const radio = row.querySelector('input[name="servidor_principal"]');
        if (radio) {
            radio.value = i;
        }
    });

    if (!document.querySelector('input[name="servidor_principal"]:checked') && rows.length > 0) {
        const firstRadio = rows[0].querySelector('input[name="servidor_principal"]');
        if (firstRadio) firstRadio.checked = true;
    }
    syncServidorSelectExclusivity();
    syncServidoresPrincipalVisual();
}

/**
 * Em cada select de servidor, desabilita opções já escolhidas em outra linha (evita duplicata na UI).
 */
function syncServidorSelectExclusivity() {
    const container = document.getElementById('servidoresContainer');
    if (!container) return;
    const selects = Array.from(container.querySelectorAll('select.servidor-select'));
    selects.forEach(function(sel) {
        const myVal = sel.value;
        sel.querySelectorAll('option').forEach(function(opt) {
            const val = opt.value;
            if (!val || val === '0') {
                opt.disabled = false;
                return;
            }
            const takenElsewhere = selects.some(function(other) {
                return other !== sel && other.value === val;
            });
            opt.disabled = takenElsewhere && myVal !== val;
        });
    });
}

function syncPacientesPrincipalVisual() {
    const rows = document.querySelectorAll('.paciente-row');
    rows.forEach(function(row) {
        const radio = row.querySelector('input[name="paciente_principal"]');
        row.classList.toggle('principal', !!(radio && radio.checked));
    });
}

function syncServidoresPrincipalVisual() {
    const rows = document.querySelectorAll('.servidor-row');
    rows.forEach(function(row) {
        const radio = row.querySelector('input[name="servidor_principal"]');
        row.classList.toggle('principal', !!(radio && radio.checked));
    });
}

// =====================================================
// TELEFONE DO MOTORISTA (mesma máscara dos pacientes)
// =====================================================
function initMotoristaTelefone() {
    var tel = document.getElementById('telefone');
    if (!tel) return;
    tel.addEventListener('input', function() {
        this.value = formatTelefone(this.value);
    });
}

// URL base global
var BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '/registro_viagens';
