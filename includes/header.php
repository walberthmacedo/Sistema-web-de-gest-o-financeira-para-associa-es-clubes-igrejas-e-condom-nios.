<?php
/**
 * Tesouraria Pro — Cabeçalho / Topbar
 *
 * Inclui o <head> (Bootstrap 5, Bootstrap Icons, Chart.js, CSS customizado)
 * e a navbar superior com usuário, perfil, notificações e logout.
 *
 * Deve ser seguido por includes/sidebar.php, pelo conteúdo da página e por
 * includes/footer.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Dados do usuário logado (com fallbacks seguros)
$usuarioNome   = $_SESSION['usuario_nome']   ?? 'Usuário';
$usuarioPerfil = $_SESSION['usuario_perfil'] ?? 'consulta';
$usuarioId     = $_SESSION['usuario_id']     ?? null;

// Contagem e lista de notificações (sem quebrar se o banco não existir ainda)
$notificacoesNaoLidas = 0;
$notificacoes = [];
try {
    if ($usuarioId !== null) {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notificacoes WHERE usuario_id = :uid AND lida = 0');
        $stmt->execute([':uid' => $usuarioId]);
        $notificacoesNaoLidas = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT id, mensagem, tipo, lida, criado_em
             FROM notificacoes WHERE usuario_id = :uid ORDER BY criado_em DESC LIMIT 10'
        );
        $stmt->execute([':uid' => $usuarioId]);
        $notificacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    if (APP_ENV === 'production') {
        error_log('[' . SITE_NAME . '] Falha ao carregar notificações: ' . $e->getMessage());
    }
}

// Página ativa (pode ser definida pela página antes de incluir o header)
$paginaAtiva = $paginaAtiva ?? '';

// Nome da instituição (configurável em /pages/configuracoes/) com fallback seguro
$nomeInstituicao = defined('SITE_NAME') ? SITE_NAME : 'Tesouraria Pro';
if (function_exists('obterConfig')) {
    $nomeInstituicao = obterConfig('instituicao_nome', $nomeInstituicao);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($nomeInstituicao, ENT_QUOTES, 'UTF-8'); ?></title>

    <!-- Aplica o tema salvo antes da pintura (evita "flash" claro/escuro) -->
    <script>
        (function () {
            try {
                var t = localStorage.getItem('tp_tema');
                var dark = t === 'dark' || (t === null && window.matchMedia &&
                    window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (dark) { document.documentElement.setAttribute('data-theme', 'dark'); }
            } catch (e) {}
        })();
    </script>

    <!-- Habilita o Scroll Reveal ANTES da pintura (evita flash); só se houver suporte
         e o usuário não preferir movimento reduzido. Sem JS, tudo fica visível. -->
    <script>
        (function () {
            try {
                var permite = window.matchMedia &&
                    !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (permite && 'IntersectionObserver' in window) {
                    document.documentElement.classList.add('reveal-enabled');
                }
            } catch (e) {}
        })();
    </script>
    <meta name="description" content="<?php echo htmlspecialchars(SITE_DESCRIPTION, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Fundo animado global (mesh + partículas) — atrás do conteúdo de todas as páginas autenticadas -->
    <link rel="stylesheet" href="<?php echo APP_BASE_URL; ?>/assets/css/page-bg.css">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- CSS customizado -->
    <link rel="stylesheet" href="<?php echo APP_BASE_URL; ?>/assets/css/style.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body>

<!-- Fundo animado global (mesh + partículas) — atrás do conteúdo de todas as páginas autenticadas -->
<div class="page-bg" aria-hidden="true">
    <div class="mesh-bg"></div>
    <div id="particles-container" class="particles-behind"
         data-particles-mode="attract" data-particles-density="22000"
         data-particles-max="70" data-particles-link="130" data-particles-mouse="150"></div>
</div>

<!-- Navbar superior -->
<nav class="navbar topbar navbar-expand-lg sticky-top">
    <div class="container-fluid">
        <button class="btn btn-sidebar-toggle d-lg-none" type="button" id="menu-toggle"
                data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar"
                aria-expanded="false" aria-label="Abrir menu">
            <span class="hamburger" aria-hidden="true">
                <span class="hamburger__line"></span>
                <span class="hamburger__line"></span>
                <span class="hamburger__line"></span>
            </span>
        </button>

        <a class="navbar-brand d-flex align-items-center gap-2" href="<?php echo APP_BASE_URL; ?>/pages/dashboard/index.php">
            <i class="bi bi-cash-coin fs-4"></i>
            <span class="fw-bold"><?php echo htmlspecialchars($nomeInstituicao, ENT_QUOTES, 'UTF-8'); ?></span>
        </a>

        <!-- Busca global -->
        <form class="busca-global d-none d-md-flex flex-grow-1 mx-3 position-relative" role="search" onsubmit="return false;">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0">
                    <i class="bi bi-search text-secondary"></i>
                </span>
                <input type="search" id="buscaGlobal" class="form-control border-start-0 ps-0"
                       placeholder="Buscar membros, receitas, despesas..." autocomplete="off"
                       aria-label="Busca global">
            </div>
            <div id="buscaResultados" class="busca-resultados shadow border rounded"></div>
        </form>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <!-- Alternar tema claro/escuro -->
            <button type="button" id="tpThemeToggle" class="btn btn-link text-reset p-0" title="Alternar tema"
                    aria-label="Alternar entre tema claro e escuro">
                <i class="bi bi-moon-stars fs-5" id="tpThemeIcon"></i>
            </button>

            <!-- Notificações -->
            <div class="dropdown">
                <a href="#" class="position-relative text-reset" id="bellDropdown" role="button"
                   data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notificações"
                   data-tooltip="Notificações" data-tooltip-pos="bottom">
                    <i class="bi bi-bell fs-5"></i>
                    <?php if ($notificacoesNaoLidas > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifBadge">
                            <?php echo $notificacoesNaoLidas > 99 ? '99+' : $notificacoesNaoLidas; ?>
                            <span class="visually-hidden">notificações não lidas</span>
                        </span>
                    <?php endif; ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow" style="width: 320px; max-height: 380px; overflow-y: auto;">
                    <li class="dropdown-header d-flex justify-content-between align-items-center">
                        <span>Notificações</span>
                        <a href="<?php echo APP_BASE_URL; ?>/pages/notificacoes/index.php" class="small">Ver todas</a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <?php if (empty($notificacoes)): ?>
                        <li><span class="dropdown-item text-secondary small">Nenhuma notificação.</span></li>
                    <?php else: ?>
                        <?php foreach ($notificacoes as $n): ?>
                            <li>
                                <div class="dropdown-item <?php echo $n['lida'] ? '' : 'fw-semibold'; ?>" data-notif-id="<?php echo $n['id']; ?>">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <span class="small"><?php echo htmlspecialchars($n['mensagem'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php if (!$n['lida']): ?>
                                            <button type="button" class="btn btn-sm p-0 mark-read" title="Marcar como lida"
                                                    data-id="<?php echo $n['id']; ?>">
                                                <i class="bi bi-check2-circle text-success"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-secondary"><?php echo formatarData($n['criado_em'], 'd/m/Y H:i'); ?></small>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Usuário -->
            <div class="dropdown">
                <a class="d-flex align-items-center text-reset text-decoration-none dropdown-toggle"
                   href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar-initials"><?php echo strtoupper(mb_substr($usuarioNome, 0, 1, 'UTF-8')); ?></span>
                    <span class="d-none d-sm-inline ms-2 text-end lh-1">
                        <span class="d-block fw-semibold"><?php echo htmlspecialchars($usuarioNome, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="d-block small text-secondary text-capitalize"><?php echo htmlspecialchars($usuarioPerfil, ENT_QUOTES, 'UTF-8'); ?></span>
                    </span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="<?php echo APP_BASE_URL; ?>/pages/perfil/index.php">
                            <i class="bi bi-person me-2"></i>Meu perfil
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="post" action="<?php echo APP_BASE_URL; ?>/pages/logout.php" class="m-0 p-0">
                            <input type="hidden" name="csrf_token" value="<?php echo gerarTokenCsrf(); ?>">
                            <button type="submit" class="dropdown-item text-danger border-0 bg-transparent w-100 text-start">
                                <i class="bi bi-box-arrow-right me-2"></i>Sair
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<script>
// Token CSRF global para chamadas fetch/AJAX (enviado no cabeçalho X-CSRF-Token)
window.CSRF_TOKEN = '<?php echo gerarTokenCsrf(); ?>';

(function () {
    'use strict';
    window.BASE_URL = '<?php echo APP_BASE_URL; ?>';

    // -------------------- Busca global --------------------
    var input = document.getElementById('buscaGlobal');
    var panel = document.getElementById('buscaResultados');

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function esconderBusca() {
        if (panel) {
            panel.classList.remove('show');
            panel.innerHTML = '';
        }
    }

    function renderBusca(data) {
        if (!panel) { return; }
        if (!data || data.total === 0) {
            panel.innerHTML = '<div class="busca-vazio">Nenhum resultado encontrado.</div>';
            panel.classList.add('show');
            return;
        }
        var map = {
            membros:  { icone: 'bi-people-fill', titulo: 'Membros' },
            receitas: { icone: 'bi-arrow-down-left-circle', titulo: 'Receitas' },
            despesas: { icone: 'bi-arrow-up-right-circle', titulo: 'Despesas' }
        };
        var html = '';
        Object.keys(map).forEach(function (k) {
            var itens = data.resultados[k] || [];
            if (!itens.length) { return; }
            html += '<div class="busca-grupo-titulo"><i class="bi ' + map[k].icone + ' me-1"></i>' + map[k].titulo + '</div>';
            itens.forEach(function (it) {
                html += '<a class="busca-item" href="' + it.link + '">'
                    + '<i class="bi ' + map[k].icone + ' me-2"></i>'
                    + '<span class="busca-titulo">' + escapeHtml(it.titulo) + '</span>'
                    + '<small class="busca-sub">' + escapeHtml(it.sub) + '</small></a>';
            });
        });
        panel.innerHTML = html;
        panel.classList.add('show');
    }

    if (input && panel) {
        var timer;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var termo = input.value.trim();
            if (termo.length < 2) {
                esconderBusca();
                return;
            }
            timer = setTimeout(function () {
                fetch(BASE_URL + '/api/busca_global.php?termo=' + encodeURIComponent(termo))
                    .then(function (r) { return r.json(); })
                    .then(renderBusca)
                    .catch(function () { esconderBusca(); });
            }, 300);
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.busca-global')) { esconderBusca(); }
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { esconderBusca(); input.blur(); }
        });
    }

    // -------------------- Notificações --------------------
    var badge = document.getElementById('notifBadge');

    function atualizarBadge() {
        if (!badge) return;
        var texto = badge.textContent.trim();
        var n = parseInt(texto.replace(/\D/g, ''), 10) || 0;
        n = Math.max(0, n - 1);
        if (n <= 0) {
            badge.remove();
        } else {
            badge.textContent = n > 99 ? '99+' : n;
        }
    }

    document.querySelectorAll('.mark-read').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (btn.disabled) { return; }
            var id = btn.getAttribute('data-id');
            var original = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
            fetch('<?php echo APP_BASE_URL; ?>/api/notificacoes/marcar_lida.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                body: JSON.stringify({ id: id })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.ok) {
                    var item = btn.closest('[data-notif-id]');
                    if (item) {
                        item.classList.remove('fw-semibold');
                        btn.remove();
                    }
                    atualizarBadge();
                } else {
                    btn.disabled = false;
                    btn.innerHTML = original;
                }
            })
            .catch(function () {
                btn.disabled = false;
                btn.innerHTML = original;
            });
        });
    });

    // -------------------- Alternância de tema --------------------
    var themeToggle = document.getElementById('tpThemeToggle');
    var themeIcon = document.getElementById('tpThemeIcon');
    function sincronizarIconeTema() {
        var escuro = document.documentElement.getAttribute('data-theme') === 'dark';
        if (themeIcon) { themeIcon.className = escuro ? 'bi bi-sun fs-5' : 'bi bi-moon-stars fs-5'; }
    }
    sincronizarIconeTema();
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            var escuro = document.documentElement.getAttribute('data-theme') === 'dark';
            if (escuro) {
                document.documentElement.removeAttribute('data-theme');
                try { localStorage.setItem('tp_tema', 'light'); } catch (e) {}
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                try { localStorage.setItem('tp_tema', 'dark'); } catch (e) {}
            }
            sincronizarIconeTema();
        });
    }
})();

// -------------------- Confirmações padronizadas (substitui window.confirm) --------------------
window.TP = window.TP || {};
(function () {
    'use strict';
    var modalEl = document.getElementById('tpConfirmModal');
    var bsModal = null;
    var pendencia = null;

    // Bootstrap é carregado no rodapé; instanciamos o modal lazy (na interação).
    function obterModal() {
        modalEl = modalEl || document.getElementById('tpConfirmModal');
        if (!bsModal && modalEl && window.bootstrap && bootstrap.Modal) {
            bsModal = new bootstrap.Modal(modalEl);
        }
        return bsModal;
    }

    function aplicarEstadoBotao(botao, textoOriginal, carregando) {
        if (!botao) { return; }
        if (carregando) {
            botao.dataset.txtOriginal = textoOriginal;
            botao.disabled = true;
            botao.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Processando...';
        } else {
            botao.disabled = false;
            botao.innerHTML = botao.dataset.txtOriginal || textoOriginal;
        }
    }

    function fechar() { var m = obterModal(); if (m) { m.hide(); } }

    TP.confirmar = function (opcoes) {
        opcoes = opcoes || {};
        var titulo = opcoes.titulo || 'Confirmação';
        var mensagem = opcoes.mensagem || 'Deseja realmente continuar?';
        var textoConfirmar = opcoes.textoConfirmar || 'Confirmar';
        var textoCancelar = opcoes.textoCancelar || 'Cancelar';
        var perigo = opcoes.perigo !== false; // azul por padrão; perigo=true usa vermelho

        document.getElementById('tpConfirmTitulo').textContent = titulo;
        document.getElementById('tpConfirmMensagem').textContent = mensagem;

        var btnConfirm = document.getElementById('tpConfirmBtn');
        btnConfirm.textContent = textoConfirmar;
        btnConfirm.className = 'btn ' + (perigo ? 'btn-danger' : 'btn-primary');
        aplicarEstadoBotao(null);
        btnConfirm.disabled = false;
        btnConfirm.innerHTML = textoConfirmar;

        document.getElementById('tpConfirmCancel').textContent = textoCancelar;

        pendencia = {
            onConfirm: typeof opcoes.onConfirm === 'function' ? opcoes.onConfirm : null,
            onCancel: typeof opcoes.onCancel === 'function' ? opcoes.onCancel : null
        };
        var m = obterModal();
        if (m) { m.show(); }
    };

    // Confirma e envia um <form> (ideal para exclusões/inativações)
    TP.confirmarSubmit = function (form, opcoes) {
        opcoes = opcoes || {};
        opcoes.onConfirm = function () {
            var btn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (btn) { aplicarEstadoBotao(btn, btn.value || btn.textContent, true); }
            form.submit();
        };
        TP.confirmar(opcoes);
    };

    // Botões/callbacks do modal: o elemento só existe após o markup, então
    // vinculamos os listeners quando o DOM estiver pronto.
    function vincularBotoesModal() {
        var btnConfirm = document.getElementById('tpConfirmBtn');
        if (btnConfirm && !btnConfirm.dataset.tpVinculado) {
            btnConfirm.dataset.tpVinculado = '1';
            btnConfirm.addEventListener('click', function () {
                fechar();
                if (pendencia && pendencia.onConfirm) { pendencia.onConfirm(); }
            });
        }
        var btnCancel = document.getElementById('tpConfirmCancel');
        if (btnCancel && !btnCancel.dataset.tpVinculado) {
            btnCancel.dataset.tpVinculado = '1';
            btnCancel.addEventListener('click', function () {
                if (pendencia && pendencia.onCancel) { pendencia.onCancel(); }
            });
        }
        var el = document.getElementById('tpConfirmModal');
        if (el && !el.dataset.tpVinculado) {
            el.dataset.tpVinculado = '1';
            el.addEventListener('hidden.bs.modal', function () {
                pendencia = null;
            });
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', vincularBotoesModal);
    } else {
        vincularBotoesModal();
    }
})();
</script>

<!-- Modal de confirmação padronizado (substitui o window.confirm nativo) -->
<div class="modal fade" id="tpConfirmModal" tabindex="-1" aria-labelledby="tpConfirmTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="tpConfirmTitulo">Confirmação</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body" id="tpConfirmMensagem">Deseja realmente continuar?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" id="tpConfirmCancel" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="tpConfirmBtn">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<!-- Corpo do layout (sidebar + conteúdo) -->
<div class="app-body">
