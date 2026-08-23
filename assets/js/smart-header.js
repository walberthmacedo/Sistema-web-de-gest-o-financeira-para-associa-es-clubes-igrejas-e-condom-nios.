/**
 * Tesouraria Pro — Header sticky inteligente
 *
 * Esconde o header (.topbar) ao rolar para baixo e o reaparece suavemente ao
 * rolar para cima.
 *
 * - Compara scroll atual vs. anterior (throttled via requestAnimationFrame).
 * - Aplica transform: translateY(-100%) / translateY(0) com transição ~280ms.
 * - Tolerância de 8px para evitar tremulação em micro-rolagens.
 * - Sempre visível no topo da página (<100px).
 * - Pausa a lógica de esconder enquanto um submenu do header estiver aberto
 *   (.dropdown.show / offcanvas do sidebar).
 * - Respeita prefers-reduced-motion (sem transição).
 */

(function () {
    'use strict';

    var header = document.querySelector('.topbar');
    if (!header) { return; }

    var reduzido = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var TOLERANCIA = 8;   // px — evita tremulação
    var TOPO = 100;       // px — sempre visível acima disto
    var ultimo = window.scrollY || 0;
    var escondido = false;
    var ticking = false;

    header.classList.add('smart-header');
    if (!reduzido) {
        header.style.transition = 'transform 280ms ease';
    }

    function submenuAberto() {
        return !!header.querySelector('.dropdown-menu.show, .dropdown.show, [aria-expanded="true"]');
    }

    function mostrar() {
        if (escondido) {
            escondido = false;
            header.style.transform = 'translateY(0)';
            document.body.classList.remove('header-hidden');
        }
    }

    function esconder() {
        if (!escondido) {
            escondido = true;
            header.style.transform = 'translateY(-100%)';
            document.body.classList.add('header-hidden');
        }
    }

    function atualizar() {
        ticking = false;
        var y = window.scrollY || document.documentElement.scrollTop || 0;
        var delta = y - ultimo;

        // Submenu aberto: mantém o header visível e pausa o esconder
        if (submenuAberto()) {
            mostrar();
            ultimo = y;
            return;
        }

        if (y <= TOPO) {
            mostrar();
        } else if (delta > TOLERANCIA && !escondido) {
            esconder();
        } else if (delta < -TOLERANCIA && escondido) {
            mostrar();
        }
        ultimo = y;
    }

    function onScroll() {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(atualizar);
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    atualizar();
})();
