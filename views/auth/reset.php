<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Senha - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">
    <div class="card shadow" style="max-width:420px; width:100%;">
        <div class="card-body p-4">
            <h4 class="text-center mb-3"><i class="fas fa-unlock-alt me-2"></i>Redefinir Senha</h4>

            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/auth/doResetPassword">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="mb-3">
                    <label for="senha" class="form-label fw-bold">Nova senha <span class="text-danger">*</span></label>
                    <input type="password" name="senha" id="senha" class="form-control" required minlength="4"
                           placeholder="Mínimo 4 caracteres">
                </div>
                <div class="mb-3">
                    <label for="senha_confirm" class="form-label fw-bold">Confirmar senha <span class="text-danger">*</span></label>
                    <input type="password" name="senha_confirm" id="senha_confirm" class="form-control" required minlength="4"
                           placeholder="Repita a nova senha">
                </div>

                <button type="submit" class="btn btn-success w-100 mb-2">
                    <i class="fas fa-check me-2"></i>Salvar nova senha
                </button>
                <a href="<?= BASE_URL ?>/auth/login" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-arrow-left me-2"></i>Voltar ao Login
                </a>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

