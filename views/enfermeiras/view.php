<div class="container-fluid p-4">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4><i class="fas fa-user-md me-2"></i>Enfermeira: <?= htmlspecialchars($enfermeira['nome']) ?></h4>
        </div>
        <div class="d-flex gap-2">
            <?php if (Auth::isAdmin() || Auth::perfil() === 'sec_ambulancia'): ?>
                <a href="<?= BASE_URL ?>/enfermeiras/edit/<?= (int) $enfermeira['id'] ?>" class="btn btn-outline-warning">
                    <i class="fas fa-edit me-1"></i>Editar
                </a>
            <?php endif; ?>

            <?php if (Auth::isAdmin()): ?>
                <a href="<?= BASE_URL ?>/enfermeiras/delete/<?= (int) $enfermeira['id'] ?>"
                   class="btn btn-outline-danger"
                   onclick="return confirm('Tem certeza que deseja excluir esta enfermeira?')">
                    <i class="fas fa-trash me-1"></i>Excluir
                </a>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>/enfermeiras" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Voltar
            </a>
        </div>
    </div>

    <?php if (empty($viagemEnfermeirasTableOk)): ?>
    <div class="alert alert-warning">
        <strong>Atenção:</strong> a tabela <code>viagem_enfermeiras</code> ainda não existe no banco de dados.
        Execute o script SQL em <code>database/INSTALAR_ENFERMEIRAS.sql</code> no phpMyAdmin (ou MySQL) para criar a tabela e habilitar o histórico de viagens por profissional.
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="form-container">
                <h5 class="form-section-title"><i class="fas fa-info-circle me-2"></i>Dados da Enfermeira</h5>
                <table class="table table-sm">
                    <tr><th width="40%">Nome</th><td><strong><?= htmlspecialchars($enfermeira['nome']) ?></strong></td></tr>
                    <tr><th>Tipo Profissional</th><td><?php
                        $tp = $enfermeira['tipo_profissional'] ?? ($enfermeira['categoria'] ?? 'enfermeira');
                        echo htmlspecialchars(TIPO_PROFISSIONAL_ENFERMEIRA[$tp] ?? CATEGORIA_ENFERMEIRA[$tp] ?? $tp);
                    ?></td></tr>
                    <tr><th>Telefone</th><td><?= htmlspecialchars($enfermeira['telefone'] ?? '-') ?></td></tr>
                    <tr><th>Status</th>
                        <td>
                            <?php
                                $statusCores = [
                                    'ativo' => 'success',
                                    'desativado' => 'danger',
                                    'ferias' => 'warning',
                                ];
                                $cor = $statusCores[$enfermeira['status']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $cor ?>"><?= htmlspecialchars($enfermeira['status']) ?></span>
                        </td>
                    </tr>
                    <tr><th>Cadastrado em</th><td><?= !empty($enfermeira['created_at']) ? date('d/m/Y H:i', strtotime($enfermeira['created_at'])) : '-' ?></td></tr>
                </table>
            </div>
        </div>

        <div class="col-md-7">
            <div class="table-container">
                <h5 class="form-section-title"><i class="fas fa-route me-2"></i>Histórico de Viagens</h5>

                <?php if (!empty($viagens)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Protocolo</th>
                                    <th>Data</th>
                                    <th>Destino</th>
                                    <th>Placa</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($viagens as $v): ?>
                                    <tr>
                                        <td><a href="<?= BASE_URL ?>/viagens/view/<?= (int) $v['id'] ?>"><?= htmlspecialchars($v['protocolo']) ?></a></td>
                                        <td><?= !empty($v['data_viagem']) ? date('d/m/Y', strtotime($v['data_viagem'])) : '-' ?></td>
                                        <td><?= htmlspecialchars(mb_strimwidth($v['destino'], 0, 30, '...')) ?></td>
                                        <td><?= htmlspecialchars($v['placa'] ?? '-') ?></td>
                                        <td><span class="badge badge-<?= htmlspecialchars($v['status']) ?>"><?= STATUS_VIAGEM[$v['status']]['label'] ?? $v['status'] ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-3">Nenhuma viagem registrada para esta enfermeira.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

