<?php
/**
 * Tesouraria Pro — Contas Bancárias: Nova
 * Acesso: admin e tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

$erros = [];
$dados = ['nome' => '', 'banco' => '', 'agencia' => '', 'conta' => '', 'tipo' => 'banco', 'saldo_inicial' => '0,00'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $dados = [
            'nome'         => sanitizarInput($_POST['nome'] ?? ''),
            'banco'        => sanitizarInput($_POST['banco'] ?? ''),
            'agencia'      => sanitizarInput($_POST['agencia'] ?? ''),
            'conta'        => sanitizarInput($_POST['conta'] ?? ''),
            'tipo'         => sanitizarInput($_POST['tipo'] ?? ''),
            'saldo_inicial'=> str_replace(',', '.', sanitizarInput($_POST['saldo_inicial'] ?? '0')),
        ];

        if ($dados['nome'] === '') {
            $erros[] = 'Informe o nome da conta.';
        }
        if (!in_array($dados['tipo'], ['banco', 'caixa'], true)) {
            $erros[] = 'Tipo inválido.';
        }
        if (!is_numeric($dados['saldo_inicial']) || (float) $dados['saldo_inicial'] < 0) {
            $erros[] = 'Informe um saldo inicial válido (≥ 0).';
        }

        if (empty($erros)) {
            $stmt = $pdo->prepare(
                'INSERT INTO contas_bancarias (nome, banco, agencia, conta, saldo_atual, tipo)
                 VALUES (:nome, :banco, :agencia, :conta, :saldo, :tipo)'
            );
            $stmt->execute([
                ':nome'   => $dados['nome'],
                ':banco'  => $dados['banco'] ?: null,
                ':agencia'=> $dados['agencia'] ?: null,
                ':conta'  => $dados['conta'] ?: null,
                ':saldo'  => (float) $dados['saldo_inicial'],
                ':tipo'   => $dados['tipo'],
            ]);
            $novoId = (int) $pdo->lastInsertId();

            registrarLog($_SESSION['usuario_id'], 'criar', 'contas_bancarias', $novoId, null,
                ['nome' => $dados['nome'], 'tipo' => $dados['tipo'], 'saldo_inicial' => (float) $dados['saldo_inicial']]);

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
        <h1 class="h3 mb-3" data-split-text data-split-by="chars">Nova conta</h1>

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
                        <div class="tp-float-msg" id="nome-error" role="alert">Informe o nome da conta.</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6 tp-float">
                            <div class="tp-float-control">
                                <input type="text" class="form-control" id="banco" name="banco" placeholder=" "
                                       value="<?php echo htmlspecialchars($dados['banco'], ENT_QUOTES, 'UTF-8'); ?>">
                                <label for="banco">Banco</label>
                            </div>
                        </div>
                        <div class="col-md-3 tp-float">
                            <div class="tp-float-control">
                                <input type="text" class="form-control" id="agencia" name="agencia" placeholder=" "
                                       value="<?php echo htmlspecialchars($dados['agencia'], ENT_QUOTES, 'UTF-8'); ?>">
                                <label for="agencia">Agência</label>
                            </div>
                        </div>
                        <div class="col-md-3 tp-float">
                            <div class="tp-float-control">
                                <input type="text" class="form-control" id="conta" name="conta" placeholder=" "
                                       value="<?php echo htmlspecialchars($dados['conta'], ENT_QUOTES, 'UTF-8'); ?>">
                                <label for="conta">Conta</label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3 mt-3 tp-float">
                        <div class="tp-float-control">
                            <select class="form-select" id="tipo" name="tipo">
                                <option value="banco" <?php echo $dados['tipo'] === 'banco' ? 'selected' : ''; ?>>Banco</option>
                                <option value="caixa" <?php echo $dados['tipo'] === 'caixa' ? 'selected' : ''; ?>>Caixa</option>
                            </select>
                            <label for="tipo">Tipo</label>
                        </div>
                    </div>
                    <div class="mb-4 tp-float">
                        <div class="tp-float-control">
                            <input type="text" class="form-control" id="saldo_inicial" name="saldo_inicial" inputmode="decimal" required
                                   placeholder=" "
                                   value="<?php echo htmlspecialchars($dados['saldo_inicial'], ENT_QUOTES, 'UTF-8'); ?>">
                            <label for="saldo_inicial">Saldo inicial (R$)</label>
                        </div>
                        <div class="form-text">Após a criação, o saldo só muda via receitas/despesas.</div>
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
