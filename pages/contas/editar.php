<?php
/**
 * Tesouraria Pro — Contas Bancárias: Editar
 * Acesso: admin e tesoureiro.
 * Observação: o saldo_atual NÃO é editável aqui; só muda via receitas/despesas.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT id, nome, banco, agencia, conta, saldo_atual, tipo FROM contas_bancarias WHERE id = :id');
$stmt->execute([':id' => $id]);
$conta = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$conta) {
    redirecionar(APP_BASE_URL . '/pages/contas/listar.php?erro=1');
}

$erros = [];
$dados = [
    'id' => $conta['id'], 'nome' => $conta['nome'], 'banco' => $conta['banco'] ?? '',
    'agencia' => $conta['agencia'] ?? '', 'conta' => $conta['conta'] ?? '', 'tipo' => $conta['tipo'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $dados = [
            'id'      => $id,
            'nome'    => sanitizarInput($_POST['nome'] ?? ''),
            'banco'   => sanitizarInput($_POST['banco'] ?? ''),
            'agencia' => sanitizarInput($_POST['agencia'] ?? ''),
            'conta'   => sanitizarInput($_POST['conta'] ?? ''),
            'tipo'    => sanitizarInput($_POST['tipo'] ?? ''),
        ];

        if ($dados['nome'] === '') {
            $erros[] = 'Informe o nome da conta.';
        }
        if (!in_array($dados['tipo'], ['banco', 'caixa'], true)) {
            $erros[] = 'Tipo inválido.';
        }

        if (empty($erros)) {
            $dadosAnteriores = ['nome' => $conta['nome'], 'banco' => $conta['banco'], 'agencia' => $conta['agencia'], 'conta' => $conta['conta'], 'tipo' => $conta['tipo']];
            $stmtUpd = $pdo->prepare(
                'UPDATE contas_bancarias SET nome = :nome, banco = :banco, agencia = :agencia, conta = :conta, tipo = :tipo WHERE id = :id'
            );
            $stmtUpd->execute([
                ':nome' => $dados['nome'], ':banco' => $dados['banco'] ?: null,
                ':agencia' => $dados['agencia'] ?: null, ':conta' => $dados['conta'] ?: null,
                ':tipo' => $dados['tipo'], ':id' => $id,
            ]);

            registrarLog($_SESSION['usuario_id'], 'editar', 'contas_bancarias', $id, $dadosAnteriores, $dados);

            redirecionar(APP_BASE_URL . '/pages/contas/listar.php?sucesso=1');
        }
    }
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

<div class="row justify-content-center">
    <div class="col-lg-6">
        <h1 class="h3 mb-3" data-split-text data-split-by="chars">Editar conta</h1>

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
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="banco" class="form-label">Banco</label>
                            <input type="text" class="form-control" id="banco" name="banco"
                                   value="<?php echo htmlspecialchars($dados['banco'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="agencia" class="form-label">Agência</label>
                            <input type="text" class="form-control" id="agencia" name="agencia"
                                   value="<?php echo htmlspecialchars($dados['agencia'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="conta" class="form-label">Conta</label>
                            <input type="text" class="form-control" id="conta" name="conta"
                                   value="<?php echo htmlspecialchars($dados['conta'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="tipo" class="form-label">Tipo</label>
                        <select class="form-select" id="tipo" name="tipo">
                            <option value="banco" <?php echo $dados['tipo'] === 'banco' ? 'selected' : ''; ?>>Banco</option>
                            <option value="caixa" <?php echo $dados['tipo'] === 'caixa' ? 'selected' : ''; ?>>Caixa</option>
                        </select>
                    </div>
                    <div class="alert alert-info small mb-4">
                        O saldo atual (<strong><?php echo formatarMoeda($conta['saldo_atual']); ?></strong>) só é
                        alterado automaticamente por lançamentos de receitas e despesas.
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
