<?php

/**
 * Helper para armazenar dados antigos de formulários (old input) na sessão.
 * Usado para reapresentar os valores digitados após erros de validação.
 */
class Flash {

    public static function setOldInput(array $input) {
        // Não armazenar o token CSRF
        if (isset($input['_token'])) {
            unset($input['_token']);
        }
        $_SESSION['old_input'] = $input;
    }

    public static function old($key, $default = null) {
        if (!isset($_SESSION['old_input']) || !is_array($_SESSION['old_input'])) {
            return $default;
        }
        if (!array_key_exists($key, $_SESSION['old_input'])) {
            return $default;
        }
        return $_SESSION['old_input'][$key];
    }

    /**
     * Limpa old_input da sessão. Chamado normalmente após usar os valores na view.
     */
    public static function clearOldInput() {
        unset($_SESSION['old_input']);
    }
}

