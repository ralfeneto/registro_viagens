<?php
/**
 * Utilitários de texto para exibição na interface.
 */
class StringHelper {

    /**
     * Primeiras N palavras separadas por espaço (ex.: nome e sobrenome em botões).
     */
    public static function primeirasPalavras(string $texto, int $n = 2): string {
        $texto = trim($texto);
        if ($texto === '' || $n < 1) {
            return '';
        }
        $partes = preg_split('/\s+/u', $texto, -1, PREG_SPLIT_NO_EMPTY);
        if (!$partes) {
            return '';
        }
        return implode(' ', array_slice($partes, 0, $n));
    }
}
