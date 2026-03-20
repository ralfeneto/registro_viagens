<?php
require_once __DIR__ . '/../core/Model.php';

class Motorista extends Model {
    protected $table = 'motoristas';

    /**
     * Motoristas ativos para montar viagem.
     * sec_agendamento: só motoristas que NÃO são exclusivos de ambulância
     * sec_ambulancia: só motoristas exclusivos de ambulância
     * admin/outros: todos
     */
    private static $temColunaAmbulancia = null;

    /** Uso em views/controller para exibir checkbox admin */
    public function colunaApenasAmbulanciaExiste() {
        return $this->temColunaApenasAmbulancia();
    }

    private function temColunaApenasAmbulancia() {
        if (self::$temColunaAmbulancia !== null) {
            return self::$temColunaAmbulancia;
        }
        try {
            $r = $this->db->query("SHOW COLUMNS FROM motoristas LIKE 'apenas_ambulancia'");
            self::$temColunaAmbulancia = $r && $r->rowCount() > 0;
        } catch (\Throwable $e) {
            self::$temColunaAmbulancia = false;
        }
        return self::$temColunaAmbulancia;
    }

    public function findAtivos() {
        $perfil = Auth::perfil();
        if ($perfil === 'sec_ambulancia' && !$this->temColunaApenasAmbulancia()) {
            return [];
        }
        if ($this->temColunaApenasAmbulancia() && $perfil === 'sec_agendamento') {
            return $this->query(
                "SELECT * FROM motoristas WHERE status = 'ativo' AND viaja = 1 AND (apenas_ambulancia = 0 OR apenas_ambulancia IS NULL) ORDER BY nome ASC"
            );
        }
        if ($this->temColunaApenasAmbulancia() && $perfil === 'sec_ambulancia') {
            return $this->query(
                "SELECT * FROM motoristas WHERE status = 'ativo' AND viaja = 1 AND apenas_ambulancia = 1 ORDER BY nome ASC"
            );
        }
        return $this->query("SELECT * FROM motoristas WHERE status = 'ativo' AND viaja = 1 ORDER BY nome ASC");
    }

    /** Lista para tela de índice conforme perfil */
    public function findAllFiltradoPorPerfil() {
        $perfil = Auth::perfil();
        if ($perfil === 'sec_ambulancia' && !$this->temColunaApenasAmbulancia()) {
            return [];
        }
        if ($this->temColunaApenasAmbulancia() && $perfil === 'sec_agendamento') {
            return $this->query(
                "SELECT * FROM motoristas WHERE (apenas_ambulancia = 0 OR apenas_ambulancia IS NULL) ORDER BY nome ASC"
            );
        }
        if ($this->temColunaApenasAmbulancia() && $perfil === 'sec_ambulancia') {
            return $this->query("SELECT * FROM motoristas WHERE apenas_ambulancia = 1 ORDER BY nome ASC");
        }
        return $this->findAll('nome ASC');
    }

    /**
     * Retorna true se motorista é exclusivo ambulância, false se não, null se coluna não existe
     */
    public function isApenasAmbulancia($motoristaId) {
        if (!$this->temColunaApenasAmbulancia()) {
            return null;
        }
        $m = $this->findById($motoristaId);
        if (!$m) {
            return null;
        }
        return !empty($m['apenas_ambulancia']);
    }

    public function createMotorista($data) {
        $id = $this->insert($data);
        Logger::registrar('criar', 'motoristas', $id, null, $data);
        return $id;
    }

    public function updateMotorista($id, $data) {
        $anterior = $this->findById($id);
        $this->update($id, $data);
        Logger::registrar('editar', 'motoristas', $id, $anterior, $data);
    }

    public function deleteMotorista($id) {
        $anterior = $this->findById($id);
        $this->delete($id);
        Logger::registrar('excluir', 'motoristas', $id, $anterior);
    }
}
