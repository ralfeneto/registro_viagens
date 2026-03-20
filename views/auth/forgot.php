<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a237e 0%, #0d47a1 50%, #01579b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card { max-width: 420px; width: 100%; border-radius: 15px; }
    </style>
</head>
<body>
    <div class="card shadow">
        <div class="card-body p-4">
            <h4 class="text-center mb-3"><i class="fas fa-key"></i> Recuperar Senha</h4>
            
            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>

            <p class="text-muted small mb-3">
                Informe seu e-mail cadastrado. Se ele estiver correto, você receberá um link para redefinir sua senha.
            </p>

            <form method="POST" action="<?= BASE_URL ?>/auth/sendResetLink">
                <?= Auth::csrfField() ?>
                <div class="mb-3">
                    <label for="email" class="form-label fw-bold">E-mail cadastrado <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="email" name="email" required
                           placeholder="seu.email@dominio.gov.br">
                </div>
                <button type="submit" class="btn btn-primary w-100 mb-2">
                    <i class="fas fa-paper-plane me-2"></i> Enviar link de redefinição
                </button>
                <a href="<?= BASE_URL ?>/auth/login" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-arrow-left me-2"></i> Voltar ao Login
                </a>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
