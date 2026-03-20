<?php
/**
 * Helper de log automático do sistema
 */
class Logger {
    
    public static function registrar($acao, $tabela = null, $registroId = null, $dadosAnteriores = null, $dadosNovos = null) {
        try {
            $db = getConnection();
            
            $stmt = $db->prepare("
                INSERT INTO logs (usuario_id, acao, tabela, registro_id, dados_anteriores, dados_novos, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                Auth::id(),
                $acao,
                $tabela,
                $registroId,
                $dadosAnteriores ? json_encode($dadosAnteriores, JSON_UNESCAPED_UNICODE) : null,
                $dadosNovos ? json_encode($dadosNovos, JSON_UNESCAPED_UNICODE) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Exception $e) {
            // Falha no log não deve parar o sistema
            error_log("Erro ao registrar log: " . $e->getMessage());
        }
    }
}
