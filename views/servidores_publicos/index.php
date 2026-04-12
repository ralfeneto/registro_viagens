<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-id-badge me-2"></i>Servidores Públicos</h2>
        <?php if (Auth::isAdmin() || Auth::perfil() === 'sec_agendamento' || Auth::perfil() === 'sec_diaria' || Permissions::canManageByLoginException('servidores_publicos', 'create')): ?>
            <a href="<?= BASE_URL ?>/servidores_publicos/create" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Novo Servidor
            </a>
        <?php endif; ?>
    </div>

    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Nome</th>
                        <th>Telefone</th>
                        <th>Cargo</th>
                        <th>Status</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($servidores)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Nenhum servidor encontrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($servidores as $s): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['nome']) ?></td>
                                <td><?= htmlspecialchars($s['telefone'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($s['cargo'] ?? '-') ?></td>
                                <td>
                                    <?php
                                        $statusLabel = STATUS_MOTORISTA[$s['status']] ?? $s['status'];
                                        $statusColors = [
                                            'ativo'      => 'success',
                                            'desativado' => 'danger',
                                            'ferias'     => 'warning',
                                        ];
                                        $cor = $statusColors[$s['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $cor ?>"><?= htmlspecialchars($statusLabel) ?></span>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/servidores_publicos/view/<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary" title="Visualizar">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if (Auth::isAdmin()): ?>
                                        <a href="<?= BASE_URL ?>/servidores_publicos/edit/<?= $s['id'] ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>/servidores_publicos/delete/<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger" title="Excluir"
                                           onclick="return confirm('Tem certeza que deseja excluir este servidor público?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php elseif (Auth::perfil() === 'sec_agendamento' || Auth::perfil() === 'sec_diaria' || Permissions::canManageByLoginException('servidores_publicos', 'edit')): ?>
                                        <a href="<?= BASE_URL ?>/servidores_publicos/edit/<?= $s['id'] ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                            <i class="fas fa-edit"></i>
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
</div>

