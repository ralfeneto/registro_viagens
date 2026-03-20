<div class="container-fluid p-4">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <h4><i class="fas fa-id-badge me-2"></i>Servidor: <?= htmlspecialchars($servidor['nome']) ?></h4>
        <div class="d-flex gap-2">
            <?php if (Auth::isAdmin()): ?>
                <a href="<?= BASE_URL ?>/servidores_publicos/edit/<?= (int) $servidor['id'] ?>" class="btn btn-info">
                    <i class="fas fa-edit me-1"></i>Editar
                </a>
                <a href="<?= BASE_URL ?>/servidores_publicos/delete/<?= (int) $servidor['id'] ?>" class="btn btn-outline-danger"
                   onclick="return confirm('Tem certeza que deseja excluir este servidor público?')">
                    <i class="fas fa-trash me-1"></i>Excluir
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/servidores_publicos/edit/<?= (int) $servidor['id'] ?>" class="btn btn-outline-info">
                    <i class="fas fa-edit me-1"></i>Editar
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/servidores_publicos" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Voltar
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="form-container">
                <h5 class="form-section-title"><i class="fas fa-info-circle me-2"></i>Dados do Servidor</h5>
                <table class="table table-sm">
                    <tr><th width="40%">Nome</th><td><strong><?= htmlspecialchars($servidor['nome']) ?></strong></td></tr>
                    <tr><th>Telefone</th><td><?= htmlspecialchars($servidor['telefone'] ?? '-') ?></td></tr>
                    <tr><th>Cargo</th><td><?= htmlspecialchars($servidor['cargo'] ?? '-') ?></td></tr>
                    <tr><th>Status</th>
                        <td>
                            <?php
                                $statusCores = ['ativo' => 'success', 'desativado' => 'danger', 'ferias' => 'warning'];
                                $cor = $statusCores[$servidor['status']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $cor ?>">
                                <?= STATUS_MOTORISTA[$servidor['status']] ?? $servidor['status'] ?>
                            </span>
                        </td>
                    </tr>
                    <tr><th>Cadastrado em</th><td><?= date('d/m/Y H:i', strtotime($servidor['created_at'])) ?></td></tr>
                </table>
            </div>
        </div>

        <div class="col-md-7">
            <div class="table-container">
                <h5 class="form-section-title"><i class="fas fa-route me-2"></i>Histórico de Viagens</h5>
                <?php if (!empty($viagens)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Protocolo</th>
                                    <th>Data</th>
                                    <th>Destino</th>
                                    <th>Placa</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($viagens as $v): ?>
                                    <tr>
                                        <td><a href="<?= BASE_URL ?>/viagens/view/<?= (int) $v['id'] ?>"><?= htmlspecialchars($v['protocolo']) ?></a></td>
                                        <td><?= date('d/m/Y', strtotime($v['data_viagem'])) ?></td>
                                        <td><?= htmlspecialchars(mb_strimwidth($v['destino'], 0, 30, '...')) ?></td>
                                        <td><?= htmlspecialchars($v['placa'] ?? '-') ?></td>
                                        <td><span class="badge badge-<?= $v['status'] ?>"><?= STATUS_VIAGEM[$v['status']]['label'] ?? $v['status'] ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-3">Nenhuma viagem registrada para este servidor.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

