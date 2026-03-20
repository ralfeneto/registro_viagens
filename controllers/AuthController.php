<?php
require_once __DIR__ . '/../models/Usuario.php';

class AuthController extends Controller {

    private const COOKIE_LEMBRAR_LOGIN = 'rv_remember_login';
    private const COOKIE_LEMBRAR_DIAS = 90;

    public function login() {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }

        $rememberedLogin = isset($_COOKIE[self::COOKIE_LEMBRAR_LOGIN]) ? $_COOKIE[self::COOKIE_LEMBRAR_LOGIN] : '';
        $flash = $this->getFlash();
        $this->viewOnly('auth/login', ['flash' => $flash, 'rememberedLogin' => $rememberedLogin]);
    }

    public function doLogin() {
        $login = trim($_POST['login'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if (empty($login) || empty($senha)) {
            $this->setFlash('danger', 'Preencha login e senha.');
            $this->redirect('auth/login');
        }

        $model = new Usuario();
        $result = $model->authenticate($login, $senha);

        if (isset($result['error'])) {
            $this->setFlash('danger', $result['error']);
            $this->redirect('auth/login');
        }

        if (!empty($_POST['lembrar_login'])) {
            setcookie(self::COOKIE_LEMBRAR_LOGIN, $login, time() + (self::COOKIE_LEMBRAR_DIAS * 86400), '/', '', false, true);
        } else {
            setcookie(self::COOKIE_LEMBRAR_LOGIN, '', time() - 3600, '/', '', false, true);
        }

        Auth::login($result);
        Logger::registrar('login', 'usuarios', $result['id']);
        $this->redirect('dashboard');
    }

    public function logout() {
        Auth::logout();
        $this->redirect('auth/login');
    }

    public function forgot() {
        $flash = $this->getFlash();
        $this->viewOnly('auth/forgot', ['flash' => $flash]);
    }

    /**
     * Recebe o e-mail e envia link de redefinição, se existir usuário.
     */
    public function sendResetLink() {
        $this->validateCsrf();

        $email = trim($_POST['email'] ?? '');
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->setFlash('danger', 'Informe um e-mail válido.');
            $this->redirect('auth/forgot');
        }

        $usuarioModel = new Usuario();
        $usuario = $usuarioModel->findByEmail($email);

        if ($usuario) {
            try {
                $token = bin2hex(random_bytes(32));
                $db = getConnection();
                $stmt = $db->prepare("INSERT INTO password_resets (usuario_id, token, expires_at, usado, created_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR), 0, NOW())");
                $stmt->execute([$usuario['id'], $token]);

                $link = BASE_URL . '/auth/resetPassword/' . urlencode($token);
                $subject = 'Redefinição de senha - ' . APP_NAME;
                $body = "Olá " . $usuario['nome'] . ",\n\n"
                    . "Foi solicitada a redefinição da sua senha no " . APP_NAME . ".\n"
                    . "Para criar uma nova senha, acesse o link abaixo (válido por 1 hora):\n\n"
                    . $link . "\n\n"
                    . "Se você não fez esta solicitação, basta ignorar este e-mail.\n\n"
                    . "Atenciosamente,\n" . APP_PREFEITURA;

                Mailer::send($email, $subject, $body);
            } catch (\Throwable $e) {
                // Não expor erro de infraestrutura ao usuário final
            }
        }

        $this->setFlash('success', 'Se este e-mail estiver cadastrado, você receberá um link para redefinir sua senha em instantes.');
        $this->redirect('auth/forgot');
    }

    /**
     * Exibe o formulário de redefinição de senha a partir do token.
     */
    public function resetPassword($token = null) {
        if (empty($token)) {
            $this->setFlash('danger', 'Token de redefinição inválido ou ausente.');
            $this->redirect('auth/forgot');
        }

        $db = getConnection();
        try {
            $stmt = $db->prepare("SELECT * FROM password_resets WHERE token = ? AND usado = 0 AND expires_at > NOW() LIMIT 1");
            $stmt->execute([$token]);
            $reset = $stmt->fetch();
        } catch (\Throwable $e) {
            $reset = false;
        }

        if (!$reset) {
            $this->setFlash('danger', 'Este link de redefinição é inválido ou já expirou. Solicite um novo.');
            $this->redirect('auth/forgot');
        }

        $flash = $this->getFlash();
        $this->viewOnly('auth/reset', ['flash' => $flash, 'token' => $token]);
    }

    /**
     * Processa a nova senha enviada pelo formulário de reset.
     */
    public function doResetPassword() {
        $this->validateCsrf();

        $token = trim($_POST['token'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $senhaConfirm = $_POST['senha_confirm'] ?? '';

        if (empty($token)) {
            $this->setFlash('danger', 'Token de redefinição inválido.');
            $this->redirect('auth/forgot');
        }

        if (empty($senha) || strlen($senha) < 4 || $senha !== $senhaConfirm) {
            $this->setFlash('danger', 'A nova senha deve ter pelo menos 4 caracteres e coincidir com a confirmação.');
            $this->redirect('auth/resetPassword/' . urlencode($token));
        }

        $db = getConnection();
        try {
            $stmt = $db->prepare("SELECT * FROM password_resets WHERE token = ? AND usado = 0 AND expires_at > NOW() LIMIT 1");
            $stmt->execute([$token]);
            $reset = $stmt->fetch();
        } catch (\Throwable $e) {
            $reset = false;
        }

        if (!$reset) {
            $this->setFlash('danger', 'Este link de redefinição é inválido ou já expirou. Solicite um novo.');
            $this->redirect('auth/forgot');
        }

        $usuarioId = (int) $reset['usuario_id'];
        if ($usuarioId <= 0) {
            $this->setFlash('danger', 'Não foi possível localizar o usuário para redefinir a senha.');
            $this->redirect('auth/forgot');
        }

        $usuarioModel = new Usuario();
        $usuarioModel->updateUser($usuarioId, ['senha' => $senha]);

        try {
            $stmt = $db->prepare("UPDATE password_resets SET usado = 1 WHERE id = ?");
            $stmt->execute([$reset['id']]);
        } catch (\Throwable $e) {
            // silenciosamente
        }

        $this->setFlash('success', 'Senha redefinida com sucesso! Você já pode acessar com a nova senha.');
        $this->redirect('auth/login');
    }
}
