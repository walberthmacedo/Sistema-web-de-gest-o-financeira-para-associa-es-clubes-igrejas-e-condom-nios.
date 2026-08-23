<?php
/**
 * Tesouraria Pro — Relatório por Categoria
 * Acesso: qualquer usuário autenticado.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();

$hoje = date('Y-m-d');
$periodoInicio = isset($_GET['periodo_inicio']) ? trim((string) $_GET['periodo_inicio']) : date('Y-m-01');
$periodoFim = isset($_GET['periodo_fim']) ? trim((string) $_GET['periodo_fim']) : $hoje;
$tipo = isset($_GET['tipo']) ? (string) $_GET['tipo'] : 'receita';
if (!in_array($tipo, ['receita', 'despesa'], true)) { $tipo = 'receita'; }

// Valida datas
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $periodoInicio)) { $periodoInicio = date('Y-m-01'); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $periodoFim)) { $periodoFim = $hoje; }
if ($periodoInicio > $periodoFim) { $periodoFim = $periodoInicio; }

$params = [':ini' => $periodoInicio, ':fim' => $periodoFim];

if ($tipo === 'receita') {
    $stmt = $pdo->prepare(
        'SELECT c.nome AS categoria, COALESCE(SUM(r.valor), 0) AS total
         FROM receitas r JOIN categorias_financeiras c ON c.id = r.categoria_id
         WHERE r.data_recebimento BETWEEN :ini AND :fim
         GROUP BY c.id, c.nome ORDER BY total DESC, c.nome ASC'
    );
} else {
    $stmt = $pdo->prepare(
        'SELECT c.nome AS categoria, COALESCE(SUM(d.valor), 0) AS total
         FROM despesas d JOIN categorias_financeiras c ON c.id = d.categoria_id
         WHERE d.data_pagamento BETWEEN :ini AND :fim
         GROUP BY c.id, c.nome ORDER BY total DESC, c.nome ASC'
    );
}
$stmt->execute($params);
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalGeral = (float) array_sum(array_column($categorias, 'total'));

$paleta = ['#0d3b4c', '#2a9d8f', '#e9c46a', '#f4a261', '#e76f51', '#264653', '#8ab17d', '#bc6c25', '#606c38', '#a3b18a', '#457b9d', '#1d3557'];
$labelsCat = array_column($categorias, 'categoria');
$valoresCat = array_map(static fn($c) => (float) $c['total'], $categorias);
$coresCat = array_slice(array_merge($paleta, $paleta), 0, count($labelsCat));

$paginaAtiva = 'relatorios';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Relatório por Categoria</h1>
        <p class="text-secondary small mb-0"><?php echo formatarData($periodoInicio); ?> até <?php echo formatarData($periodoFim); ?> · <?php echo $tipo === 'receita' ? 'Receitas' : 'Despesas'; ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo APP_BASE_URL; ?>/api/relatorios/exportar_pdf.php?tipo=categoria&periodo_inicio=<?php echo htmlspecialchars($periodoInicio, ENT_QUOTES, 'UTF-8'); ?>&periodo_fim=<?php echo htmlspecialchars($periodoFim, ENT_QUOTES, 'UTF-8'); ?>&tipo_cat=<?php echo htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-outline-danger" target="_blank">
            <i class="bi bi-file-earmark-pdf me-1"></i> Exportar PDF
        </a>
        <a href="<?php echo APP_BASE_URL; ?>/api/relatorios/exportar_excel.php?tipo=categoria&periodo_inicio=<?php echo htmlspecialchars($periodoInicio, ENT_QUOTES, 'UTF-8'); ?>&periodo_fim=<?php echo htmlspecialchars($periodoFim, ENT_QUOTES, 'UTF-8'); ?>&tipo_cat=<?php echo htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-outline-success" target="_blank">
            <i class="bi bi-file-earmark-excel me-1"></i> Exportar Excel
        </a>
        <a href="<?php echo APP_BASE_URL; ?>/api/relatorios/exportar_csv.php?tipo=categoria&periodo_inicio=<?php echo htmlspecialchars($periodoInicio, ENT_QUOTES, 'UTF-8'); ?>&periodo_fim=<?php echo htmlspecialchars($periodoFim, ENT_QUOTES, 'UTF-8'); ?>&tipo_cat=<?php echo htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-outline-secondary" target="_blank">
            <i class="bi bi-filetype-csv me-1"></i> Exportar CSV
        </a>
    </div>
</div>

<form method="get" class="row g-2 mb-3 align-items-end">
    <div class="col-6 col-md-3">
        <label class="form-label small">Data Início</label>
        <input type="date" class="form-control" name="periodo_inicio" value="<?php echo htmlspecialchars($periodoInicio, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-6 col-md-3">
        <label class="form-label small">Data Fim</label>
        <input type="date" class="form-control" name="periodo_fim" value="<?php echo htmlspecialchars($periodoFim, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-6 col-md-3">
        <label class="form-label small">Tipo</label>
        <select class="form-select" name="tipo">
            <option value="receita" <?php echo $tipo === 'receita' ? 'selected' : ''; ?>>Receitas</option>
            <option value="despesa" <?php echo $tipo === 'despesa' ? 'selected' : ''; ?>>Despesas</option>
        </select>
    </div>
    <div class="col-12 col-md-3">
        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-funnel me-1"></i> Filtrar</button>
    </div>
</form>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100" data-reveal>
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-pie-chart me-1"></i> Distribuição por Categoria
            </div>
            <div class="card-body">
                <?php if (empty($labelsCat)): ?>
                    <p class="text-center text-secondary py-4 mb-0">Sem dados no período.</p>
                <?php else: ?>
                    <canvas id="graficoPizza" height="260"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100" data-reveal>
            <div class="card-header bg-white fw-semibold">
                <?php echo $tipo === 'receita' ? 'Receitas' : 'Despesas'; ?> por Categoria
                <span class="badge bg-light text-dark ms-1">Total <?php echo formatarMoeda($totalGeral); ?></span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Categoria</th>
                                <th class="text-end">Valor</th>
                                <th class="text-end">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categorias)): ?>
                                <tr><td colspan="4" class="text-center text-secondary py-3">Nenhum registro.</td></tr>
                            <?php else: ?>
                                <?php foreach ($categorias as $i => $c): ?>
                                    <?php $pct = $totalGeral > 0 ? ($c['total'] / $totalGeral) * 100 : 0; ?>
                                    <tr>
                                        <td class="text-secondary"><?php echo $i + 1; ?></td>
                                        <td><?php echo htmlspecialchars($c['categoria'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="text-end <?php echo $tipo === 'receita' ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo formatarMoeda($c['total']); ?>
                                        </td>
                                        <td class="text-end text-secondary"><?php echo number_format($pct, 1, ',', '.') . '%'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <th colspan="2" class="text-end">Total</th>
                                <th class="text-end <?php echo $tipo === 'receita' ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo formatarMoeda($totalGeral); ?>
                                </th>
                                <th class="text-end">100%</th>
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
    var ctx = document.getElementById('graficoPizza');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($labelsCat, JSON_UNESCAPED_UNICODE); ?>,
                datasets: [{
                    data: <?php echo json_encode($valoresCat); ?>,
                    backgroundColor: <?php echo json_encode($coresCat); ?>,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
