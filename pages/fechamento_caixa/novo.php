<?php
/**
 * Tesouraria Pro — Fechamento de Caixa: Novo
 * Acesso: admin e tesoureiro.
 *
 * Calcula automaticamente os totais de receitas/despesas desde o último
 * fechamento até a data informada e grava o registro em transação PDO.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(['admin', 'tesoureiro']);

$pdo = Database::getInstance()->getConnection();

// Último fechamento (data e saldo final)
$stmtUlt = $pdo->prepare('SELECT data_fechamento, saldo_final FROM fechamento_caixa ORDER BY data_fechamento DESC, id DESC LIMIT 1');
$stmtUlt->execute();
$ultimo = $stmtUlt->fetch(PDO::FETCH_ASSOC);

$ultimaData = $ultimo['data_fechamento'] ?? null;
$saldoAnterior = $ultimo ? (float) $ultimo['saldo_final'] : 0.0;

// Data informada (POST ou padrão = hoje)
$dataFechamento = sanitizarInput($_POST['data_fechamento'] ?? date('Y-m-d'));

$erros = [];
$observacoes = '';

// Calcula os totais do período
$params = [':ate' => $dataFechamento];
$sqlRec = 'SELECT COALESCE(SUM(valor), 0) FROM receitas WHERE data_recebimento <= :ate';
$sqlDes = 'SELECT COALESCE(SUM(valor), 0) FROM despesas WHERE data_pagamento <= :ate';
if ($ultimaData !== null) {
    $sqlRec .= ' AND data_recebimento > :de';
    $sqlDes .= ' AND data_pagamento > :de';
    $params[':de'] = $ultimaData;
}
$stmtR = $pdo->prepare($sqlRec);
$stmtR->execute($params);
$totalReceitas = (float) $stmtR->fetchColumn();
$stmtD = $pdo->prepare($sqlDes);
$stmtD->execute($params);
$totalDespesas = (float) $stmtD->fetchColumn();
$saldoFinal = $saldoAnterior + $totalReceitas - $totalDespesas;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $observacoes = sanitizarInput($_POST['observacoes'] ?? '');

        if ($dataFechamento === '') {
            $erros[] = 'Informe a data do fechamento.';
        } elseif ($ultimaData !== null && $dataFechamento <= $ultimaData) {
            $erros[] = 'A data do fechamento deve ser posterior ao último fechamento (' . formatarData($ultimaData) . ').';
        }

        if (empty($erros)) {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO fechamento_caixa (data_fechamento, saldo_anterior, total_receitas, total_despesas, saldo_final, usuario_id, observacoes)
                     VALUES (:data, :ant, :rec, :des, :final, :usuario, :obs)'
                );
                $stmt->execute([
                    ':data'   => $dataFechamento,
                    ':ant'    => $saldoAnterior,
                    ':rec'    => $totalReceitas,
                    ':des'    => $totalDespesas,
                    ':final'  => $saldoFinal,
                    ':usuario'=> $_SESSION['usuario_id'],
                    ':obs'    => $observacoes ?: null,
                ]);
                $novoId = (int) $pdo->lastInsertId();
                $pdo->commit();

                registrarLog($_SESSION['usuario_id'], 'criar', 'fechamento_caixa', $novoId, null, [
                    'data_fechamento' => $dataFechamento,
                    'saldo_anterior' => $saldoAnterior,
                    'total_receitas' => $totalReceitas,
                    'total_despesas' => $totalDespesas,
                    'saldo_final' => $saldoFinal,
                ]);

                redirecionar(APP_BASE_URL . '/pages/fechamento_caixa/listar.php?sucesso=1');
            } catch (Throwable $e) {
                $pdo->rollBack();
                if (APP_ENV === 'production') {
                    error_log('[' . SITE_NAME . '] Erro fechamento: ' . $e->getMessage());
                    $erros[] = 'Erro ao registrar o fechamento.';
                } else {
                    $erros[] = 'Erro: ' . $e->getMessage();
                }
            }
        }
    }
}

$paginaAtiva = 'fechamento';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<?php if (isset($_GET['sucesso'])): ?>
    <?php echo exibirAlerta('success', 'Fechamento registrado com sucesso.'); ?>
<?php endif; ?>

<div class="mb-3">
    <a href="listar.php" class="btn btn-sm btn-link text-secondary ps-0">
        <i class="bi bi-arrow-left me-1"></i> Voltar
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h3 mb-3" data-split-text data-split-by="chars">Novo fechamento de caixa</h1>

        <?php foreach ($erros as $erro): ?>
            <?php echo exibirAlerta('danger', $erro); ?>
        <?php endforeach; ?>

        <div class="card shadow-sm mb-3" data-reveal>
            <div class="card-header bg-white fw-semibold">Resumo calculado</div>
            <div class="card-body">
                <div class="row text-center g-2">
                    <div class="col-6 col-md-3">
                        <div class="text-secondary small">Saldo anterior</div>
                        <div class="fs-5 fw-bold"><?php echo formatarMoeda($saldoAnterior); ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-secondary small">Receitas</div>
                        <div class="fs-5 fw-bold text-success"><?php echo formatarMoeda($totalReceitas); ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-secondary small">Despesas</div>
                        <div class="fs-5 fw-bold text-danger"><?php echo formatarMoeda($totalDespesas); ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-secondary small">Saldo final</div>
                        <div class="fs-5 fw-bold <?php echo $saldoFinal < 0 ? 'text-danger' : 'text-success'; ?>">
                            <?php echo formatarMoeda($saldoFinal); ?>
                        </div>
                    </div>
                </div>
                <?php if ($ultimaData !== null): ?>
                    <p class="text-secondary small text-center mb-0 mt-2">
                        Período de <?php echo formatarData($ultimaData); ?> (exclusive) até <?php echo formatarData($dataFechamento); ?>.
                    </p>
                <?php else: ?>
                    <p class="text-secondary small text-center mb-0 mt-2">
                        Primeiro fechamento — considera todo o histórico até <?php echo formatarData($dataFechamento); ?>.
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm" data-reveal>
            <div class="card-body">
                <form method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">

                    <div class="mb-3">
                        <label for="data_fechamento" class="form-label">Data do fechamento</label>
                        <input type="date" class="form-control" id="data_fechamento" name="data_fechamento" required
                               value="<?php echo htmlspecialchars($dataFechamento, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php if ($ultimaData !== null): ?>
                            <div class="form-text">Deve ser posterior a <?php echo formatarData($ultimaData); ?>.</div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="observacoes" class="form-label">Observações</label>
                        <textarea class="form-control" id="observacoes" name="observacoes" rows="3"><?php echo htmlspecialchars($observacoes, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Confirmar Fechamento
                        </button>
                        <a href="listar.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
