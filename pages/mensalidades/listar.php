<?php
/**
 * Tesouraria Pro — Mensalidades: Listagem, geração, pagamento e manutenção
 * Acesso à listagem: qualquer autenticado.
 * Geração, pagamento e atualização de status: admin/tesoureiro.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();
$podeGerenciar = in_array($_SESSION['usuario_perfil'] ?? '', ['admin', 'tesoureiro'], true);

$mesesRef = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun',
             7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];

// -------------------- GERAR MENSALIDADES DO MÊS --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'gerar') {
    verificarPermissao(['admin', 'tesoureiro']);
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        redirecionar(APP_BASE_URL . '/pages/mensalidades/listar.php?erro=1');
    }

    $mes = (int) date('m');
    $ano = (int) date('Y');

    $stmt = $pdo->prepare(
        "INSERT INTO mensalidades (membro_id, mes_referencia, ano_referencia, valor, data_vencimento, status)
         SELECT m.id, :mes, :ano, c.valor_mensalidade,
                LAST_DAY(STR_TO_DATE(CONCAT(:ano, '-', :mes, '-01'), '%Y-%m-%d')), 'pendente'
         FROM membros m
         JOIN categorias_membros c ON c.id = m.categoria_id
         WHERE m.situacao = 'ativo'
           AND NOT EXISTS (
             SELECT 1 FROM mensalidades mm
             WHERE mm.membro_id = m.id AND mm.mes_referencia = :mes AND mm.ano_referencia = :ano
           )"
    );
    $stmt->execute([':mes' => $mes, ':ano' => $ano]);
    $criadas = (int) $stmt->rowCount();

    registrarLog($_SESSION['usuario_id'], 'gerar_mensalidades', 'mensalidades', null, null, ['mes' => $mes, 'ano' => $ano, 'criadas' => $criadas]);

    redirecionar(APP_BASE_URL . '/pages/mensalidades/listar.php?geradas=' . $criadas);
}

// -------------------- ATUALIZAR STATUS (atrasados) --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'atualizar_status') {
    verificarPermissao(['admin', 'tesoureiro']);
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        redirecionar(APP_BASE_URL . '/pages/mensalidades/listar.php?erro=1');
    }
    $atualizadas = atualizarMensalidadesAtrasadas($pdo);
    registrarLog($_SESSION['usuario_id'], 'atualizar_status_mensalidades', 'mensalidades', null, null, ['atualizadas' => $atualizadas]);
    redirecionar(APP_BASE_URL . '/pages/mensalidades/listar.php?atualizadas=' . $atualizadas);
}

// -------------------- REGISTRAR PAGAMENTO --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'pagamento') {
    verificarPermissao(['admin', 'tesoureiro']);
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        redirecionar(APP_BASE_URL . '/pages/mensalidades/listar.php?erro=1');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $dataPagamento = sanitizarInput($_POST['data_pagamento'] ?? '');
    $contaId = (int) ($_POST['conta_id'] ?? 0);

    try {
        $pdo->beginTransaction();

        $stmtM = $pdo->prepare(
            'SELECT m.id, m.valor, m.membro_id, m.mes_referencia, m.ano_referencia, mb.nome AS membro_nome
             FROM mensalidades m LEFT JOIN membros mb ON mb.id = m.membro_id WHERE m.id = :id'
        );
        $stmtM->execute([':id' => $id]);
        $men = $stmtM->fetch(PDO::FETCH_ASSOC);

        if (!$men || $men['data_pagamento'] !== null || $men['status'] === 'pago') {
            $pdo->rollBack();
            redirecionar(APP_BASE_URL . '/pages/mensalidades/listar.php?erro=1');
        }
        if ($dataPagamento === '' || $contaId <= 0) {
            $pdo->rollBack();
            redirecionar(APP_BASE_URL . '/pages/mensalidades/listar.php?erro=1');
        }

        // Categoria "Mensalidade" (receita)
        $stmtCat = $pdo->prepare("SELECT id FROM categorias_financeiras WHERE nome = 'Mensalidade' AND tipo = 'receita' LIMIT 1");
        $stmtCat->execute();
        $catId = (int) $stmtCat->fetchColumn();
        if ($catId <= 0) {
            $pdo->rollBack();
            redirecionar(APP_BASE_URL . '/pages/mensalidades/listar.php?erro_cat=1');
        }

        $descricao = 'Mensalidade - ' . ($men['membro_nome'] ?? 'Membro') . ' (' . $mesesRef[(int) $men['mes_referencia']] . '/' . $men['ano_referencia'] . ')';

        // Cria a receita vinculada
        $stmtR = $pdo->prepare(
            'INSERT INTO receitas (descricao, valor, data_recebimento, categoria_id, conta_id, membro_id, forma_pagamento, usuario_id)
             VALUES (:desc, :valor, :data, :cat, :conta, :membro, :forma, :usuario)'
        );
        $stmtR->execute([
            ':desc'   => $descricao,
            ':valor'  => $men['valor'],
            ':data'   => $dataPagamento,
            ':cat'    => $catId,
            ':conta'  => $contaId,
            ':membro' => $men['membro_id'],
            ':forma'  => 'Mensalidade',
            ':usuario'=> $_SESSION['usuario_id'],
        ]);
        $receitaId = (int) $pdo->lastInsertId();

        // Atualiza a mensalidade
        $pdo->prepare('UPDATE mensalidades SET status = \'pago\', data_pagamento = :data, receita_id = :rid WHERE id = :id')
            ->execute([':data' => $dataPagamento, ':rid' => $receitaId, ':id' => $id]);

        // Reflete no saldo da conta
        $pdo->prepare('UPDATE contas_bancarias SET saldo_atual = saldo_atual + :v WHERE id = :c')
            ->execute([':v' => $men['valor'], ':c' => $contaId]);

        $pdo->commit();

        registrarLog($_SESSION['usuario_id'], 'criar', 'receitas', $receitaId, null, ['descricao' => $descricao, 'valor' => $men['valor']]);
        registrarLog($_SESSION['usuario_id'], 'registrar_pagamento', 'mensalidades', $id, ['status' => $men['status']], ['status' => 'pago', 'receita_id' => $receitaId]);

        redirecionar(APP_BASE_URL . '/pages/mensalidades/listar.php?pago=1');
    } catch (Throwable $e) {
        $pdo->rollBack();
        if (APP_ENV === 'production') {
            error_log('[' . SITE_NAME . '] Erro registrar pagamento: ' . $e->getMessage());
        }
        redirecionar(APP_BASE_URL . '/pages/mensalidades/listar.php?erro=1');
    }
}

// -------------------- Filtros --------------------
$dataInicio = sanitizarInput($_GET['data_inicio'] ?? '');
$dataFim = sanitizarInput($_GET['data_fim'] ?? '');
$statusFiltro = $_GET['status'] ?? '';
$membroFiltro = sanitizarInput($_GET['membro'] ?? '');
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$porPagina = ITEMS_PER_PAGE;
$offset = ($pagina - 1) * $porPagina;

$statusOptions = [
    ['value' => 'pendente', 'label' => 'Pendente'],
    ['value' => 'pago', 'label' => 'Pago'],
    ['value' => 'atrasado', 'label' => 'Atrasado'],
];

$where = [];
$params = [];
if ($dataInicio !== '') {
    $where[] = 'm.data_pagamento >= :ini';
    $params[':ini'] = $dataInicio;
}
if ($dataFim !== '') {
    $where[] = 'm.data_pagamento <= :fim';
    $params[':fim'] = $dataFim;
}
if (in_array($statusFiltro, ['pendente', 'pago', 'atrasado'], true)) {
    $where[] = 'm.status = :status';
    $params[':status'] = $statusFiltro;
}
if ($membroFiltro !== '') {
    $where[] = 'mb.nome LIKE :membro';
    $params[':membro'] = '%' . $membroFiltro . '%';
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sqlCount = "SELECT COUNT(*) FROM mensalidades m LEFT JOIN membros mb ON mb.id = m.membro_id $sqlWhere";
$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($params);
$total = (int) $stmtCount->fetchColumn();
$totalPaginas = max(1, ceil($total / $porPagina));

$sql = "SELECT m.id, m.valor, m.mes_referencia, m.ano_referencia, m.data_vencimento, m.data_pagamento, m.status,
               mb.nome AS membro, mb.cpf
        FROM mensalidades m LEFT JOIN membros mb ON mb.id = m.membro_id
        $sqlWhere
        ORDER BY m.ano_referencia DESC, m.mes_referencia DESC, mb.nome ASC
        LIMIT :lim OFFSET :off";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $porPagina, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$mensalidades = $stmt->fetchAll(PDO::FETCH_ASSOC);

$contas = $pdo->query('SELECT id, nome FROM contas_bancarias ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);

function qsMen(array $override): string
{
    return http_build_query(array_filter(array_merge($_GET, $override), static fn($v) => $v !== '' && $v !== null));
}

$paginaAtiva = 'mensalidades';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<?php if (isset($_GET['geradas'])): ?>
    <?php echo exibirAlerta('success', 'Mensalidades geradas: ' . (int) $_GET['geradas'] . ' novo(s) registro(s).'); ?>
<?php elseif (isset($_GET['pago'])): ?>
    <?php echo exibirAlerta('success', 'Pagamento registrado com sucesso. Receita vinculada criada.'); ?>
<?php elseif (isset($_GET['atualizadas'])): ?>
    <?php echo exibirAlerta('info', 'Mensalidades marcadas como atrasadas: ' . (int) $_GET['atualizadas'] . '.'); ?>
<?php elseif (isset($_GET['erro_cat'])): ?>
    <?php echo exibirAlerta('warning', 'Categoria "Mensalidade" (receita) não encontrada. Cadastre-a primeiro.'); ?>
<?php elseif (isset($_GET['erro'])): ?>
    <?php echo exibirAlerta('danger', 'Não foi possível concluir a operação.'); ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Mensalidades</h1>
        <p class="text-secondary small mb-0">Mês/ano atual: <?php echo $mesesRef[(int) date('m')] . '/' . date('Y'); ?></p>
    </div>
    <?php if ($podeGerenciar): ?>
        <div class="d-flex gap-2">
            <form method="post">
                <input type="hidden" name="acao" value="gerar">
                <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                <button type="submit" class="btn btn-primary" title="Cria mensalidades para membros ativos">
                    <i class="bi bi-lightning-charge me-1"></i> Gerar mensalidades do mês
                </button>
            </form>
            <form method="post">
                <input type="hidden" name="acao" value="atualizar_status">
                <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                <button type="submit" class="btn btn-outline-warning" title="Marca pendentes vencidas como atrasadas">
                    <i class="bi bi-exclamation-triangle me-1"></i> Atualizar status
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<!-- Filtros avançados (componente reutilizável) -->
<div id="filtrosAvancados" class="mb-3"></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.Tesouraria && Tesouraria.FiltrosAvancados) {
        Tesouraria.FiltrosAvancados.init({
            target: '#filtrosAvancados',
            fields: ['periodo', 'status', 'membro'],
            values: {
                data_inicio: '<?php echo htmlspecialchars($dataInicio, ENT_QUOTES, 'UTF-8'); ?>',
                data_fim: '<?php echo htmlspecialchars($dataFim, ENT_QUOTES, 'UTF-8'); ?>',
                status: '<?php echo htmlspecialchars($statusFiltro, ENT_QUOTES, 'UTF-8'); ?>',
                membro: '<?php echo htmlspecialchars($membroFiltro, ENT_QUOTES, 'UTF-8'); ?>'
            },
            options: {
                status: <?php echo json_encode($statusOptions, JSON_UNESCAPED_UNICODE); ?>
            }
        });
    }
});
</script>

<div class="card shadow-sm" data-reveal>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Membro</th>
                        <th>Referência</th>
                        <th>Vencimento</th>
                        <th>Pagamento</th>
                        <th>Status</th>
                        <th class="text-end">Valor</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mensalidades)): ?>
                        <?php echo estadoVazioTabela(7, 'bi-calendar-check', 'Nenhuma mensalidade encontrada', 'Ajuste os filtros ou gere mensalidades para um período.'); ?>
                    <?php else: ?>
                        <?php foreach ($mensalidades as $m): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($m['membro'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                                    <small class="text-secondary"><?php echo htmlspecialchars($m['cpf'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($mesesRef[(int) $m['mes_referencia']] . '/' . $m['ano_referencia'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-secondary small"><?php echo formatarData($m['data_vencimento']); ?></td>
                                <td class="text-secondary small"><?php echo $m['data_pagamento'] ? formatarData($m['data_pagamento']) : '—'; ?></td>
                                <td>
                                    <?php
                                    $badge = $m['status'] === 'pago' ? 'text-bg-success'
                                        : ($m['status'] === 'atrasado' ? 'text-bg-danger' : 'text-bg-warning');
                                    ?>
                                    <span class="badge <?php echo $badge; ?> text-capitalize"><?php echo htmlspecialchars($m['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </td>
                                <td class="text-end fw-semibold"><?php echo formatarMoeda($m['valor']); ?></td>
                                <td class="text-end">
                                    <?php if ($m['status'] === 'pago'): ?>
                                        <a href="<?php echo APP_BASE_URL; ?>/api/mensalidades/gerar_recibo.php?id=<?php echo $m['id']; ?>"
                                           class="btn btn-sm btn-outline-primary" title="Emitir recibo" target="_blank">
                                            <i class="bi bi-receipt"></i> Recibo
                                        </a>
                                    <?php elseif ($podeGerenciar): ?>
                                        <button type="button" class="btn btn-sm btn-outline-success" title="Registrar pagamento" data-tooltip="Registrar pagamento" data-tooltip-pos="top"
                                                data-bs-toggle="modal" data-bs-target="#modalPagamento"
                                                data-id="<?php echo $m['id']; ?>"
                                                data-membro="<?php echo htmlspecialchars($m['membro'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                data-valor="<?php echo htmlspecialchars($m['valor'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="bi bi-cash-coin"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-secondary"><i class="bi bi-hourglass"></i></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($totalPaginas > 1): ?>
    <nav class="mt-3">
        <ul class="pagination justify-content-center">
            <li class="page-item <?php echo $pagina <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?php echo qsMen(['pagina' => $pagina - 1]); ?>">Anterior</a>
            </li>
            <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                <li class="page-item <?php echo $p === $pagina ? 'active' : ''; ?>">
                    <a class="page-link" href="?<?php echo qsMen(['pagina' => $p]); ?>"><?php echo $p; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $pagina >= $totalPaginas ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?php echo qsMen(['pagina' => $pagina + 1]); ?>">Próxima</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<!-- Modal: Registrar pagamento -->
<div class="modal fade" id="modalPagamento" tabindex="-1" aria-labelledby="modalPagamentoLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <input type="hidden" name="acao" value="pagamento">
            <input type="hidden" name="id" id="pagId">
            <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPagamentoLabel">Registrar pagamento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <p>Membro: <strong id="pagMembro"></strong></p>
                <p>Valor: <strong id="pagValor"></strong></p>
                <div class="mb-3">
                    <label for="data_pagamento" class="form-label">Data de pagamento</label>
                    <input type="date" class="form-control" id="data_pagamento" name="data_pagamento" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="mb-2">
                    <label for="conta_id" class="form-label">Conta bancária</label>
                    <select class="form-select" id="conta_id" name="conta_id" required>
                        <option value="">Selecione...</option>
                        <?php foreach ($contas as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-text">Ao confirmar, uma receita vinculada será criada e o saldo da conta atualizado.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Confirmar pagamento</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    'use strict';
    var modal = document.getElementById('modalPagamento');
    if (modal) {
        modal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            document.getElementById('pagId').value = btn.getAttribute('data-id');
            document.getElementById('pagMembro').textContent = btn.getAttribute('data-membro');
            document.getElementById('pagValor').textContent = btn.getAttribute('data-valor');
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
