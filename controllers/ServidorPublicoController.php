<?php
require_once __DIR__ . '/../models/ServidorPublico.php';
require_once __DIR__ . '/../models/Viagem.php';

class ServidorPublicoController extends Controller {
    private $model;

    public function __construct() {
        $this->model = new ServidorPublico();
    }

    private function canManageServidoresPublicos() {
        return Auth::isAdmin()
            || Auth::perfil() === 'sec_agendamento'
            || Auth::perfil() === 'sec_diaria'
            || Permissions::canManageByLoginException('servidores_publicos');
    }

    public function index() {
        if (!$this->canManageServidoresPublicos() && !Permissions::canDelete()) {
            // Mantém consistente com outros controllers: sem permissão -> redireciona
            $this->setFlash('danger', 'Sem permissão para acessar servidores públicos.');
            $this->redirect('dashboard');
        }

        $servidores = $this->model->findAllFiltradoPorPerfil();

        $this->render('servidores_publicos/index', [
            'servidores' => $servidores,
            'flash' => $this->getFlash(),
        ]);
    }

    public function create() {
        if (!$this->canManageServidoresPublicos()) {
            $this->setFlash('danger', 'Sem permissão para cadastrar servidores públicos.');
            $this->redirect('servidores_publicos');
        }

        $this->render('servidores_publicos/create', [
            'flash' => $this->getFlash(),
        ]);
    }

    public function store() {
        if (!$this->canManageServidoresPublicos()) {
            $this->setFlash('danger', 'Sem permissão para cadastrar servidores públicos.');
            $this->redirect('servidores_publicos');
        }

        $this->validateCsrf();

        $nome = trim($_POST['nome'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $cargo = trim($_POST['cargo'] ?? '');
        $status = trim($_POST['status'] ?? '');

        $errors = [];

        if ($nome === '') {
            $errors[] = 'O campo Nome é obrigatório.';
        }
        if ($cargo === '') {
            $errors[] = 'O campo Cargo é obrigatório.';
        }
        if ($telefone === '') {
            $errors[] = 'O campo Telefone é obrigatório.';
        }
        $statusValidos = ['ativo', 'desativado']; // usuário pediu controle de ativo/inativo
        if ($status === '' || !in_array($status, $statusValidos, true)) {
            $errors[] = 'Selecione um status válido.';
        }

        if (!empty($errors)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', implode('<br>', $errors));
            $this->redirect('servidores_publicos/create');
        }

        $data = [
            'nome' => $nome,
            'telefone' => $telefone,
            'cargo' => $cargo,
            'status' => $status,
        ];

        $this->model->createServidorPublico($data);

        $this->setFlash('success', 'Servidor público cadastrado com sucesso!');
        $this->redirect('servidores_publicos');
    }

    public function edit($id) {
        if (!$this->canManageServidoresPublicos()) {
            $this->setFlash('danger', 'Sem permissão para editar servidores públicos.');
            $this->redirect('servidores_publicos');
        }

        $servidor = $this->model->findById($id);
        if (!$servidor) {
            $this->setFlash('danger', 'Servidor público não encontrado.');
            $this->redirect('servidores_publicos');
        }

        $this->render('servidores_publicos/edit', [
            'servidor' => $servidor,
            'flash' => $this->getFlash(),
        ]);
    }

    public function update($id) {
        if (!$this->canManageServidoresPublicos()) {
            $this->setFlash('danger', 'Sem permissão para editar servidores públicos.');
            $this->redirect('servidores_publicos');
        }

        $this->validateCsrf();

        $servidor = $this->model->findById($id);
        if (!$servidor) {
            $this->setFlash('danger', 'Servidor público não encontrado.');
            $this->redirect('servidores_publicos');
        }

        $nome = trim($_POST['nome'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $cargo = trim($_POST['cargo'] ?? '');
        $status = trim($_POST['status'] ?? '');

        $errors = [];

        if ($nome === '') {
            $errors[] = 'O campo Nome é obrigatório.';
        }
        if ($cargo === '') {
            $errors[] = 'O campo Cargo é obrigatório.';
        }
        if ($telefone === '') {
            $errors[] = 'O campo Telefone é obrigatório.';
        }
        $statusValidos = ['ativo', 'desativado'];
        if ($status === '' || !in_array($status, $statusValidos, true)) {
            $errors[] = 'Selecione um status válido.';
        }

        if (!empty($errors)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', implode('<br>', $errors));
            $this->redirect('servidores_publicos/edit/' . $id);
        }

        $data = [
            'nome' => $nome,
            'telefone' => $telefone,
            'cargo' => $cargo,
            'status' => $status,
        ];

        $this->model->updateServidorPublico($id, $data);

        $this->setFlash('success', 'Servidor público atualizado com sucesso!');
        $this->redirect('servidores_publicos');
    }

    public function view($id) {
        $servidor = $this->model->findById($id);
        if (!$servidor) {
            $this->setFlash('danger', 'Servidor público não encontrado.');
            $this->redirect('servidores_publicos');
        }

        // Histórico de viagens vinculadas a este servidor
        try {
            $viagemModel = new Viagem();
            $viagens = $viagemModel->query(
                "SELECT v.*, ve.placa, ve.modelo
                 FROM viagens v
                 JOIN viagem_servidores vs ON vs.viagem_id = v.id
                 LEFT JOIN veiculos ve ON v.veiculo_id = ve.id
                 WHERE vs.servidor_id = ?
                 ORDER BY v.data_viagem DESC, v.id DESC
                 LIMIT 50",
                [$id]
            );
        } catch (Exception $e) {
            $viagens = [];
        }

        $this->render('servidores_publicos/view', [
            'servidor' => $servidor,
            'viagens' => $viagens,
            'flash' => $this->getFlash(),
        ]);
    }

    public function delete($id) {
        if (!Permissions::canDelete()) {
            $this->setFlash('danger', 'Apenas administradores podem excluir servidores públicos.');
            $this->redirect('servidores_publicos');
        }

        $servidor = $this->model->findById($id);
        if (!$servidor) {
            $this->setFlash('danger', 'Servidor público não encontrado.');
            $this->redirect('servidores_publicos');
        }

        try {
            $this->model->deleteServidorPublico($id);
            $this->setFlash('success', 'Servidor público excluído com sucesso!');
            $this->redirect('servidores_publicos');
        } catch (\PDOException $e) {
            $this->setFlash(
                'danger',
                'Não foi possível excluir este servidor público. Verifique se existem vínculos com viagens e tente novamente.'
            );
            $this->redirect('servidores_publicos/view/' . $id);
        }
    }
}

