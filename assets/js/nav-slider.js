/**
 * Tesouraria Pro — Indicador de Navegação Deslizante ([data-nav-slider])
 *
 * Cria um único indicador absoluto (.nav-slider__indicator) que desliza
 * suavemente entre os itens do menu conforme hover/focus e retorna ao
 * item ativo ao sair. Efeito "liquid" com spring (cubic-bezier overshoot).
 *
 * - Posição/largura via getBoundingClientRect() do item alvo.
 * - Anima com transform: translateX() + scaleX (underline).
 * - Ao sair do hover/focus, volta para o item realmente ativo
 *   (.active / [aria-current="page"]).
 * - NÃO altera links reais nem o roteamento: apenas posiciona o
 *   indicador (criado via JS, aria-hidden).
 */

(function () {
    'use strict';

    var mqReduce = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var BASE_W = 100; // largura-base do indicador (usada no scaleX)

    var containers = Array.prototype.slice.call(
        document.querySelectorAll('[data-nav-slider]')
    );
    if (!containers.length) {
        return;
    }

    containers.forEach(function (container) {
        var links = Array.prototype.slice.call(
            container.querySelectorAll('.nav-link, a.nav-link')
        );
        if (!links.length) {
            return;
        }

        var indicator = document.createElement('span');
        indicator.className = 'nav-slider__indicator';
        indicator.setAttribute('aria-hidden', 'true');
        container.appendChild(indicator);

        function itemAtivo() {
            return container.querySelector('.active, [aria-current="page"], .nav-link.active') || links[0];
        }

        function mover(el, animar) {
            if (!el) { return; }
            var cr = container.getBoundingClientRect();
            var r = el.getBoundingClientRect();
            var x = r.left - cr.left;
            var w = r.width;
            if (!animar) {
                indicator.style.transition = 'none';
            }
            indicator.style.transform =
                'translateX(' + x + 'px) scaleX(' + (w / BASE_W) + ')';
            if (!animar) {
                // restaura a transição do CSS no próximo frame
                void indicator.offsetWidth;
                indicator.style.transition = '';
            }
        }

        // Posiciona no item ativo sem animar (estado inicial)
        mover(itemAtivo(), false);
        if (mqReduce) {
            indicator.style.transition = 'none';
        }

        container.addEventListener('mouseover', function (e) {
            var l = e.target.closest && e.target.closest('.nav-link');
            if (l) { mover(l, true); }
        });
        container.addEventListener('mouseleave', function () {
            mover(itemAtivo(), true);
        });
        container.addEventListener('focusin', function (e) {
            var l = e.target.closest && e.target.closest('.nav-link');
            if (l) { mover(l, true); }
        });

        // Reposiciona se a janela for redimensionada
        window.addEventListener('resize', function () {
            mover(itemAtivo(), false);
        });
    });
})();
