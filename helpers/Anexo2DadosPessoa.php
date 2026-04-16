<?php
require_once __DIR__ . '/../models/Motorista.php';
require_once __DIR__ . '/../models/Enfermeira.php';
require_once __DIR__ . '/../models/ServidorPublico.php';

/**
 * Dados canônicos para o Anexo II (solicitação de diária), alinhados ao cadastro.
 */
class Anexo2DadosPessoa {

    /**
     * Linha "Função/Cargo" do PDF: cargo ou função fixa + nome da pessoa.
     *
     * @param string $tipo motorista|enfermeira|servidor
     * @param int $pessoaId
     * @return string vazio se tipo inválido ou pessoa inexistente
     */
    public static function funcaoCargoLinha($tipo, $pessoaId) {
        $tipo = strtolower(trim((string) $tipo));
        $pessoaId = (int) $pessoaId;
        if ($pessoaId <= 0 || !in_array($tipo, ['motorista', 'enfermeira', 'servidor'], true)) {
            return '';
        }

        if ($tipo === 'motorista') {
            $m = new Motorista();
            $p = $m->findById($pessoaId);
            if (!$p) {
                return '';
            }
            return 'Motorista — ' . trim((string) ($p['nome'] ?? ''));
        }

        if ($tipo === 'enfermeira') {
            $m = new Enfermeira();
            $p = $m->findById($pessoaId);
            if (!$p) {
                return '';
            }
            return 'Enfermeira — ' . trim((string) ($p['nome'] ?? ''));
        }

        $m = new ServidorPublico();
        $p = $m->findById($pessoaId);
        if (!$p) {
            return '';
        }
        $cargo = trim((string) ($p['cargo'] ?? ''));
        $cargo = $cargo !== '' ? $cargo : 'Servidor público';
        return $cargo . ' — ' . trim((string) ($p['nome'] ?? ''));
    }
}
