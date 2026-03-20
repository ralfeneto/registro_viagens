<div class="container-fluid p-4">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4><i class="fas fa-route me-2"></i>Viagens</h4>
        </div>
        <?php if (Permissions::canEditViagem() && Auth::perfil() !== 'sec_diaria'): ?>
            <a href="<?= BASE_URL ?>/viagens/create" class="btn btn-success btn-lg">
                <i class="fas fa-plus me-2"></i>Nova Viagem
            </a>
        <?php endif; ?>
    </div>

    <!-- Filtros -->
    <div class="table-container mb-4">
        <form method="GET" action="<?= BASE_URL ?>/viagens" class="row g-3">
            <input type="hidden" name="r" value="viagens">
            <div class="col-md-2">
                <label class="form-label small fw-bold">Protocolo</label>
                <input type="text" name="protocolo" class="form-control" 
                       value="<?= htmlspecialchars($filters['protocolo'] ?? '') ?>" placeholder="VG-...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Status</label>
                <select name="status" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach (STATUS_VIAGEM as $key => $s): ?>
                        <?php if (!Auth::isAdmin() && $key === 'liberada') continue; ?>
                        <option value="<?= $key ?>" <?= ($filters['status'] ?? '') === $key ? 'selected' : '' ?>>
                            <?= $s['label'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Data Início</label>
                <input type="date" name="data_inicio" class="form-control" value="<?= htmlspecialchars($filters['data_inicio'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Data Fim</label>
                <input type="date" name="data_fim" class="form-control" value="<?= htmlspecialchars($filters['data_fim'] ?? '') ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2"><i class="fas fa-search"></i> Filtrar</button>
                <a href="<?= BASE_URL ?>/viagens" class="btn btn-outline-secondary"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>

    <?php
    $ehCintia = Auth::perfil() === 'sec_diaria';
    $listaPendentes = $ehCintia ? ($viagensPendentesCintia ?? []) : [];
    $listaConcluidas = $ehCintia ? ($viagensConcluidasCintia ?? []) : [];
    $listaGeral = $ehCintia ? [] : $viagens;
    ?>

    <?php if ($ehCintia): ?>
        <!-- Sec. Diária: Viagens aguardando fechamento (em cima) -->
        <div class="table-container mb-4">
            <h5 class="text-primary mb-3"><i class="fas fa-clock me-2"></i>Viagens aguardando seu fechamento</h5>
            <p class="text-muted small mb-2">Preencha status, horário de retorno real, KM final e diária (quando finalizada). Ao salvar, defina o status para dar a cartada final.</p>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Protocolo</th>
                            <th>Data</th>
                            <th>Motorista</th>
                            <th>Destino</th>
                            <th>Veículo</th>
                            <th>Placa</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listaPendentes)): ?>
                            <tr><td colspan="8" class="text-center text-muted py-4">Nenhuma viagem aguardando fechamento.</td></tr>
                        <?php else: ?>
                            <?php foreach ($listaPendentes as $v): ?>
                                <?php $status = STATUS_VIAGEM[$v['status']] ?? ['label' => $v['status'], 'cor' => 'secondary']; ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($v['protocolo']) ?></strong></td>
                                    <td><?= date('d/m/Y', strtotime($v['data_viagem'])) ?></td>
                                    <td><?= htmlspecialchars($v['motorista_nome'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars(mb_strimwidth($v['destino'], 0, 40, '...')) ?></td>
                                    <td><?= htmlspecialchars($v['modelo'] ?? '-') ?></td>
                                    <td><strong><?= htmlspecialchars($v['placa'] ?? '-') ?></strong></td>
                                    <td><span class="badge badge-<?= $v['status'] ?>"><?= $status['label'] ?></span></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/viagens/view/<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary btn-action" title="Visualizar"><i class="fas fa-eye"></i></a>
                                        <a href="<?= BASE_URL ?>/viagens/edit/<?= $v['id'] ?>" class="btn btn-sm btn-outline-info btn-action" title="Fechar / Editar"><i class="fas fa-edit"></i></a>
                                        <?php if (($v['veiculo_tipo'] ?? '') === 'ambulancia'): ?>
                                            <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($v['protocolo']) ?>?papel=motorista" class="btn btn-sm btn-outline-danger btn-action" title="PDF Motorista" target="_blank"><i class="fas fa-file-pdf"></i></a>
                                            <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($v['protocolo']) ?>?papel=enfermeira" class="btn btn-sm btn-outline-secondary btn-action" title="PDF Enfermeira" target="_blank"><i class="fas fa-file-medical"></i></a>
                                        <?php else: ?>
                                            <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($v['protocolo']) ?>" class="btn btn-sm btn-outline-danger btn-action" title="PDF Motorista" target="_blank"><i class="fas fa-file-pdf"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sec. Diária: Viagens já fechadas (embaixo) -->
        <div class="table-container">
            <h5 class="text-secondary mb-3"><i class="fas fa-check-circle me-2"></i>Viagens já fechadas</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Protocolo</th>
                            <th>Data</th>
                            <th>Motorista</th>
                            <th>Destino</th>
                            <th>Veículo</th>
                            <th>Placa</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listaConcluidas)): ?>
                            <tr><td colspan="8" class="text-center text-muted py-4">Nenhuma viagem fechada no período.</td></tr>
                        <?php else: ?>
                            <?php foreach ($listaConcluidas as $v): ?>
                                <?php $status = STATUS_VIAGEM[$v['status']] ?? ['label' => $v['status'], 'cor' => 'secondary']; ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($v['protocolo']) ?></strong></td>
                                    <td><?= date('d/m/Y', strtotime($v['data_viagem'])) ?></td>
                                    <td><?= htmlspecialchars($v['motorista_nome'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars(mb_strimwidth($v['destino'], 0, 40, '...')) ?></td>
                                    <td><?= htmlspecialchars($v['modelo'] ?? '-') ?></td>
                                    <td><strong><?= htmlspecialchars($v['placa'] ?? '-') ?></strong></td>
                                    <td><span class="badge badge-<?= $v['status'] ?>"><?= $status['label'] ?></span></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/viagens/view/<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary btn-action" title="Visualizar"><i class="fas fa-eye"></i></a>
                                        <a href="<?= BASE_URL ?>/viagens/edit/<?= $v['id'] ?>" class="btn btn-sm btn-outline-info btn-action" title="Editar"><i class="fas fa-edit"></i></a>
                                        <?php if (($v['veiculo_tipo'] ?? '') === 'ambulancia'): ?>
                                            <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($v['protocolo']) ?>?papel=motorista" class="btn btn-sm btn-outline-danger btn-action" title="PDF Motorista" target="_blank"><i class="fas fa-file-pdf"></i></a>
                                            <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($v['protocolo']) ?>?papel=enfermeira" class="btn btn-sm btn-outline-secondary btn-action" title="PDF Enfermeira" target="_blank"><i class="fas fa-file-medical"></i></a>
                                        <?php else: ?>
                                            <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($v['protocolo']) ?>" class="btn btn-sm btn-outline-danger btn-action" title="PDF Motorista" target="_blank"><i class="fas fa-file-pdf"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <!-- Demais perfis: tabela única -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Protocolo</th>
                            <th>Data</th>
                            <th>Motorista</th>
                            <th>Destino</th>
                            <th>Veículo</th>
                            <th>Placa</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($viagens)): ?>
                            <tr><td colspan="8" class="text-center text-muted py-4">Nenhuma viagem encontrada.</td></tr>
                        <?php else: ?>
                            <?php foreach ($viagens as $v): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($v['protocolo']) ?></strong></td>
                                    <td><?= date('d/m/Y', strtotime($v['data_viagem'])) ?></td>
                                    <td><?= htmlspecialchars($v['motorista_nome'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars(mb_strimwidth($v['destino'], 0, 40, '...')) ?></td>
                                    <td><?= htmlspecialchars($v['modelo'] ?? '-') ?></td>
                                    <td><strong><?= htmlspecialchars($v['placa'] ?? '-') ?></strong></td>
                                    <td>
                                        <?php $status = STATUS_VIAGEM[$v['status']] ?? ['label' => $v['status'], 'cor' => 'secondary']; ?>
                                        <span class="badge badge-<?= $v['status'] ?>"><?= $status['label'] ?></span>
                                    </td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/viagens/view/<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary btn-action" title="Visualizar">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (Permissions::canEditViagem()): ?>
                                            <a href="<?= BASE_URL ?>/viagens/edit/<?= $v['id'] ?>" class="btn btn-sm btn-outline-info btn-action" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (($v['veiculo_tipo'] ?? '') === 'ambulancia'): ?>
                                            <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($v['protocolo']) ?>?papel=motorista" class="btn btn-sm btn-outline-danger btn-action" title="PDF Motorista" target="_blank">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                            <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($v['protocolo']) ?>?papel=enfermeira" class="btn btn-sm btn-outline-secondary btn-action" title="PDF Enfermeira" target="_blank">
                                                <i class="fas fa-file-medical"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= BASE_URL ?>/pdf/protocolo/<?= rawurlencode($v['protocolo']) ?>" class="btn btn-sm btn-outline-danger btn-action" title="PDF Motorista" target="_blank">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (Auth::isAdmin()): ?>
                                            <a href="<?= BASE_URL ?>/viagens/delete/<?= $v['id'] ?>" class="btn btn-sm btn-outline-danger btn-action" 
                                               onclick="return confirm('Tem certeza que deseja EXCLUIR esta viagem?')" title="Excluir">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
