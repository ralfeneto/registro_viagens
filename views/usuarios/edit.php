<?php $isSelf = (int)Auth::id() === (int)$usuario['id']; ?>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-user-edit me-2"></i>Editar Usuário</h2>
        <a href="<?= BASE_URL ?>/usuarios" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Voltar
        </a>
    </div>

    <div class="form-container">
        <form method="POST" action="<?= BASE_URL ?>/usuarios/update/<?= $usuario['id'] ?>">
            <?= Auth::csrfField() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nome" class="form-label fw-bold">Nome <span class="text-danger">*</span></label>
                    <input type="text" name="nome" id="nome" class="form-control" required
                           value="<?= htmlspecialchars($usuario['nome']) ?>"
                           placeholder="Nome completo do usuário">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="login" class="form-label fw-bold">Login <span class="text-danger">*</span></label>
                    <input type="text" name="login" id="login" class="form-control" required
                           value="<?= htmlspecialchars($usuario['login']) ?>"
                           placeholder="Login de acesso ao sistema">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label fw-bold">E-mail <span class="text-danger">*</span></label>
                    <input type="email" name="email" id="email" class="form-control" required
                           value="<?= htmlspecialchars($usuario['email'] ?? '') ?>"
                           placeholder="E-mail (obrigatório para recuperar senha)">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="senha" class="form-label fw-bold">Senha</label>
                    <input type="password" name="senha" id="senha" class="form-control" minlength="4"
                           placeholder="Deixe em branco para manter a senha atual">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="perfil" class="form-label fw-bold">Perfil <span class="text-danger">*</span></label>
                    <select name="perfil" id="perfil" class="form-select" required <?= $isSelf ? 'disabled' : '' ?>>
                        <?php foreach (PERFIS as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key) ?>"
                                    <?= $usuario['perfil'] === $key ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isSelf): ?>
                        <input type="hidden" name="perfil" value="<?= htmlspecialchars($usuario['perfil']) ?>">
                        <small class="text-muted">Você não pode alterar seu próprio perfil.</small>
                    <?php endif; ?>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label fw-bold">Status</label>
                    <select name="status" id="status" class="form-select" <?= $isSelf ? 'disabled' : '' ?>>
                        <option value="ativo" <?= $usuario['status'] === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                        <option value="inativo" <?= $usuario['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
                    </select>
                    <?php if ($isSelf): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($usuario['status']) ?>">
                        <small class="text-muted">Você não pode alterar seu próprio status.</small>
                    <?php endif; ?>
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
                <?php if (!$isSelf): ?>
                    <form method="POST" action="<?= BASE_URL ?>/usuarios/delete/<?= $usuario['id'] ?>"
                          class="ms-auto"
                          onsubmit="return confirm('Tem certeza que deseja excluir o usuário <?= htmlspecialchars(addslashes($usuario['nome'])) ?>?');">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-1"></i> Excluir
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
