<?php
require_once __DIR__ . '/../models/Motorista.php';
require_once __DIR__ . '/../models/Viagem.php';

class MotoristaController extends Controller {

    private $model;

    public function __construct() {
        $this->model = new Motorista();
    }

    /** Admin: todos. sec_ambulancia (Ambu): só ambulância. sec_agendamento (Bruno): só carro/van (motoristas não exclusivos de ambulância). */
    private function canManageMotoristas() {
        return Auth::isAdmin() || Auth::perfil() === 'sec_ambulancia' || Auth::perfil() === 'sec_agendamento';
    }

    public function index() {
        $motoristas = $this->model->findAllFiltradoPorPerfil();

        $this->render('motoristas/index', [
            'motoristas' => $motoristas,
            'flash' => $this->getFlash(),
        ]);
    }

    public function create() {
        if (!$this->canManageMotoristas()) {
            $this->setFlash('danger', 'Sem permissão para cadastrar motoristas.');
            $this->redirect('motoristas');
        }
        if (Auth::perfil() === 'sec_ambulancia' && !$this->model->colunaApenasAmbulanciaExiste()) {
            $this->setFlash('danger', 'Execute no MySQL o arquivo database/migration_apenas_ambulancia.sql para criar a coluna necessária; depois volte para cadastrar.');
            $this->redirect('motoristas');
        }

        $this->render('motoristas/create', [
            'flash' => $this->getFlash(),
            'apenasAmbulancia' => Auth::perfil() === 'sec_ambulancia', // Bruno (sec_agendamento) cadastra apenas motoristas de carro/van
            'colunaApenasAmbulancia' => $this->model->colunaApenasAmbulanciaExiste(),
        ]);
    }

    public function store() {
        if (!$this->canManageMotoristas()) {
            $this->setFlash('danger', 'Sem permissão para cadastrar motoristas.');
            $this->redirect('motoristas');
        }

        $this->validateCsrf();

        $nome = trim($_POST['nome'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $carteira_categoria = strtoupper(trim($_POST['carteira_categoria'] ?? ''));
        $viaja = isset($_POST['viaja']) ? 1 : 0;
        $status = trim($_POST['status'] ?? '');

        $errors = [];

        if (empty($nome)) {
            $errors[] = 'O campo Nome é obrigatório.';
        }
        if (empty($status) || !isset(STATUS_MOTORISTA[$status])) {
            $errors[] = 'Selecione um status válido.';
        }
        $categoriasValidas = ['A','B','C','D','E','AB','AC','AD','AE'];
        if (empty($carteira_categoria) || !in_array($carteira_categoria, $categoriasValidas, true)) {
            $errors[] = 'Selecione uma categoria CNH válida.';
        }

        if (!empty($errors)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', implode('<br>', $errors));
            $this->redirect('motoristas/create');
        }

        $data = [
            'nome' => $nome,
            'telefone' => $telefone,
            'carteira_categoria' => $carteira_categoria,
            'viaja' => $viaja,
            'status' => $status,
        ];
        // Só envia apenas_ambulancia se a coluna existir (senão INSERT quebra com Unknown column)
        if ($this->model->colunaApenasAmbulanciaExiste()) {
            if (Auth::perfil() === 'sec_ambulancia') {
                $data['apenas_ambulancia'] = 1;
            } elseif (Auth::perfil() === 'sec_agendamento') {
                $data['apenas_ambulancia'] = 0;
            } elseif (Auth::isAdmin()) {
                $data['apenas_ambulancia'] = isset($_POST['apenas_ambulancia']) ? 1 : 0;
            }
        } elseif (Auth::perfil() === 'sec_ambulancia') {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', 'Atualize o banco: execute no MySQL o arquivo <strong>database/migration_apenas_ambulancia.sql</strong> (cria a coluna apenas_ambulancia). Depois cadastre o motorista de novo.');
            $this->redirect('motoristas/create');
        }
        $this->model->createMotorista($data);

        $this->setFlash('success', 'Motorista cadastrado com sucesso!');
        $this->redirect('motoristas');
    }

    public function edit($id) {
        if (!$this->canManageMotoristas()) {
            $this->setFlash('danger', 'Sem permissão para editar motoristas.');
            $this->redirect('motoristas');
        }

        $motorista = $this->model->findById($id);
        if (!$motorista) {
            $this->setFlash('danger', 'Motorista não encontrado.');
            $this->redirect('motoristas');
        }

        if ($this->model->colunaApenasAmbulanciaExiste()
            && Auth::perfil() === 'sec_ambulancia'
            && empty($motorista['apenas_ambulancia'])) {
            $this->setFlash('danger', 'Você só pode editar motoristas cadastrados para ambulância.');
            $this->redirect('motoristas');
        }
        if ($this->model->colunaApenasAmbulanciaExiste()
            && Auth::perfil() === 'sec_agendamento'
            && !empty($motorista['apenas_ambulancia'])) {
            $this->setFlash('danger', 'Motoristas exclusivos de ambulância são editados pela secretaria de ambulância.');
            $this->redirect('motoristas');
        }
        if (Auth::perfil() === 'sec_ambulancia' && !$this->model->colunaApenasAmbulanciaExiste()) {
            $this->setFlash('danger', 'Execute database/migration_apenas_ambulancia.sql no MySQL para habilitar cadastro/edição de motoristas de ambulância.');
            $this->redirect('motoristas');
        }

        $this->render('motoristas/edit', [
            'motorista' => $motorista,
            'flash' => $this->getFlash(),
            'apenasAmbulancia' => Auth::perfil() === 'sec_ambulancia',
            'colunaApenasAmbulancia' => $this->model->colunaApenasAmbulanciaExiste(),
        ]);
    }

    public function update($id) {
        if (!$this->canManageMotoristas()) {
            $this->setFlash('danger', 'Sem permissão para editar motoristas.');
            $this->redirect('motoristas');
        }

        $this->validateCsrf();

        $motorista = $this->model->findById($id);
        if (!$motorista) {
            $this->setFlash('danger', 'Motorista não encontrado.');
            $this->redirect('motoristas');
        }
        if ($this->model->colunaApenasAmbulanciaExiste()
            && Auth::perfil() === 'sec_ambulancia'
            && empty($motorista['apenas_ambulancia'])) {
            $this->setFlash('danger', 'Você só pode editar motoristas de ambulância.');
            $this->redirect('motoristas');
        }
        if ($this->model->colunaApenasAmbulanciaExiste()
            && Auth::perfil() === 'sec_agendamento'
            && !empty($motorista['apenas_ambulancia'])) {
            $this->setFlash('danger', 'Motoristas de ambulância não podem ser editados pela agenda normal.');
            $this->redirect('motoristas');
        }
        if (Auth::perfil() === 'sec_ambulancia' && !$this->model->colunaApenasAmbulanciaExiste()) {
            $this->setFlash('danger', 'Execute database/migration_apenas_ambulancia.sql no MySQL antes de continuar.');
            $this->redirect('motoristas');
        }

        $nome = trim($_POST['nome'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $carteira_categoria = strtoupper(trim($_POST['carteira_categoria'] ?? ''));
        $viaja = isset($_POST['viaja']) ? 1 : 0;
        $status = trim($_POST['status'] ?? '');

        $errors = [];

        if (empty($nome)) {
            $errors[] = 'O campo Nome é obrigatório.';
        }
        if (empty($status) || !isset(STATUS_MOTORISTA[$status])) {
            $errors[] = 'Selecione um status válido.';
        }
        $categoriasValidas = ['A','B','C','D','E','AB','AC','AD','AE'];
        if (empty($carteira_categoria) || !in_array($carteira_categoria, $categoriasValidas, true)) {
            $errors[] = 'Selecione uma categoria CNH válida.';
        }

        if (!empty($errors)) {
            Flash::setOldInput($_POST);
            $this->setFlash('danger', implode('<br>', $errors));
            $this->redirect('motoristas/edit/' . $id);
        }

        $data = [
            'nome' => $nome,
            'telefone' => $telefone,
            'carteira_categoria' => $carteira_categoria,
            'viaja' => $viaja,
            'status' => $status,
        ];
        if ($this->model->colunaApenasAmbulanciaExiste()) {
            if (Auth::perfil() === 'sec_ambulancia') {
                $data['apenas_ambulancia'] = 1;
            } elseif (Auth::perfil() === 'sec_agendamento') {
                $data['apenas_ambulancia'] = 0;
            } elseif (Auth::isAdmin()) {
                $data['apenas_ambulancia'] = isset($_POST['apenas_ambulancia']) ? 1 : 0;
            }
        } elseif (Auth::perfil() === 'sec_ambulancia') {
            $this->setFlash('danger', 'Atualize o banco executando database/migration_apenas_ambulancia.sql no MySQL antes de editar motoristas de ambulância.');
            $this->redirect('motoristas');
        }
        $this->model->updateMotorista($id, $data);

        $this->setFlash('success', 'Motorista atualizado com sucesso!');
        $this->redirect('motoristas');
    }

    public function view($id = null) {
        $motorista = $this->model->findById($id);
        if (!$motorista) {
            $this->setFlash('danger', 'Motorista não encontrado.');
            $this->redirect('motoristas');
        }

        $viagens = [];
        try {
            $viagemModel = new Viagem();
            $viagens = $viagemModel->query(
                "SELECT v.*, ve.placa, ve.modelo FROM viagens v 
                 LEFT JOIN veiculos ve ON v.veiculo_id = ve.id 
                 WHERE v.motorista_id = ? ORDER BY v.data_viagem DESC LIMIT 50",
                [$id]
            );
        } catch (Exception $e) {
            $viagens = [];
        }

        $this->render('motoristas/view', [
            'motorista' => $motorista,
            'viagens' => $viagens,
            'flash' => $this->getFlash(),
        ]);
    }

    public function delete($id) {
        if (!Permissions::canDelete()) {
            $this->setFlash('danger', 'Apenas administradores podem excluir motoristas.');
            $this->redirect('motoristas');
        }

        $motorista = $this->model->findById($id);
        if (!$motorista) {
            $this->setFlash('danger', 'Motorista não encontrado.');
            $this->redirect('motoristas');
        }

        // Evita erro "feio" de FK/relacionamentos: se o motorista ainda estiver em viagens,
        // mostramos instruções para o usuário finalizar (trocar/excluir as viagens) antes de deletar.
        $viagensVinculadas = [];
        try {
            $viagemModel = new Viagem();
            $viagensVinculadas = $viagemModel->query(
                "SELECT v.protocolo, v.data_viagem
                 FROM viagens v
                 WHERE v.motorista_id = ?
                 ORDER BY v.data_viagem DESC, v.id DESC
                 LIMIT 5",
                [$id]
            );
        } catch (\Throwable $e) {
            // Se não conseguir consultar, ainda assim tentaremos deletar e trataremos falhas abaixo.
            $viagensVinculadas = [];
        }

        if (!empty($viagensVinculadas)) {
            $parts = [];
            foreach ($viagensVinculadas as $v) {
                $prot = (string) ($v['protocolo'] ?? '');
                $data = !empty($v['data_viagem']) ? date('d/m/Y', strtotime((string) $v['data_viagem'])) : '';
                $parts[] = $prot . ($data !== '' ? ' (' . $data . ')' : '');
            }

            $this->setFlash(
                'danger',
                'Não foi possível excluir este motorista porque ele está vinculado a viagens. ' .
                'Viagens encontradas: ' . implode('; ', $parts) . '. ' .
                'Para resolver: abra cada viagem e troque o motorista por outro (ou exclua as viagens vinculadas). ' .
                'Depois, tente excluir o motorista novamente.'
            );
            $this->redirect('motoristas/view/' . $id);
        }

        try {
            $this->model->deleteMotorista($id);
            $this->setFlash('success', 'Motorista excluído com sucesso!');
            $this->redirect('motoristas');
        } catch (\PDOException $e) {
            $this->setFlash(
                'danger',
                'Não foi possível excluir este motorista por causa de vínculos no sistema. ' .
                'Verifique se ele está relacionado a viagens e tente novamente depois de resolver as associações.'
            );
            $this->redirect('motoristas/view/' . $id);
        }
    }
}
