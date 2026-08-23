<?php
/**
 * Tesouraria Pro — Relatório Anual
 * Acesso: qualquer usuário autenticado.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();

$mesesRef = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun',
             7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];
$mesesNome = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
              7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];

$ano = isset($_GET['ano']) ? (int) $_GET['ano'] : (int) date('Y');
if ($ano < 2000 || $ano > 2100) { $ano = (int) date('Y'); }

// Totais mensais de receitas
$stmtR = $pdo->prepare(
    'SELECT MONTH(data_recebimento) AS mes, COALESCE(SUM(valor), 0) AS total
     FROM receitas WHERE YEAR(data_recebimento) = :a GROUP BY MONTH(data_recebimento)'
);
$stmtR->execute([':a' => $ano]);
$recMes = [];
foreach ($stmtR->fetchAll(PDO::FETCH_ASSOC) as $row) { $recMes[(int) $row['mes']] = (float) $row['total']; }

// Totais mensais de despesas
$stmtD = $pdo->prepare(
    'SELECT MONTH(data_pagamento) AS mes, COALESCE(SUM(valor), 0) AS total
     FROM despesas WHERE YEAR(data_pagamento) = :a GROUP BY MONTH(data_pagamento)'
);
$stmtD->execute([':a' => $ano]);
$desMes = [];
foreach ($stmtD->fetchAll(PDO::FETCH_ASSOC) as $row) { $desMes[(int) $row['mes']] = (float) $row['total']; }

$labels = [];
$receitasMes = [];
$despesasMes = [];
$tabela = [];
$saldoAcumulado = 0;
for ($m = 1; $m <= 12; $m++) {
    $rec = $recMes[$m] ?? 0.0;
    $des = $desMes[$m] ?? 0.0;
    $saldoMes = $rec - $des;
    $saldoAcumulado += $saldoMes;
    $labels[] = $mesesRef[$m];
    $receitasMes[] = $rec;
    $despesasMes[] = $des;
    $tabela[] = [
        'mes'         => $mesesNome[$m],
        'receitas'    => $rec,
        'despesas'    => $des,
        'saldo_mes'   => $saldoMes,
        'saldo_acum'  => $saldoAcumulado,
    ];
}

$paginaAtiva = 'relatorios';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Relatório Anual</h1>
        <p class="text-secondary small mb-0">Visão mensal de <?php echo htmlspecialchars($ano, ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo APP_BASE_URL; ?>/api/relatorios/exportar_pdf.php?tipo=anual&ano=<?php echo htmlspecialchars($ano, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-outline-danger" target="_blank">
            <i class="bi bi-file-earmark-pdf me-1"></i> Exportar PDF
        </a>
        <a href="<?php echo APP_BASE_URL; ?>/api/relatorios/exportar_excel.php?tipo=anual&ano=<?php echo htmlspecialchars($ano, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-outline-success" target="_blank">
            <i class="bi bi-file-earmark-excel me-1"></i> Exportar Excel
        </a>
        <a href="<?php echo APP_BASE_URL; ?>/api/relatorios/exportar_csv.php?tipo=anual&ano=<?php echo htmlspecialchars($ano, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-outline-secondary" target="_blank">
            <i class="bi bi-filetype-csv me-1"></i> Exportar CSV
        </a>
    </div>
</div>

<form method="get" class="row g-2 mb-3 align-items-end">
    <div class="col-6 col-md-3">
        <label class="form-label small">Ano</label>
        <input type="number" class="form-control" name="ano" min="2000" max="2100" required value="<?php echo htmlspecialchars($ano, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-md-2">
        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-funnel me-1"></i> Filtrar</button>
    </div>
</form>

    <div class="card shadow-sm border-0 mb-4" data-reveal>
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-graph-up me-1"></i> Receitas x Despesas por Mês
    </div>
    <div class="card-body">
        <canvas id="graficoLinha" height="120"></canvas>
    </div>
</div>

    <div class="card shadow-sm border-0" data-reveal>
    <div class="card-header bg-white fw-semibold">Resumo Mês a Mês</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mês</th>
                        <th class="text-end">Receitas</th>
                        <th class="text-end">Despesas</th>
                        <th class="text-end">Saldo do Mês</th>
                        <th class="text-end">Saldo Acumulado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tabela as $t): ?>
                        <tr>
                            <td><?php echo $t['mes']; ?></td>
                            <td class="text-end text-success"><?php echo formatarMoeda($t['receitas']); ?></td>
                            <td class="text-end text-danger"><?php echo formatarMoeda($t['despesas']); ?></td>
                            <td class="text-end <?php echo $t['saldo_mes'] < 0 ? 'text-danger' : 'text-success'; ?>">
                                <?php echo formatarMoeda($t['saldo_mes']); ?>
                            </td>
                            <td class="text-end fw-semibold <?php echo $t['saldo_acum'] < 0 ? 'text-danger' : 'text-success'; ?>">
                                <?php echo formatarMoeda($t['saldo_acum']); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';
    var ctx = document.getElementById('graficoLinha');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($labels, JSON_UNESCAPED_UNICODE); ?>,
                datasets: [
                    {
                        label: 'Receitas',
                        data: <?php echo json_encode($receitasMes); ?>,
                        borderColor: '#2a9d8f',
                        backgroundColor: 'rgba(42,157,143,.15)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: 'Despesas',
                        data: <?php echo json_encode($despesasMes); ?>,
                        borderColor: '#dc3545',
                        backgroundColor: 'rgba(220,53,69,.15)',
                        fill: true,
                        tension: 0.3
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
