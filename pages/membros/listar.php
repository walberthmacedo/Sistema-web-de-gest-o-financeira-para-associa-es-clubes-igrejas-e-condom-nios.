<?php
/**
 * Tesouraria Pro — Membros: Listagem, busca, filtros e paginação
 * Acesso: qualquer usuário autenticado (consulta também visualiza).
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao(); // qualquer autenticado

$pdo = Database::getInstance()->getConnection();

// -------------------- Ação: inativar (soft delete) --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'inativar') {
    if (validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        verificarPermissao(['admin', 'tesoureiro']); // apenas gestores
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, nome, situacao FROM membros WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $membro = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($membro) {
            $novaSituacao = $membro['situacao'] === 'ativo' ? 'inativo' : 'ativo';
            $pdo->prepare('UPDATE membros SET situacao = :s WHERE id = :id')
                ->execute([':s' => $novaSituacao, ':id' => $id]);
            registrarLog($_SESSION['usuario_id'], 'alterar_situacao', 'membros', $id,
                ['situacao' => $membro['situacao']], ['situacao' => $novaSituacao]);
            redirecionar(APP_BASE_URL . '/pages/membros/listar.php?sucesso=1');
        }
    }
    redirecionar(APP_BASE_URL . '/pages/membros/listar.php?erro=1');
}

// -------------------- Filtros --------------------
$busca = sanitizarInput($_GET['q'] ?? '');
$situacao = $_GET['situacao'] ?? '';
$categoriaId = isset($_GET['categoria']) ? (int) $_GET['categoria'] : 0;
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$porPagina = ITEMS_PER_PAGE;
$offset = ($pagina - 1) * $porPagina;

$where = [];
$params = [];

if ($busca !== '') {
    // Busca por nome OU CPF (normaliza CPF removendo pontuação)
    $buscaSql = '%' . preg_replace('/[^a-zA-Z0-9À-ÿ]/', '', $busca) . '%';
    $where[] = '(m.nome LIKE :busca OR REPLACE(REPLACE(REPLACE(m.cpf, ".", ""), "-", ""), " ", "") LIKE :busca)';
    $params[':busca'] = $buscaSql;
}
if ($situacao === 'ativo' || $situacao === 'inativo') {
    $where[] = 'm.situacao = :situacao';
    $params[':situacao'] = $situacao;
}
if ($categoriaId > 0) {
    $where[] = 'm.categoria_id = :cat';
    $params[':cat'] = $categoriaId;
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total para paginação
$sqlTotal = "SELECT COUNT(*) FROM membros m $sqlWhere";
$stmtTotal = $pdo->prepare($sqlTotal);
$stmtTotal->execute($params);
$total = (int) $stmtTotal->fetchColumn();
$totalPaginas = max(1, ceil($total / $porPagina));

// Lista paginada
$sql = "SELECT m.id, m.nome, m.cpf, m.email, m.telefone, m.situacao, c.nome AS categoria
        FROM membros m
        LEFT JOIN categorias_membros c ON c.id = m.categoria_id
        $sqlWhere
        ORDER BY m.nome ASC
        LIMIT :lim OFFSET :off";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $porPagina, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$membros = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Categorias para o filtro
$categorias = $pdo->query('SELECT id, nome FROM categorias_membros ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);

// Monta query string para paginação
function qsMembros(array $override): string
{
    $params = array_merge($_GET, $override);
    return http_build_query(array_filter($params, static fn($v) => $v !== '' && $v !== null));
}

$paginaAtiva = 'membros';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<?php if (isset($_GET['sucesso'])): ?>
    <?php echo exibirAlerta('success', 'Operação realizada com sucesso.'); ?>
<?php elseif (isset($_GET['erro'])): ?>
    <?php echo exibirAlerta('danger', 'Não foi possível concluir a operação.'); ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Membros</h1>
        <p class="text-secondary small mb-0">Total: <?php echo $total; ?> membro(s).</p>
    </div>
    <?php if (($_SESSION['usuario_perfil'] ?? '') !== 'consulta'): ?>
        <a href="novo.php" class="btn btn-primary">
            <i class="bi bi-person-plus me-1"></i> Novo membro
        </a>
    <?php endif; ?>
</div>

<!-- Filtros -->
<form method="get" class="row g-2 mb-3">
    <div class="col-12 col-md-5">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" class="form-control" name="q" placeholder="Buscar por nome ou CPF"
                   value="<?php echo htmlspecialchars($busca, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
    </div>
    <div class="col-6 col-md-3">
        <select class="form-select" name="situacao">
            <option value="">Todas as situações</option>
            <option value="ativo" <?php echo $situacao === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
            <option value="inativo" <?php echo $situacao === 'inativo' ? 'selected' : ''; ?>>Inativo</option>
        </select>
    </div>
    <div class="col-6 col-md-3">
        <select class="form-select" name="categoria">
            <option value="0">Todas as categorias</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo $categoriaId === (int) $c['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12 col-md-1">
        <button type="submit" class="btn btn-outline-secondary w-100">Filtrar</button>
    </div>
</form>

<div class="card shadow-sm" data-reveal>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nome</th>
                        <th>CPF</th>
                        <th>Categoria</th>
                        <th>Situação</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($membros)): ?>
                        <?php echo estadoVazioTabela(5, 'bi-people', 'Nenhum membro encontrado', 'Ajuste os filtros ou cadastre um novo membro.'); ?>
                    <?php else: ?>
                        <?php foreach ($membros as $m): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($m['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-secondary"><?php echo htmlspecialchars($m['cpf'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($m['categoria'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <span class="badge <?php echo $m['situacao'] === 'ativo' ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                                        <?php echo $m['situacao'] === 'ativo' ? 'Ativo' : 'Inativo'; ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="visualizar.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-info" title="Visualizar" data-tooltip="Visualizar" data-tooltip-pos="top">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if (($_SESSION['usuario_perfil'] ?? '') !== 'consulta'): ?>
                                        <a href="editar.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Editar" data-tooltip="Editar" data-tooltip-pos="top">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="post" class="d-inline" id="inativarMembro-<?php echo $m['id']; ?>">
                                            <input type="hidden" name="acao" value="inativar">
                                            <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Inativar/Ativar" data-tooltip="Inativar/Ativar" data-tooltip-pos="top"
                                                    onclick="TP.confirmarSubmit(document.getElementById('inativarMembro-<?php echo $m['id']; ?>'), { titulo:'Inativar membro', mensagem:'Confirma a inativação deste membro? Você poderá reativá-lo posteriormente.', textoConfirmar:'Inativar', textoCancelar:'Voltar' }); return false;">
                                                <i class="bi bi-slash-circle"></i>
                                            </button>
                                        </form>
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

<!-- Paginação -->
<?php if ($totalPaginas > 1): ?>
    <nav class="mt-3">
        <ul class="pagination justify-content-center">
            <li class="page-item <?php echo $pagina <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?php echo qsMembros(['pagina' => $pagina - 1]); ?>">Anterior</a>
            </li>
            <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                <li class="page-item <?php echo $p === $pagina ? 'active' : ''; ?>">
                    <a class="page-link" href="?<?php echo qsMembros(['pagina' => $p]); ?>"><?php echo $p; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $pagina >= $totalPaginas ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?php echo qsMembros(['pagina' => $pagina + 1]); ?>">Próxima</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
