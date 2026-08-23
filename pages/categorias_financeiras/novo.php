<?php
/**
 * Tesouraria Pro — Categorias Financeiras: Nova
 * Acesso: admin e tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

$erros = [];
$dados = ['nome' => '', 'tipo' => 'receita', 'descricao' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $dados = [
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
            $stmt = $pdo->prepare('INSERT INTO categorias_financeiras (nome, tipo, descricao) VALUES (:nome, :tipo, :desc)');
            $stmt->execute([':nome' => $dados['nome'], ':tipo' => $dados['tipo'], ':desc' => $dados['descricao'] ?: null]);
            $novoId = (int) $pdo->lastInsertId();

            registrarLog($_SESSION['usuario_id'], 'criar', 'categorias_financeiras', $novoId, null, $dados);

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
        <h1 class="h3 mb-3" data-split-text data-split-by="chars">Nova categoria</h1>

        <?php foreach ($erros as $erro): ?>
            <?php echo exibirAlerta('danger', $erro); ?>
        <?php endforeach; ?>

        <div class="card shadow-sm" data-reveal>
            <div class="card-body">
                <form method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">

                    <div class="tp-float">
                        <div class="tp-float-control">
                            <input type="text" class="form-control" id="nome" name="nome" required
                                   placeholder=" "
                                   value="<?php echo htmlspecialchars($dados['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                            <label for="nome">Nome</label>
                        </div>
                        <div class="tp-float-msg" id="nome-error" role="alert">Informe o nome da categoria.</div>
                    </div>

                    <div class="tp-float">
                        <div class="tp-float-control">
                            <select class="form-select" id="tipo" name="tipo" required>
                                <option value="receita" <?php echo $dados['tipo'] === 'receita' ? 'selected' : ''; ?>>Receita</option>
                                <option value="despesa" <?php echo $dados['tipo'] === 'despesa' ? 'selected' : ''; ?>>Despesa</option>
                            </select>
                            <label for="tipo">Tipo</label>
                        </div>
                    </div>

                    <div class="tp-float">
                        <div class="tp-float-control">
                            <textarea class="form-control" id="descricao" name="descricao" rows="3" placeholder=" "><?php echo htmlspecialchars($dados['descricao'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                            <label for="descricao">Descrição</label>
                        </div>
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
