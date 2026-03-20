<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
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
        .login-card {
            max-width: 420px;
            width: 100%;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        .login-header {
            background: #fff;
            border-radius: 15px 15px 0 0;
            padding: 30px 20px 20px;
            text-align: center;
        }
        .login-header img {
            max-height: 80px;
            margin-bottom: 10px;
        }
        .login-header h5 {
            color: #1a237e;
            font-weight: 700;
            margin-bottom: 3px;
        }
        .login-header small {
            color: #666;
        }
        .login-body {
            background: #fff;
            padding: 20px 30px 30px;
            border-radius: 0 0 15px 15px;
        }
        .form-control:focus {
            border-color: #1a237e;
            box-shadow: 0 0 0 0.2rem rgba(26,35,126,0.25);
        }
        .btn-login {
            background: #1a237e;
            border: none;
            padding: 12px;
            font-size: 1.1rem;
            font-weight: 600;
        }
        .btn-login:hover {
            background: #0d47a1;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <?php if (file_exists(BASE_PATH . '/imagens/cabecalho.png')): ?>
                <img src="<?= BASE_URL ?>/imagens/cabecalho.png" alt="Timbre" class="img-fluid">
            <?php else: ?>
                <i class="fas fa-bus fa-3x text-primary mb-2"></i>
            <?php endif; ?>
            <h5><?= APP_NAME ?></h5>
            <small><?= APP_PREFEITURA ?></small>
        </div>
        <div class="login-body">
            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/auth/doLogin">
                <div class="mb-3">
                    <label class="form-label fw-bold">
                        <i class="fas fa-user me-1"></i> Login
                    </label>
                    <input type="text" name="login" class="form-control form-control-lg" 
                           value="<?= htmlspecialchars($rememberedLogin ?? '') ?>"
                           placeholder="Digite seu login" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">
                        <i class="fas fa-lock me-1"></i> Senha
                    </label>
                    <input type="password" name="senha" class="form-control form-control-lg" 
                           placeholder="Digite sua senha" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" name="lembrar_login" id="lembrar_login" value="1" <?= !empty($rememberedLogin) ? 'checked' : '' ?>>
                    <label class="form-check-label text-muted" for="lembrar_login">Manter login gravado (senha não é salva)</label>
                </div>
                <button type="submit" class="btn btn-primary btn-login w-100 mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i> Entrar
                </button>
                <div class="text-center">
                    <a href="<?= BASE_URL ?>/auth/forgot" class="text-decoration-none text-muted">
                        <i class="fas fa-key me-1"></i> Esqueci minha senha
                    </a>
                </div>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
