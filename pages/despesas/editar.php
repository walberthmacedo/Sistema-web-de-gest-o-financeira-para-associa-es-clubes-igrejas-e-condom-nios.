<?php
/**
 * Tesouraria Pro — Despesas: Editar
 * Acesso: admin e tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM despesas WHERE id = :id');
$stmt->execute([':id' => $id]);
$desp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$desp) {
    redirecionar(APP_BASE_URL . '/pages/despesas/listar.php?erro=1');
}

$categorias = $pdo->query("SELECT id, nome FROM categorias_financeiras WHERE tipo = 'despesa' ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
$contas = $pdo->query('SELECT id, nome, saldo_atual FROM contas_bancarias ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);
$formas = ['Dinheiro', 'Pix', 'Cartão de Crédito', 'Cartão de Débito', 'Transferência', 'Boleto', 'Cheque', 'Outro'];

$erros = [];
$avisos = [];
$dados = [
    'descricao'        => $desp['descricao'],
    'valor'            => number_format((float) $desp['valor'], 2, ',', '.'),
    'data_pagamento'   => $desp['data_pagamento'],
    'categoria_id'     => $desp['categoria_id'],
    'conta_id'         => $desp['conta_id'],
    'fornecedor'       => $desp['fornecedor'] ?? '',
    'forma_pagamento'  => $desp['forma_pagamento'] ?? '',
    'observacoes'      => $desp['observacoes'] ?? '',
    'comprovante'      => $desp['comprovante'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $dados = [
            'descricao'        => sanitizarInput($_POST['descricao'] ?? ''),
            'valor'            => (float) str_replace(',', '.', sanitizarInput($_POST['valor'] ?? '0')),
            'data_pagamento'   => sanitizarInput($_POST['data_pagamento'] ?? ''),
            'categoria_id'     => (int) ($_POST['categoria_id'] ?? 0),
            'conta_id'         => (int) ($_POST['conta_id'] ?? 0),
            'fornecedor'       => sanitizarInput($_POST['fornecedor'] ?? ''),
            'forma_pagamento'  => sanitizarInput($_POST['forma_pagamento'] ?? ''),
            'observacoes'      => sanitizarInput($_POST['observacoes'] ?? ''),
        ];

        if ($dados['descricao'] === '') {
            $erros[] = 'Informe a descrição.';
        }
        if ($dados['valor'] <= 0) {
            $erros[] = 'Informe um valor maior que zero.';
        }
        if ($dados['data_pagamento'] === '') {
            $erros[] = 'Informe a data de pagamento.';
        }
        if ($dados['categoria_id'] <= 0) {
            $erros[] = 'Selecione a categoria.';
        }
        if ($dados['conta_id'] <= 0) {
            $erros[] = 'Selecione a conta bancária.';
        }

        // Período já fechado?
        $ultimoFech = dataUltimoFechamento($pdo);
        if ($ultimoFech !== null && $dados['data_pagamento'] <= $ultimoFech) {
            $erros[] = 'Não é possível lançar em período já fechado (último fechamento em ' . formatarData($ultimoFech) . ').';
        }

        $comprovante = processarUploadComprovante($_FILES['comprovante'] ?? [], 'comprovantes');
        if ($comprovante === null && !empty($_FILES['comprovante']['name'])) {
            $erros[] = 'Comprovante inválido (use imagem ou PDF até 5MB).';
        }

        if (empty($erros) && $dados['conta_id'] > 0) {
            $stmtSaldo = $pdo->prepare('SELECT saldo_atual FROM contas_bancarias WHERE id = :c');
            $stmtSaldo->execute([':c' => $dados['conta_id']]);
            $saldoAtual = (float) $stmtSaldo->fetchColumn();
            if ($dados['valor'] > $saldoAtual) {
                $avisos[] = 'Atenção: o valor da despesa (' . formatarMoeda($dados['valor'])
                    . ') é maior que o saldo disponível na conta (' . formatarMoeda($saldoAtual) . ').';
            }
        }

        if (empty($erros)) {
            try {
                $pdo->beginTransaction();

                // Reverte a despesa antiga (devolve o valor à conta de origem)
                $pdo->prepare('UPDATE contas_bancarias SET saldo_atual = saldo_atual + :v WHERE id = :c')
                    ->execute([':v' => $desp['valor'], ':c' => $desp['conta_id']]);

                // Aplica a despesa nova (subtrai da conta de destino)
                $pdo->prepare('UPDATE contas_bancarias SET saldo_atual = saldo_atual - :v WHERE id = :c')
                    ->execute([':v' => $dados['valor'], ':c' => $dados['conta_id']]);

                $novoComprovante = $comprovante ?? $desp['comprovante'];
                $stmtUpd = $pdo->prepare(
                    'UPDATE despesas
                     SET descricao = :desc, valor = :valor, data_pagamento = :data, categoria_id = :cat,
                         conta_id = :conta, fornecedor = :forn, forma_pagamento = :forma, comprovante = :comp, observacoes = :obs
                     WHERE id = :id'
                );
                $stmtUpd->execute([
                    ':desc'   => $dados['descricao'],
                    ':valor'  => $dados['valor'],
                    ':data'   => $dados['data_pagamento'],
                    ':cat'    => $dados['categoria_id'],
                    ':conta'  => $dados['conta_id'],
                    ':forn'   => $dados['fornecedor'] ?: null,
                    ':forma'  => $dados['forma_pagamento'] ?: null,
                    ':comp'   => $novoComprovante,
                    ':obs'    => $dados['observacoes'] ?: null,
                    ':id'     => $id,
                ]);

                $pdo->commit();

                if ($comprovante !== null && $desp['comprovante'] !== null && $desp['comprovante'] !== $comprovante) {
                    removerComprovante($desp['comprovante']);
                }

                registrarLog($_SESSION['usuario_id'], 'editar', 'despesas', $id,
                    [
                        'descricao'      => $desp['descricao'],
                        'valor'          => $desp['valor'],
                        'data_pagamento' => $desp['data_pagamento'],
                        'categoria_id'   => $desp['categoria_id'],
                        'conta_id'       => $desp['conta_id'],
                        'fornecedor'     => $desp['fornecedor'],
                        'forma_pagamento' => $desp['forma_pagamento'],
                        'comprovante'    => $desp['comprovante'],
                        'observacoes'    => $desp['observacoes'],
                    ],
                    [
                        'descricao'      => $dados['descricao'],
                        'valor'          => $dados['valor'],
                        'data_pagamento' => $dados['data_pagamento'],
                        'categoria_id'   => $dados['categoria_id'],
                        'conta_id'       => $dados['conta_id'],
                        'fornecedor'     => $dados['fornecedor'],
                        'forma_pagamento' => $dados['forma_pagamento'],
                        'comprovante'    => $novoComprovante,
                        'observacoes'    => $dados['observacoes'],
                    ]);

                redirecionar(APP_BASE_URL . '/pages/despesas/listar.php?sucesso=1');
            } catch (Throwable $e) {
                $pdo->rollBack();
                removerComprovante($comprovante);
                if (APP_ENV === 'production') {
                    error_log('[' . SITE_NAME . '] Erro editar despesa: ' . $e->getMessage());
                    $erros[] = 'Erro ao salvar a despesa.';
                } else {
                    $erros[] = 'Erro: ' . $e->getMessage();
                }
            }
        }
    }
}

$paginaAtiva = 'despesas';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="mb-3">
    <a href="listar.php" class="btn btn-sm btn-link text-secondary ps-0">
        <i class="bi bi-arrow-left me-1"></i> Voltar
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <h1 class="h3 mb-3" data-split-text data-split-by="chars">Editar despesa</h1>

        <?php foreach ($erros as $erro): ?>
            <?php echo exibirAlerta('danger', $erro); ?>
        <?php endforeach; ?>
        <?php foreach ($avisos as $aviso): ?>
            <?php echo exibirAlerta('warning', $aviso); ?>
        <?php endforeach; ?>

        <div class="card shadow-sm" data-reveal>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="descricao" class="form-label">Descrição</label>
                            <input type="text" class="form-control" id="descricao" name="descricao" required
                                   value="<?php echo htmlspecialchars($dados['descricao'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="valor" class="form-label">Valor (R$)</label>
                            <input type="text" class="form-control" id="valor" name="valor" inputmode="decimal" required
                                   value="<?php echo htmlspecialchars($dados['valor'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="data_pagamento" class="form-label">Data de pagamento</label>
                            <input type="date" class="form-control" id="data_pagamento" name="data_pagamento" required
                                   value="<?php echo htmlspecialchars($dados['data_pagamento'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="forma_pagamento" class="form-label">Forma de pagamento</label>
                            <select class="form-select" id="forma_pagamento" name="forma_pagamento">
                                <option value="">Selecione...</option>
                                <?php foreach ($formas as $f): ?>
                                    <option value="<?php echo $f; ?>" <?php echo $dados['forma_pagamento'] === $f ? 'selected' : ''; ?>><?php echo $f; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="categoria_id" class="form-label">Categoria</label>
                            <select class="form-select" id="categoria_id" name="categoria_id" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo $dados['categoria_id'] == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="conta_id" class="form-label">Conta bancária</label>
                            <select class="form-select" id="conta_id" name="conta_id" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($contas as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo $dados['conta_id'] == $c['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8'); ?>
                                        (<?php echo formatarMoeda($c['saldo_atual']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="fornecedor" class="form-label">Fornecedor</label>
                            <input type="text" class="form-control" id="fornecedor" name="fornecedor"
                                   value="<?php echo htmlspecialchars($dados['fornecedor'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-12">
                            <label for="comprovante" class="form-label">Comprovante (imagem/PDF)</label>
                            <?php if ($dados['comprovante']): ?>
                                <div class="mb-2">
                                    <a href="<?php echo APP_BASE_URL; ?>/uploads/<?php echo htmlspecialchars($dados['comprovante'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                        <i class="bi bi-paperclip me-1"></i> Ver atual
                                    </a>
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control" id="comprovante" name="comprovante" accept="image/*,.pdf">
                            <div class="form-text">Máximo 5MB. Deixe em branco para manter o atual.</div>
                        </div>
                        <div class="col-12">
                            <label for="observacoes" class="form-label">Observações</label>
                            <textarea class="form-control" id="observacoes" name="observacoes" rows="3"><?php echo htmlspecialchars($dados['observacoes'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Salvar</button>
                        <a href="listar.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
