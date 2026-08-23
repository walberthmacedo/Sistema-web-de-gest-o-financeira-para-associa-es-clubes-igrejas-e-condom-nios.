<?php
/**
 * Tesouraria Pro — Categorias Financeiras: Listagem (abas Receitas/Despesas)
 * Acesso: admin e tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

// -------------------- Exclusão (com checagem de integridade nas duas tabelas) --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        redirecionar(APP_BASE_URL . '/pages/categorias_financeiras/listar.php?erro=1');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $tipo = sanitizarInput($_POST['tipo'] ?? 'receita');

    $vinculados = 0;
    $stmtR = $pdo->prepare('SELECT COUNT(*) FROM receitas WHERE categoria_id = :id');
    $stmtR->execute([':id' => $id]);
    $vinculados += (int) $stmtR->fetchColumn();
    $stmtD = $pdo->prepare('SELECT COUNT(*) FROM despesas WHERE categoria_id = :id');
    $stmtD->execute([':id' => $id]);
    $vinculados += (int) $stmtD->fetchColumn();

    if ($vinculados > 0) {
        redirecionar(APP_BASE_URL . '/pages/categorias_financeiras/listar.php?erro_vinculo=1&tipo=' . $tipo);
    }

    $stmt = $pdo->prepare('SELECT nome FROM categorias_financeiras WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($cat) {
        $pdo->prepare('DELETE FROM categorias_financeiras WHERE id = :id')->execute([':id' => $id]);
        registrarLog($_SESSION['usuario_id'], 'excluir', 'categorias_financeiras', $id, ['nome' => $cat['nome']], null);
    }
    redirecionar(APP_BASE_URL . '/pages/categorias_financeiras/listar.php?sucesso=1&tipo=' . $tipo);
}

// Aba ativa
$tipoAtivo = in_array($_GET['tipo'] ?? '', ['receita', 'despesa'], true) ? $_GET['tipo'] : 'receita';

$stmt = $pdo->prepare('SELECT id, nome, descricao FROM categorias_financeiras WHERE tipo = :tipo ORDER BY nome ASC');
$stmt->execute([':tipo' => $tipoAtivo]);
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

$paginaAtiva = 'categorias_financeiras';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<?php if (isset($_GET['sucesso'])): ?>
    <?php echo exibirAlerta('success', 'Categoria excluída com sucesso.'); ?>
<?php elseif (isset($_GET['erro'])): ?>
    <?php echo exibirAlerta('danger', 'Não foi possível concluir a operação.'); ?>
<?php elseif (isset($_GET['erro_vinculo'])): ?>
    <?php echo exibirAlerta('warning', 'Não é possível excluir: esta categoria possui receitas ou despesas vinculadas.'); ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Categorias Financeiras</h1>
        <p class="text-secondary small mb-0">Classificação de <mark data-highlight>receitas e despesas</mark>.</p>
    </div>
    <a href="novo.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Nova categoria
    </a>
</div>

<!-- Abas -->
<ul class="nav nav-tabs mb-3 nav-slider" id="abasCategorias" role="tablist" data-nav-slider>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo $tipoAtivo === 'receita' ? 'active' : ''; ?>" role="tab"
           href="?tipo=receita">Receitas</a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo $tipoAtivo === 'despesa' ? 'active' : ''; ?>" role="tab"
           href="?tipo=despesa">Despesas</a>
    </li>
</ul>

<div class="card shadow-sm" data-reveal>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nome</th>
                        <th>Descrição</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categorias)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-secondary py-4">
                                Nenhuma categoria de <?php echo $tipoAtivo === 'receita' ? 'receita' : 'despesa'; ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categorias as $c): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-secondary small"><?php echo htmlspecialchars($c['descricao'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-end">
                                    <a href="editar.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Editar" data-tooltip="Editar" data-tooltip-pos="top">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger" title="Excluir" data-tooltip="Excluir" data-tooltip-pos="top"
                                            data-bs-toggle="modal" data-bs-target="#modalExcluir"
                                            data-id="<?php echo $c['id']; ?>"
                                            data-tipo="<?php echo $tipoAtivo; ?>"
                                            data-nome="<?php echo htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal de exclusão -->
<div class="modal fade modal--state-driven" id="modalExcluir" tabindex="-1" aria-labelledby="modalExcluirLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" id="excluirId">
            <input type="hidden" name="tipo" id="excluirTipo">
            <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="modalExcluirLabel">Confirmar exclusão</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                Deseja realmente excluir a categoria <strong id="excluirNome"></strong>?
                Esta ação não poderá ser desfeita.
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
            document.getElementById('excluirTipo').value = btn.getAttribute('data-tipo');
            document.getElementById('excluirNome').textContent = btn.getAttribute('data-nome');
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
