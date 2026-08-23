<?php
/**
 * Tesouraria Pro — Notificações: Listagem completa
 * Acesso: qualquer usuário autenticado.
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarPermissao();

$pdo = Database::getInstance()->getConnection();
$usuarioId = (int) $_SESSION['usuario_id'];

// Marcar como lida (ação opcional via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'marcar_lida') {
    if (validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('UPDATE notificacoes SET lida = 1 WHERE id = :id AND usuario_id = :uid')
                ->execute([':id' => $id, ':uid' => $usuarioId]);
        }
    }
    redirecionar(APP_BASE_URL . '/pages/notificacoes/index.php?' . http_build_query(array_filter($_GET, static fn($v) => $v !== '' && $v !== null)));
}

$filtro = $_GET['lida'] ?? ''; // '', '0' (não lidas), '1' (lidas)

$where = 'WHERE usuario_id = :uid';
$params = [':uid' => $usuarioId];
if ($filtro === '0' || $filtro === '1') {
    $where .= ' AND lida = :lida';
    $params[':lida'] = (int) $filtro;
}

$stmt = $pdo->prepare("SELECT id, mensagem, tipo, lida, criado_em FROM notificacoes $where ORDER BY criado_em DESC");
$stmt->execute($params);
$notificacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$paginaAtiva = 'notificacoes';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0" data-split-text data-split-by="chars">Notificações</h1>
        <p class="text-secondary small mb-0">Avisos do sistema.</p>
    </div>
</div>

<!-- Filtro -->
<ul class="nav nav-pills mb-3 nav-slider" data-nav-slider>
    <li class="nav-item">
        <a class="nav-link <?php echo $filtro === '' ? 'active' : ''; ?>" href="?">Todas</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filtro === '0' ? 'active' : ''; ?>" href="?lida=0">Não lidas</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filtro === '1' ? 'active' : ''; ?>" href="?lida=1">Lidas</a>
    </li>
</ul>

<div class="card shadow-sm" data-reveal>
    <div class="card-body p-0">
        <?php if (empty($notificacoes)): ?>
            <p class="text-center text-secondary py-4 mb-0">Nenhuma notificação.</p>
        <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($notificacoes as $n): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-start gap-2 <?php echo $n['lida'] ? '' : 'bg-light'; ?>">
                        <div>
                            <div class="<?php echo $n['lida'] ? '' : 'fw-semibold'; ?>">
                                <?php echo htmlspecialchars($n['mensagem'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <small class="text-secondary">
                                <?php echo formatarData($n['criado_em'], 'd/m/Y H:i'); ?>
                                — <span class="text-uppercase"><?php echo htmlspecialchars($n['tipo'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </small>
                        </div>
                        <?php if (!$n['lida']): ?>
                            <form method="post" class="flex-shrink-0">
                                <input type="hidden" name="acao" value="marcar_lida">
                                <input type="hidden" name="id" value="<?php echo $n['id']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success" title="Marcar como lida" data-tooltip="Marcar como lida" data-tooltip-pos="top">
                                    <i class="bi bi-check2-circle"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
