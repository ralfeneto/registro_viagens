<?php
    $f = is_array($form ?? null) ? $form : [];
    $viagemArr = is_array($viagem ?? null) ? $viagem : [];
    $anexoArr = is_array($anexoSolicitacao ?? null) ? $anexoSolicitacao : [];
    $avulsaArr = is_array($solicitacaoAvulsa ?? null) ? $solicitacaoAvulsa : [];
    $viagemIdHidden = (int) ($viagemArr['id'] ?? 0);
    $avulsaIdHidden = (int) ($avulsaArr['id'] ?? 0);
    $voltarHref = BASE_URL . '/anexos/pessoa?tipo=' . rawurlencode($tipo) . '&id=' . (int) ($pessoaId ?? 0);
?>
<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="fas fa-file-signature me-2"></i>Solicitação de Diária de Viagem</h2>
            <div class="text-muted">
                <?php if (!empty($anexoArr['protocolo'])): ?>
                    Protocolo Anexo II: <strong><?= htmlspecialchars($anexoArr['protocolo']) ?></strong> —
                <?php endif; ?>
                <?php if (!empty($viagemArr['protocolo'])): ?>
                    Viagem: <strong><?= htmlspecialchars($viagemArr['protocolo']) ?></strong> —
                <?php else: ?>
                    <span class="badge bg-warning text-dark me-2">Avulsa (sem viagem vinculada)</span>
                <?php endif; ?>
                <?= htmlspecialchars($pessoaNome ?? '') ?>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= htmlspecialchars($voltarHref) ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Voltar
            </a>
        </div>
    </div>

    <?php if (!empty($_GET['saved'])): ?>
        <div class="alert alert-info small py-2 mb-0">
            Versão salva: <strong>Visualizar</strong> e <strong>Baixar PDF</strong> usam o que foi gravado ao clicar em Salvar.
        </div>
    <?php endif; ?>

    <?php if ($viagemIdHidden === 0 && $avulsaIdHidden > 0): ?>
        <div class="alert alert-warning border mb-3">
            <div class="fw-semibold mb-1">Solicitação avulsa sem registro de viagem vinculado</div>
            <div class="small text-muted mb-2">Esse contexto fica apenas no sistema para controle e auditoria. Não aparece no PDF.</div>
            <label class="form-label mb-1">Motivo da solicitação avulsa</label>
            <textarea class="form-control" name="motivo_avulso" form="formAnexoDiaria" rows="3" required><?= htmlspecialchars($avulsaArr['motivo'] ?? '') ?></textarea>
        </div>
    <?php endif; ?>

    <?php
    $qtdDiariasV = isset($viagemArr['qtd_diarias']) ? (float) $viagemArr['qtd_diarias'] : 0.0;
    $fmtBr = static function ($n) {
        return number_format((float) $n, 2, ',', '.');
    };
    ?>
    <?php if ($viagemIdHidden > 0 && $qtdDiariasV > 0): ?>
        <div class="alert alert-light border mb-3 small">
            <strong>Diárias na folha de viagem:</strong>
            quantidade <strong><?= htmlspecialchars($fmtBr($qtdDiariasV)) ?></strong>
            <?php if (!empty($viagemArr['valor_diaria'])): ?>
                — valor unitário R$ <?= htmlspecialchars($fmtBr((float) $viagemArr['valor_diaria'])) ?>
            <?php endif; ?>
            <?php if (!empty($viagemArr['valor_total_diaria'])): ?>
                — total diárias no registro R$ <?= htmlspecialchars($fmtBr((float) $viagemArr['valor_total_diaria'])) ?>
            <?php endif; ?>
            <span class="text-muted">(aparece também no PDF do anexo.)</span>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" action="<?= BASE_URL ?>/pdf/solicitacao_diaria" id="formAnexoDiaria">
                <?= Auth::csrfField() ?>

                <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo) ?>">
                <input type="hidden" name="pessoa_id" value="<?= (int) ($pessoaId ?? 0) ?>">
                <input type="hidden" name="viagem_id" value="<?= $viagemIdHidden ?>">
                <input type="hidden" name="avulsa_id" value="<?= $avulsaIdHidden ?>">
                <input type="hidden" name="anexo_solicitacao_id" value="<?= (int) ($anexoArr['id'] ?? 0) ?>">
                <input type="hidden" name="anexo_protocolo" value="<?= htmlspecialchars($anexoArr['protocolo'] ?? '') ?>">
                <input type="hidden" name="viagem_servidor_id" value="<?= (int) ($viagemServidorId ?? 0) ?>">

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Exercício (ano)</label>
                        <input type="text" class="form-control" name="exercicio" value="<?= htmlspecialchars($f['exercicio'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Data da solicitação (mesma do ofício)</label>
                        <input type="text" class="form-control" name="data_solicitacao" value="<?= htmlspecialchars($f['data_solicitacao'] ?? '') ?>" placeholder="dd/mm/aaaa">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Solicitante</label>
                        <input type="text" class="form-control bg-light" name="solicitante" value="<?= htmlspecialchars($f['solicitante'] ?? '') ?>" readonly title="Nome do usuário logado no sistema; não pode ser alterado aqui.">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Função / Cargo</label>
                        <input type="text" class="form-control bg-light" name="funcao_cargo" value="<?= htmlspecialchars($f['funcao_cargo'] ?? '') ?>" readonly title="Valor fixo conforme o cadastro da pessoa (motorista, enfermeira ou servidor).">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Período</label>
                        <input type="text" class="form-control" name="periodo" value="<?= htmlspecialchars($f['periodo'] ?? '') ?>" placeholder="(por enquanto sem dados)">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Início</label>
                        <input type="text" class="form-control" name="inicio" value="<?= htmlspecialchars($f['inicio'] ?? '') ?>" placeholder="dd/mm/aaaa">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Término</label>
                        <input type="text" class="form-control" name="termino" value="<?= htmlspecialchars($f['termino'] ?? '') ?>" placeholder="dd/mm/aaaa">
                    </div>
                    <div class="col-md-6"></div>

                    <div class="col-md-6">
                        <label class="form-label">Localidade(s)</label>
                        <input type="text" class="form-control" name="localidades" value="<?= htmlspecialchars($f['localidades'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Cidade(s)</label>
                        <input type="text" class="form-control" name="cidades" id="anexo_cidades" value="<?= htmlspecialchars($f['cidades'] ?? '') ?>" autocomplete="address-level2">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Estado(s)</label>
                        <input type="text" class="form-control" name="estados" id="anexo_estados" value="<?= htmlspecialchars($f['estados'] ?? '') ?>" placeholder="UF" autocomplete="address-level1">
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="anexo_btn_uf" title="Busca a UF pelo nome da cidade (OpenStreetMap)">
                                Preencher UF pela cidade
                            </button>
                        </div>
                        <div class="form-text small text-muted" id="anexo_uf_msg"></div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Objetivo</label>
                        <textarea class="form-control" name="objetivo" rows="4"><?= htmlspecialchars($f['objetivo'] ?? '') ?></textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Diária (valor solicitado)</label>
                        <input type="text" class="form-control anexo-valor-parcial" name="despesa_diaria_solicitada" value="<?= htmlspecialchars($f['despesa_diaria_solicitada'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Alimentação (valor solicitado)</label>
                        <input type="text" class="form-control anexo-valor-parcial" name="despesa_alimentacao_solicitada" value="<?= htmlspecialchars($f['despesa_alimentacao_solicitada'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Transporte urbano (valor solicitado)</label>
                        <input type="text" class="form-control anexo-valor-parcial" name="despesa_transporte_urbano_solicitada" value="<?= htmlspecialchars($f['despesa_transporte_urbano_solicitada'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Passagem (valor solicitado)</label>
                        <input type="text" class="form-control anexo-valor-parcial" name="despesa_passagem_solicitada" value="<?= htmlspecialchars($f['despesa_passagem_solicitada'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Total (valor solicitado)</label>
                        <input type="text" class="form-control bg-light" name="despesa_total_solicitada" id="anexo_total" value="<?= htmlspecialchars($f['despesa_total_solicitada'] ?? '') ?>" readonly title="Calculado automaticamente: soma dos quatro itens acima.">
                        <div class="form-text mb-1">O total é sempre a soma de <strong>Diária + Alimentação + Transporte urbano + Passagem</strong> (no PDF e ao salvar).</div>
                        <div class="small"><span class="text-muted">Soma dos quatro itens:</span> <strong id="anexo_total_sugerido">—</strong></div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end flex-wrap gap-2">
                    <button type="submit" class="btn btn-outline-primary" name="acao" value="visualizar" formtarget="_blank">
                        <i class="fas fa-eye me-1"></i>Visualizar
                    </button>
                    <button type="submit" class="btn btn-primary" formaction="<?= BASE_URL ?>/anexos/salvar" formmethod="post">
                        <i class="fas fa-save me-1"></i>Salvar
                    </button>
                    <button type="submit" class="btn btn-success" name="acao" value="baixar" formtarget="_blank">
                        <i class="fas fa-download me-1"></i>Baixar PDF
                    </button>
                </div>
                <p class="text-muted small mt-2 mb-0">
                    <strong>Salvar</strong> grava a versão usada no PDF. <strong>Visualizar</strong> e <strong>Baixar PDF</strong> abrem em nova aba.
                </p>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    var base = <?= json_encode(rtrim(BASE_URL, '/'), JSON_UNESCAPED_UNICODE) ?>;
    var isVinculada = <?= json_encode(((int) ($viagemArr['id'] ?? 0)) > 0) ?>;

    function parseMoneyBR(s) {
        s = (s || '').replace(/R\$\s?/gi, '').trim();
        if (!s) return 0;
        s = s.replace(/\./g, '').replace(',', '.');
        var n = parseFloat(s);
        return isNaN(n) ? 0 : n;
    }
    function formatMoneyBR(n) {
        return n.toFixed(2).replace('.', ',');
    }

    var c = document.getElementById('anexo_cidades');
    var e = document.getElementById('anexo_estados');
    var ufMsg = document.getElementById('anexo_uf_msg');
    var btnUf = document.getElementById('anexo_btn_uf');

    if (btnUf && c && e) {
        btnUf.addEventListener('click', function () {
            var q = c.value.trim();
            ufMsg.textContent = '';
            if (!q) {
                ufMsg.textContent = 'Informe ao menos o nome da cidade.';
                return;
            }
            btnUf.disabled = true;
            fetch(base + '/api/cidadeUf?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                .then(function (x) {
                    if (x.j && x.j.ok && x.j.uf) {
                        e.value = x.j.uf;
                        ufMsg.textContent = 'UF sugerida: ' + x.j.uf + (x.j.label ? ' (' + x.j.label + ')' : '');
                    } else {
                        ufMsg.textContent = (x.j && x.j.message) ? x.j.message : 'Não foi possível obter a UF.';
                    }
                })
                .catch(function () { ufMsg.textContent = 'Erro ao consultar. Tente de novo.'; })
                .finally(function () { btnUf.disabled = false; });
        });
    }

    // Quando houver viagem vinculada, tentamos preencher a UF automaticamente ao abrir,
    // sem depender do clique do operador.
    (function autoPreencherUfAoAbrir() {
        if (!isVinculada) return;
        if (!btnUf || !c || !e) return;
        if ((e.value || '').trim() !== '') return;
        var q = (c.value || '').trim();
        if (!q) return;
        // Reaproveita o mesmo comportamento do botão.
        btnUf.click();
    })();

    var parciais = document.querySelectorAll('.anexo-valor-parcial');
    var totalEl = document.getElementById('anexo_total');
    var totalSug = document.getElementById('anexo_total_sugerido');

    function recalcSoma() {
        var s = 0;
        parciais.forEach(function (inp) { s += parseMoneyBR(inp.value); });
        var txt = formatMoneyBR(s);
        if (totalSug) totalSug.textContent = 'R$ ' + txt;
        if (totalEl) totalEl.value = txt;
    }
    parciais.forEach(function (inp) { inp.addEventListener('input', recalcSoma); });
    recalcSoma();
})();
</script>
