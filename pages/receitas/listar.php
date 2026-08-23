<?php
/**
 * Tesouraria Pro — Receitas: Listagem, filtros, totalizador e exclusão
 * Acesso à listagem: qualquer autenticado. Exclusão: admin/tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();
$podeExcluir = in_array($_SESSION['usuario_perfil'] ?? '', ['admin', 'tesoureiro'], true);

// -------------------- Exclusão (com reversão de saldo em transação) --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    verificarPermissao(['admin', 'tesoureiro']);
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        redirecionar(APP_BASE_URL . '/pages/receitas/listar.php?erro=1');
    }

    $id = (int) ($_POST['id'] ?? 0);

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT id, valor, conta_id, comprovante FROM receitas WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $rec = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rec) {
            $pdo->rollBack();
            redirecionar(APP_BASE_URL . '/pages/receitas/listar.php?erro=1');
        }

        // Reverte o efeito no saldo da conta
        $pdo->prepare('UPDATE contas_bancarias SET saldo_atual = saldo_atual - :v WHERE id = :c')
            ->execute([':v' => $rec['valor'], ':c' => $rec['conta_id']]);

        $pdo->prepare('DELETE FROM receitas WHERE id = :id')->execute([':id' => $id]);

        $pdo->commit();

        removerComprovante($rec['comprovante'] ?? null);
        registrarLog($_SESSION['usuario_id'], 'excluir', 'receitas', $id,
            ['valor' => $rec['valor'], 'conta_id' => $rec['conta_id']], null);

        redirecionar(APP_BASE_URL . '/pages/receitas/listar.php?sucesso=1');
    } catch (Throwable $e) {
        $pdo->rollBack();
        if (APP_ENV === 'production') {
            error_log('[' . SITE_NAME . '] Erro excluir receita: ' . $e->getMessage());
            redirecionar(APP_BASE_URL . '/pages/receitas/listar.php?erro=1');
        }
        redirecionar(APP_BASE_URL . '/pages/receitas/listar.php?erro=1');
    }
}

// -------------------- Filtros --------------------
$dataInicio = sanitizarInput($_GET['data_inicio'] ?? '');
$dataFim = sanitizarInput($_GET['data_fim'] ?? '');
$categoriaId = isset($_GET['categoria']) ? (int) $_GET['categoria'] : 0;
$contaId = isset($_GET['conta']) ? (int) $_GET['conta'] : 0;
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$porPagina = ITEMS_PER_PAGE;
$offset = ($pagina - 1) * $porPagina;

$where = [];
$params = [];

if ($dataInicio !== '') {
    $where[] = 'r.data_recebimento >= :ini';
    $params[':ini'] = $dataInicio;
}
if ($dataFim !== '') {
    $where[] = 'r.data_recebimento <= :fim';
    $params[':fim'] = $dataFim;
}
if ($categoriaId > 0) {
    $where[] = 'r.categoria_id = :cat';
    $params[':cat'] = $categoriaId;
}
if ($contaId > 0) {
    $where[] = 'r.conta_id = :conta';
    $params[':conta'] = $contaId;
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Totalizador do período filtrado (todas as linhas, não só a página)
$sqlTotal = "SELECT COALESCE(SUM(r.valor), 0) FROM receitas r $sqlWhere";
$stmtTotal = $pdo->prepare($sqlTotal);
$stmtTotal->execute($params);
$totalPeriodo = (float) $stmtTotal->fetchColumn();

$sqlCount = "SELECT COUNT(*) FROM receitas r $sqlWhere";
$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($params);
$total = (int) $stmtCount->fetchColumn();
$totalPaginas = max(1, ceil($total / $porPagina));

$sql = "SELECT r.id, r.descricao, r.valor, r.data_recebimento, r.forma_pagamento, r.comprovante,
               c.nome AS categoria, cb.nome AS conta, m.nome AS membro
        FROM receitas r
        LEFT JOIN categorias_financeiras c ON c.id = r.categoria_id
        LEFT JOIN contas_bancarias cb ON cb.id = r.conta_id
        LEFT JOIN membros m ON m.id = r.membro_id
        $sqlWhere
        ORDER BY r.data_recebimento DESC, r.id DESC
        LIMIT :lim OFFSET :off";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $porPagina, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$receitas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categorias = $pdo->query("SELECT id, nome FROM categorias_financeiras WHERE tipo = 'receita' ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
$contas = $pdo->query('SELECT id, nome FROM contas_bancarias ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);

function qsReceitas(array $override): string
{
    return http_build_query(array_filter(array_merge($_GET, $override), static fn($v) => $v !== '' && $v !== null));
}

$paginaAtiva = 'receitas';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<?php if (isset($_GET['sucesso'])): ?>
    <?php echo exibirAlerta('success', 'Operação realizada com sucesso.'); ?>
<?php elseif (isset($_GET['erro'])): ?>
    <?php echo exibirAlerta('danger', 'Não foi possível concluir a operação.'); ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Receitas</h1>
        <p class="text-secondary small mb-0">Total do período filtrado: <strong><?php echo formatarMoeda($totalPeriodo); ?></strong></p>
    </div>
    <a href="novo.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Nova receita
    </a>
</div>

<!-- Filtros avançados (componente reutilizável) -->
<div id="filtrosAvancados" class="mb-3"></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.Tesouraria && Tesouraria.FiltrosAvancados) {
        Tesouraria.FiltrosAvancados.init({
            target: '#filtrosAvancados',
            fields: ['periodo', 'categoria', 'conta'],
            values: {
                data_inicio: '<?php echo htmlspecialchars($dataInicio, ENT_QUOTES, 'UTF-8'); ?>',
                data_fim: '<?php echo htmlspecialchars($dataFim, ENT_QUOTES, 'UTF-8'); ?>',
                categoria: '<?php echo $categoriaId; ?>',
                conta: '<?php echo $contaId; ?>'
            },
            options: {
                categorias: <?php echo json_encode($categorias, JSON_UNESCAPED_UNICODE); ?>,
                contas: <?php echo json_encode($contas, JSON_UNESCAPED_UNICODE); ?>
            }
        });
    }
});
</script>

<div class="card shadow-sm" data-reveal>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Data</th>
                        <th>Descrição</th>
                        <th>Categoria</th>
                        <th>Conta</th>
                        <th>Membro</th>
                        <th>Forma</th>
                        <th class="text-end">Valor</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($receitas)): ?>
                        <?php echo estadoVazioTabela(8, 'bi-arrow-down-left-circle', 'Nenhuma receita encontrada', 'Ajuste os filtros ou registre uma nova receita.'); ?>
                    <?php else: ?>
                        <?php foreach ($receitas as $r): ?>
                            <tr>
                                <td class="text-secondary small text-nowrap"><?php echo formatarData($r['data_recebimento']); ?></td>
                                <td><?php echo htmlspecialchars($r['descricao'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($r['categoria'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($r['conta'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($r['membro'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-secondary small"><?php echo htmlspecialchars($r['forma_pagamento'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-end text-success fw-semibold"><?php echo formatarMoeda($r['valor']); ?></td>
                                <td class="text-end">
                                    <a href="editar.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Editar" data-tooltip="Editar" data-tooltip-pos="top">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ($podeExcluir): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" title="Excluir" data-tooltip="Excluir" data-tooltip-pos="top"
                                                data-bs-toggle="modal" data-bs-target="#modalExcluir"
                                                data-id="<?php echo $r['id']; ?>"
                                                data-desc="<?php echo htmlspecialchars($r['descricao'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="6" class="text-end">Total do período</th>
                        <th class="text-end text-success"><?php echo formatarMoeda($totalPeriodo); ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Paginação -->
<?php if ($totalPaginas > 1): ?>
    <nav class="mt-3">
        <ul class="pagination justify-content-center">
            <li class="page-item <?php echo $pagina <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?php echo qsReceitas(['pagina' => $pagina - 1]); ?>">Anterior</a>
            </li>
            <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                <li class="page-item <?php echo $p === $pagina ? 'active' : ''; ?>">
                    <a class="page-link" href="?<?php echo qsReceitas(['pagina' => $p]); ?>"><?php echo $p; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $pagina >= $totalPaginas ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?php echo qsReceitas(['pagina' => $pagina + 1]); ?>">Próxima</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<?php if ($podeExcluir): ?>
<!-- Modal de exclusão -->
<div class="modal fade" id="modalExcluir" tabindex="-1" aria-labelledby="modalExcluirLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" id="excluirId">
            <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="modalExcluirLabel">Confirmar exclusão</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                Deseja realmente excluir a receita <strong id="excluirDesc"></strong>?
                O saldo da conta vinculada será revertido automaticamente.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i> Excluir</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    'use strict';
    var modal = document.getElementById('modalExcluir');
    if (modal) {
        modal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            document.getElementById('excluirId').value = btn.getAttribute('data-id');
            document.getElementById('excluirDesc').textContent = btn.getAttribute('data-desc');
        });
    }
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
