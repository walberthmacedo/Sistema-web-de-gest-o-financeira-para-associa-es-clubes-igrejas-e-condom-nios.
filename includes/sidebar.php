<?php
/**
 * Tesouraria Pro — Barra lateral (Sidebar)
 *
 * Menu lateral fixo em telas grandes e offcanvas no mobile.
 * Destaca o item ativo com base em $paginaAtiva ou na URL atual.
 *
 * Deve ser incluído logo após includes/header.php.
 */

// Página ativa (definida pelo header ou pela página)
$paginaAtiva = $paginaAtiva ?? '';

/**
 * Determina a chave do módulo atual a partir da URL, como fallback.
 */
if ($paginaAtiva === '') {
    $caminho = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#/pages/([a-z0-9_-]+)#i', $caminho, $m)) {
        $paginaAtiva = strtolower($m[1]);
    } elseif (stripos($caminho, 'dashboard') !== false || $caminho === '/' || $caminho === '') {
        $paginaAtiva = 'dashboard';
    }
}

$base = APP_BASE_URL;

// Definição do menu. 'chave' é usada para o destaque ativo.
$menu = [
    ['chave' => 'dashboard',    'label' => 'Dashboard',          'icon' => 'bi-speedometer2',   'url' => $base . '/pages/dashboard/index.php'],
    ['chave' => 'membros',      'label' => 'Membros',            'icon' => 'bi-people',         'url' => $base . '/pages/membros/index.php'],
    ['chave' => 'receitas',     'label' => 'Receitas',           'icon' => 'bi-arrow-down-left-circle', 'url' => $base . '/pages/receitas/index.php'],
    ['chave' => 'despesas',     'label' => 'Despesas',           'icon' => 'bi-arrow-up-right-circle',  'url' => $base . '/pages/despesas/index.php'],
    ['chave' => 'mensalidades', 'label' => 'Mensalidades',       'icon' => 'bi-calendar-check', 'url' => $base . '/pages/mensalidades/index.php'],
    ['chave' => 'contas',       'label' => 'Contas Bancárias',   'icon' => 'bi-bank',           'url' => $base . '/pages/contas/index.php'],
    ['chave' => 'relatorios',   'label' => 'Relatórios',         'icon' => 'bi-bar-chart',      'url' => $base . '/pages/relatorios/index.php'],
    ['chave' => 'fechamento',   'label' => 'Fechamento de Caixa','icon' => 'bi-cash-stack',     'url' => $base . '/pages/fechamento_caixa/index.php'],
    ['chave' => 'usuarios',     'label' => 'Usuários',           'icon' => 'bi-person-gear',    'url' => $base . '/pages/usuarios/index.php', 'admin' => true],
    ['chave' => 'logs_auditoria','label' => 'Logs de Auditoria', 'icon' => 'bi-journal-text',   'url' => $base . '/pages/logs_auditoria.php', 'admin' => true],
    ['chave' => 'backup',       'label' => 'Backup & Restauração','icon' => 'bi-cloud-download','url' => $base . '/pages/backup.php', 'admin' => true],
    ['chave' => 'configuracoes','label' => 'Configurações',      'icon' => 'bi-gear',           'url' => $base . '/pages/configuracoes/index.php', 'admin' => true],
];

$perfilUsuario = $_SESSION['usuario_perfil'] ?? 'consulta';
?>
<!-- Sidebar: offcanvas no mobile, fixa no desktop -->
<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Menu principal">
    <div class="offcanvas-header d-lg-none">
        <h5 class="offcanvas-title">Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Fechar"></button>
    </div>

    <div class="sidebar-body offcanvas-body flex-column p-0">
        <ul class="nav nav-pills flex-column">
            <?php foreach ($menu as $item): ?>
                <?php if (!empty($item['admin']) && $perfilUsuario !== 'admin'): ?>
                    <?php continue; ?>
                <?php endif; ?>
                <?php $ativo = ($paginaAtiva === $item['chave']) ? 'active' : ''; ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $ativo; ?>" href="<?php echo $item['url']; ?>"
                       aria-current="<?php echo $ativo ? 'page' : 'false'; ?>">
                        <i class="bi <?php echo $item['icon']; ?> me-2"></i>
                        <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</aside>

<!-- Área de conteúdo -->
<main class="content">
    <div class="content-inner">
