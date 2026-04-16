<?php
/**
 * Front Controller - Ponto de entrada do sistema
 */

session_start();

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/mail.php';
require_once __DIR__ . '/helpers/Auth.php';
require_once __DIR__ . '/helpers/Logger.php';
require_once __DIR__ . '/helpers/Permissions.php';
require_once __DIR__ . '/helpers/Flash.php';
require_once __DIR__ . '/helpers/Validator.php';
require_once __DIR__ . '/helpers/Mailer.php';
require_once __DIR__ . '/helpers/StringHelper.php';
require_once __DIR__ . '/core/Controller.php';
require_once __DIR__ . '/core/Model.php';

set_exception_handler(function($e) {
    try {
        if (class_exists('Logger')) {
            Logger::registrar('erro', 'sistema', 0, null, [
                'tipo' => get_class($e),
                'mensagem' => $e->getMessage(),
                'arquivo' => $e->getFile(),
                'linha' => $e->getLine(),
            ]);
        }
    } catch (\Throwable $ignore) {
        // Evita falha em cascata no handler.
    }

    if (!headers_sent()) {
        http_response_code(500);
        $msgFlash = 'Ocorreu um erro inesperado ao processar sua solicitação. Tente novamente. Se persistir, contate o suporte.';
        if ($e instanceof PDOException) {
            $em = (string) $e->getMessage();
            $code = (int) $e->getCode();
            if ($code === 23000) {
                $el = strtolower($em);
                if (stripos($el, 'uq_viagem_servidor') !== false
                    || (stripos($el, 'duplicate') !== false && stripos($el, 'viagem_servidor') !== false)) {
                    $msgFlash = 'Não é possível registrar o mesmo servidor público duas vezes nesta viagem. Verifique as linhas de servidores e remova a duplicata.';
                }
            }
        }
        $_SESSION['flash'] = [
            'type' => 'danger',
            'message' => $msgFlash
        ];
        $destino = defined('BASE_URL') ? BASE_URL . '/viagens' : '/';
        header('Location: ' . $destino);
        exit;
    }

    echo '<h1>Erro inesperado</h1><p>Tente novamente em instantes.</p>';
    exit;
});

// Pega a rota da URL
$route = isset($_GET['r']) ? trim($_GET['r'], '/') : '';
$parts = explode('/', $route);

$controller = !empty($parts[0]) ? $parts[0] : 'dashboard';
$action = !empty($parts[1]) ? $parts[1] : 'index';
$param = !empty($parts[2]) ? $parts[2] : null;

// Rotas públicas (não precisam de login)
$publicRoutes = [
    'auth/login',
    'auth/doLogin',
    'auth/forgot',
    'auth/resetPassword',
    'auth/sendResetLink',
    'auth/doResetPassword',
];
$currentRoute = $controller . '/' . $action;

// Verifica se precisa estar logado
if (!in_array($currentRoute, $publicRoutes) && !Auth::check()) {
    header('Location: ' . BASE_URL . '/auth/login');
    exit;
}

// Mapeia controller
$controllerMap = [
    'auth'       => 'AuthController',
    'dashboard'  => 'DashboardController',
    'usuarios'   => 'UsuarioController',
    'veiculos'   => 'VeiculoController',
    'motoristas' => 'MotoristaController',
    'servidores_publicos' => 'ServidorPublicoController',
    'viagens'    => 'ViagemController',
    'enfermeiras'=> 'EnfermeiraController',
    'anexos'     => 'AnexoController',
    'logs'       => 'LogController',
    'pdf'        => 'PdfController',
    'api'        => 'ApiController',
];

if (!isset($controllerMap[$controller])) {
    http_response_code(404);
    echo '<h1>Página não encontrada</h1>';
    exit;
}

$controllerClass = $controllerMap[$controller];
$controllerFile = __DIR__ . '/controllers/' . $controllerClass . '.php';

if (!file_exists($controllerFile)) {
    http_response_code(404);
    echo '<h1>Controller não encontrado</h1>';
    exit;
}

require_once $controllerFile;
$obj = new $controllerClass();

// Verifica permissão de acesso (auth controller é livre para usuários logados)
if (Auth::check() && $controller !== 'auth' && !Permissions::canAccess($controller, $action)) {
    http_response_code(403);
    require_once __DIR__ . '/views/layout/header.php';
    echo '<div class="container-fluid"><div class="alert alert-danger mt-4"><h4>Acesso Negado</h4><p>Você não tem permissão para acessar esta página.</p><a href="' . BASE_URL . '/dashboard" class="btn btn-primary">Voltar ao Dashboard</a></div></div>';
    require_once __DIR__ . '/views/layout/footer.php';
    exit;
}

if (method_exists($obj, $action)) {
    try {
        $obj->$action($param);
    } catch (\Throwable $e) {
        throw $e; // tratado pelo set_exception_handler acima
    }
} else {
    http_response_code(404);
    echo '<h1>Ação não encontrada</h1>';
}
