<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-paperclip me-2"></i>Anexos</h2>
    </div>

    <ul class="nav nav-tabs" id="anexosTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-motoristas" data-bs-toggle="tab" data-bs-target="#pane-motoristas" type="button" role="tab">
                Motoristas (<?= count($motoristas ?? []) ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-enfermeiras" data-bs-toggle="tab" data-bs-target="#pane-enfermeiras" type="button" role="tab">
                Enfermeiras (<?= count($enfermeiras ?? []) ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-servidores" data-bs-toggle="tab" data-bs-target="#pane-servidores" type="button" role="tab">
                Servidores públicos (<?= count($servidores ?? []) ?>)
            </button>
        </li>
    </ul>

    <div class="tab-content pt-3">
        <div class="tab-pane fade show active" id="pane-motoristas" role="tabpanel">
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Nome</th>
                                <th>Status</th>
                                <th class="text-center">Abrir</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($motoristas)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-4">Nenhum motorista encontrado.</td></tr>
                            <?php else: ?>
                                <?php foreach ($motoristas as $m): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($m['nome'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($m['status'] ?? '-') ?></td>
                                        <td class="text-center">
                                            <a class="btn btn-sm btn-outline-primary"
                                               href="<?= BASE_URL ?>/anexos/pessoa?tipo=motorista&id=<?= (int) $m['id'] ?>">
                                                <i class="fas fa-folder-open me-1"></i>Abrir
                                            </a>
                                            <a class="btn btn-sm btn-outline-warning"
                                               href="<?= BASE_URL ?>/anexos/solicitacao_avulsa?tipo=motorista&id=<?= (int) $m['id'] ?>"
                                               title="Solicitação avulsa (sem viagem)">
                                                <i class="fas fa-file-signature"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="pane-enfermeiras" role="tabpanel">
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Nome</th>
                                <th>Status</th>
                                <th class="text-center">Abrir</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($enfermeiras)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-4">Nenhuma enfermeira encontrada.</td></tr>
                            <?php else: ?>
                                <?php foreach ($enfermeiras as $e): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($e['nome'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($e['status'] ?? '-') ?></td>
                                        <td class="text-center">
                                            <a class="btn btn-sm btn-outline-primary"
                                               href="<?= BASE_URL ?>/anexos/pessoa?tipo=enfermeira&id=<?= (int) $e['id'] ?>">
                                                <i class="fas fa-folder-open me-1"></i>Abrir
                                            </a>
                                            <a class="btn btn-sm btn-outline-warning"
                                               href="<?= BASE_URL ?>/anexos/solicitacao_avulsa?tipo=enfermeira&id=<?= (int) $e['id'] ?>"
                                               title="Solicitação avulsa (sem viagem)">
                                                <i class="fas fa-file-signature"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="pane-servidores" role="tabpanel">
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Nome</th>
                                <th>Cargo</th>
                                <th>Status</th>
                                <th class="text-center">Abrir</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($servidores)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Nenhum servidor público encontrado.</td></tr>
                            <?php else: ?>
                                <?php foreach ($servidores as $s): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($s['nome'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($s['cargo'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($s['status'] ?? '-') ?></td>
                                        <td class="text-center">
                                            <a class="btn btn-sm btn-outline-primary"
                                               href="<?= BASE_URL ?>/anexos/pessoa?tipo=servidor&id=<?= (int) $s['id'] ?>">
                                                <i class="fas fa-folder-open me-1"></i>Abrir
                                            </a>
                                            <a class="btn btn-sm btn-outline-warning"
                                               href="<?= BASE_URL ?>/anexos/solicitacao_avulsa?tipo=servidor&id=<?= (int) $s['id'] ?>"
                                               title="Solicitação avulsa (sem viagem)">
                                                <i class="fas fa-file-signature"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

