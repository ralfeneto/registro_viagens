<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-users me-2"></i>Usuários</h2>
        <a href="<?= BASE_URL ?>/usuarios/create" class="btn btn-success">
            <i class="fas fa-plus me-1"></i> Novo Usuário
        </a>
    </div>

    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Nome</th>
                        <th>Login</th>
                        <th>E-mail</th>
                        <th>Perfil</th>
                        <th>Status</th>
                        <th>Último Acesso</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usuarios)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Nenhum usuário cadastrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td><?= htmlspecialchars($u['nome']) ?></td>
                                <td><?= htmlspecialchars($u['login']) ?></td>
                                <td><?= htmlspecialchars($u['email'] ?? '') ?></td>
                                <td><?= htmlspecialchars(PERFIS[$u['perfil']] ?? $u['perfil']) ?></td>
                                <td>
                                    <?php if ($u['status'] === 'ativo'): ?>
                                        <span class="badge bg-success">Ativo</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inativo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $u['ultimo_acesso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acesso'])) : '<span class="text-muted">Nunca</span>' ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= BASE_URL ?>/usuarios/edit/<?= $u['id'] ?>" class="btn btn-primary" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        <?php if ((int)Auth::id() !== (int)$u['id']): ?>
                                            <button type="button" class="btn btn-warning" title="Resetar Senha"
                                                    data-bs-toggle="modal" data-bs-target="#modalResetSenha<?= $u['id'] ?>">
                                                <i class="fas fa-key"></i>
                                            </button>

                                            <form method="POST" action="<?= BASE_URL ?>/usuarios/delete/<?= $u['id'] ?>"
                                                  style="display:inline;"
                                                  onsubmit="return confirm('Tem certeza que deseja excluir o usuário <?= htmlspecialchars(addslashes($u['nome'])) ?>?');">
                                                <?= Auth::csrfField() ?>
                                                <button type="submit" class="btn btn-danger" title="Excluir">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <?php if ((int)Auth::id() !== (int)$u['id']): ?>
                                <!-- Modal Reset Senha -->
                                <div class="modal fade" id="modalResetSenha<?= $u['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="<?= BASE_URL ?>/usuarios/resetPassword/<?= $u['id'] ?>">
                                                <?= Auth::csrfField() ?>
                                                <div class="modal-header">
                                                    <h5 class="modal-title">
                                                        <i class="fas fa-key me-2"></i>Resetar Senha
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Redefinir senha do usuário <strong><?= htmlspecialchars($u['nome']) ?></strong>:</p>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Nova Senha</label>
                                                        <input type="password" name="nova_senha" class="form-control"
                                                               minlength="4" required placeholder="Mínimo 4 caracteres">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                    <button type="submit" class="btn btn-warning">
                                                        <i class="fas fa-key me-1"></i> Redefinir Senha
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
