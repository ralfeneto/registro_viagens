<?php
require_once __DIR__ . '/../models/Usuario.php';

class UsuarioController extends Controller {

    private $model;

    public function __construct() {
        if (!Auth::isAdmin()) {
            $this->setFlash('danger', 'Acesso restrito a administradores.');
            $this->redirect('dashboard');
        }
        $this->model = new Usuario();
    }

    public function index() {
        $usuarios = $this->model->findAll('nome ASC');
        $flash = $this->getFlash();
        $this->render('usuarios/index', compact('usuarios', 'flash'));
    }

    public function create() {
        $flash = $this->getFlash();
        $this->render('usuarios/create', compact('flash'));
    }

    public function store() {
        $this->validateCsrf();

        $nome   = trim($_POST['nome'] ?? '');
        $login  = trim($_POST['login'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $senha  = $_POST['senha'] ?? '';
        $perfil = $_POST['perfil'] ?? '';
        $status = $_POST['status'] ?? 'ativo';

        $errors = [];

        if (empty($nome)) {
            $errors[] = 'O campo Nome é obrigatório.';
        }
        if (empty($login)) {
            $errors[] = 'O campo Login é obrigatório.';
        } elseif ($this->model->loginExists($login)) {
            $errors[] = 'Este login já está em uso.';
        }
        if (empty($senha)) {
            $errors[] = 'O campo Senha é obrigatório.';
        } elseif (strlen($senha) < 4) {
            $errors[] = 'A senha deve ter pelo menos 4 caracteres.';
        }
        if (empty($perfil) || !array_key_exists($perfil, PERFIS)) {
            $errors[] = 'Selecione um perfil válido.';
        }
        if (empty($email)) {
            $errors[] = 'O campo E-mail é obrigatório.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail válido.';
        } elseif ($this->model->emailExists($email)) {
            $errors[] = 'Já existe um usuário com este e-mail.';
        }

        if (!empty($errors)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', implode('<br>', $errors));
            $this->redirect('usuarios/create');
        }

        $data = [
            'nome'   => $nome,
            'login'  => $login,
            'email'  => $email,
            'senha'  => $senha,
            'perfil' => $perfil,
            'status' => $status,
        ];

        $this->model->createUser($data);
        $this->setFlash('success', 'Usuário criado com sucesso.');
        $this->redirect('usuarios');
    }

    public function edit($id) {
        $usuario = $this->model->findById($id);

        if (!$usuario) {
            $this->setFlash('danger', 'Usuário não encontrado.');
            $this->redirect('usuarios');
        }

        $flash = $this->getFlash();
        $this->render('usuarios/edit', compact('usuario', 'flash'));
    }

    public function update($id) {
        $this->validateCsrf();

        $usuario = $this->model->findById($id);
        if (!$usuario) {
            $this->setFlash('danger', 'Usuário não encontrado.');
            $this->redirect('usuarios');
        }

        $nome   = trim($_POST['nome'] ?? '');
        $login  = trim($_POST['login'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $senha  = $_POST['senha'] ?? '';
        $perfil = $_POST['perfil'] ?? $usuario['perfil'];
        $status = $_POST['status'] ?? $usuario['status'];

        $errors = [];

        if (empty($nome)) {
            $errors[] = 'O campo Nome é obrigatório.';
        }
        if (empty($login)) {
            $errors[] = 'O campo Login é obrigatório.';
        } elseif ($this->model->loginExists($login, $id)) {
            $errors[] = 'Este login já está em uso.';
        }
        if (!empty($senha) && strlen($senha) < 4) {
            $errors[] = 'A senha deve ter pelo menos 4 caracteres.';
        }
        if (empty($perfil) || !array_key_exists($perfil, PERFIS)) {
            $errors[] = 'Selecione um perfil válido.';
        }
        if (empty($email)) {
            $errors[] = 'O campo E-mail é obrigatório.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail válido.';
        } elseif ($this->model->emailExists($email, $id)) {
            $errors[] = 'Já existe um usuário com este e-mail.';
        }

        if ((int)$id === (int)Auth::id()) {
            $perfil = $usuario['perfil'];
            $status = $usuario['status'];
        }

        if (!empty($errors)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', implode('<br>', $errors));
            $this->redirect('usuarios/edit/' . $id);
        }

        $data = [
            'nome'   => $nome,
            'login'  => $login,
            'email'  => $email,
            'perfil' => $perfil,
            'status' => $status,
        ];

        if (!empty($senha)) {
            $data['senha'] = $senha;
        }

        $this->model->updateUser($id, $data);
        $this->setFlash('success', 'Usuário atualizado com sucesso.');
        $this->redirect('usuarios');
    }

    public function delete($id) {
        $this->validateCsrf();

        if ((int)$id === (int)Auth::id()) {
            $this->setFlash('danger', 'Você não pode excluir seu próprio usuário.');
            $this->redirect('usuarios');
        }

        $usuario = $this->model->findById($id);
        if (!$usuario) {
            $this->setFlash('danger', 'Usuário não encontrado.');
            $this->redirect('usuarios');
        }

        $this->model->deleteUser($id);
        $this->setFlash('success', 'Usuário excluído com sucesso.');
        $this->redirect('usuarios');
    }

    public function resetPassword($id) {
        $this->validateCsrf();

        if ((int)$id === (int)Auth::id()) {
            $this->setFlash('danger', 'Use a edição de perfil para alterar sua própria senha.');
            $this->redirect('usuarios');
        }

        $usuario = $this->model->findById($id);
        if (!$usuario) {
            $this->setFlash('danger', 'Usuário não encontrado.');
            $this->redirect('usuarios');
        }

        $novaSenha = trim($_POST['nova_senha'] ?? '');
        if (empty($novaSenha) || strlen($novaSenha) < 4) {
            $this->setFlash('danger', 'A nova senha deve ter pelo menos 4 caracteres.');
            $this->redirect('usuarios');
        }

        $this->model->updateUser($id, ['senha' => $novaSenha]);
        $this->setFlash('success', 'Senha do usuário "' . $usuario['nome'] . '" redefinida com sucesso.');
        $this->redirect('usuarios');
    }
}
