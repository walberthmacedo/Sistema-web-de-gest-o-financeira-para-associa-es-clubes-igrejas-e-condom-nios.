<?php
/**
 * Tesouraria Pro — Categorias de Membros: Editar
 * Acesso: admin e tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT id, nome, valor_mensalidade FROM categorias_membros WHERE id = :id');
$stmt->execute([':id' => $id]);
$cat = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cat) {
    redirecionar(APP_BASE_URL . '/pages/categorias_membros/listar.php?erro=1');
}

$erros = [];
$dados = [
    'id' => $cat['id'],
    'nome' => $cat['nome'],
    'valor_mensalidade' => number_format((float) $cat['valor_mensalidade'], 2, ',', '.'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $dados['nome'] = sanitizarInput($_POST['nome'] ?? '');
        $valor = str_replace(',', '.', sanitizarInput($_POST['valor_mensalidade'] ?? '0'));
        $dados['valor_mensalidade'] = $_POST['valor_mensalidade'] ?? $dados['valor_mensalidade'];

        if ($dados['nome'] === '') {
            $erros[] = 'Informe o nome da categoria.';
        }
        if (!is_numeric($valor) || (float) $valor < 0) {
            $erros[] = 'Informe um valor de mensalidade válido (≥ 0).';
        }

        if (empty($erros)) {
            $dadosAnteriores = ['nome' => $cat['nome'], 'valor_mensalidade' => (float) $cat['valor_mensalidade']];

            $stmtUpd = $pdo->prepare('UPDATE categorias_membros SET nome = :nome, valor_mensalidade = :valor WHERE id = :id');
            $stmtUpd->execute([':nome' => $dados['nome'], ':valor' => (float) $valor, ':id' => $id]);

            registrarLog($_SESSION['usuario_id'], 'editar', 'categorias_membros', $id, $dadosAnteriores,
                ['nome' => $dados['nome'], 'valor_mensalidade' => (float) $valor]);

            redirecionar(APP_BASE_URL . '/pages/categorias_membros/listar.php?sucesso=1');
        }
    }
}

$paginaAtiva = 'categorias_membros';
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

                    <div class="mb-4">
                        <label for="valor_mensalidade" class="form-label">Valor da mensalidade (R$)</label>
                        <input type="text" class="form-control" id="valor_mensalidade" name="valor_mensalidade"
                               inputmode="decimal" required value="<?php echo htmlspecialchars($dados['valor_mensalidade'], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="form-text">Use ponto ou vírgula como separador decimal.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Salvar
                        </button>
                        <a href="listar.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
