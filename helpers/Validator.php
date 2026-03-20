<?php

/**
 * Funções de validação genéricas.
 */
class Validator {

    /**
     * Valida CPF brasileiro.
     * - Aceita com ou sem máscara.
     * - Rejeita sequências repetidas (000..., 111..., etc.).
     */
    public static function isValidCPF($cpf) {
        if ($cpf === null) {
            return false;
        }

        // Remove tudo que não for dígito
        $cpf = preg_replace('/\D+/', '', (string) $cpf);

        // Deve ter 11 dígitos
        if (strlen($cpf) !== 11) {
            return false;
        }

        // Rejeita sequências repetidas
        if (preg_match('/^(\\d)\\1{10}$/', $cpf)) {
            return false;
        }

        // Calcula dígitos verificadores
        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) {
                $soma += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $digito = ((10 * $soma) % 11) % 10;
            if ((int) $cpf[$t] !== $digito) {
                return false;
            }
        }

        return true;
    }
}

