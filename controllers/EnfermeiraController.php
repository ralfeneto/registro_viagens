<?php
require_once __DIR__ . '/../models/Enfermeira.php';

class EnfermeiraController extends Controller {
    private $model;

    public function __construct() {
        if (!Auth::check()) {
            // Front controller já faz esse check, mas mantemos por segurança.
            $this->redirect('auth/login');
        }

        $this->model = new Enfermeira();
    }

    private function canManageEnfermeiras() {
        return Auth::isAdmin()
            || Auth::perfil() === 'sec_ambulancia'
            || Permissions::canManageByLoginException('enfermeiras');
    }

    public function index() {
        if (!Permissions::canAccess('enfermeiras', 'index')) {
            $this->setFlash('danger', 'Sem permissão para acessar enfermeiras.');
            $this->redirect('dashboard');
        }

        $enfermeiras = $this->model->findAllFiltradoPorPerfil();
        $this->render('enfermeiras/index', [
            'enfermeiras' => $enfermeiras,
            'flash' => $this->getFlash(),
        ]);
    }

    public function create() {
        if (!$this->canManageEnfermeiras()) {
            $this->setFlash('danger', 'Sem permissão para cadastrar enfermeiras.');
            $this->redirect('enfermeiras');
        }

        $this->render('enfermeiras/create', [
            'flash' => $this->getFlash(),
        ]);
    }

    public function store() {
        if (!$this->canManageEnfermeiras()) {
            $this->setFlash('danger', 'Sem permissão para cadastrar enfermeiras.');
            $this->redirect('enfermeiras');
        }

        $this->validateCsrf();

        $nome = trim($_POST['nome'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $tipoProfissional = trim($_POST['tipo_profissional'] ?? ($_POST['categoria'] ?? ''));
        $status = trim($_POST['status'] ?? '');

        // Compatibilidade: valores antigos podem vir como "tecnica_enfermagem".
        if ($tipoProfissional === 'tecnica_enfermagem') {
            $tipoProfissional = 'tecnica';
        }

        $errors = [];
        if (empty($nome)) {
            $errors[] = 'O campo Nome é obrigatório.';
        }

        $tiposValidos = array_keys(TIPO_PROFISSIONAL_ENFERMEIRA);
        if (empty($tipoProfissional) || !in_array($tipoProfissional, $tiposValidos, true)) {
            $errors[] = 'Selecione um tipo profissional válido (Enfermeira ou Técnica em Enfermagem).';
        }

        $statusesValidos = ['ativo', 'desativado', 'ferias'];
        if (empty($status) || !in_array($status, $statusesValidos, true)) {
            $errors[] = 'Selecione um status válido.';
        }

        if (!empty($errors)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', implode('<br>', $errors));
            $this->redirect('enfermeiras/create');
        }

        $this->model->createEnfermeira([
            'nome' => $nome,
            'telefone' => $telefone,
            'tipo_profissional' => $tipoProfissional,
            'status' => $status,
        ]);

        $this->setFlash('success', 'Enfermeira cadastrada com sucesso!');
        $this->redirect('enfermeiras');
    }

    public function edit($id) {
        if (!$this->canManageEnfermeiras()) {
            $this->setFlash('danger', 'Sem permissão para editar enfermeiras.');
            $this->redirect('enfermeiras');
        }

        $enfermeira = $this->model->findById($id);
        if (!$enfermeira) {
            $this->setFlash('danger', 'Enfermeira não encontrada.');
            $this->redirect('enfermeiras');
        }

        $this->render('enfermeiras/edit', [
            'enfermeira' => $enfermeira,
            'flash' => $this->getFlash(),
        ]);
    }

    public function update($id) {
        if (!$this->canManageEnfermeiras()) {
            $this->setFlash('danger', 'Sem permissão para editar enfermeiras.');
            $this->redirect('enfermeiras');
        }

        $this->validateCsrf();

        $enfermeira = $this->model->findById($id);
        if (!$enfermeira) {
            $this->setFlash('danger', 'Enfermeira não encontrada.');
            $this->redirect('enfermeiras');
        }

        $nome = trim($_POST['nome'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $tipoProfissional = trim($_POST['tipo_profissional'] ?? ($_POST['categoria'] ?? ''));
        $status = trim($_POST['status'] ?? '');

        // Compatibilidade: valores antigos podem vir como "tecnica_enfermagem".
        if ($tipoProfissional === 'tecnica_enfermagem') {
            $tipoProfissional = 'tecnica';
        }

        $errors = [];
        if (empty($nome)) {
            $errors[] = 'O campo Nome é obrigatório.';
        }

        $tiposValidos = array_keys(TIPO_PROFISSIONAL_ENFERMEIRA);
        if (empty($tipoProfissional) || !in_array($tipoProfissional, $tiposValidos, true)) {
            $errors[] = 'Selecione um tipo profissional válido (Enfermeira ou Técnica em Enfermagem).';
        }

        $statusesValidos = ['ativo', 'desativado', 'ferias'];
        if (empty($status) || !in_array($status, $statusesValidos, true)) {
            $errors[] = 'Selecione um status válido.';
        }

        if (!empty($errors)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', implode('<br>', $errors));
            $this->redirect('enfermeiras/edit/' . $id);
        }

        $this->model->updateEnfermeira((int) $id, [
            'nome' => $nome,
            'telefone' => $telefone,
            'tipo_profissional' => $tipoProfissional,
            'status' => $status,
        ]);

        $this->setFlash('success', 'Enfermeira atualizada com sucesso!');
        $this->redirect('enfermeiras');
    }

    public function view($id) {
        if (!Permissions::canAccess('enfermeiras', 'view')) {
            $this->setFlash('danger', 'Sem permissão para acessar enfermeiras.');
            $this->redirect('dashboard');
        }

        $enfermeira = $this->model->findById($id);
        if (!$enfermeira) {
            $this->setFlash('danger', 'Enfermeira não encontrada.');
            $this->redirect('enfermeiras');
        }

        $viagens = $this->model->findViagensByEnfermeira($id);
        $viagemEnfermeirasTableOk = $this->model->viagemEnfermeirasTableExists();

        $this->render('enfermeiras/view', [
            'enfermeira' => $enfermeira,
            'viagens' => $viagens,
            'viagemEnfermeirasTableOk' => $viagemEnfermeirasTableOk,
            'flash' => $this->getFlash(),
        ]);
    }

    public function delete($id) {
        if (!Permissions::canDelete()) {
            $this->setFlash('danger', 'Apenas administradores podem excluir enfermeiras.');
            $this->redirect('enfermeiras');
        }

        $enfermeira = $this->model->findById($id);
        if (!$enfermeira) {
            $this->setFlash('danger', 'Enfermeira não encontrada.');
            $this->redirect('enfermeiras');
        }

        $this->model->deleteEnfermeira((int) $id);
        $this->setFlash('success', 'Enfermeira excluída com sucesso!');
        $this->redirect('enfermeiras');
    }
}

