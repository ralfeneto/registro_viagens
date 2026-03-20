<?php
require_once __DIR__ . '/../models/Log.php';
require_once __DIR__ . '/../models/Usuario.php';

class LogController extends Controller {

    public function __construct() {
        if (!Auth::isAdmin()) {
            $this->setFlash('danger', 'Acesso restrito ao administrador.');
            $this->redirect('dashboard');
        }
    }

    public function index() {
        $logModel = new LogModel();
        $usuarioModel = new Usuario();

        $filters = [
            'usuario_id'  => $_GET['usuario_id'] ?? '',
            'acao'        => $_GET['acao'] ?? '',
            'tabela'      => $_GET['tabela'] ?? '',
            'data_inicio' => $_GET['data_inicio'] ?? '',
            'data_fim'    => $_GET['data_fim'] ?? '',
        ];

        $logs = $logModel->findFiltered($filters, 100);
        $usuarios = $usuarioModel->findAll('nome ASC');

        $this->render('logs/index', [
            'logs'     => $logs,
            'usuarios' => $usuarios,
            'filters'  => $filters,
        ]);
    }
}
