/**
 * Tesouraria Pro — Barra de progresso de scroll
 *
 * Injeta dinamicamente uma barra fina fixa no topo (height: 3px) que preenche
 * de 0% a 100% conforme o progresso de leitura da página.
 *
 * - Cálculo: (scrollY / (scrollHeight - innerHeight)) * 100
 * - Atualização com requestAnimationFrame acoplado a um listener passivo de scroll.
 * - Aplicação via transform: scaleX() (transform-origin: left) — mais performático
 *   que alterar width.
 * - z-index configurável (window.SCROLL_PROGRESS.zIndex) para não conflitar com modais.
 * - Gradiente configurável (window.SCROLL_PROGRESS.gradient).
 */

(function () {
    'use strict';

    var cfg = window.SCROLL_PROGRESS || {};

    var zIndex = (typeof cfg.zIndex === 'number') ? cfg.zIndex : 2000;
    var gradient = typeof cfg.gradient === 'string' && cfg.gradient
        ? cfg.gradient
        : 'linear-gradient(90deg, var(--tp-accent), var(--tp-primary))';

    // Injeta o elemento dinamicamente
    var bar = document.createElement('div');
    bar.setAttribute('id', 'scroll-progress');
    bar.setAttribute('role', 'progressbar');
    bar.setAttribute('aria-hidden', 'true');
    bar.style.cssText =
        'position:fixed;top:0;left:0;width:100%;height:3px;' +
        'transform:scaleX(0);transform-origin:left;' +
        'z-index:' + zIndex + ';pointer-events:none;will-change:transform;' +
        'background:' + gradient + ';';
    (document.body || document.documentElement).appendChild(bar);

    var ticking = false;

    function atualizar() {
        ticking = false;
        var doc = document.documentElement;
        var scrollTop = window.scrollY || doc.scrollTop || 0;
        var altura = doc.scrollHeight - window.innerHeight;
        var pct = altura > 0 ? scrollTop / altura : 0;
        if (pct < 0) { pct = 0; }
        if (pct > 1) { pct = 1; }
        bar.style.transform = 'scaleX(' + pct + ')';
    }

    function onScroll() {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(atualizar);
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    atualizar(); // estado inicial
})();
