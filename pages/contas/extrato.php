<?php
/**
 * Tesouraria Pro — Contas Bancárias: Extrato
 * Acesso: qualquer autenticado.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pdo = Database::getInstance()->getConnection();

$stmt = $pdo->prepare('SELECT id, nome, banco, agencia, conta, saldo_atual, tipo FROM contas_bancarias WHERE id = :id');
$stmt->execute([':id' => $id]);
$conta = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$conta) {
    redirecionar(APP_BASE_URL . '/pages/contas/listar.php?erro=1');
}

// Filtro de período (opcional)
$dataInicio = sanitizarInput($_GET['data_inicio'] ?? '');
$dataFim = sanitizarInput($_GET['data_fim'] ?? '');

// Todas as movimentações vinculadas, em ordem cronológica crescente
$stmtMov = $pdo->prepare(
    '((SELECT "receita" AS tipo, id, descricao, valor, data_recebimento AS data, conta_id
       FROM receitas WHERE conta_id = :id)
     UNION ALL
     (SELECT "despesa" AS tipo, id, descricao, valor, data_pagamento AS data, conta_id
       FROM despesas WHERE conta_id = :id2))
     ORDER BY data ASC, id ASC'
);
$stmtMov->execute([':id' => $id, ':id2' => $id]);
$movimentos = $stmtMov->fetchAll(PDO::FETCH_ASSOC);

// Totais para calcular o saldo inicial (antes da 1ª movimentação)
$stmtRec = $pdo->prepare('SELECT COALESCE(SUM(valor), 0) FROM receitas WHERE conta_id = :id');
$stmtRec->execute([':id' => $id]);
$totalReceitas = (float) $stmtRec->fetchColumn();
$stmtDesp = $pdo->prepare('SELECT COALESCE(SUM(valor), 0) FROM despesas WHERE conta_id = :id');
$stmtDesp->execute([':id' => $id]);
$totalDespesas = (float) $stmtDesp->fetchColumn();

$netAll = $totalReceitas - $totalDespesas;
$saldoInicial = (float) $conta['saldo_atual'] - $netAll;

// Saldo acumulado linha a linha (sobre TODAS as movimentações)
$running = $saldoInicial;
foreach ($movimentos as &$m) {
    $running += ($m['tipo'] === 'receita') ? (float) $m['valor'] : -(float) $m['valor'];
    $m['saldo'] = $running;
}
unset($m);

// Aplica filtro de período para exibição, preservando o saldo anterior correto
$saldoAnterior = $saldoInicial;
$movimentosExibidos = [];
foreach ($movimentos as $m) {
    $dentro = true;
    if ($dataInicio !== '' && $m['data'] < $dataInicio) {
        $dentro = false;
    }
    if ($dataFim !== '' && $m['data'] > $dataFim) {
        $dentro = false;
    }
    if (!$dentro) {
        $saldoAnterior = $m['saldo'];
        continue;
    }
    $movimentosExibidos[] = $m;
}

$paginaAtiva = 'contas';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="mb-3">
    <a href="listar.php" class="btn btn-sm btn-link text-secondary ps-0">
        <i class="bi bi-arrow-left me-1"></i> Voltar
    </a>
</div>

<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0">Extrato — <?php echo htmlspecialchars($conta['nome'], ENT_QUOTES, 'UTF-8'); ?></h1>
        <p class="text-secondary small mb-0">
            <?php echo htmlspecialchars(($conta['banco'] ? $conta['banco'] . ' · ' : '') . ($conta['agencia'] ? 'Ag ' . $conta['agencia'] . ' · ' : '') . 'CC ' . ($conta['conta'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?>
            <span class="badge text-capitalize <?php echo $conta['tipo'] === 'caixa' ? 'text-bg-secondary' : 'text-bg-primary'; ?> ms-1"><?php echo htmlspecialchars($conta['tipo'], ENT_QUOTES, 'UTF-8'); ?></span>
        </p>
    </div>
    <div class="text-end">
        <div class="text-secondary small">Saldo atual</div>
        <div class="fs-5 fw-bold <?php echo $conta['saldo_atual'] < 0 ? 'text-danger' : 'text-success'; ?>">
            <?php echo formatarMoeda($conta['saldo_atual']); ?>
        </div>
    </div>
</div>

<!-- Filtro de período -->
<form method="get" class="row g-2 mb-3 align-items-end">
    <input type="hidden" name="id" value="<?php echo $conta['id']; ?>">
    <div class="col-6 col-md-3">
        <label class="form-label small">Data inicial</label>
        <input type="date" class="form-control" name="data_inicio" value="<?php echo htmlspecialchars($dataInicio, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-6 col-md-3">
        <label class="form-label small">Data final</label>
        <input type="date" class="form-control" name="data_fim" value="<?php echo htmlspecialchars($dataFim, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-md-6 d-flex gap-2">
        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-funnel me-1"></i> Filtrar</button>
        <a href="extrato.php?id=<?php echo $conta['id']; ?>" class="btn btn-link text-secondary">Limpar</a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Data</th>
                        <th>Tipo</th>
                        <th>Descrição</th>
                        <th class="text-end">Entrada</th>
                        <th class="text-end">Saída</th>
                        <th class="text-end">Saldo acumulado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-secondary">
                        <td colspan="5">Saldo anterior</td>
                        <td class="text-end fw-semibold"><?php echo formatarMoeda($saldoAnterior); ?></td>
                    </tr>
                    <?php if (empty($movimentosExibidos)): ?>
                        <?php echo estadoVazioTabela(6, 'bi-receipt', 'Nenhuma movimentação no período', 'Selecione outro período ou conta para visualizar lançamentos.'); ?>
                    <?php else: ?>
                        <?php foreach ($movimentosExibidos as $m): ?>
                            <tr>
                                <td class="text-secondary small text-nowrap"><?php echo formatarData($m['data']); ?></td>
                                <td>
                                    <span class="badge <?php echo $m['tipo'] === 'receita' ? 'text-bg-success' : 'text-bg-danger'; ?>">
                                        <?php echo $m['tipo'] === 'receita' ? 'Receita' : 'Despesa'; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($m['descricao'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-end text-success"><?php echo $m['tipo'] === 'receita' ? formatarMoeda($m['valor']) : ''; ?></td>
                                <td class="text-end text-danger"><?php echo $m['tipo'] === 'despesa' ? formatarMoeda($m['valor']) : ''; ?></td>
                                <td class="text-end fw-semibold <?php echo $m['saldo'] < 0 ? 'text-danger' : ''; ?>"><?php echo formatarMoeda($m['saldo']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="5">Saldo final</th>
                        <th class="text-end <?php echo $conta['saldo_atual'] < 0 ? 'text-danger' : 'text-success'; ?>">
                            <?php echo formatarMoeda($conta['saldo_atual']); ?>
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
