/**
 * Tesouraria Pro — Contadores numéricos animados
 *
 * Elementos com [data-count-to] animam de 0 até o valor final ao entrar na
 * viewport, usando IntersectionObserver (dispara UMA vez) + easing easeOutExpo
 * via requestAnimationFrame. Formata com Intl.NumberFormat.
 *
 * Atributos:
 *   data-count-to        -> valor final (numérico; preferencialmente vindo do backend)
 *   data-count-duration  -> ms (padrão 1600)
 *   data-count-prefix    -> texto antes do número (ex.: "R$ ")
 *   data-count-suffix    -> texto depois do número
 *   data-count-decimals  -> casas decimais (padrão 0)
 *
 * O valor final SEMPRE corresponde a data-count-to (ou ao textContent original
 * quando ausente) — nunca hardcoded. Sem JS ou com reduced-motion, exibe o valor
 * final diretamente (fallback acessível).
 */

(function () {
    'use strict';

    var reduzido = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function lerAlvo(el) {
        var to = el.getAttribute('data-count-to');
        if (to !== null && to !== '') {
            return parseFloat(to);
        }
        // Fallback: extrai número do textContent atual
        var txt = (el.textContent || '')
            .replace(/[^\d.,-]/g, '')
            .replace(/\.(?=\d{3}\b)/g, '') // remove separador de milhar
            .replace(',', '.');
        return parseFloat(txt);
    }

    function prefix(el) { return el.getAttribute('data-count-prefix') || ''; }
    function suffix(el) { return el.getAttribute('data-count-suffix') || ''; }
    function decimais(el) {
        var d = parseInt(el.getAttribute('data-count-decimals'), 10);
        return isNaN(d) ? 0 : d;
    }
    function duracao(el) {
        var d = parseInt(el.getAttribute('data-count-duration'), 10);
        return (d > 0) ? d : 1600;
    }

    function formatar(el, valor) {
        var fmt = new Intl.NumberFormat('pt-BR', {
            minimumFractionDigits: decimais(el),
            maximumFractionDigits: decimais(el)
        });
        return prefix(el) + fmt.format(valor) + suffix(el);
    }

    function definirFinal(el) {
        var alvo = lerAlvo(el);
        el.textContent = formatar(el, isNaN(alvo) ? 0 : alvo);
    }

    function animar(el) {
        var alvo = lerAlvo(el);
        if (isNaN(alvo)) { definirFinal(el); return; }

        if (reduzido) { definirFinal(el); return; }

        var dur = duracao(el);
        var inicio = null;

        function frame(ts) {
            if (inicio === null) { inicio = ts; }
            var t = Math.min(1, (ts - inicio) / dur);
            // easeOutExpo
            var eased = (t >= 1) ? 1 : 1 - Math.pow(2, -10 * t);
            el.textContent = formatar(el, alvo * eased);
            if (t < 1) {
                requestAnimationFrame(frame);
            } else {
                // Garante o valor final EXATO (correspondente a data-count-to)
                el.textContent = formatar(el, alvo);
            }
        }
        requestAnimationFrame(frame);
    }

    var els = document.querySelectorAll('[data-count-to]');
    if (!els.length) { return; }

    // Sem IntersectionObserver: define o valor final imediatamente
    if (!('IntersectionObserver' in window)) {
        els.forEach(definirFinal);
        return;
    }

    // Prepara o estado inicial (0) para os que serão animados
    if (!reduzido) {
        els.forEach(function (el) {
            var alvo = lerAlvo(el);
            el.textContent = formatar(el, isNaN(alvo) ? 0 : 0);
        });
    }

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                animar(entry.target);
                observer.unobserve(entry.target); // dispara uma única vez
            }
        });
    }, { threshold: 0.4 });

    els.forEach(function (el) { observer.observe(el); });
})();
