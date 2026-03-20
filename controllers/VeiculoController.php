<?php
require_once __DIR__ . '/../models/Veiculo.php';

class VeiculoController extends Controller {

    private $model;

    public function __construct() {
        $this->model = new Veiculo();
    }

    public function index() {
        $tipos = Auth::tiposVeiculoPermitidos();
        $veiculos = $this->model->findByTipos($tipos);

        $this->render('veiculos/index', [
            'veiculos' => $veiculos,
            'flash' => $this->getFlash(),
        ]);
    }

    /** Admin (tudo), sec_ambulancia (só ambulância), sec_agendamento (só carro/van) */
    private function canManageVeiculos() {
        return Auth::isAdmin()
            || Auth::perfil() === 'sec_ambulancia'
            || Auth::perfil() === 'sec_agendamento';
    }

    /** sec_agendamento só pode carro/van */
    private function perfilEhAgendaNormal() {
        return Auth::perfil() === 'sec_agendamento';
    }

    public function create() {
        if (!$this->canManageVeiculos()) {
            $this->setFlash('danger', 'Sem permissão para cadastrar veículos.');
            $this->redirect('veiculos');
        }

        $this->render('veiculos/create', [
            'flash' => $this->getFlash(),
            'forcarAmbulancia' => Auth::perfil() === 'sec_ambulancia',
            'forcarCarroVan'   => $this->perfilEhAgendaNormal(),
        ]);
    }

    public function store() {
        if (!$this->canManageVeiculos()) {
            $this->setFlash('danger', 'Sem permissão para cadastrar veículos.');
            $this->redirect('veiculos');
        }

        $this->validateCsrf();

        $modelo = trim($_POST['modelo'] ?? '');
        $placa = strtoupper(trim($_POST['placa'] ?? ''));
        $km_atual = floatval($_POST['km_atual'] ?? 0);
        $tipo = trim($_POST['tipo'] ?? '');
        if (Auth::perfil() === 'sec_ambulancia') {
            $tipo = 'ambulancia';
        }
        if ($this->perfilEhAgendaNormal() && !in_array($tipo, ['carro', 'van'], true)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', 'Na agenda normal só é permitido cadastrar veículo tipo Carro ou Van.');
            $this->redirect('veiculos/create');
        }
        $status = trim($_POST['status'] ?? '');

        $errors = [];

        if (empty($modelo)) {
            $errors[] = 'O campo Modelo é obrigatório.';
        }
        if (empty($placa)) {
            $errors[] = 'O campo Placa é obrigatório.';
        } elseif ($this->model->placaExists($placa)) {
            $errors[] = 'Já existe um veículo com esta placa.';
        }
        if ($km_atual < 0) {
            $errors[] = 'A quilometragem não pode ser negativa.';
        }
        if (empty($tipo) || !isset(TIPOS_VEICULO[$tipo])) {
            $errors[] = 'Selecione um tipo de veículo válido.';
        }
        if (empty($status) || !isset(STATUS_VEICULO[$status])) {
            $errors[] = 'Selecione um status válido.';
        }

        if (!empty($errors)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', implode('<br>', $errors));
            $this->redirect('veiculos/create');
        }

        $this->model->createVeiculo([
            'modelo' => $modelo,
            'placa' => $placa,
            'km_atual' => $km_atual,
            'tipo' => $tipo,
            'status' => $status,
        ]);

        $this->setFlash('success', 'Veículo cadastrado com sucesso!');
        $this->redirect('veiculos');
    }

    public function edit($id) {
        if (!$this->canManageVeiculos()) {
            $this->setFlash('danger', 'Sem permissão para editar veículos.');
            $this->redirect('veiculos');
        }

        $veiculo = $this->model->findById($id);
        if (!$veiculo) {
            $this->setFlash('danger', 'Veículo não encontrado.');
            $this->redirect('veiculos');
        }
        if (Auth::perfil() === 'sec_ambulancia' && $veiculo['tipo'] !== 'ambulancia') {
            $this->setFlash('danger', 'Você só pode editar ambulâncias.');
            $this->redirect('veiculos');
        }
        if ($this->perfilEhAgendaNormal() && $veiculo['tipo'] === 'ambulancia') {
            $this->setFlash('danger', 'Veículos de ambulância são gerenciados pela secretaria de ambulância.');
            $this->redirect('veiculos');
        }

        $this->render('veiculos/edit', [
            'veiculo' => $veiculo,
            'flash' => $this->getFlash(),
            'forcarAmbulancia' => Auth::perfil() === 'sec_ambulancia',
            'forcarCarroVan'   => $this->perfilEhAgendaNormal(),
        ]);
    }

    public function update($id) {
        if (!$this->canManageVeiculos()) {
            $this->setFlash('danger', 'Sem permissão para editar veículos.');
            $this->redirect('veiculos');
        }

        $this->validateCsrf();

        $veiculo = $this->model->findById($id);
        if (!$veiculo) {
            $this->setFlash('danger', 'Veículo não encontrado.');
            $this->redirect('veiculos');
        }

        if (Auth::perfil() === 'sec_ambulancia' && $veiculo['tipo'] !== 'ambulancia') {
            $this->setFlash('danger', 'Você só pode editar ambulâncias.');
            $this->redirect('veiculos');
        }
        if ($this->perfilEhAgendaNormal() && $veiculo['tipo'] === 'ambulancia') {
            $this->setFlash('danger', 'Veículos de ambulância são gerenciados pela secretaria de ambulância.');
            $this->redirect('veiculos');
        }

        $modelo = trim($_POST['modelo'] ?? '');
        $placa = strtoupper(trim($_POST['placa'] ?? ''));
        $km_atual = floatval($_POST['km_atual'] ?? 0);
        $tipo = trim($_POST['tipo'] ?? '');
        if (Auth::perfil() === 'sec_ambulancia') {
            $tipo = 'ambulancia';
        }
        if ($this->perfilEhAgendaNormal() && !in_array($tipo, ['carro', 'van'], true)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', 'Na agenda normal só é permitido Carro ou Van.');
            $this->redirect('veiculos/edit/' . $id);
        }
        $status = trim($_POST['status'] ?? '');

        $errors = [];

        if (empty($modelo)) {
            $errors[] = 'O campo Modelo é obrigatório.';
        }
        if (empty($placa)) {
            $errors[] = 'O campo Placa é obrigatório.';
        } elseif ($this->model->placaExists($placa, $id)) {
            $errors[] = 'Já existe um veículo com esta placa.';
        }
        if ($km_atual < 0) {
            $errors[] = 'A quilometragem não pode ser negativa.';
        }
        if (empty($tipo) || !isset(TIPOS_VEICULO[$tipo])) {
            $errors[] = 'Selecione um tipo de veículo válido.';
        }
        if (empty($status) || !isset(STATUS_VEICULO[$status])) {
            $errors[] = 'Selecione um status válido.';
        }

        if (!empty($errors)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', implode('<br>', $errors));
            $this->redirect('veiculos/edit/' . $id);
        }

        $this->model->updateVeiculo($id, [
            'modelo' => $modelo,
            'placa' => $placa,
            'km_atual' => $km_atual,
            'tipo' => $tipo,
            'status' => $status,
        ]);

        $this->setFlash('success', 'Veículo atualizado com sucesso!');
        $this->redirect('veiculos');
    }

    public function view($id = null) {
        $veiculo = $this->model->findById($id);
        if (!$veiculo) {
            $this->setFlash('danger', 'Veículo não encontrado.');
            $this->redirect('veiculos');
        }

        $this->render('veiculos/view', [
            'veiculo' => $veiculo,
            'flash' => $this->getFlash(),
        ]);
    }

    public function delete($id) {
        if (!Permissions::canDelete()) {
            $this->setFlash('danger', 'Apenas administradores podem excluir veículos.');
            $this->redirect('veiculos');
        }

        $veiculo = $this->model->findById($id);
        if (!$veiculo) {
            $this->setFlash('danger', 'Veículo não encontrado.');
            $this->redirect('veiculos');
        }

        $this->model->deleteVeiculo($id);
        $this->setFlash('success', 'Veículo excluído com sucesso!');
        $this->redirect('veiculos');
    }
}
