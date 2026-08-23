/**
 * Tesouraria Pro — Scroll Reveal (IntersectionObserver)
 *
 * Revela elementos com [data-reveal] ao entrar na viewport, usando
 * EXCLUSIVAMENTE IntersectionObserver (sem listener de scroll bruto).
 *
 * Atributos suportados:
 *   data-reveal            -> marca o elemento para revelação
 *   data-reveal-direction -> up (padrão) | down | left | right
 *   data-reveal-delay     -> ms (escalonar listas / stagger)
 *   data-reveal-duration  -> ms (duração da transição)
 *
 * O elemento é desconectado do observer (unobserve) assim que revelado.
 *
 * Configuração global opcional (threshold/rootMargin):
 *   window.REVEAL_CONFIG = { threshold: 0.2, rootMargin: '0px 0px -5% 0px' };
 *
 * Requisitos de segurança: os elementos só são ocultados quando <html> possui
 * a classe .reveal-enabled (adicionada por um script inline cedo no <head>).
 * Sem JS, ou com prefers-reduced-motion, tudo fica visível.
 */

(function () {
    'use strict';

    // Sem IntersectionObserver: garante visibilidade e encerra
    if (!('IntersectionObserver' in window)) {
        document.documentElement.classList.remove('reveal-enabled');
        return;
    }

    var reduzido = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduzido) {
        document.documentElement.classList.remove('reveal-enabled');
        return;
    }

    var cfg = window.REVEAL_CONFIG || {};
    var THRESHOLD = (typeof cfg.threshold === 'number') ? cfg.threshold : 0.15;
    var ROOT_MARGIN = (typeof cfg.rootMargin === 'string') ? cfg.rootMargin : '0px 0px -10% 0px';

    var elementos = document.querySelectorAll('[data-reveal]');
    if (!elementos.length) {
        return;
    }

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) {
                return;
            }
            var el = entry.target;

            var delay = el.getAttribute('data-reveal-delay');
            var dur = el.getAttribute('data-reveal-duration');
            if (delay) { el.style.setProperty('--reveal-delay', delay + 'ms'); }
            if (dur) { el.style.setProperty('--reveal-dur', dur + 'ms'); }

            el.classList.add('revealed');
            observer.unobserve(el); // desconecta este elemento após animar
        });
    }, { threshold: THRESHOLD, rootMargin: ROOT_MARGIN });

    elementos.forEach(function (el) {
        observer.observe(el);
    });
})();
