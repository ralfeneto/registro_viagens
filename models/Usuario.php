<?php
require_once __DIR__ . '/../core/Model.php';

class Usuario extends Model {
    protected $table = 'usuarios';

    public function findByLogin($login) {
        return $this->findOneBy('login', $login);
    }

    public function findByEmail($email) {
        return $this->findOneBy('email', $email);
    }

    public function authenticate($login, $senha) {
        $usuario = $this->findByLogin($login);
        
        if ($usuario && password_verify($senha, $usuario['senha'])) {
            if ($usuario['status'] !== 'ativo') {
                return ['error' => 'Sua conta está desativada. Contate o administrador.'];
            }
            return $usuario;
        }
        
        return ['error' => 'Login ou senha incorretos.'];
    }

    public function createUser($data) {
        $data['senha'] = password_hash($data['senha'], PASSWORD_DEFAULT);
        $id = $this->insert($data);
        Logger::registrar('criar', 'usuarios', $id, null, $data);
        return $id;
    }

    public function updateUser($id, $data) {
        $anterior = $this->findById($id);
        
        if (isset($data['senha']) && !empty($data['senha'])) {
            $data['senha'] = password_hash($data['senha'], PASSWORD_DEFAULT);
        } else {
            unset($data['senha']);
        }
        
        $this->update($id, $data);
        Logger::registrar('editar', 'usuarios', $id, $anterior, $data);
    }

    public function deleteUser($id) {
        $anterior = $this->findById($id);
        $this->delete($id);
        Logger::registrar('excluir', 'usuarios', $id, $anterior);
    }

    public function loginExists($login, $excludeId = null) {
        $sql = "SELECT COUNT(*) as total FROM usuarios WHERE login = ?";
        $params = [$login];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'] > 0;
    }

    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) as total FROM usuarios WHERE email = ?";
        $params = [$email];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['total'] > 0;
    }
}
