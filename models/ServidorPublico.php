<?php
require_once __DIR__ . '/../core/Model.php';

class ServidorPublico extends Model {
    protected $table = 'servidores_publicos';

    /**
     * Lista servidores que podem ser usados em viagens (status ativo).
     */
    public function findAtivos() {
        return $this->query(
            "SELECT * FROM servidores_publicos WHERE status = 'ativo' ORDER BY nome ASC"
        );
    }

    /**
     * Lista todos (ativos/desativados/ferias) para tela de administração.
     */
    public function findAllFiltradoPorPerfil() {
        // Atualmente não há exclusividade por perfil para servidor público.
        return $this->findAll('nome ASC');
    }

    public function createServidorPublico($data) {
        $id = $this->insert($data);
        Logger::registrar('criar', 'servidores_publicos', $id, null, $data);
        return $id;
    }

    public function updateServidorPublico($id, $data) {
        $anterior = $this->findById($id);
        $this->update($id, $data);
        Logger::registrar('editar', 'servidores_publicos', $id, $anterior, $data);
    }

    public function deleteServidorPublico($id) {
        $anterior = $this->findById($id);
        $this->delete($id);
        Logger::registrar('excluir', 'servidores_publicos', $id, $anterior);
    }
}

