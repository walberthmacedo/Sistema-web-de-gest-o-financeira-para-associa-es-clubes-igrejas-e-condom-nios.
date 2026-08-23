<?php
/**
 * Tesouraria Pro — Receitas: Nova
 * Acesso: admin e tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

$categorias = $pdo->query("SELECT id, nome FROM categorias_financeiras WHERE tipo = 'receita' ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
$contas = $pdo->query('SELECT id, nome, saldo_atual FROM contas_bancarias ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);

$formas = ['Dinheiro', 'Pix', 'Cartão de Crédito', 'Cartão de Débito', 'Transferência', 'Boleto', 'Cheque', 'Outro'];

$erros = [];
$dados = [
    'descricao' => '', 'valor' => '', 'data_recebimento' => date('Y-m-d'),
    'categoria_id' => '', 'conta_id' => '', 'membro_id' => '', 'membro_nome' => '',
    'forma_pagamento' => '', 'observacoes' => '', 'comprovante' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $dados = [
            'descricao'        => sanitizarInput($_POST['descricao'] ?? ''),
            'valor'            => (float) str_replace(',', '.', sanitizarInput($_POST['valor'] ?? '0')),
            'data_recebimento' => sanitizarInput($_POST['data_recebimento'] ?? ''),
            'categoria_id'     => (int) ($_POST['categoria_id'] ?? 0),
            'conta_id'         => (int) ($_POST['conta_id'] ?? 0),
            'membro_id'        => !empty($_POST['membro_id']) ? (int) $_POST['membro_id'] : null,
            'membro_nome'      => sanitizarInput($_POST['membro_nome'] ?? ''),
            'forma_pagamento'  => sanitizarInput($_POST['forma_pagamento'] ?? ''),
            'observacoes'      => sanitizarInput($_POST['observacoes'] ?? ''),
        ];

        if ($dados['descricao'] === '') {
            $erros[] = 'Informe a descrição.';
        }
        if ($dados['valor'] <= 0) {
            $erros[] = 'Informe um valor maior que zero.';
        }
        if ($dados['data_recebimento'] === '') {
            $erros[] = 'Informe a data de recebimento.';
        }
        if ($dados['categoria_id'] <= 0) {
            $erros[] = 'Selecione a categoria.';
        }
        if ($dados['conta_id'] <= 0) {
            $erros[] = 'Selecione a conta bancária.';
        }

        // Período já fechado?
        $ultimoFech = dataUltimoFechamento($pdo);
        if ($ultimoFech !== null && $dados['data_recebimento'] <= $ultimoFech) {
            $erros[] = 'Não é possível lançar em período já fechado (último fechamento em ' . formatarData($ultimoFech) . ').';
        }

        $comprovante = processarUploadComprovante($_FILES['comprovante'] ?? [], 'comprovantes');
        if ($comprovante === null && !empty($_FILES['comprovante']['name'])) {
            $erros[] = 'Comprovante inválido (use imagem ou PDF até 5MB).';
        }

        if (empty($erros)) {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    'INSERT INTO receitas (descricao, valor, data_recebimento, categoria_id, conta_id, membro_id, forma_pagamento, comprovante, observacoes, usuario_id)
                     VALUES (:desc, :valor, :data, :cat, :conta, :membro, :forma, :comp, :obs, :usuario)'
                );
                $stmt->execute([
                    ':desc'   => $dados['descricao'],
                    ':valor'  => $dados['valor'],
                    ':data'   => $dados['data_recebimento'],
                    ':cat'    => $dados['categoria_id'],
                    ':conta'  => $dados['conta_id'],
                    ':membro' => $dados['membro_id'],
                    ':forma'  => $dados['forma_pagamento'] ?: null,
                    ':comp'   => $comprovante,
                    ':obs'    => $dados['observacoes'] ?: null,
                    ':usuario' => $_SESSION['usuario_id'],
                ]);
                $novoId = (int) $pdo->lastInsertId();

                // Atualiza o saldo da conta
                $pdo->prepare('UPDATE contas_bancarias SET saldo_atual = saldo_atual + :v WHERE id = :c')
                    ->execute([':v' => $dados['valor'], ':c' => $dados['conta_id']]);

                $pdo->commit();

                registrarLog($_SESSION['usuario_id'], 'criar', 'receitas', $novoId, null, $dados);

                redirecionar(APP_BASE_URL . '/pages/receitas/listar.php?sucesso=1');
            } catch (Throwable $e) {
                $pdo->rollBack();
                removerComprovante($comprovante);
                if (APP_ENV === 'production') {
                    error_log('[' . SITE_NAME . '] Erro criar receita: ' . $e->getMessage());
                    $erros[] = 'Erro ao salvar a receita.';
                } else {
                    $erros[] = 'Erro: ' . $e->getMessage();
                }
            }
        }
    }
}

$paginaAtiva = 'receitas';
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
        <h1 class="h3 mb-3" data-split-text data-split-by="chars">Nova receita</h1>

        <?php foreach ($erros as $erro): ?>
            <?php echo exibirAlerta('danger', $erro); ?>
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
                            <label for="data_recebimento" class="form-label">Data de recebimento</label>
                            <input type="date" class="form-control" id="data_recebimento" name="data_recebimento" required
                                   value="<?php echo htmlspecialchars($dados['data_recebimento'], ENT_QUOTES, 'UTF-8'); ?>">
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
                            <label for="membro_busca" class="form-label">Membro (opcional)</label>
                            <input type="text" class="form-control" id="membro_busca" name="membro_nome"
                                   autocomplete="off" placeholder="Digite para buscar um membro..."
                                   value="<?php echo htmlspecialchars($dados['membro_nome'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" id="membro_id" name="membro_id" value="<?php echo htmlspecialchars($dados['membro_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <div id="membro_resultados" class="list-group mt-1" style="display:none;"></div>
                            <div class="form-text">Deixe em branco se não houver membro vinculado.</div>
                        </div>
                        <div class="col-12">
                            <label for="comprovante" class="form-label">Comprovante (imagem/PDF)</label>
                            <input type="file" class="form-control" id="comprovante" name="comprovante" accept="image/*,.pdf">
                            <div class="form-text">Máximo 5MB.</div>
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

<script>
(function () {
    'use strict';
    var input = document.getElementById('membro_busca');
    var hidden = document.getElementById('membro_id');
    var box = document.getElementById('membro_resultados');
    if (!input) return;

    var timer;
    input.addEventListener('input', function () {
        var termo = input.value.trim();
        clearTimeout(timer);
        if (termo.length < 2) { box.style.display = 'none'; return; }
        timer = setTimeout(function () {
            fetch('<?php echo APP_BASE_URL; ?>/api/membros/buscar.php?termo=' + encodeURIComponent(termo))
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res.ok || !res.resultados.length) { box.style.display = 'none'; return; }
                    box.innerHTML = '';
                    res.resultados.forEach(function (m) {
                        var a = document.createElement('button');
                        a.type = 'button';
                        a.className = 'list-group-item list-group-item-action';
                        a.textContent = m.nome + (m.cpf ? ' — ' + m.cpf : '');
                        a.addEventListener('click', function () {
                            input.value = m.nome;
                            hidden.value = m.id;
                            box.style.display = 'none';
                        });
                        box.appendChild(a);
                    });
                    box.style.display = 'block';
                })
                .catch(function () { box.style.display = 'none'; });
        }, 250);
    });

    document.addEventListener('click', function (e) {
        if (!box.contains(e.target) && e.target !== input) { box.style.display = 'none'; }
    });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
