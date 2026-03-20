<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-user-plus me-2"></i>Novo Usuário</h2>
        <a href="<?= BASE_URL ?>/usuarios" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Voltar
        </a>
    </div>

    <div class="form-container">
        <form method="POST" action="<?= BASE_URL ?>/usuarios/store">
            <?= Auth::csrfField() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nome" class="form-label fw-bold">Nome <span class="text-danger">*</span></label>
                    <input type="text" name="nome" id="nome" class="form-control" required
                           placeholder="Nome completo do usuário">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="login" class="form-label fw-bold">Login <span class="text-danger">*</span></label>
                    <input type="text" name="login" id="login" class="form-control" required
                           placeholder="Login de acesso ao sistema">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label fw-bold">E-mail <span class="text-danger">*</span></label>
                    <input type="email" name="email" id="email" class="form-control" required
                           placeholder="E-mail (obrigatório para recuperar senha)">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="senha" class="form-label fw-bold">Senha <span class="text-danger">*</span></label>
                    <input type="password" name="senha" id="senha" class="form-control" required minlength="4"
                           placeholder="Mínimo 4 caracteres">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="perfil" class="form-label fw-bold">Perfil <span class="text-danger">*</span></label>
                    <select name="perfil" id="perfil" class="form-select" required>
                        <option value="">Selecione o perfil</option>
                        <?php foreach (PERFIS as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label fw-bold">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="ativo">Ativo</option>
                        <option value="inativo">Inativo</option>
                    </select>
                </div>
            </div>

            <hr>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save me-1"></i> Salvar
                </button>
                <a href="<?= BASE_URL ?>/usuarios" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i> Voltar
                </a>
            </div>
        </form>
    </div>
</div>
