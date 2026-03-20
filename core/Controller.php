<?php
/**
 * Controller base - Todos os controllers herdam desta classe
 */
class Controller {
    
    protected function render($view, $data = []) {
        extract($data);
        $viewFile = BASE_PATH . '/views/' . $view . '.php';
        
        if (!file_exists($viewFile)) {
            die("View não encontrada: $view");
        }
        
        require_once BASE_PATH . '/views/layout/header.php';
        require_once BASE_PATH . '/views/layout/sidebar.php';
        require_once $viewFile;
        require_once BASE_PATH . '/views/layout/footer.php';

        // `Flash::old()` é usado para reexibir valores após falha de validação.
        // Assim que a view foi renderizada com sucesso, limpamos para evitar
        // reaproveitar dados de outro cadastro no próximo acesso.
        Flash::clearOldInput();
    }

    protected function viewOnly($view, $data = []) {
        extract($data);
        $viewFile = BASE_PATH . '/views/' . $view . '.php';
        
        if (!file_exists($viewFile)) {
            die("View não encontrada: $view");
        }
        
        require_once $viewFile;

        // Mesma regra do `render()`: limpar old input após renderizar.
        Flash::clearOldInput();
    }

    protected function redirect($path) {
        header('Location: ' . BASE_URL . '/' . $path);
        exit;
    }

    protected function jsonResponse($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function setFlash($type, $message) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    protected function getFlash() {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }

    protected function validateCsrf() {
        $token = $_POST['_token'] ?? '';
        if (!Auth::validateCsrfToken($token)) {
            $this->setFlash('danger', 'Token de segurança inválido. Tente novamente.');
            $this->redirect('dashboard');
        }
    }
}
