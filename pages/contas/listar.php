<?php
/**
 * Tesouraria Pro — Contas Bancárias: Listagem
 * Acesso: qualquer autenticado (criar/editar restritos a admin/tesoureiro).
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();
$podeGerenciar = in_array($_SESSION['usuario_perfil'] ?? '', ['admin', 'tesoureiro'], true);

$contas = $pdo->query(
    'SELECT id, nome, banco, agencia, conta, saldo_atual, tipo
     FROM contas_bancarias ORDER BY tipo ASC, nome ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$paginaAtiva = 'contas';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Contas Bancárias</h1>
        <p class="text-secondary small mb-0">Saldo por conta e extrato de movimentações.</p>
    </div>
    <?php if ($podeGerenciar): ?>
        <a href="novo.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Nova conta
        </a>
    <?php endif; ?>
</div>

<div class="card shadow-sm" data-reveal>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nome</th>
                        <th>Banco</th>
                        <th>Agência</th>
                        <th>Conta</th>
                        <th>Tipo</th>
                        <th class="text-end">Saldo atual</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($contas)): ?>
                        <?php echo estadoVazioTabela(7, 'bi-bank', 'Nenhuma conta cadastrada', 'Cadastre uma conta para registrar receitas e despesas.'); ?>
                    <?php else: ?>
                        <?php foreach ($contas as $c): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-secondary"><?php echo htmlspecialchars($c['banco'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-secondary"><?php echo htmlspecialchars($c['agencia'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-secondary"><?php echo htmlspecialchars($c['conta'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <span class="badge <?php echo $c['tipo'] === 'caixa' ? 'text-bg-secondary' : 'text-bg-primary'; ?> text-capitalize">
                                        <?php echo htmlspecialchars($c['tipo'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td class="text-end fw-semibold <?php echo $c['saldo_atual'] < 0 ? 'text-danger' : 'text-success'; ?>">
                                    <?php echo formatarMoeda($c['saldo_atual']); ?>
                                </td>
                                <td class="text-end">
                                    <a href="extrato.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-info" title="Extrato" data-tooltip="Extrato" data-tooltip-pos="top">
                                        <i class="bi bi-receipt"></i>
                                    </a>
                                    <?php if ($podeGerenciar): ?>
                                        <a href="editar.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Editar" data-tooltip="Editar" data-tooltip-pos="top">
                                            <i class="bi bi-pencil"></i>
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
