<div class="container-fluid p-4">

    <!-- Page Header -->
    <div class="page-header d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h4>
            <?php
            $p = Auth::perfil();
            if ($p === 'sec_agendamento') {
                echo '<small class="text-muted">Contexto: carros e vans (agenda normal)</small>';
            } elseif ($p === 'sec_ambulancia') {
                echo '<small class="text-muted">Contexto: ambulâncias</small>';
            }
            ?>
        </div>
        <span class="text-muted">
            <i class="fas fa-calendar-alt me-1"></i>
            <?= date('d/m/Y') ?>
        </span>
    </div>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-warning text-white me-3">
                        <i class="fas fa-route"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?= (int)($veiculoStats['em_viagem'] ?? 0) ?></div>
                        <div class="stat-label">Veículos em Viagem</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-success text-white me-3">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?= (int)($veiculoStats['disponivel'] ?? 0) ?></div>
                        <div class="stat-label">Veículos Disponíveis</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-primary text-white me-3">
                        <i class="fas fa-car-side"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?= (int)$viagensHoje ?></div>
                        <div class="stat-label">Viagens Hoje</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-info text-white me-3">
                        <i class="fas fa-tachometer-alt"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?= number_format((float)$kmMes, 0, ',', '.') ?></div>
                        <div class="stat-label">KM Rodados (Mês)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Viagens do Mês -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-secondary text-white me-3">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?= (int)$viagensMes ?></div>
                        <div class="stat-label">Viagens do Mês</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Últimas Viagens -->
    <div class="table-container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Últimas Viagens</h5>
            <a href="<?= BASE_URL ?>/viagens" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-list me-1"></i>Ver Todas
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Protocolo</th>
                        <th>Data</th>
                        <th>Motorista</th>
                        <th>Destino</th>
                        <th>Placa</th>
                        <th>Status</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($ultimasViagens)): ?>
                        <?php foreach ($ultimasViagens as $viagem): ?>
                            <?php
                                $statusKey = $viagem['status'] ?? '';
                                $statusInfo = STATUS_VIAGEM[$statusKey] ?? ['label' => $statusKey, 'cor' => 'secondary'];
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($viagem['protocolo'] ?? '') ?></strong></td>
                                <td><?= !empty($viagem['data_viagem']) ? date('d/m/Y', strtotime($viagem['data_viagem'])) : '-' ?></td>
                                <td><?= htmlspecialchars($viagem['motorista_nome'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($viagem['destino'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($viagem['placa'] ?? '-') ?></td>
                                <td>
                                    <span class="badge badge-<?= htmlspecialchars($statusKey) ?>">
                                        <?= htmlspecialchars($statusInfo['label']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/viagens/view/<?= (int)$viagem['id'] ?>" 
                                       class="btn btn-sm btn-outline-primary btn-action" title="Visualizar">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                Nenhuma viagem registrada.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (Auth::isAdmin()): ?>

        <!-- Logs do Sistema -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Logs do Sistema</h5>
                <a href="<?= BASE_URL ?>/logs" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-list me-1"></i>Ver Todos
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Usuário</th>
                            <th>Ação</th>
                            <th>Tabela</th>
                            <th>Registro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($ultimosLogs)): ?>
                            <?php foreach ($ultimosLogs as $log): ?>
                                <tr>
                                    <td><?= !empty($log['created_at']) ? date('d/m/Y H:i', strtotime($log['created_at'])) : '-' ?></td>
                                    <td><?= htmlspecialchars($log['usuario_nome'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge bg-dark"><?= htmlspecialchars($log['acao'] ?? '') ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($log['tabela'] ?? '-') ?></td>
                                    <td><?= (int)($log['registro_id'] ?? 0) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Nenhum log registrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Controle de Usuários -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><i class="fas fa-users-cog me-2"></i>Controle de Usuários</h5>
                <div>
                    <a href="<?= BASE_URL ?>/usuarios/create" class="btn btn-sm btn-success">
                        <i class="fas fa-user-plus me-1"></i>Novo Usuário
                    </a>
                    <a href="<?= BASE_URL ?>/usuarios" class="btn btn-sm btn-outline-primary ms-1">
                        <i class="fas fa-list me-1"></i>Ver Todos
                    </a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Login</th>
                            <th>E-mail</th>
                            <th>Perfil</th>
                            <th>Status</th>
                            <th>Último Acesso</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($usuarios)): ?>
                            <?php foreach ($usuarios as $usr): ?>
                                <?php $isCurrentUser = ((int)$usr['id'] === (int)Auth::id()); ?>
                                <tr>
                                    <td><?= htmlspecialchars($usr['nome'] ?? '') ?></td>
                                    <td><code><?= htmlspecialchars($usr['login'] ?? '') ?></code></td>
                                    <td><?= htmlspecialchars($usr['email'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?= htmlspecialchars(PERFIS[$usr['perfil']] ?? $usr['perfil']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (($usr['status'] ?? '') === 'ativo'): ?>
                                            <span class="badge bg-success">Ativo</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Inativo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= !empty($usr['ultimo_acesso']) ? date('d/m/Y H:i', strtotime($usr['ultimo_acesso'])) : 'Nunca' ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= BASE_URL ?>/usuarios/edit/<?= (int)$usr['id'] ?>" 
                                           class="btn btn-sm btn-outline-primary btn-action" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>/usuarios/resetPassword/<?= (int)$usr['id'] ?>" 
                                           class="btn btn-sm btn-outline-warning btn-action" title="Resetar Senha"
                                           onclick="return confirm('Resetar a senha deste usuário?')">
                                            <i class="fas fa-key"></i>
                                        </a>
                                        <?php if (!$isCurrentUser): ?>
                                            <a href="<?= BASE_URL ?>/usuarios/delete/<?= (int)$usr['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger btn-action" title="Excluir"
                                               onclick="return confirm('Tem certeza que deseja excluir este usuário?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Nenhum usuário cadastrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>

</div>
