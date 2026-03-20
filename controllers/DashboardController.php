<?php
require_once __DIR__ . '/../models/Viagem.php';
require_once __DIR__ . '/../models/Veiculo.php';
require_once __DIR__ . '/../models/Motorista.php';
require_once __DIR__ . '/../models/Log.php';
require_once __DIR__ . '/../models/Usuario.php';

class DashboardController extends Controller {

    public function index() {
        $tipos = Auth::tiposVeiculoPermitidos();
        
        $veiculoModel = new Veiculo();
        $viagemModel = new Viagem();
        
        $veiculoStats = $veiculoModel->countByStatus($tipos);
        $viagensHoje = $viagemModel->viagensHoje($tipos);
        $kmMes = $viagemModel->kmRodadosMes($tipos);
        $ultimasViagens = $viagemModel->ultimasViagens(10, $tipos);
        
        // Viagens do mês (filtrado por tipo: normal só carro/van, ambulância só ambulância)
        $viagensMes = $viagemModel->countMesPorTipos($tipos);
        
        $data = [
            'veiculoStats'   => $veiculoStats,
            'viagensHoje'    => $viagensHoje,
            'viagensMes'     => $viagensMes,
            'kmMes'          => $kmMes,
            'ultimasViagens' => $ultimasViagens,
        ];
        
        // Admin: logs e usuarios
        if (Auth::isAdmin()) {
            $logModel = new LogModel();
            $data['ultimosLogs'] = $logModel->getUltimos(15);
            
            $usuarioModel = new Usuario();
            $data['usuarios'] = $usuarioModel->findAll('nome ASC');
        }
        
        $this->render('dashboard/index', $data);
    }
}
