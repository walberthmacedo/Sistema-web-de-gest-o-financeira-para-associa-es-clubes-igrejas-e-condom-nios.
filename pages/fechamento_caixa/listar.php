<?php
/**
 * Tesouraria Pro — Fechamento de Caixa: Histórico
 * Acesso: admin e tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

$fechamentos = $pdo->query(
    'SELECT f.id, f.data_fechamento, f.saldo_anterior, f.total_receitas, f.total_despesas, f.saldo_final, f.observacoes, u.nome AS usuario
     FROM fechamento_caixa f LEFT JOIN usuarios u ON u.id = f.usuario_id
     ORDER BY f.data_fechamento DESC, f.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);

$paginaAtiva = 'fechamento';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Fechamento de Caixa</h1>
        <p class="text-secondary small mb-0">Histórico de fechamentos realizados.</p>
    </div>
    <a href="novo.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Novo fechamento
    </a>
</div>

<div class="card shadow-sm" data-reveal>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Data</th>
                        <th class="text-end">Saldo anterior</th>
                        <th class="text-end">Receitas</th>
                        <th class="text-end">Despesas</th>
                        <th class="text-end">Saldo final</th>
                        <th>Responsável</th>
                        <th>Observações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fechamentos)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">Nenhum fechamento registrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($fechamentos as $f): ?>
                            <tr>
                                <td class="text-nowrap"><?php echo formatarData($f['data_fechamento']); ?></td>
                                <td class="text-end"><?php echo formatarMoeda($f['saldo_anterior']); ?></td>
                                <td class="text-end text-success"><?php echo formatarMoeda($f['total_receitas']); ?></td>
                                <td class="text-end text-danger"><?php echo formatarMoeda($f['total_despesas']); ?></td>
                                <td class="text-end fw-semibold"><?php echo formatarMoeda($f['saldo_final']); ?></td>
                                <td class="text-secondary small"><?php echo htmlspecialchars($f['usuario'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-secondary small"><?php echo htmlspecialchars($f['observacoes'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
