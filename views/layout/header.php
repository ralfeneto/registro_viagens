<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navbar superior -->
    <nav class="navbar navbar-dark bg-dark fixed-top px-3 py-2">
        <div class="d-flex align-items-center">
            <button class="btn btn-outline-light me-3 d-md-none" id="btnToggleSidebar">
                <i class="fas fa-bars"></i>
            </button>
            <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/dashboard">
                <i class="fas fa-bus me-2"></i><?= APP_NAME ?>
            </a>
        </div>
        <div class="d-flex align-items-center">
            <!-- Alertas -->
            <div class="dropdown me-3" id="alertasDropdown">
                <button class="btn btn-outline-light position-relative" data-bs-toggle="dropdown">
                    <i class="fas fa-bell"></i>
                    <span class="badge bg-danger position-absolute top-0 start-100 translate-middle badge-alertas" style="display:none;">0</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" style="width:420px; max-height:520px; overflow-y:auto;">
                    <li><h6 class="dropdown-header">Alertas</h6></li>
                    <li><div class="dropdown-item text-muted" id="listaAlertas">Nenhum alerta</div></li>
                </ul>
            </div>
            <!-- Usuário -->
            <div class="dropdown">
                <button class="btn btn-outline-light dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="fas fa-user me-1"></i>
                    <?= htmlspecialchars(Auth::nome()) ?>
                    <span class="badge bg-info ms-1"><?= PERFIS[Auth::perfil()] ?? Auth::perfil() ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/auth/logout">
                        <i class="fas fa-sign-out-alt me-2"></i>Sair
                    </a></li>
                </ul>
            </div>
        </div>
    </nav>
