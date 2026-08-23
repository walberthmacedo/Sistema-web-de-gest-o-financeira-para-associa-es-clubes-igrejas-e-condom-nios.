/**
 * Tesouraria Pro — Preloader / Tela de Intro (preloader)
 *
 * Exibida enquanto os assets carregam; o logo SVG se "desenha" via
 * stroke-dashoffset e a marca faz fade+scale (ver CSS). Some suavemente
 * quando window.load dispara.
 *
 * - Aplica overflow:hidden no body enquanto ativa (classe preloader-active)
 *   e o restaura ao remover.
 * - Garante tempo mínimo de exibição (MIN_MS) sem atrasar além do necessário.
 * - Remove o elemento COMPLETAMENTE do DOM após a saída (sem deixar
 *   pointer-events residual bloqueando cliques).
 * - Fallback: se window.load já ocorreu ou houver falha, esconde via timeout.
 */

(function () {
    'use strict';

    var pre = document.getElementById('preloader');
    if (!pre) {
        return;
    }

    var MIN_MS = 650;          // tempo mínimo de exibição
    var SAFETY_MS = 5000;      // trava de segurança (nunca bloqueia para sempre)
    var start = Date.now();
    var hidden = false;

    document.body.classList.add('preloader-active');

    function remove() {
        if (pre.parentNode) {
            pre.parentNode.removeChild(pre);
        }
        document.body.classList.remove('preloader-active');
    }

    function finish() {
        if (hidden) {
            return;
        }
        hidden = true;

        var elapsed = Date.now() - start;
        var wait = Math.max(0, MIN_MS - elapsed);

        setTimeout(function () {
            pre.classList.add('is-leaving');

            var done = false;
            function complete() {
                if (done) {
                    return;
                }
                done = true;
                remove();
            }

            pre.addEventListener('transitionend', function (e) {
                if (e.target === pre && e.propertyName === 'opacity') {
                    complete();
                }
            });
            // Garante a remoção mesmo se o transitionend não disparar
            setTimeout(complete, 800);
        }, wait);
    }

    if (document.readyState === 'complete') {
        finish();
    } else {
        window.addEventListener('load', finish);
    }

    // Trava de segurança: nunca deixa a tela presa
    setTimeout(finish, SAFETY_MS);
})();
