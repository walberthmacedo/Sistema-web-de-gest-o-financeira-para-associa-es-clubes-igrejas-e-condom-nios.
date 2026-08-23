<?php
/**
 * Tesouraria Pro — Relatório Mensal
 * Acesso: qualquer usuário autenticado.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();

$mesesRef = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
             7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];

$mes = isset($_GET['mes']) ? (int) $_GET['mes'] : (int) date('m');
$ano = isset($_GET['ano']) ? (int) $_GET['ano'] : (int) date('Y');
if ($mes < 1 || $mes > 12) { $mes = (int) date('m'); }
if ($ano < 2000 || $ano > 2100) { $ano = (int) date('Y'); }

$params = [':m' => $mes, ':a' => $ano];

// Receitas do período
$stmtR = $pdo->prepare(
    'SELECT r.id, r.descricao, r.valor, r.data_recebimento, r.forma_pagamento, c.nome AS categoria, cb.nome AS conta
     FROM receitas r
     LEFT JOIN categorias_financeiras c ON c.id = r.categoria_id
     LEFT JOIN contas_bancarias cb ON cb.id = r.conta_id
     WHERE MONTH(r.data_recebimento) = :m AND YEAR(r.data_recebimento) = :a
     ORDER BY r.data_recebimento ASC, r.id ASC'
);
$stmtR->execute($params);
$receitas = $stmtR->fetchAll(PDO::FETCH_ASSOC);

// Despesas do período
$stmtD = $pdo->prepare(
    'SELECT d.id, d.descricao, d.valor, d.data_pagamento, d.fornecedor, d.forma_pagamento, c.nome AS categoria, cb.nome AS conta
     FROM despesas d
     LEFT JOIN categorias_financeiras c ON c.id = d.categoria_id
     LEFT JOIN contas_bancarias cb ON cb.id = d.conta_id
     WHERE MONTH(d.data_pagamento) = :m AND YEAR(d.data_pagamento) = :a
     ORDER BY d.data_pagamento ASC, d.id ASC'
);
$stmtD->execute($params);
$despesas = $stmtD->fetchAll(PDO::FETCH_ASSOC);

// Totalizadores
$totalReceitas = (float) array_sum(array_column($receitas, 'valor'));
$totalDespesas = (float) array_sum(array_column($despesas, 'valor'));
$saldoPeriodo = $totalReceitas - $totalDespesas;
$totalCaixa = (float) $pdo->query('SELECT COALESCE(SUM(saldo_atual), 0) FROM contas_bancarias')->fetchColumn();

// Receitas por categoria
$stmtRC = $pdo->prepare(
    'SELECT c.nome AS categoria, COALESCE(SUM(r.valor), 0) AS total
     FROM receitas r JOIN categorias_financeiras c ON c.id = r.categoria_id
     WHERE MONTH(r.data_recebimento) = :m AND YEAR(r.data_recebimento) = :a
     GROUP BY c.id, c.nome ORDER BY c.nome ASC'
);
$stmtRC->execute($params);
$recCat = $stmtRC->fetchAll(PDO::FETCH_ASSOC);

// Despesas por categoria
$stmtDC = $pdo->prepare(
    'SELECT c.nome AS categoria, COALESCE(SUM(d.valor), 0) AS total
     FROM despesas d JOIN categorias_financeiras c ON c.id = d.categoria_id
     WHERE MONTH(d.data_pagamento) = :m AND YEAR(d.data_pagamento) = :a
     GROUP BY c.id, c.nome ORDER BY c.nome ASC'
);
$stmtDC->execute($params);
$desCat = $stmtDC->fetchAll(PDO::FETCH_ASSOC);

// Mescla para o gráfico de barras
$catMap = [];
foreach ($recCat as $r) { $catMap[$r['categoria']]['receita'] = (float) $r['total']; }
foreach ($desCat as $d) { $catMap[$d['categoria']]['despesa'] = (float) $d['total']; }
$labelsCat = array_keys($catMap);
$dadosRecCat = array_map(static fn($c) => $catMap[$c]['receita'] ?? 0, $labelsCat);
$dadosDesCat = array_map(static fn($c) => $catMap[$c]['despesa'] ?? 0, $labelsCat);

$paginaAtiva = 'relatorios';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Relatório Mensal</h1>
        <p class="text-secondary small mb-0"><?php echo htmlspecialchars($mesesRef[$mes] . ' de ' . $ano, ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo APP_BASE_URL; ?>/api/relatorios/exportar_pdf.php?tipo=mensal&mes=<?php echo htmlspecialchars($mes, ENT_QUOTES, 'UTF-8'); ?>&ano=<?php echo htmlspecialchars($ano, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-outline-danger" target="_blank">
            <i class="bi bi-file-earmark-pdf me-1"></i> Exportar PDF
        </a>
        <a href="<?php echo APP_BASE_URL; ?>/api/relatorios/exportar_excel.php?tipo=mensal&mes=<?php echo htmlspecialchars($mes, ENT_QUOTES, 'UTF-8'); ?>&ano=<?php echo htmlspecialchars($ano, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-outline-success" target="_blank">
            <i class="bi bi-file-earmark-excel me-1"></i> Exportar Excel
        </a>
        <a href="<?php echo APP_BASE_URL; ?>/api/relatorios/exportar_csv.php?tipo=mensal&mes=<?php echo htmlspecialchars($mes, ENT_QUOTES, 'UTF-8'); ?>&ano=<?php echo htmlspecialchars($ano, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-outline-secondary" target="_blank">
            <i class="bi bi-filetype-csv me-1"></i> Exportar CSV
        </a>
    </div>
</div>

<!-- Filtro -->
<form method="get" class="row g-2 mb-3 align-items-end">
    <div class="col-6 col-md-3">
        <label class="form-label small">Mês</label>
        <select class="form-select" name="mes">
            <?php for ($i = 1; $i <= 12; $i++): ?>
                <option value="<?php echo $i; ?>" <?php echo $mes === $i ? 'selected' : ''; ?>><?php echo htmlspecialchars($mesesRef[$i], ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endfor; ?>
        </select>
    </div>
    <div class="col-6 col-md-3">
        <label class="form-label small">Ano</label>
        <input type="number" class="form-control" name="ano" min="2000" max="2100" required value="<?php echo htmlspecialchars($ano, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-md-2">
        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-funnel me-1"></i> Filtrar</button>
    </div>
</form>

<!-- Cards de resumo -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-md-3">
        <div class="card shadow-sm border-0 h-100" data-reveal data-tilt>
            <div class="card-body d-flex align-items-center gap-3">
                <span class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width:52px;height:52px;background:rgba(42,157,143,.12);color:var(--tp-accent)">
                    <i class="bi bi-arrow-down-left-circle fs-4"></i>
                </span>
                <div>
                    <div class="text-secondary small">Total Receitas</div>
                    <div class="fs-5 fw-bold text-success"><?php echo formatarMoeda($totalReceitas); ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="card shadow-sm border-0 h-100" data-reveal data-tilt>
            <div class="card-body d-flex align-items-center gap-3">
                <span class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width:52px;height:52px;background:rgba(220,53,69,.12);color:#dc3545">
                    <i class="bi bi-arrow-up-right-circle fs-4"></i>
                </span>
                <div>
                    <div class="text-secondary small">Total Despesas</div>
                    <div class="fs-5 fw-bold text-danger"><?php echo formatarMoeda($totalDespesas); ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="card shadow-sm border-0 h-100" data-reveal data-tilt>
            <div class="card-body d-flex align-items-center gap-3">
                <span class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width:52px;height:52px;background:rgba(13,59,76,.1);color:var(--tp-primary)">
                    <i class="bi bi-wallet2 fs-4"></i>
                </span>
                <div>
                    <div class="text-secondary small">Saldo do Período</div>
                    <div class="fs-5 fw-bold <?php echo $saldoPeriodo < 0 ? 'text-danger' : 'text-success'; ?>">
                        <?php echo formatarMoeda($saldoPeriodo); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="card shadow-sm border-0 h-100" data-reveal data-tilt>
            <div class="card-body d-flex align-items-center gap-3">
                <span class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width:52px;height:52px;background:rgba(13,110,253,.1);color:#0d6efd">
                    <i class="bi bi-cash-coin fs-4"></i>
                </span>
                <div>
                    <div class="text-secondary small">Total em Caixa</div>
                    <div class="fs-5 fw-bold"><?php echo formatarMoeda($totalCaixa); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Gráfico de barras -->
<div class="card shadow-sm border-0 mb-4" data-reveal>
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-bar-chart me-1"></i> Receitas x Despesas por Categoria
    </div>
    <div class="card-body">
        <canvas id="graficoBarras" height="120"></canvas>
        <?php if (empty($labelsCat)): ?>
            <p class="text-center text-secondary small mt-3 mb-0">Sem dados no período.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Tabelas detalhadas -->
<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100" data-reveal>
            <div class="card-header bg-white fw-semibold text-success">
                <i class="bi bi-arrow-down-left-circle me-1"></i> Receitas (<?php echo count($receitas); ?>)
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Data</th>
                                <th>Descrição</th>
                                <th>Categoria</th>
                                <th class="text-end">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($receitas)): ?>
                                <tr><td colspan="4" class="text-center text-secondary py-3">Nenhuma receita.</td></tr>
                            <?php else: ?>
                                <?php foreach ($receitas as $r): ?>
                                    <tr>
                                        <td class="text-secondary small text-nowrap"><?php echo formatarData($r['data_recebimento']); ?></td>
                                        <td><?php echo htmlspecialchars($r['descricao'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="text-secondary small"><?php echo htmlspecialchars($r['categoria'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="text-end text-success"><?php echo formatarMoeda($r['valor']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <th colspan="3" class="text-end">Total</th>
                                <th class="text-end text-success"><?php echo formatarMoeda($totalReceitas); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100" data-reveal>
            <div class="card-header bg-white fw-semibold text-danger">
                <i class="bi bi-arrow-up-right-circle me-1"></i> Despesas (<?php echo count($despesas); ?>)
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Data</th>
                                <th>Descrição</th>
                                <th>Categoria</th>
                                <th class="text-end">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($despesas)): ?>
                                <tr><td colspan="4" class="text-center text-secondary py-3">Nenhuma despesa.</td></tr>
                            <?php else: ?>
                                <?php foreach ($despesas as $d): ?>
                                    <tr>
                                        <td class="text-secondary small text-nowrap"><?php echo formatarData($d['data_pagamento']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($d['descricao'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php if ($d['fornecedor']): ?><br><small class="text-secondary"><?php echo htmlspecialchars($d['fornecedor'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                                        </td>
                                        <td class="text-secondary small"><?php echo htmlspecialchars($d['categoria'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="text-end text-danger"><?php echo formatarMoeda($d['valor']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <th colspan="3" class="text-end">Total</th>
                                <th class="text-end text-danger"><?php echo formatarMoeda($totalDespesas); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';
    var ctx = document.getElementById('graficoBarras');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labelsCat, JSON_UNESCAPED_UNICODE); ?>,
                datasets: [
                    {
                        label: 'Receitas',
                        data: <?php echo json_encode($dadosRecCat); ?>,
                        backgroundColor: '#2a9d8f'
                    },
                    {
                        label: 'Despesas',
                        data: <?php echo json_encode($dadosDesCat); ?>,
                        backgroundColor: '#dc3545'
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
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
