<?php
/**
 * Script de instalação do sistema
 * Execute uma vez para criar o banco de dados e os usuários iniciais.
 * Acesse: http://localhost/registro_viagens/install.php
 */

$host = 'localhost';
$user = 'root';
$pass = '';

$mensagens = [];
$erro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Conecta sem selecionar banco
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        // Lê e executa o schema
        $sql = file_get_contents(__DIR__ . '/database/schema.sql');
        $pdo->exec($sql);
        $mensagens[] = "Banco de dados e tabelas criados com sucesso!";

        // Conecta ao banco criado
        $pdo = new PDO("mysql:host=$host;dbname=registro_viagens;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        // Usuários iniciais
        $usuarios = [
            ['Ralfe Neto',              'ralfeneto', 'admin',             '19750912'],
            ['Bruno',                   'bruno',     'sec_agendamento',   '1234'],
            ['Secretaria Ambulância',   'ambu',      'sec_ambulancia',    '5678'],
            ['Cintia',                  'cintia',    'sec_diaria',        '5678'],
            ['Bruna',                   'bruna',     'sec_monitoramento', '1234'],
            ['Gabinete',                'gabinete',  'gabinete',          '1234'],
        ];

        $stmt = $pdo->prepare("INSERT IGNORE INTO usuarios (nome, login, senha, perfil, status) VALUES (?, ?, ?, ?, 'ativo')");
        
        foreach ($usuarios as $u) {
            $hash = password_hash($u[3], PASSWORD_DEFAULT);
            $stmt->execute([$u[0], $u[1], $hash, $u[2]]);
            $mensagens[] = "Usuário '{$u[1]}' ({$u[2]}) criado.";
        }

        $mensagens[] = "";
        $mensagens[] = "=== INSTALAÇÃO CONCLUÍDA COM SUCESSO! ===";
        $mensagens[] = "Acesse: http://localhost/registro_viagens/";
        $mensagens[] = "Login admin: ralfeneto / 19750912";

    } catch (PDOException $e) {
        $erro = true;
        $mensagens[] = "ERRO: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação - Sistema de Controle de Viagens</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center">
                    <h3>Instalação do Sistema de Controle de Viagens</h3>
                    <p class="mb-0">Prefeitura Municipal de Barra do Chapéu</p>
                </div>
                <div class="card-body">
                    <?php if (empty($mensagens)): ?>
                        <div class="alert alert-warning">
                            <strong>Atenção!</strong> Este script vai criar o banco de dados <code>registro_viagens</code> 
                            e os usuários iniciais. Certifique-se de que o MySQL está rodando no XAMPP.
                        </div>
                        <h5>Usuários que serão criados:</h5>
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr><th>Login</th><th>Senha</th><th>Perfil</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>ralfeneto</td><td>19750912</td><td>Administrador</td></tr>
                                <tr><td>bruno</td><td>1234</td><td>Sec. Agendamento (carros/vans)</td></tr>
                                <tr><td>ambu</td><td>5678</td><td>Sec. Ambulância</td></tr>
                                <tr><td>cintia</td><td>5678</td><td>Sec. Diária</td></tr>
                                <tr><td>bruna</td><td>1234</td><td>Sec. Monitoramento</td></tr>
                            </tbody>
                        </table>
                        <form method="POST">
                            <button type="submit" class="btn btn-success btn-lg w-100">
                                Instalar Sistema
                            </button>
                        </form>
                    <?php else: ?>
                        <?php foreach ($mensagens as $msg): ?>
                            <?php if ($msg === ''): ?>
                                <hr>
                            <?php elseif (str_starts_with($msg, 'ERRO')): ?>
                                <div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div>
                            <?php elseif (str_starts_with($msg, '===')): ?>
                                <div class="alert alert-success fw-bold"><?= htmlspecialchars($msg) ?></div>
                            <?php elseif (str_starts_with($msg, 'Acesse')): ?>
                                <div class="alert alert-info">
                                    <?= htmlspecialchars($msg) ?>
                                </div>
                            <?php elseif (str_starts_with($msg, 'Login')): ?>
                                <div class="alert alert-info">
                                    <strong><?= htmlspecialchars($msg) ?></strong>
                                </div>
                            <?php else: ?>
                                <p class="text-success">✓ <?= htmlspecialchars($msg) ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        
                        <?php if (!$erro): ?>
                            <a href="<?= '/registro_viagens/' ?>" class="btn btn-primary btn-lg w-100 mt-3">
                                Acessar o Sistema
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
