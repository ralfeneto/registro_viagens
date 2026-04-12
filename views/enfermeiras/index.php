<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-user-nurse me-2"></i>Enfermeiras</h2>
        <?php if (Auth::isAdmin() || Auth::perfil() === 'sec_ambulancia' || Permissions::canManageByLoginException('enfermeiras', 'create')): ?>
            <a href="<?= BASE_URL ?>/enfermeiras/create" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Nova Enfermeira
            </a>
        <?php endif; ?>
    </div>

    <?php if (empty($enfermeiras)): ?>
        <div class="alert alert-warning">
            <i class="fas fa-info-circle me-2"></i>
            Nenhuma enfermeira cadastrada.
        </div>
    <?php endif; ?>

    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Nome</th>
                        <th>Tipo Profissional</th>
                        <th>Telefone</th>
                        <th>Status</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($enfermeiras)): ?>
                    <?php foreach ($enfermeiras as $e): ?>
                        <tr>
                            <td><?= htmlspecialchars($e['nome']) ?></td>
                            <td><?php
                                $tpKey = $e['tipo_profissional'] ?? ($e['categoria'] ?? 'enfermeira');
                                echo htmlspecialchars(TIPO_PROFISSIONAL_ENFERMEIRA[$tpKey] ?? CATEGORIA_ENFERMEIRA[$tpKey] ?? $tpKey);
                            ?></td>
                            <td><?= htmlspecialchars($e['telefone'] ?? '-') ?></td>
                            <td>
                                <?php
                                    $statusCores = [
                                        'ativo' => 'success',
                                        'desativado' => 'danger',
                                        'ferias' => 'warning',
                                    ];
                                    $cor = $statusCores[$e['status']] ?? 'secondary';
                                    $label = $e['status'];
                                ?>
                                <span class="badge bg-<?= $cor ?>"><?= htmlspecialchars($label) ?></span>
                            </td>
                            <td class="text-center">
                                <a href="<?= BASE_URL ?>/enfermeiras/view/<?= (int) $e['id'] ?>" class="btn btn-sm btn-outline-primary" title="Visualizar">
                                    <i class="fas fa-eye"></i>
                                </a>

                                <?php if (Auth::isAdmin() || Auth::perfil() === 'sec_ambulancia' || Permissions::canManageByLoginException('enfermeiras', 'edit')): ?>
                                    <a href="<?= BASE_URL ?>/enfermeiras/edit/<?= (int) $e['id'] ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                <?php endif; ?>

                                <?php if (Auth::isAdmin()): ?>
                                    <a href="<?= BASE_URL ?>/enfermeiras/delete/<?= (int) $e['id'] ?>" class="btn btn-sm btn-outline-danger" title="Excluir"
                                       onclick="return confirm('Tem certeza que deseja excluir esta enfermeira?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Nenhuma enfermeira encontrada.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

