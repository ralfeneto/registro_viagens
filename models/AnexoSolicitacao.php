<?php
require_once __DIR__ . '/../core/Model.php';

class AnexoSolicitacao extends Model {
    protected $table = 'anexo_solicitacoes';

    private const TIPOS_VALIDOS = ['motorista', 'enfermeira', 'servidor'];

    public function findByPessoa($tipo, $pessoaId) {
        $stmt = $this->db->prepare(
            "SELECT s.*
             FROM {$this->table} s
             WHERE s.tipo = ? AND s.pessoa_id = ?
             ORDER BY s.created_at DESC, s.id DESC"
        );
        $stmt->execute([$tipo, (int) $pessoaId]);
        return $stmt->fetchAll();
    }

    public function findOneByVinculo($tipo, $pessoaId, $viagemId) {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM {$this->table}
             WHERE tipo = ? AND pessoa_id = ? AND viagem_id = ?
             LIMIT 1"
        );
        $stmt->execute([$tipo, (int) $pessoaId, (int) $viagemId]);
        return $stmt->fetch();
    }

    public function findOneByAvulsaId($avulsaId) {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM {$this->table}
             WHERE avulsa_id = ?
             LIMIT 1"
        );
        $stmt->execute([(int) $avulsaId]);
        return $stmt->fetch();
    }

    public function findByIdScoped($id, $tipo, $pessoaId) {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM {$this->table}
             WHERE id = ? AND tipo = ? AND pessoa_id = ?
             LIMIT 1"
        );
        $stmt->execute([(int) $id, $tipo, (int) $pessoaId]);
        return $stmt->fetch();
    }

    public function findOrCreateVinculada($createdBy, $tipo, $pessoaId, $viagemId) {
        $this->assertTipoValido($tipo);
        $pessoaId = (int) $pessoaId;
        $viagemId = (int) $viagemId;
        if ($pessoaId <= 0 || $viagemId <= 0) {
            throw new \InvalidArgumentException('Vínculo inválido para Anexo II.');
        }

        $existente = $this->findOneByVinculo($tipo, $pessoaId, $viagemId);
        if ($existente) {
            return $existente;
        }

        for ($tentativa = 0; $tentativa < 5; $tentativa++) {
            try {
                $protocolo = $this->gerarProtocoloVinculado();
                $id = $this->insert([
                    'created_by' => (int) $createdBy,
                    'tipo' => $tipo,
                    'pessoa_id' => $pessoaId,
                    'viagem_id' => $viagemId,
                    'natureza' => 'vinculada',
                    'protocolo' => $protocolo,
                ]);
                Logger::registrar('criar', $this->table, (int) $id, null, [
                    'tipo' => $tipo,
                    'pessoa_id' => $pessoaId,
                    'viagem_id' => $viagemId,
                    'natureza' => 'vinculada',
                    'protocolo' => $protocolo,
                ]);
                return $this->findById((int) $id);
            } catch (\PDOException $e) {
                $existente = $this->findOneByVinculo($tipo, $pessoaId, $viagemId);
                if ($existente) {
                    return $existente;
                }
                if (!$this->isDuplicateKey($e)) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Não foi possível gerar protocolo do Anexo II vinculado.');
    }

    public function findOrCreateAvulsa($createdBy, $tipo, $pessoaId, $avulsaId) {
        $this->assertTipoValido($tipo);
        $pessoaId = (int) $pessoaId;
        $avulsaId = (int) $avulsaId;
        if ($pessoaId <= 0 || $avulsaId <= 0) {
            throw new \InvalidArgumentException('Solicitação avulsa inválida para Anexo II.');
        }

        $existente = $this->findOneByAvulsaId($avulsaId);
        if ($existente) {
            return $existente;
        }

        for ($tentativa = 0; $tentativa < 5; $tentativa++) {
            try {
                $protocolo = $this->gerarProtocoloAvulso($tipo);
                $id = $this->insert([
                    'created_by' => (int) $createdBy,
                    'tipo' => $tipo,
                    'pessoa_id' => $pessoaId,
                    'avulsa_id' => $avulsaId,
                    'natureza' => 'avulsa',
                    'protocolo' => $protocolo,
                ]);
                Logger::registrar('criar', $this->table, (int) $id, null, [
                    'tipo' => $tipo,
                    'pessoa_id' => $pessoaId,
                    'avulsa_id' => $avulsaId,
                    'natureza' => 'avulsa',
                    'protocolo' => $protocolo,
                ]);
                return $this->findById((int) $id);
            } catch (\PDOException $e) {
                $existente = $this->findOneByAvulsaId($avulsaId);
                if ($existente) {
                    return $existente;
                }
                if (!$this->isDuplicateKey($e)) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Não foi possível gerar protocolo do Anexo II avulso.');
    }

    private function gerarProtocoloVinculado() {
        $base = date('Ymd');
        $prefixo = 'AX2-' . $base . '-';

        $stmt = $this->db->prepare(
            "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(protocolo, '-', -1) AS UNSIGNED)), 0) AS max_seq
             FROM {$this->table}
             WHERE natureza = 'vinculada'
               AND protocolo LIKE ?"
        );
        $stmt->execute([$prefixo . '%']);
        $maxSeq = (int) ($stmt->fetch()['max_seq'] ?? 0);

        return $prefixo . str_pad((string) ($maxSeq + 1), 4, '0', STR_PAD_LEFT);
    }

    private function gerarProtocoloAvulso($tipo) {
        $sigla = $this->siglaTipo($tipo);
        $base = date('Ymd');
        $prefixo = 'AX2-AV-' . $sigla . '-' . $base . '-';

        $stmt = $this->db->prepare(
            "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(protocolo, '-', -1) AS UNSIGNED)), 0) AS max_seq
             FROM {$this->table}
             WHERE natureza = 'avulsa'
               AND tipo = ?
               AND protocolo LIKE ?"
        );
        $stmt->execute([$tipo, $prefixo . '%']);
        $maxSeq = (int) ($stmt->fetch()['max_seq'] ?? 0);

        return $prefixo . str_pad((string) ($maxSeq + 1), 4, '0', STR_PAD_LEFT);
    }

    private function siglaTipo($tipo) {
        switch ($tipo) {
            case 'motorista':
                return 'MOT';
            case 'enfermeira':
                return 'ENF';
            case 'servidor':
                return 'SER';
            default:
                return 'GER';
        }
    }

    private function assertTipoValido($tipo) {
        if (!in_array($tipo, self::TIPOS_VALIDOS, true)) {
            throw new \InvalidArgumentException('Tipo inválido para Anexo II.');
        }
    }

    private function isDuplicateKey(\PDOException $e) {
        $code = (int) $e->getCode();
        if ($code === 23000) {
            return true;
        }
        return stripos((string) $e->getMessage(), 'duplicate') !== false;
    }
}
