/**
 * Tesouraria Pro — Cards com Hover Reveal (suporte a touch)
 *
 * Toda a animação/estado de revelação é feita em CSS puro via
 * `:hover` / `:focus-within`. Este módulo existe APENAS para dar
 * suporte a dispositivos sem hover real (touch): alterna a classe
 * `.is-revealed` no elemento `[data-hover-reveal]` ao tocar.
 *
 * - Não inicializa em dispositivos com hover (prefere o CSS nativo).
 * - NÃO interfere em links/botões reais dentro do card: se o toque
 *   ocorrer sobre um elemento interativo (a, button, input, ...), o
 *   toggle é ignorado e a ação original do elemento acontece.
 * - Fecha o card revelado ao tocar fora dele.
 * - Respeita prefers-reduced-motion (o CSS já neutralize a animação;
 *   aqui mantemos só o toggle de visibilidade, que segue sendo útil).
 */

(function () {
    'use strict';

    // Em telas com hover real, o CSS (`:hover`/`:focus-within`) cuida de tudo.
    var temHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;
    if (temHover) {
        return;
    }

    var cards = Array.prototype.slice.call(
        document.querySelectorAll('[data-hover-reveal]')
    );
    if (!cards.length) {
        return;
    }

    function isInterativo(el) {
        return !!(el.closest && el.closest('a, button, input, select, textarea, label, [tabindex]'));
    }

    cards.forEach(function (card) {
        card.addEventListener('click', function (e) {
            // Não bloqueia links/botões reais: deixa a ação deles acontecer.
            if (isInterativo(e.target)) {
                return;
            }
            card.classList.toggle('is-revealed');
        });

        // Acessibilidade no touch: fecha ao sair do foco do card.
        card.addEventListener('focusout', function (e) {
            if (!card.contains(e.relatedTarget)) {
                card.classList.remove('is-revealed');
            }
        });
    });

    // Fecha qualquer card revelado ao tocar fora dele.
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('[data-hover-reveal]')) {
            return;
        }
        cards.forEach(function (c) {
            c.classList.remove('is-revealed');
        });
    });
})();
