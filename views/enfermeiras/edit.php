<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-edit me-2"></i>Editar Enfermeira</h2>
        <a href="<?= BASE_URL ?>/enfermeiras" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>Voltar
        </a>
    </div>

    <?php
        $oldNome = Flash::old('nome', $enfermeira['nome']);
        $oldTelefone = Flash::old('telefone', $enfermeira['telefone'] ?? '');
        $oldTipoProfissional = Flash::old(
            'tipo_profissional',
            $enfermeira['tipo_profissional'] ?? ($enfermeira['categoria'] ?? 'enfermeira')
        );
        $oldStatus = Flash::old('status', $enfermeira['status']);

            // Compatibilidade: valores antigos podem vir como "tecnica_enfermagem".
            if ($oldTipoProfissional === 'tecnica_enfermagem') {
                $oldTipoProfissional = 'tecnica';
            }
    ?>

    <div class="form-container">
        <form method="POST" action="<?= BASE_URL ?>/enfermeiras/update/<?= (int) $enfermeira['id'] ?>">
            <?= Auth::csrfField() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nome" class="form-label fw-bold">Nome <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nome" name="nome" required
                           value="<?= htmlspecialchars($oldNome) ?>"
                           placeholder="Nome completo da enfermeira">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="telefone" class="form-label fw-bold">Telefone</label>
                    <input type="text" class="form-control" id="telefone" name="telefone"
                           value="<?= htmlspecialchars($oldTelefone) ?>"
                           placeholder="(00) 00000-0000" maxlength="20" inputmode="tel">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="tipo_profissional" class="form-label fw-bold">Tipo Profissional <span class="text-danger">*</span></label>
                    <select class="form-select" id="tipo_profissional" name="tipo_profissional" required>
                        <?php foreach (TIPO_PROFISSIONAL_ENFERMEIRA as $val => $label): ?>
                            <option value="<?= htmlspecialchars($val) ?>" <?= $oldTipoProfissional === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="ativo" <?= $oldStatus === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                        <option value="desativado" <?= $oldStatus === 'desativado' ? 'selected' : '' ?>>Desativado</option>
                        <option value="ferias" <?= $oldStatus === 'ferias' ? 'selected' : '' ?>>Férias</option>
                    </select>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
                <a href="<?= BASE_URL ?>/enfermeiras" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>Cancelar
                </a>
            </div>
        </form>
    </div>
</div>

