<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-car me-2"></i>Veículos</h2>
        <?php if (Auth::isAdmin() || Auth::perfil() === 'sec_ambulancia' || Auth::perfil() === 'sec_agendamento'): ?>
            <a href="<?= BASE_URL ?>/veiculos/create" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Novo Veículo<?= Auth::perfil() === 'sec_ambulancia' ? ' (Ambulância)' : (Auth::perfil() === 'sec_agendamento' ? ' (Carro/Van)' : '') ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Modelo</th>
                        <th>Placa</th>
                        <th>Km Atual</th>
                        <th>Tipo</th>
                        <th>Status</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($veiculos)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Nenhum veículo encontrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($veiculos as $v): ?>
                            <tr>
                                <td><?= htmlspecialchars($v['modelo']) ?></td>
                                <td><strong><?= htmlspecialchars($v['placa']) ?></strong></td>
                                <td><?= number_format($v['km_atual'], 1, ',', '.') ?> km</td>
                                <td><?= htmlspecialchars(TIPOS_VEICULO[$v['tipo']] ?? $v['tipo']) ?></td>
                                <td>
                                    <?php
                                        $statusInfo = STATUS_VEICULO[$v['status']] ?? $v['status'];
                                        $statusColors = [
                                            'disponivel' => 'success',
                                            'em_viagem'  => 'warning',
                                            'manutencao' => 'info',
                                            'inativo'    => 'secondary',
                                        ];
                                        $cor = $statusColors[$v['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $cor ?>"><?= htmlspecialchars($statusInfo) ?></span>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/veiculos/view/<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary" title="Visualizar">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if (Auth::isAdmin()): ?>
                                        <a href="<?= BASE_URL ?>/veiculos/edit/<?= $v['id'] ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>/veiculos/delete/<?= $v['id'] ?>" class="btn btn-sm btn-outline-danger" title="Excluir"
                                           onclick="return confirm('Tem certeza que deseja excluir este veículo?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php elseif (Auth::perfil() === 'sec_ambulancia' && $v['tipo'] === 'ambulancia'): ?>
                                        <a href="<?= BASE_URL ?>/veiculos/edit/<?= $v['id'] ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php elseif (Auth::perfil() === 'sec_agendamento' && in_array($v['tipo'], ['carro', 'van'], true)): ?>
                                        <a href="<?= BASE_URL ?>/veiculos/edit/<?= $v['id'] ?>" class="btn btn-sm btn-outline-warning" title="Editar (manutenção/desativar)">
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
