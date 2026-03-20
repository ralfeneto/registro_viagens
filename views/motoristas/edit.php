<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-edit me-2"></i>Editar Motorista</h2>
        <a href="<?= BASE_URL ?>/motoristas" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Voltar
        </a>
    </div>

    <?php
    $oldNome = Flash::old('nome', $motorista['nome']);
    $oldTelefone = Flash::old('telefone', $motorista['telefone'] ?? '');
    $oldCarteira = Flash::old('carteira_categoria', $motorista['carteira_categoria'] ?? '');
    $oldStatus = Flash::old('status', $motorista['status']);
    $oldViaja = Flash::old('viaja');
    $viajaChecked = (isset($_SESSION['old_input']) ? ($oldViaja !== null && $oldViaja !== '') : !empty($motorista['viaja'])) ? 'checked' : '';
    $oldApenasAmb = Flash::old('apenas_ambulancia');
    $apenasAmbChecked = (isset($_SESSION['old_input']) ? ($oldApenasAmb !== null && $oldApenasAmb !== '') : !empty($motorista['apenas_ambulancia'])) ? 'checked' : '';
    ?>
    <div class="form-container">
        <form method="POST" action="<?= BASE_URL ?>/motoristas/update/<?= $motorista['id'] ?>">
            <?= Auth::csrfField() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nome" class="form-label fw-bold">Nome <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nome" name="nome" required
                           value="<?= htmlspecialchars($oldNome) ?>"
                           placeholder="Nome completo do motorista">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="telefone" class="form-label fw-bold">Telefone</label>
                    <input type="text" class="form-control" id="telefone" name="telefone"
                           value="<?= htmlspecialchars($oldTelefone) ?>"
                           placeholder="(00) 00000-0000" maxlength="20" inputmode="tel">
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="carteira_categoria" class="form-label fw-bold">Categoria CNH <span class="text-danger">*</span></label>
                    <select class="form-select" id="carteira_categoria" name="carteira_categoria" required>
                        <option value="">Selecione...</option>
                        <?php
                        $categorias = ['A','B','C','D','E','AB','AC','AD','AE'];
                        foreach ($categorias as $cat):
                        ?>
                            <option value="<?= $cat ?>" <?= $oldCarteira === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="">Selecione...</option>
                        <?php foreach (STATUS_MOTORISTA as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $oldStatus === $key ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="viaja" name="viaja" value="1" <?= $viajaChecked ?>>
                        <label class="form-check-label fw-bold" for="viaja">Disponível para viagens</label>
                    </div>
                </div>
            </div>

            <?php if (!empty($colunaApenasAmbulancia) && Auth::isAdmin() && empty($apenasAmbulancia)): ?>
            <div class="row">
                <div class="col-12 mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="apenas_ambulancia" name="apenas_ambulancia" value="1" <?= $apenasAmbChecked ?>>
                        <label class="form-check-label fw-bold" for="apenas_ambulancia">
                            <i class="fas fa-ambulance me-1"></i>Motorista exclusivo de ambulância
                        </label>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
                <a href="<?= BASE_URL ?>/motoristas" class="btn btn-secondary">
                    <i class="fas fa-times me-1"></i>Voltar
                </a>
            </div>
        </form>
    </div>
</div>
