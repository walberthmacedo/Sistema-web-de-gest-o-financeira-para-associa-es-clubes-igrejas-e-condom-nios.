/**
 * Tesouraria Pro — Scroll Snap (script opcional)
 *
 * O snap em si é 100% nativo/CSS (scroll-snap-type / scroll-snap-align). Este
 * script é OPCIONAL e adiciona apenas:
 *   - navegação por teclado (setas / PageUp-Down / Home / End) dentro do container;
 *   - dots indicadores da seção ativa, via IntersectionObserver.
 *
 * É totalmente inerte quando não há [data-snap-container] na página.
 * Respeita campos de formulário (não captura setas dentro de inputs).
 */

(function () {
    'use strict';

    var container = document.querySelector('[data-snap-container]');
    if (!container) { return; }

    var secoes = Array.prototype.slice.call(container.querySelectorAll('[data-snap-section]'));
    if (secoes.length < 2) { return; }

    var atual = 0;

    // ---- Dots indicadores ----
    var nav = document.createElement('nav');
    nav.className = 'snap-dots';
    nav.setAttribute('aria-label', 'Navegação de seções');
    var dots = [];

    secoes.forEach(function (sec, i) {
        var dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'snap-dot';
        dot.setAttribute('aria-label', 'Ir para a seção ' + (i + 1));
        dot.addEventListener('click', function () {
            secoes[i].scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        nav.appendChild(dot);
        dots.push(dot);
    });
    document.body.appendChild(nav);

    function setAtivo(idx) {
        if (idx === atual) { return; }
        atual = idx;
        dots.forEach(function (d, i) {
            var on = i === idx;
            d.classList.toggle('is-active', on);
            if (on) { d.setAttribute('aria-current', 'true'); }
            else { d.removeAttribute('aria-current'); }
        });
    }
    setAtivo(0);

    // ---- Seção ativa via IntersectionObserver ----
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
            if (e.isIntersecting) {
                var idx = secoes.indexOf(e.target);
                if (idx >= 0) { setAtivo(idx); }
            }
        });
    }, { root: container, threshold: 0.5 });
    secoes.forEach(function (s) { io.observe(s); });

    // ---- Navegação por teclado ----
    function irPara(i) {
        i = Math.max(0, Math.min(secoes.length - 1, i));
        secoes[i].scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    document.addEventListener('keydown', function (ev) {
        var t = ev.target;
        var tag = (t && t.tagName) ? t.tagName : '';
        // Não intercepta teclas dentro de campos de formulário / edição
        if (/^(INPUT|TEXTAREA|SELECT)$/.test(tag) || (t && t.isContentEditable)) {
            return;
        }

        var dir = 0;
        switch (ev.key) {
            case 'ArrowDown':
            case 'PageDown':
                dir = 1; break;
            case 'ArrowUp':
            case 'PageUp':
                dir = -1; break;
            case 'Home':
                irPara(0); ev.preventDefault(); return;
            case 'End':
                irPara(secoes.length - 1); ev.preventDefault(); return;
            default:
                return;
        }

        var prox = atual + dir;
        if (prox >= 0 && prox < secoes.length && prox !== atual) {
            irPara(prox);
            ev.preventDefault();
        }
    });
})();
