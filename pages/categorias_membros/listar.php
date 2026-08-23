<?php
/**
 * Tesouraria Pro — Categorias de Membros: Listagem
 * Acesso: admin e tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

// -------------------- Exclusão (com proteção de integridade) --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        redirecionar(APP_BASE_URL . '/pages/categorias_membros/listar.php?erro=1');
    }

    $id = (int) ($_POST['id'] ?? 0);

    // Verifica se há membros vinculados antes de excluir
    $stmtVinc = $pdo->prepare('SELECT COUNT(*) FROM membros WHERE categoria_id = :id');
    $stmtVinc->execute([':id' => $id]);
    $vinculados = (int) $stmtVinc->fetchColumn();

    if ($vinculados > 0) {
        redirecionar(APP_BASE_URL . '/pages/categorias_membros/listar.php?erro_vinculo=1');
    }

    $stmt = $pdo->prepare('SELECT nome FROM categorias_membros WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($cat) {
        $pdo->prepare('DELETE FROM categorias_membros WHERE id = :id')->execute([':id' => $id]);
        registrarLog($_SESSION['usuario_id'], 'excluir', 'categorias_membros', $id, ['nome' => $cat['nome']], null);
    }
    redirecionar(APP_BASE_URL . '/pages/categorias_membros/listar.php?sucesso=1');
}

$categorias = $pdo->query('SELECT id, nome, valor_mensalidade FROM categorias_membros ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);

$paginaAtiva = 'categorias_membros';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<?php if (isset($_GET['sucesso'])): ?>
    <?php echo exibirAlerta('success', 'Categoria excluída com sucesso.'); ?>
<?php elseif (isset($_GET['erro'])): ?>
    <?php echo exibirAlerta('danger', 'Não foi possível concluir a operação.'); ?>
<?php elseif (isset($_GET['erro_vinculo'])): ?>
    <?php echo exibirAlerta('warning', 'Não é possível excluir: existem membros vinculados a esta categoria.'); ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Categorias de Membros</h1>
        <p class="text-secondary small mb-0">Gerencie as categorias e valores de mensalidade.</p>
    </div>
    <a href="novo.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Nova categoria
    </a>
</div>

<div class="card shadow-sm" data-reveal>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nome</th>
                        <th class="text-end">Mensalidade</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categorias)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-secondary py-4">Nenhuma categoria cadastrada.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categorias as $c): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-end"><?php echo formatarMoeda($c['valor_mensalidade']); ?></td>
                                <td class="text-end">
                                    <a href="editar.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Editar" data-tooltip="Editar" data-tooltip-pos="top">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger" title="Excluir" data-tooltip="Excluir" data-tooltip-pos="top"
                                            data-bs-toggle="modal" data-bs-target="#modalExcluir"
                                            data-id="<?php echo $c['id']; ?>"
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

<!-- Modal de confirmação de exclusão -->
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
                Deseja realmente excluir a categoria <strong id="excluirNome"></strong>?
                Esta ação não poderá ser desfeita.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger">
                    <i class="bi bi-trash me-1"></i> Excluir
                </button>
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
            document.getElementById('excluirNome').textContent = btn.getAttribute('data-nome');
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
