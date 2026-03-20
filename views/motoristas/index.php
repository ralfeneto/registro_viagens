<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-id-card me-2"></i>Motoristas</h2>
        <?php if (Auth::isAdmin() || Auth::perfil() === 'sec_ambulancia' || Auth::perfil() === 'sec_agendamento'): ?>
            <a href="<?= BASE_URL ?>/motoristas/create" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Novo Motorista<?= Auth::perfil() === 'sec_ambulancia' ? ' (Ambulância)' : (Auth::perfil() === 'sec_agendamento' ? ' (Agenda)' : '') ?>
            </a>
        <?php endif; ?>
    </div>

    <?php if (Auth::perfil() === 'sec_ambulancia' && empty($motoristas)): ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Nenhum motorista de ambulância listado. Se a base ainda não tem a coluna <code>apenas_ambulancia</code>, execute o script
            <code>database/migration_apenas_ambulancia.sql</code> no MySQL e cadastre os motoristas em <strong>Novo Motorista (Ambulância)</strong>.
        </div>
    <?php endif; ?>

    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Nome</th>
                        <th>Telefone</th>
                        <th>Categoria CNH</th>
                        <th>Viaja</th>
                        <th>Status</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($motoristas)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Nenhum motorista encontrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($motoristas as $m): ?>
                            <tr>
                                <td><?= htmlspecialchars($m['nome']) ?></td>
                                <td><?= htmlspecialchars($m['telefone'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($m['carteira_categoria'] ?? '-') ?></td>
                                <td>
                                    <?php if (!empty($m['viaja'])): ?>
                                        <span class="badge bg-success">Sim</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Não</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                        $statusLabel = STATUS_MOTORISTA[$m['status']] ?? $m['status'];
                                        $statusColors = [
                                            'ativo'      => 'success',
                                            'desativado' => 'danger',
                                            'ferias'     => 'warning',
                                        ];
                                        $cor = $statusColors[$m['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $cor ?>"><?= htmlspecialchars($statusLabel) ?></span>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/motoristas/view/<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary" title="Visualizar">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if (Auth::isAdmin()): ?>
                                        <a href="<?= BASE_URL ?>/motoristas/edit/<?= $m['id'] ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>/motoristas/delete/<?= $m['id'] ?>" class="btn btn-sm btn-outline-danger" title="Excluir"
                                           onclick="return confirm('Tem certeza que deseja excluir este motorista?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php elseif (Auth::perfil() === 'sec_ambulancia' && !empty($m['apenas_ambulancia'])): ?>
                                        <a href="<?= BASE_URL ?>/motoristas/edit/<?= $m['id'] ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php elseif (Auth::perfil() === 'sec_agendamento' && empty($m['apenas_ambulancia'])): ?>
                                        <a href="<?= BASE_URL ?>/motoristas/edit/<?= $m['id'] ?>" class="btn btn-sm btn-outline-warning" title="Editar (férias/desativar)">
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
