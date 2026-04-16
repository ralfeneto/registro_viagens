<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">
                <i class="fas fa-user me-2"></i><?= htmlspecialchars($titulo ?? 'Pessoa') ?>
            </h2>
            <div class="text-muted">
                <?= htmlspecialchars($pessoa['nome'] ?? '') ?>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/anexos/solicitacao_avulsa?tipo=<?= urlencode($tipo) ?>&id=<?= (int) ($pessoa['id'] ?? 0) ?>"
               class="btn btn-outline-warning" title="Criar solicitação sem vínculo com registro de viagem">
                <i class="fas fa-file-signature me-1"></i>Solicitação avulsa
            </a>
            <a href="<?= BASE_URL ?>/anexos" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Voltar
            </a>
        </div>
    </div>

    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Data</th>
                        <th>Protocolos</th>
                        <th>Destino</th>
                        <th>Status</th>
                        <th class="text-end">Diárias</th>
                        <th class="text-end">Total diária</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registros)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Nenhum registro de Anexo II encontrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($registros as $v): ?>
                            <?php
                                $isAvulso = (($v['registro_tipo'] ?? '') === 'avulsa');
                                $dataBase = $isAvulso ? ($v['created_at'] ?? '') : ($v['data_viagem'] ?? '');
                                $data = !empty($dataBase) ? date('d/m/Y', strtotime($dataBase)) : '-';
                                $destino = trim((string) ($v['destino'] ?? ''));
                                $destinoFinal = trim((string) ($v['destino_final_diaria'] ?? ''));
                                if ($isAvulso) {
                                    $destino = 'Solicitação avulsa';
                                } elseif ($destino !== '' && $destinoFinal !== '') {
                                    $destino = $destino . ' / ' . $destinoFinal;
                                } elseif ($destino === '' && $destinoFinal !== '') {
                                    $destino = $destinoFinal;
                                }
                                $destino = $destino !== '' ? $destino : '-';
                                $qtd = !$isAvulso && isset($v['qtd_diarias']) ? (float) $v['qtd_diarias'] : 0.0;
                                $total = !$isAvulso && isset($v['valor_total_diaria']) ? (float) $v['valor_total_diaria'] : 0.0;
                                $protocoloAnexo = trim((string) ($v['anexo_protocolo'] ?? ''));
                                $protocoloViagem = trim((string) ($v['protocolo'] ?? ''));
                                $status = $isAvulso ? 'avulso' : (string) ($v['status'] ?? '-');
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($data) ?></td>
                                <td>
                                    <?php if ($protocoloAnexo !== ''): ?>
                                        <div><strong><?= htmlspecialchars($protocoloAnexo) ?></strong></div>
                                    <?php else: ?>
                                        <div class="text-muted">A gerar ao abrir</div>
                                    <?php endif; ?>
                                    <?php if ($isAvulso): ?>
                                        <div class="small"><span class="badge bg-warning text-dark">Avulso</span></div>
                                    <?php elseif ($protocoloViagem !== ''): ?>
                                        <div class="small text-muted">Viagem: <?= htmlspecialchars($protocoloViagem) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($destino) ?></td>
                                <td><?= htmlspecialchars($status) ?></td>
                                <td class="text-end"><?= $qtd > 0 ? htmlspecialchars(number_format($qtd, 2, ',', '.')) : '-' ?></td>
                                <td class="text-end"><?= $total > 0 ? 'R$ ' . htmlspecialchars(number_format($total, 2, ',', '.')) : '-' ?></td>
                                <td class="text-center">
                                    <?php if (!$isAvulso && !empty($v['id']) && Permissions::canAccess('viagens', 'view')): ?>
                                        <a href="<?= BASE_URL ?>/viagens/view/<?= (int) ($v['id'] ?? 0) ?>" class="btn btn-sm btn-outline-secondary" title="Ver registro de viagem (conforme permissão)">
                                            <i class="fas fa-bus me-1"></i>Viagem
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($isAvulso): ?>
                                        <a href="<?= BASE_URL ?>/anexos/solicitacao?tipo=<?= urlencode($tipo) ?>&pessoa_id=<?= (int) ($pessoa['id'] ?? 0) ?>&viagem_id=0&avulsa_id=<?= (int) ($v['id'] ?? 0) ?>"
                                           class="btn btn-sm btn-outline-primary" title="Abrir Solicitação de Diária de Viagem (Anexo II)">
                                            <i class="fas fa-eye me-1"></i>Solicitação
                                        </a>
                                    <?php elseif (!empty($v['id'])): ?>
                                        <a href="<?= BASE_URL ?>/anexos/solicitacao?tipo=<?= urlencode($tipo) ?>&pessoa_id=<?= (int) ($pessoa['id'] ?? 0) ?>&viagem_id=<?= (int) $v['id'] ?>"
                                           class="btn btn-sm btn-outline-primary" title="Abrir Solicitação de Diária de Viagem (Anexo II)">
                                            <i class="fas fa-eye me-1"></i>Solicitação
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

