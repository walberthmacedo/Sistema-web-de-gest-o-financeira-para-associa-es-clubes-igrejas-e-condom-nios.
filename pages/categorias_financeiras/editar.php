<?php
/**
 * Tesouraria Pro — Categorias Financeiras: Editar
 * Acesso: admin e tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT id, nome, tipo, descricao FROM categorias_financeiras WHERE id = :id');
$stmt->execute([':id' => $id]);
$cat = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cat) {
    redirecionar(APP_BASE_URL . '/pages/categorias_financeiras/listar.php?erro=1');
}

$erros = [];
$dados = ['id' => $cat['id'], 'nome' => $cat['nome'], 'tipo' => $cat['tipo'], 'descricao' => $cat['descricao'] ?? ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $dados = [
            'id'         => $id,
            'nome'       => sanitizarInput($_POST['nome'] ?? ''),
            'tipo'       => sanitizarInput($_POST['tipo'] ?? ''),
            'descricao'  => sanitizarInput($_POST['descricao'] ?? ''),
        ];

        if ($dados['nome'] === '') {
            $erros[] = 'Informe o nome da categoria.';
        }
        if (!in_array($dados['tipo'], ['receita', 'despesa'], true)) {
            $erros[] = 'Selecione um tipo válido.';
        }

        if (empty($erros)) {
            $dadosAnteriores = ['nome' => $cat['nome'], 'tipo' => $cat['tipo'], 'descricao' => $cat['descricao']];
            $stmtUpd = $pdo->prepare('UPDATE categorias_financeiras SET nome = :nome, tipo = :tipo, descricao = :desc WHERE id = :id');
            $stmtUpd->execute([':nome' => $dados['nome'], ':tipo' => $dados['tipo'], ':desc' => $dados['descricao'] ?: null, ':id' => $id]);

            registrarLog($_SESSION['usuario_id'], 'editar', 'categorias_financeiras', $id, $dadosAnteriores, $dados);

            redirecionar(APP_BASE_URL . '/pages/categorias_financeiras/listar.php?sucesso=1&tipo=' . $dados['tipo']);
        }
    }
}

$paginaAtiva = 'categorias_financeiras';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="mb-3">
    <a href="listar.php" class="btn btn-sm btn-link text-secondary ps-0">
        <i class="bi bi-arrow-left me-1"></i> Voltar
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <h1 class="h3 mb-3" data-split-text data-split-by="chars">Editar categoria</h1>

        <?php foreach ($erros as $erro): ?>
            <?php echo exibirAlerta('danger', $erro); ?>
        <?php endforeach; ?>

        <div class="card shadow-sm" data-reveal>
            <div class="card-body">
                <form method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">

                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome</label>
                        <input type="text" class="form-control" id="nome" name="nome" required
                               value="<?php echo htmlspecialchars($dados['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="tipo" class="form-label">Tipo</label>
                        <select class="form-select" id="tipo" name="tipo" required>
                            <option value="receita" <?php echo $dados['tipo'] === 'receita' ? 'selected' : ''; ?>>Receita</option>
                            <option value="despesa" <?php echo $dados['tipo'] === 'despesa' ? 'selected' : ''; ?>>Despesa</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="descricao" class="form-label">Descrição</label>
                        <textarea class="form-control" id="descricao" name="descricao" rows="3"><?php echo htmlspecialchars($dados['descricao'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Salvar</button>
                        <a href="listar.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
