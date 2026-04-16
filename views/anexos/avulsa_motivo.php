<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="fas fa-file-signature me-2"></i>Nova solicitação avulsa (Anexo II)</h2>
            <div class="text-muted">
                <?= htmlspecialchars($tituloPessoa ?? '') ?>: <strong><?= htmlspecialchars($pessoaNome ?? '') ?></strong>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/anexos/pessoa?tipo=<?= urlencode($tipo) ?>&id=<?= (int) ($pessoaId ?? 0) ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>Voltar
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <p class="text-muted small mb-3">
                Informe o <strong>motivo</strong> desta solicitação sem registro de viagem. Esse texto fica apenas no sistema (não aparece no PDF) e o Anexo II receberá um protocolo avulso próprio para controle.
            </p>
            <form method="post" action="<?= BASE_URL ?>/anexos/solicitacao_avulsa_store">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo) ?>">
                <input type="hidden" name="pessoa_id" value="<?= (int) ($pessoaId ?? 0) ?>">

                <div class="mb-3">
                    <label class="form-label">Motivo da solicitação avulsa</label>
                    <textarea name="motivo" class="form-control" rows="4" required placeholder="Ex.: Ajuste administrativo; documentação retroativa; correção de cadastro; etc."><?= htmlspecialchars(Flash::old('motivo') ?? '') ?></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check me-1"></i>Continuar para o Anexo II
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
