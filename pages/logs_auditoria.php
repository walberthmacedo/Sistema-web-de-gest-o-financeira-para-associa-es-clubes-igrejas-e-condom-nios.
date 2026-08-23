<?php
/**
 * Tesouraria Pro — Logs de Auditoria
 * Acesso: somente administradores.
 *
 * Exibe o histórico de ações (criação/edição/exclusão e outras) registradas
 * por registrarLog(), com filtros (usuário, tabela, período), paginação e um
 * modal de comparação (diff) entre dados anteriores e novos.
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

verificarPermissao(['admin']);

$pdo = Database::getInstance()->getConnection();

// -------------------- Filtros --------------------
$filtroUsuario = isset($_GET['usuario']) ? (int) $_GET['usuario'] : 0;
$filtroTabela  = sanitizarInput($_GET['tabela'] ?? '');
$filtroInicio  = sanitizarInput($_GET['inicio'] ?? '');
$filtroFim     = sanitizarInput($_GET['fim'] ?? '');

$where = [];
$params = [];
if ($filtroUsuario > 0) {
    $where[] = 'l.usuario_id = :usuario';
    $params[':usuario'] = $filtroUsuario;
}
if ($filtroTabela !== '') {
    $where[] = 'l.tabela_afetada = :tabela';
    $params[':tabela'] = $filtroTabela;
}
if ($filtroInicio !== '') {
    $where[] = 'l.data_hora >= :inicio';
    $params[':inicio'] = $filtroInicio . ' 00:00:00';
}
if ($filtroFim !== '') {
    $where[] = 'l.data_hora <= :fim';
    $params[':fim'] = $filtroFim . ' 23:59:59';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// -------------------- Paginação --------------------
$porPagina = 25;
$pagina = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
$offset = ($pagina - 1) * $porPagina;

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM logs_auditoria l $whereSql");
$totalStmt->execute($params);
$total = (int) $totalStmt->fetchColumn();
$totalPaginas = max(1, (int) ceil($total / $porPagina));

// -------------------- Dados --------------------
$sql = "SELECT l.*, u.nome AS usuario_nome
        FROM logs_auditoria l
        LEFT JOIN usuarios u ON u.id = l.usuario_id
        $whereSql
        ORDER BY l.data_hora DESC
        LIMIT :limite OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Listas para os filtros
$usuariosFiltro = $pdo->query('SELECT id, nome FROM usuarios ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);
$tabelasFiltro  = $pdo->query('SELECT DISTINCT tabela_afetada FROM logs_auditoria ORDER BY tabela_afetada ASC')
    ->fetchAll(PDO::FETCH_COLUMN);

// -------------------- Helpers de apresentação --------------------
$mapAcao = [
    'criar'                       => 'Criação',
    'editar'                      => 'Edição',
    'excluir'                     => 'Exclusão',
    'login'                       => 'Login',
    'logout'                      => 'Logout',
    'alterar_status'              => 'Alteração de status',
    'alterar_situacao'            => 'Alteração de situação',
    'redefinir_senha'             => 'Redefinição de senha',
    'gerar_mensalidades'          => 'Geração de mensalidades',
    'atualizar_status_mensalidades' => 'Atualização de status (mensalidades)',
    'registrar_pagamento'         => 'Registro de pagamento',
];
$mapCorAcao = [
    'criar'  => 'success',
    'editar' => 'warning',
    'excluir' => 'danger',
];
$mapTabela = [
    'membros'                => 'Membros',
    'usuarios'               => 'Usuários',
    'receitas'               => 'Receitas',
    'despesas'               => 'Despesas',
    'mensalidades'           => 'Mensalidades',
    'contas_bancarias'       => 'Contas Bancárias',
    'categorias_membros'     => 'Categorias de Membros',
    'categorias_financeiras' => 'Categorias Financeiras',
    'fechamento_caixa'       => 'Fechamento de Caixa',
    'notificacoes'           => 'Notificações',
];

function labelAcao(string $acao): string
{
    global $mapAcao;
    return $mapAcao[$acao] ?? ucfirst(str_replace('_', ' ', $acao));
}
function corAcao(string $acao): string
{
    global $mapCorAcao;
    return $mapCorAcao[$acao] ?? 'secondary';
}
function labelTabela(string $t): string
{
    global $mapTabela;
    return $mapTabela[$t] ?? $t;
}

/**
 * Monta a URL preservando os filtros atuais e sobrescrevendo os parâmetros informados.
 */
function montarUrl(array $override): string
{
    $params = $_GET;
    foreach ($override as $k => $v) {
        if ($v === '' || $v === null) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    $query = http_build_query($params);
    return APP_BASE_URL . '/pages/logs_auditoria.php' . ($query !== '' ? '?' . $query : '');
}

$paginaAtiva = 'logs_auditoria';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Logs de Auditoria</h1>
        <p class="text-secondary small mb-0">Histórico de ações realizadas no sistema.</p>
    </div>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-3" data-reveal>
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label for="fUsuario" class="form-label small mb-1">Usuário</label>
                <select class="form-select" id="fUsuario" name="usuario">
                    <option value="">Todos</option>
                    <?php foreach ($usuariosFiltro as $u): ?>
                        <option value="<?php echo $u['id']; ?>" <?php echo $filtroUsuario === (int) $u['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($u['nome'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label for="fTabela" class="form-label small mb-1">Tabela afetada</label>
                <select class="form-select" id="fTabela" name="tabela">
                    <option value="">Todas</option>
                    <?php foreach ($tabelasFiltro as $t): ?>
                        <option value="<?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filtroTabela === $t ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(labelTabela($t), ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="fInicio" class="form-label small mb-1">De</label>
                <input type="date" class="form-control" id="fInicio" name="inicio" value="<?php echo htmlspecialchars($filtroInicio, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="col-6 col-md-2">
                <label for="fFim" class="form-label small mb-1">Até</label>
                <input type="date" class="form-control" id="fFim" name="fim" value="<?php echo htmlspecialchars($filtroFim, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <a href="<?php echo APP_BASE_URL; ?>/pages/logs_auditoria.php" class="btn btn-outline-secondary" title="Limpar filtros" data-tooltip="Limpar filtros" data-tooltip-pos="top">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm" data-reveal>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Data/Hora</th>
                        <th>Usuário</th>
                        <th>Ação</th>
                        <th>Tabela afetada</th>
                        <th class="text-end">Registro</th>
                        <th class="text-end">Detalhes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <?php echo estadoVazioTabela(6, 'bi-shield-check', 'Nenhum registro de auditoria', 'Nenhuma ação corresponde aos filtros aplicados.'); ?>
                    <?php else: ?>
                        <?php foreach ($logs as $log):
                            $dadosAnt = $log['dados_anteriores'] ? json_decode($log['dados_anteriores'], true) : null;
                            $dadosNov = $log['dados_novos'] ? json_decode($log['dados_novos'], true) : null;
                            $jsonAnt = htmlspecialchars(json_encode($dadosAnt, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                            $jsonNov = htmlspecialchars(json_encode($dadosNov, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                            <tr>
                                <td class="text-nowrap"><?php echo htmlspecialchars(formatarData($log['data_hora'], 'd/m/Y H:i'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($log['usuario_nome'] ?? 'Sistema', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <span class="badge text-bg-<?php echo corAcao($log['acao']); ?>">
                                        <?php echo htmlspecialchars(labelAcao($log['acao']), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars(labelTabela($log['tabela_afetada']), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-end text-secondary">
                                    <?php echo $log['registro_id'] !== null ? '#' . (int) $log['registro_id'] : '—'; ?>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="modal" data-bs-target="#modalDetalhes"
                                            data-acao="<?php echo htmlspecialchars($log['acao'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-tabela="<?php echo htmlspecialchars($log['tabela_afetada'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-registro="<?php echo (int) $log['registro_id']; ?>"
                                            data-usuario="<?php echo htmlspecialchars($log['usuario_nome'] ?? 'Sistema', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-datahora="<?php echo htmlspecialchars(formatarData($log['data_hora'], 'd/m/Y H:i'), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-anteriores='<?php echo $jsonAnt; ?>'
                                            data-novos='<?php echo $jsonNov; ?>'>
                                        <i class="bi bi-eye me-1"></i> Ver detalhes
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

<!-- Paginação -->
<?php if ($totalPaginas > 1): ?>
    <nav class="mt-3" aria-label="Paginação de logs">
        <ul class="pagination justify-content-center flex-wrap">
            <li class="page-item <?php echo $pagina <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="<?php echo htmlspecialchars(montarUrl(['pagina' => $pagina - 1]), ENT_QUOTES, 'UTF-8'); ?>">Anterior</a>
            </li>
            <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                <li class="page-item <?php echo $p === $pagina ? 'active' : ''; ?>">
                    <a class="page-link" href="<?php echo htmlspecialchars(montarUrl(['pagina' => $p]), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $p; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $pagina >= $totalPaginas ? 'disabled' : ''; ?>">
                <a class="page-link" href="<?php echo htmlspecialchars(montarUrl(['pagina' => $pagina + 1]), ENT_QUOTES, 'UTF-8'); ?>">Próxima</a>
            </li>
        </ul>
        <p class="text-center text-secondary small mb-0">
            <?php echo $total; ?> registro(s) — página <?php echo $pagina; ?> de <?php echo $totalPaginas; ?>
        </p>
    </nav>
<?php elseif ($total > 0): ?>
    <p class="text-center text-secondary small mt-3 mb-0"><?php echo $total; ?> registro(s).</p>
<?php endif; ?>

<!-- Modal de detalhes (diff) -->
<div class="modal fade" id="modalDetalhes" tabindex="-1" aria-labelledby="modalDetalhesLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="modalDetalhesLabel">Detalhes da ação</h5>
                    <small class="text-secondary" id="modalMeta"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-secondary small py-2 mb-3" id="modalInfo"></div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:34%">Campo</th>
                                <th style="width:33%">Dados anteriores</th>
                                <th style="width:33%">Dados novos</th>
                            </tr>
                        </thead>
                        <tbody id="modalDiff"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var campoLabels = {
        descricao: 'Descrição', valor: 'Valor', data_recebimento: 'Data de recebimento',
        data_pagamento: 'Data de pagamento', categoria_id: 'Categoria (ID)', conta_id: 'Conta (ID)',
        membro_id: 'Membro (ID)', membro_nome: 'Membro', fornecedor: 'Fornecedor',
        forma_pagamento: 'Forma de pagamento', comprovante: 'Comprovante', observacoes: 'Observações',
        nome: 'Nome', email: 'E-mail', perfil: 'Perfil', ativo: 'Ativo', senha_hash: 'Senha (hash)',
        telefone: 'Telefone', endereco: 'Endereço', cpf: 'CPF', data_nascimento: 'Data de nascimento',
        data_associacao: 'Data de associação', situacao: 'Situação', saldo_atual: 'Saldo atual',
        banco: 'Banco', agencia: 'Agência', conta: 'Conta', tipo: 'Tipo',
        valor_mensalidade: 'Valor da mensalidade', mes: 'Mês', ano: 'Ano',
        criadas: 'Criadas', atualizadas: 'Atualizadas', status: 'Status', ip: 'IP', receita_id: 'Receita (ID)'
    };
    var moeda = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function formatValor(chave, v) {
        if (v === null || v === undefined) return '—';
        if (typeof v === 'object') return JSON.stringify(v);
        if (chave === 'valor' || chave === 'saldo_atual' || chave === 'valor_mensalidade') {
            var n = Number(v);
            if (!isNaN(n)) return moeda.format(n);
        }
        if (chave === 'ativo') return v ? 'Sim' : 'Não';
        return String(v);
    }
    function labelCampo(k) {
        return campoLabels[k] || k;
    }

    var modal = document.getElementById('modalDetalhes');
    modal.addEventListener('show.bs.modal', function (e) {
        var btn = e.relatedTarget;
        var acao = btn.getAttribute('data-acao');
        var tabela = btn.getAttribute('data-tabela');
        var registro = btn.getAttribute('data-registro');
        var usuario = btn.getAttribute('data-usuario');
        var datahora = btn.getAttribute('data-datahora');
        var anteriores = JSON.parse(btn.getAttribute('data-anteriores') || 'null');
        var novos = JSON.parse(btn.getAttribute('data-novos') || 'null');

        document.getElementById('modalMeta').textContent =
            labelCampoTabela(tabela) + (registro && registro !== '0' ? ' · Registro #' + registro : '');
        document.getElementById('modalInfo').innerHTML =
            '<strong>Usuário:</strong> ' + escapeHtml(usuario) +
            ' &nbsp;·&nbsp; <strong>Data/Hora:</strong> ' + escapeHtml(datahora) +
            ' &nbsp;·&nbsp; <strong>Ação:</strong> ' + escapeHtml(acao);

        var keys = {};
        if (anteriores) Object.keys(anteriores).forEach(function (k) { keys[k] = true; });
        if (novos) Object.keys(novos).forEach(function (k) { keys[k] = true; });
        var lista = Object.keys(keys).sort();

        var tbody = document.getElementById('modalDiff');
        if (lista.length === 0) {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center text-secondary py-3">Sem dados detalhados para esta ação.</td></tr>';
            return;
        }

        var html = '';
        lista.forEach(function (k) {
            var av = anteriores ? anteriores[k] : undefined;
            var nv = novos ? novos[k] : undefined;
            var alterado = JSON.stringify(av) !== JSON.stringify(nv);
            html += '<tr' + (alterado ? ' class="table-warning"' : '') + '>' +
                '<td class="fw-semibold">' + escapeHtml(labelCampo(k)) + '</td>' +
                '<td>' + escapeHtml(formatValor(k, av)) + '</td>' +
                '<td>' + escapeHtml(formatValor(k, nv)) + '</td>' +
                '</tr>';
        });
        tbody.innerHTML = html;
    });

    function labelCampoTabela(t) {
        var map = {
            'membros': 'Membros', 'usuarios': 'Usuários', 'receitas': 'Receitas',
            'despesas': 'Despesas', 'mensalidades': 'Mensalidades',
            'contas_bancarias': 'Contas Bancárias', 'categorias_membros': 'Categorias de Membros',
            'categorias_financeiras': 'Categorias Financeiras', 'fechamento_caixa': 'Fechamento de Caixa',
            'notificacoes': 'Notificações'
        };
        return map[t] || t;
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
