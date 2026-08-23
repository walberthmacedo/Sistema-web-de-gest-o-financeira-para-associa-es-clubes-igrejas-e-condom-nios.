<?php
/**
 * Tesouraria Pro — Dashboard
 * Acesso: qualquer usuário autenticado (admin, tesoureiro, consulta).
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = Database::getInstance()->getConnection();

$mesAtual = date('Y-m');
$mesesPt = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];

// -------------------- Cards de resumo --------------------
$saldoTotal = $pdo->query('SELECT COALESCE(SUM(saldo_atual), 0) FROM contas_bancarias')->fetchColumn();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(valor), 0) FROM receitas WHERE DATE_FORMAT(data_recebimento, "%Y-%m") = ?');
$stmt->execute([$mesAtual]);
$receitasMes = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(valor), 0) FROM despesas WHERE DATE_FORMAT(data_pagamento, "%Y-%m") = ?');
$stmt->execute([$mesAtual]);
$despesasMes = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM mensalidades WHERE status = ?');
$stmt->execute(['pendente']);
$mensalPendentes = (int) $stmt->fetchColumn();

// -------------------- Gráfico de linha: últimos 6 meses --------------------
$stmt = $pdo->prepare(
    'SELECT DATE_FORMAT(data_recebimento, "%Y-%m") mes, COALESCE(SUM(valor), 0) total
     FROM receitas WHERE data_recebimento >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
     GROUP BY mes'
);
$stmt->execute();
$receitasPorMes = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $receitasPorMes[$r['mes']] = (float) $r['total'];
}

$stmt = $pdo->prepare(
    'SELECT DATE_FORMAT(data_pagamento, "%Y-%m") mes, COALESCE(SUM(valor), 0) total
     FROM despesas WHERE data_pagamento >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
     GROUP BY mes'
);
$stmt->execute();
$despesasPorMes = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $despesasPorMes[$r['mes']] = (float) $r['total'];
}

$labelsLinha = [];
$dataReceitas = [];
$dataDespesas = [];
for ($i = 5; $i >= 0; $i--) {
    $dt = new DateTime("first day of -$i months");
    $chave = $dt->format('Y-m');
    $labelsLinha[] = $mesesPt[(int) $dt->format('n') - 1] . '/' . $dt->format('y');
    $dataReceitas[] = $receitasPorMes[$chave] ?? 0;
    $dataDespesas[] = $despesasPorMes[$chave] ?? 0;
}

// -------------------- Gráfico de pizza: despesas por categoria (mês atual) --------------------
$stmt = $pdo->prepare(
    'SELECT c.nome AS categoria, COALESCE(SUM(d.valor), 0) AS total
     FROM despesas d
     JOIN categorias_financeiras c ON c.id = d.categoria_id
     WHERE d.data_pagamento >= DATE_FORMAT(CURDATE(), "%Y-%m-01")
     GROUP BY c.id, c.nome ORDER BY total DESC'
);
$stmt->execute();
$despesasCat = $stmt->fetchAll(PDO::FETCH_ASSOC);
$pieLabels = array_column($despesasCat, 'categoria');
$pieValores = array_map(static fn($x) => (float) $x['total'], $despesasCat);

// -------------------- Últimas 5 movimentações --------------------
$stmt = $pdo->prepare(
    '((SELECT "receita" AS tipo, r.descricao, r.valor, r.data_recebimento AS data, c.nome AS categoria
       FROM receitas r JOIN categorias_financeiras c ON c.id = r.categoria_id)
     UNION ALL
     (SELECT "despesa" AS tipo, d.descricao, d.valor, d.data_pagamento AS data, c.nome AS categoria
       FROM despesas d JOIN categorias_financeiras c ON c.id = d.categoria_id))
     ORDER BY data DESC LIMIT 5'
);
$stmt->execute();
$ultimas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// -------------------- Alertas: mensalidades atrasadas --------------------
$stmt = $pdo->prepare(
    'SELECT m.nome, mem.valor, mem.data_vencimento, mem.status
     FROM mensalidades mem
     JOIN membros m ON m.id = mem.membro_id
     WHERE mem.status = "atrasado"
        OR (mem.status = "pendente" AND mem.data_vencimento < CURDATE())
     ORDER BY mem.data_vencimento ASC LIMIT 10'
);
$stmt->execute();
$atrasadas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$paginaAtiva = 'dashboard';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2 position-relative">
    <div>
        <h1 class="h3 mb-1" data-split-text data-split-by="chars">Dashboard</h1>
        <p class="text-secondary small mb-0"
           data-typewriter
           data-typewriter-words='["Visão geral das finanças","Acompanhe receitas e despesas","Mensalidades sob controle"]'
           data-typewriter-speed="65" data-typewriter-pause="1800"></p>
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="atualizarKpis"
            data-tooltip="Atualizar indicadores em tempo real" data-tooltip-pos="bottom">
        <i class="bi bi-arrow-clockwise me-1"></i> Atualizar
    </button>
</div>

<!-- Cards de resumo -->
<div class="row g-3 mb-4" id="kpiCards">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100 border-0" data-reveal data-reveal-delay="0" data-tilt data-tilt-max="8" data-hover-reveal>
            <div class="card-body d-flex align-items-center gap-3" data-skeleton-content>
                <span class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width:52px;height:52px;background:rgba(13,59,76,.1);color:var(--tp-primary)">
                    <i class="bi bi-wallet2 fs-4"></i>
                </span>
                <div>
                    <div class="text-secondary small">Saldo Total</div>
                    <div class="fs-5 fw-bold" data-kpi="saldo" data-count-to="<?php echo $saldoTotal; ?>" data-count-prefix="R$ " data-count-decimals="2" data-count-duration="1400"><?php echo formatarMoeda($saldoTotal); ?></div>
                </div>
            </div>
            <div class="hr-overlay">
                <p class="hr-item small mb-2">Soma dos saldos de todas as contas bancárias cadastradas.</p>
                <a class="hr-item hr-cta btn btn-light btn-sm" href="<?php echo APP_BASE_URL; ?>/pages/contas/listar.php">
                    <i class="bi bi-bank me-1"></i> Ver contas
                </a>
            </div>
            <div class="kpi-skeleton card-body d-flex align-items-center gap-3">
                <div class="skeleton" style="width:52px;height:52px;border-radius:50%"></div>
                <div>
                    <div class="skeleton" style="width:80px;height:0.8em"></div>
                    <div class="skeleton skeleton--title mt-2" style="width:120px"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100 border-0" data-reveal data-reveal-delay="80" data-tilt data-tilt-max="8" data-hover-reveal>
            <div class="card-body d-flex align-items-center gap-3" data-skeleton-content>
                <span class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width:52px;height:52px;background:rgba(42,157,143,.12);color:var(--tp-accent)">
                    <i class="bi bi-arrow-down-left-circle fs-4"></i>
                </span>
                <div>
                    <div class="text-secondary small">Receitas do Mês</div>
                    <div class="fs-5 fw-bold text-success" data-kpi="receitas" data-count-to="<?php echo $receitasMes; ?>" data-count-prefix="R$ " data-count-decimals="2" data-count-duration="1400"><?php echo formatarMoeda($receitasMes); ?></div>
                </div>
            </div>
            <div class="hr-overlay">
                <p class="hr-item small mb-2">Total de receitas recebidas no mês atual.</p>
                <a class="hr-item hr-cta btn btn-light btn-sm" href="<?php echo APP_BASE_URL; ?>/pages/receitas/listar.php">
                    <i class="bi bi-arrow-down-left-circle me-1"></i> Ver receitas
                </a>
            </div>
            <div class="kpi-skeleton card-body d-flex align-items-center gap-3">
                <div class="skeleton" style="width:52px;height:52px;border-radius:50%"></div>
                <div>
                    <div class="skeleton" style="width:80px;height:0.8em"></div>
                    <div class="skeleton skeleton--title mt-2" style="width:120px"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100 border-0" data-reveal data-reveal-delay="160" data-tilt data-tilt-max="8" data-hover-reveal>
            <div class="card-body d-flex align-items-center gap-3" data-skeleton-content>
                <span class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width:52px;height:52px;background:rgba(220,53,69,.12);color:#dc3545">
                    <i class="bi bi-arrow-up-right-circle fs-4"></i>
                </span>
                <div>
                    <div class="text-secondary small">Despesas do Mês</div>
                    <div class="fs-5 fw-bold text-danger" data-kpi="despesas" data-count-to="<?php echo $despesasMes; ?>" data-count-prefix="R$ " data-count-decimals="2" data-count-duration="1400"><?php echo formatarMoeda($despesasMes); ?></div>
                </div>
            </div>
            <div class="hr-overlay">
                <p class="hr-item small mb-2">Total de despesas pagas no mês atual.</p>
                <a class="hr-item hr-cta btn btn-light btn-sm" href="<?php echo APP_BASE_URL; ?>/pages/despesas/listar.php">
                    <i class="bi bi-arrow-up-right-circle me-1"></i> Ver despesas
                </a>
            </div>
            <div class="kpi-skeleton card-body d-flex align-items-center gap-3">
                <div class="skeleton" style="width:52px;height:52px;border-radius:50%"></div>
                <div>
                    <div class="skeleton" style="width:80px;height:0.8em"></div>
                    <div class="skeleton skeleton--title mt-2" style="width:120px"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100 border-0" data-reveal data-reveal-delay="240" data-tilt data-tilt-max="8" data-hover-reveal>
            <div class="card-body d-flex align-items-center gap-3" data-skeleton-content>
                <span class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width:52px;height:52px;background:rgba(255,193,7,.15);color:#d39e00">
                    <i class="bi bi-calendar-check fs-4"></i>
                </span>
                <div>
                    <div class="text-secondary small">Mensalidades Pendentes</div>
                    <div class="fs-5 fw-bold" data-kpi="mensal" data-count-to="<?php echo $mensalPendentes; ?>" data-count-duration="1400"><?php echo $mensalPendentes; ?></div>
                </div>
            </div>
            <div class="hr-overlay">
                <p class="hr-item small mb-2">Quantidade de mensalidades ainda não quitadas.</p>
                <a class="hr-item hr-cta btn btn-light btn-sm" href="<?php echo APP_BASE_URL; ?>/pages/mensalidades/listar.php">
                    <i class="bi bi-calendar-check me-1"></i> Ver mensalidades
                </a>
            </div>
            <div class="kpi-skeleton card-body d-flex align-items-center gap-3">
                <div class="skeleton" style="width:52px;height:52px;border-radius:50%"></div>
                <div>
                    <div class="skeleton" style="width:80px;height:0.8em"></div>
                    <div class="skeleton skeleton--title mt-2" style="width:120px"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Gráficos -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm border-0 h-100" data-reveal data-reveal-delay="120" data-reveal-direction="left">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-graph-up me-1"></i> Receitas x Despesas (últimos 6 meses)
            </div>
            <div class="card-body">
                <canvas id="graficoLinha" height="120"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm border-0 h-100" data-reveal data-reveal-delay="200" data-reveal-direction="right">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-pie-chart me-1"></i> Despesas por Categoria (mês)
            </div>
            <div class="card-body">
                <canvas id="graficoPizza" height="120"></canvas>
                <?php if (empty($pieValores)): ?>
                    <p class="text-center text-secondary small mt-3 mb-0">Sem despesas neste mês.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Últimas movimentações + Alertas -->
<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-list-ul me-1"></i> Últimas Movimentações
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Data</th>
                                <th>Descrição</th>
                                <th>Categoria</th>
                                <th class="text-end">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ultimas)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-secondary py-4">Nenhuma movimentação.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ultimas as $mv): ?>
                                    <tr>
                                        <td class="text-secondary small text-nowrap"><?php echo formatarData($mv['data']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $mv['tipo'] === 'receita' ? 'text-bg-success' : 'text-bg-danger'; ?> me-1">
                                                <?php echo $mv['tipo'] === 'receita' ? 'Receita' : 'Despesa'; ?>
                                            </span>
                                            <?php echo htmlspecialchars($mv['descricao'], ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td class="text-secondary small"><?php echo htmlspecialchars($mv['categoria'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="text-end fw-semibold <?php echo $mv['tipo'] === 'receita' ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo $mv['tipo'] === 'receita' ? '+' : '-'; ?><?php echo formatarMoeda($mv['valor']); ?>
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
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold text-danger">
                <i class="bi bi-exclamation-triangle me-1"></i> Mensalidades Atrasadas
            </div>
            <div class="card-body">
                <?php if (empty($atrasadas)): ?>
                    <p class="text-center text-secondary small my-4">Nenhuma mensalidade atrasada. 🎉</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($atrasadas as $a): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($a['nome'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <small class="text-secondary">Venc: <?php echo formatarData($a['data_vencimento']); ?></small>
                                </div>
                                <span class="badge text-bg-warning rounded-pill"><?php echo formatarMoeda($a['valor']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var corPrimaria = getComputedStyle(document.documentElement).getPropertyValue('--tp-primary').trim() || '#0d3b4c';
    var corAcerto = getComputedStyle(document.documentElement).getPropertyValue('--tp-accent').trim() || '#2a9d8f';
    var corPerigo = '#dc3545';

    // Gráfico de linha
    var ctxLinha = document.getElementById('graficoLinha');
    if (ctxLinha) {
        new Chart(ctxLinha, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($labelsLinha, JSON_UNESCAPED_UNICODE); ?>,
                datasets: [
                    {
                        label: 'Receitas',
                        data: <?php echo json_encode($dataReceitas); ?>,
                        borderColor: corAcerto,
                        backgroundColor: 'rgba(42,157,143,.15)',
                        tension: 0.3, fill: true
                    },
                    {
                        label: 'Despesas',
                        data: <?php echo json_encode($dataDespesas); ?>,
                        borderColor: corPerigo,
                        backgroundColor: 'rgba(220,53,69,.12)',
                        tension: 0.3, fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    // Gráfico de pizza
    var ctxPizza = document.getElementById('graficoPizza');
    if (ctxPizza) {
        new Chart(ctxPizza, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($pieLabels, JSON_UNESCAPED_UNICODE); ?>,
                datasets: [{
                    data: <?php echo json_encode($pieValores); ?>,
                    backgroundColor: ['#0d3b4c','#2a9d8f','#e9c46a','#f4a261','#e76f51','#264653','#8ab17d','#bc6c25'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    // -------------------- Atualizar indicadores (Skeleton Loading) --------------------
    var btnAtualizar = document.getElementById('atualizarKpis');
    var wrapKpis = document.getElementById('kpiCards');
    if (btnAtualizar && wrapKpis) {
        btnAtualizar.addEventListener('click', function () {
            if (wrapKpis.classList.contains('is-loading')) {
                return;
            }
            // Mostra os skeletons (o CSS esconde o conteúdo real marcado)
            wrapKpis.classList.add('is-loading');
            btnAtualizar.disabled = true;
            btnAtualizar.classList.add('disabled');

            fetch((window.BASE_URL || '') + '/api/dashboard/indicadores.php')
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data || !data.ok) {
                        if (window.showToast) {
                            showToast({ type: 'warning', message: 'Não foi possível atualizar os indicadores.', duration: 4000 });
                        }
                        return;
                    }
                    ['saldo', 'receitas', 'despesas', 'mensal'].forEach(function (chave) {
                        var el = wrapKpis.querySelector('[data-kpi="' + chave + '"]');
                        if (el && data[chave]) {
                            el.textContent = data[chave].fmt;
                        }
                    });
                    if (window.showToast) {
                        showToast({ type: 'success', message: 'Indicadores atualizados com sucesso.', duration: 3500 });
                    }
                    if (window.triggerConfetti) {
                        var rb = btnAtualizar.getBoundingClientRect();
                        triggerConfetti({
                            x: rb.left + rb.width / 2,
                            y: rb.top + rb.height / 2,
                            particleCount: 70
                        });
                    }
                })
                .catch(function () {
                    if (window.showToast) {
                        showToast({ type: 'error', message: 'Erro ao atualizar os indicadores.', duration: 4500 });
                    }
                })
                .finally(function () {
                    // Pequeno atraso p/ o shimmer ser perceptível
                    setTimeout(function () {
                        wrapKpis.classList.remove('is-loading');
                        btnAtualizar.disabled = false;
                        btnAtualizar.classList.remove('disabled');
                    }, 500);
                });
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
