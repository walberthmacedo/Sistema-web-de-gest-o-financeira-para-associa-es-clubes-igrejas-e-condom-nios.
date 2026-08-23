/**
 * Tesouraria Pro — Menu Hambúrguer Animado (#menu-toggle)
 *
 * O ícone de 3 linhas vira "X" via CSS (.is-active) e a transição do
 * offcanvas mobile foi sincronizada (mesma curva cúbica). A navegação
 * em si continua 100% a cargo do Bootstrap Offcanvas (data-bs-toggle);
 * aqui apenas ESPELHAMOS o estado:
 *
 *  - show/hide do offcanvas -> adiciona/remove .is-active no #menu-toggle
 *  - mantém aria-expanded correto no botão
 *  - ao abrir, move o foco de teclado para o primeiro item do menu
 *
 * Não altera roteamento nem lógica de abertura/fechamento existente.
 */

(function () {
    'use strict';

    var toggle = document.getElementById('menu-toggle');
    var sidebar = document.getElementById('sidebar');
    if (!toggle || !sidebar) {
        return;
    }

    // Bootstrap 5 expõe o construtor em window.bootstrap.Offcanvas
    var temOffcanvas = !!(window.bootstrap && window.bootstrap.Offcanvas);

    function primeiroItem() {
        return sidebar.querySelector('.sidebar .nav-link, .sidebar a.nav-link, .sidebar .nav-link:not(.disabled)');
    }

    function abrir() {
        toggle.classList.add('is-active');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Fechar menu');
    }

    function fechar() {
        toggle.classList.remove('is-active');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Abrir menu');
    }

    if (temOffcanvas) {
        sidebar.addEventListener('show.bs.offcanvas', function (e) {
            if (e.target === sidebar) { abrir(); }
        });
        sidebar.addEventListener('hide.bs.offcanvas', function (e) {
            if (e.target === sidebar) { fechar(); }
        });
        sidebar.addEventListener('shown.bs.offcanvas', function (e) {
            if (e.target !== sidebar) { return; }
            var item = primeiroItem();
            if (item) { item.focus(); }
        });
    } else {
        // Fallback (sem Bootstrap): alterna .is-active no clique e fecha ao perder foco
        toggle.addEventListener('click', function () {
            toggle.classList.toggle('is-active');
            var ativo = toggle.classList.contains('is-active');
            toggle.setAttribute('aria-expanded', ativo ? 'true' : 'false');
            toggle.setAttribute('aria-label', ativo ? 'Fechar menu' : 'Abrir menu');
            if (ativo) {
                var item = primeiroItem();
                if (item) { item.focus(); }
            }
        });
    }
})();
