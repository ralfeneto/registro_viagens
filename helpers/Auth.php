<?php
/**
 * Helper de autenticação e sessão
 */
class Auth {

    public static function check() {
        return isset($_SESSION['usuario_id']);
    }

    public static function user() {
        if (!self::check()) return null;
        
        return [
            'id'     => $_SESSION['usuario_id'],
            'nome'   => $_SESSION['usuario_nome'],
            'login'  => $_SESSION['usuario_login'],
            'perfil' => $_SESSION['usuario_perfil'],
        ];
    }

    public static function id() {
        return $_SESSION['usuario_id'] ?? null;
    }

    public static function perfil() {
        return $_SESSION['usuario_perfil'] ?? null;
    }

    public static function nome() {
        return $_SESSION['usuario_nome'] ?? '';
    }

    public static function isAdmin() {
        return self::perfil() === 'admin';
    }

    public static function login($usuario) {
        session_regenerate_id(true);
        
        $_SESSION['usuario_id']     = $usuario['id'];
        $_SESSION['usuario_nome']   = $usuario['nome'];
        $_SESSION['usuario_login']  = $usuario['login'];
        $_SESSION['usuario_perfil'] = $usuario['perfil'];
        $_SESSION['login_time']     = time();

        // Atualiza ultimo_acesso
        $db = getConnection();
        $stmt = $db->prepare("UPDATE usuarios SET ultimo_acesso = NOW() WHERE id = ?");
        $stmt->execute([$usuario['id']]);
    }

    public static function logout() {
        $userId = self::id();
        
        if ($userId) {
            Logger::registrar('logout', 'usuarios', $userId);
        }
        
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }

    public static function generateCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCsrfToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function csrfField() {
        $token = self::generateCsrfToken();
        return '<input type="hidden" name="_token" value="' . htmlspecialchars($token) . '">';
    }

    /**
     * Retorna os tipos de veículo que o perfil atual pode ver
     */
    public static function tiposVeiculoPermitidos() {
        $perfil = self::perfil();
        
        switch ($perfil) {
            case 'sec_agendamento':
                return ['carro', 'van'];
            case 'sec_ambulancia':
                return ['ambulancia'];
            default:
                return ['carro', 'van', 'ambulancia'];
        }
    }
}
