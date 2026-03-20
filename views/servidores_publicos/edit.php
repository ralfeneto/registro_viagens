<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-edit me-2"></i>Editar Servidor Público</h2>
        <a href="<?= BASE_URL ?>/servidores_publicos" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Voltar
        </a>
    </div>

    <div class="form-container">
        <?php
        $oldNome = Flash::old('nome', $servidor['nome']);
        $oldTelefone = Flash::old('telefone', $servidor['telefone'] ?? '');
        $oldCargo = Flash::old('cargo', $servidor['cargo'] ?? '');
        $oldStatus = Flash::old('status', $servidor['status']);
        ?>

        <form method="POST" action="<?= BASE_URL ?>/servidores_publicos/update/<?= (int) $servidor['id'] ?>">
            <?= Auth::csrfField() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nome" class="form-label fw-bold">Nome <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nome" name="nome" required
                           value="<?= htmlspecialchars($oldNome) ?>" placeholder="Nome completo do servidor">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="telefone" class="form-label fw-bold">Telefone <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="telefone" name="telefone"
                           value="<?= htmlspecialchars($oldTelefone) ?>" placeholder="(00) 00000-0000"
                           maxlength="20" inputmode="tel" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8 mb-3">
                    <label for="cargo" class="form-label fw-bold">Cargo <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="cargo" name="cargo" required
                           value="<?= htmlspecialchars($oldCargo) ?>" placeholder="Ex.: Técnico de Saúde">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="">Selecione...</option>
                        <?php foreach (['ativo' => STATUS_MOTORISTA['ativo'], 'desativado' => STATUS_MOTORISTA['desativado']] as $key => $label): ?>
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
                <a href="<?= BASE_URL ?>/servidores_publicos" class="btn btn-secondary">
                    <i class="fas fa-times me-1"></i>Cancelar
                </a>
            </div>
        </form>
    </div>
</div>

