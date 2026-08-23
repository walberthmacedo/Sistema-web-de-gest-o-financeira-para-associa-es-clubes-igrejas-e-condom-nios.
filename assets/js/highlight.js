/**
 * Tesouraria Pro — Highlight de texto ao scroll (<mark data-highlight>)
 *
 * Adiciona a classe .highlight-ready a cada <mark data-highlight> e, via
 * IntersectionObserver, a classe .is-highlighted quando o trecho entra
 * na viewport. O CSS então "desenha" o destaque animando background-size
 * (0% -> 100% de largura).
 *
 * - O efeito é puramente decorativo (background do próprio <mark>, sempre
 *   atrás do texto): não altera o texto, sua seleção ou a leitura por
 *   leitores de tela.
 * - Se o JS não rodar, o CSS deixa o destaque visível por padrão.
 * - Sem suporte a IntersectionObserver, revela tudo imediatamente.
 * - Respeita prefers-reduced-motion (tratado no CSS: sem transição).
 */

(function () {
    'use strict';

    var marks = Array.prototype.slice.call(
        document.querySelectorAll('mark[data-highlight]')
    );
    if (!marks.length) {
        return;
    }

    // Fallback: revela tudo de imediato
    if (!('IntersectionObserver' in window)) {
        marks.forEach(function (m) {
            m.classList.add('highlight-ready', 'is-highlighted');
        });
        return;
    }

    // Prepara (estado oculto) antes de observar
    marks.forEach(function (m) {
        m.classList.add('highlight-ready');
    });

    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-highlighted');
                io.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.6,
        rootMargin: '0px 0px -10% 0px'
    });

    marks.forEach(function (m) {
        io.observe(m);
    });
})();
