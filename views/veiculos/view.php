<div class="container-fluid p-4">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <h4><i class="fas fa-car me-2"></i>Veículo: <?= htmlspecialchars($veiculo['modelo']) ?></h4>
        <div class="d-flex gap-2">
            <?php if (Auth::isAdmin()): ?>
                <a href="<?= BASE_URL ?>/veiculos/edit/<?= $veiculo['id'] ?>" class="btn btn-info">
                    <i class="fas fa-edit me-1"></i>Editar
                </a>
                <a href="<?= BASE_URL ?>/veiculos/delete/<?= $veiculo['id'] ?>" class="btn btn-outline-danger"
                   onclick="return confirm('Tem certeza que deseja excluir este veículo?')">
                    <i class="fas fa-trash me-1"></i>Excluir
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/veiculos" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Voltar
            </a>
        </div>
    </div>

    <div class="form-container">
        <h5 class="form-section-title"><i class="fas fa-info-circle me-2"></i>Dados do Veículo</h5>
        <div class="row">
            <div class="col-md-6">
                <table class="table table-sm">
                    <tr><th width="40%">Modelo</th><td><?= htmlspecialchars($veiculo['modelo']) ?></td></tr>
                    <tr><th>Placa</th><td><strong><?= htmlspecialchars($veiculo['placa']) ?></strong></td></tr>
                    <tr><th>KM Atual</th><td><?= number_format($veiculo['km_atual'], 1, ',', '.') ?></td></tr>
                    <tr><th>Tipo</th><td><?= TIPOS_VEICULO[$veiculo['tipo']] ?? $veiculo['tipo'] ?></td></tr>
                    <tr><th>Status</th><td>
                        <?php
                        $statusCores = ['disponivel' => 'success', 'em_viagem' => 'warning', 'manutencao' => 'info', 'inativo' => 'secondary'];
                        ?>
                        <span class="badge bg-<?= $statusCores[$veiculo['status']] ?? 'secondary' ?>">
                            <?= STATUS_VEICULO[$veiculo['status']] ?? $veiculo['status'] ?>
                        </span>
                    </td></tr>
                    <tr><th>Cadastrado em</th><td><?= date('d/m/Y H:i', strtotime($veiculo['created_at'])) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>
