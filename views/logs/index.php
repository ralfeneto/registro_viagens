<div class="container-fluid p-4">
    <div class="page-header mb-4">
        <h4><i class="fas fa-clipboard-list me-2"></i>Logs do Sistema</h4>
    </div>

    <!-- Filtros -->
    <div class="table-container mb-4">
        <form method="GET" action="<?= BASE_URL ?>/logs" class="row g-3">
            <input type="hidden" name="r" value="logs">
            <div class="col-md-2">
                <label class="form-label small fw-bold">Usuário</label>
                <select name="usuario_id" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($usuarios as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= ($filters['usuario_id'] ?? '') == $u['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Ação</label>
                <select name="acao" class="form-select">
                    <option value="">Todas</option>
                    <option value="criar" <?= ($filters['acao'] ?? '') === 'criar' ? 'selected' : '' ?>>Criar</option>
                    <option value="editar" <?= ($filters['acao'] ?? '') === 'editar' ? 'selected' : '' ?>>Editar</option>
                    <option value="excluir" <?= ($filters['acao'] ?? '') === 'excluir' ? 'selected' : '' ?>>Excluir</option>
                    <option value="login" <?= ($filters['acao'] ?? '') === 'login' ? 'selected' : '' ?>>Login</option>
                    <option value="logout" <?= ($filters['acao'] ?? '') === 'logout' ? 'selected' : '' ?>>Logout</option>
                    <option value="status_change" <?= ($filters['acao'] ?? '') === 'status_change' ? 'selected' : '' ?>>Mudança Status</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Tabela</label>
                <select name="tabela" class="form-select">
                    <option value="">Todas</option>
                    <option value="usuarios" <?= ($filters['tabela'] ?? '') === 'usuarios' ? 'selected' : '' ?>>Usuários</option>
                    <option value="veiculos" <?= ($filters['tabela'] ?? '') === 'veiculos' ? 'selected' : '' ?>>Veículos</option>
                    <option value="motoristas" <?= ($filters['tabela'] ?? '') === 'motoristas' ? 'selected' : '' ?>>Motoristas</option>
                    <option value="viagens" <?= ($filters['tabela'] ?? '') === 'viagens' ? 'selected' : '' ?>>Viagens</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">De</label>
                <input type="date" name="data_inicio" class="form-control" value="<?= htmlspecialchars($filters['data_inicio'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Até</label>
                <input type="date" name="data_fim" class="form-control" value="<?= htmlspecialchars($filters['data_fim'] ?? '') ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2"><i class="fas fa-search"></i></button>
                <a href="<?= BASE_URL ?>/logs" class="btn btn-outline-secondary"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>

    <!-- Tabela de Logs -->
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>Data/Hora</th>
                        <th>Usuário</th>
                        <th>Ação</th>
                        <th>Tabela</th>
                        <th>Registro</th>
                        <th>IP</th>
                        <th>Detalhes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Nenhum log encontrado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="small"><?= date('d/m/Y H:i:s', strtotime($l['created_at'])) ?></td>
                                <td><?= htmlspecialchars($l['usuario_nome'] ?? 'Sistema') ?></td>
                                <td>
                                    <?php
                                    $acaoCores = [
                                        'criar' => 'success', 'editar' => 'info', 'excluir' => 'danger',
                                        'login' => 'primary', 'logout' => 'secondary', 'status_change' => 'warning'
                                    ];
                                    $cor = $acaoCores[$l['acao']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $cor ?>"><?= ucfirst($l['acao']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($l['tabela'] ?? '-') ?></td>
                                <td><?= $l['registro_id'] ?? '-' ?></td>
                                <td class="small"><?= htmlspecialchars($l['ip_address'] ?? '-') ?></td>
                                <td>
                                    <?php if ($l['dados_novos'] || $l['dados_anteriores']): ?>
                                        <button class="btn btn-sm btn-outline-info" data-bs-toggle="modal" 
                                                data-bs-target="#logModal<?= $l['id'] ?>">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
                                        <!-- Modal -->
                                        <div class="modal fade" id="logModal<?= $l['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Detalhes do Log #<?= $l['id'] ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <?php if ($l['dados_anteriores']): ?>
                                                            <h6>Dados Anteriores:</h6>
                                                            <pre class="bg-light p-2 rounded small"><?= htmlspecialchars(json_encode(json_decode($l['dados_anteriores']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                                        <?php endif; ?>
                                                        <?php if ($l['dados_novos']): ?>
                                                            <h6>Dados Novos:</h6>
                                                            <pre class="bg-light p-2 rounded small"><?= htmlspecialchars(json_encode(json_decode($l['dados_novos']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
