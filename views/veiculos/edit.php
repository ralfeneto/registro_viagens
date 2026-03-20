<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-edit me-2"></i>Editar Veículo</h2>
        <a href="<?= BASE_URL ?>/veiculos" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Voltar
        </a>
    </div>

    <?php
    $oldModelo = Flash::old('modelo', $veiculo['modelo']);
    $oldPlaca = Flash::old('placa', $veiculo['placa']);
    $oldKmAtual = Flash::old('km_atual', $veiculo['km_atual']);
    $oldTipo = Flash::old('tipo', $veiculo['tipo']);
    $oldStatus = Flash::old('status', $veiculo['status']);
    ?>
    <div class="form-container">
        <form method="POST" action="<?= BASE_URL ?>/veiculos/update/<?= $veiculo['id'] ?>">
            <?= Auth::csrfField() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="modelo" class="form-label fw-bold">Modelo <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="modelo" name="modelo" required
                           value="<?= htmlspecialchars($oldModelo) ?>"
                           placeholder="Ex: Fiat Uno, Sprinter...">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="placa" class="form-label fw-bold">Placa <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="placa" name="placa" required
                           value="<?= htmlspecialchars($oldPlaca) ?>"
                           placeholder="Ex: ABC-1234" style="text-transform: uppercase;">
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="km_atual" class="form-label fw-bold">Km Atual <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="km_atual" name="km_atual" required
                           step="0.1" min="0" value="<?= htmlspecialchars($oldKmAtual) ?>"
                           placeholder="0.0">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="tipo" class="form-label fw-bold">Tipo <span class="text-danger">*</span></label>
                    <?php if (!empty($forcarAmbulancia)): ?>
                        <input type="hidden" name="tipo" value="ambulancia">
                        <input type="text" class="form-control bg-light" readonly value="<?= htmlspecialchars(TIPOS_VEICULO['ambulancia']) ?> (fixo)">
                    <?php elseif (!empty($forcarCarroVan)): ?>
                        <select class="form-select" id="tipo" name="tipo" required>
                            <option value="">Selecione...</option>
                            <option value="carro" <?= $oldTipo === 'carro' ? 'selected' : '' ?>><?= htmlspecialchars(TIPOS_VEICULO['carro']) ?></option>
                            <option value="van" <?= $oldTipo === 'van' ? 'selected' : '' ?>><?= htmlspecialchars(TIPOS_VEICULO['van']) ?></option>
                        </select>
                    <?php else: ?>
                    <select class="form-select" id="tipo" name="tipo" required>
                        <option value="">Selecione...</option>
                        <?php foreach (TIPOS_VEICULO as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $oldTipo === $key ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="">Selecione...</option>
                        <?php foreach (STATUS_VEICULO as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $oldStatus === $key ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
                <a href="<?= BASE_URL ?>/veiculos" class="btn btn-secondary">
                    <i class="fas fa-times me-1"></i>Voltar
                </a>
            </div>
        </form>
    </div>
</div>
