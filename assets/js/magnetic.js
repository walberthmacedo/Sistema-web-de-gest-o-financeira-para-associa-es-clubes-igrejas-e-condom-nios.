/**
 * Tesouraria Pro — Botões magnéticos
 *
 * Aplica um efeito "magnético" a elementos com o atributo `data-magnetic`:
 * o elemento se desloca sutilmente em direção ao cursor quando este está
 * dentro de um raio de ação, retornando suavemente à posição original ao sair.
 *
 * - Usa um único listener de `mousemove` no document (delegação).
 * - Calcula a distância entre o cursor e o centro do elemento.
 * - Interpola (lerp) a posição atual -> alvo a cada frame (requestAnimationFrame).
 * - Move com `transform: translate3d()`.
 * - Intensidade e raio configuráveis via `data-magnetic-strength` e
 *   `data-magnetic-radius` (padrões: 0.4 e 60px).
 * - Desativado em dispositivos touch ((hover: hover) and (pointer: fine))
 *   e em `prefers-reduced-motion: reduce`.
 */

(function () {
    'use strict';

    var interagivel = window.matchMedia &&
        window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    var reduzido = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Sai cedo se não houver mouse preciso ou se o usuário prefere menos movimento
    if (!interagivel || reduzido) {
        return;
    }

    var STRENGTH_PADRAO = 0.4;
    var RAIO_PADRAO = 60;
    var LERP = 0.15; // fator de interpolação por frame (sensação "spring")

    var itens = [];
    var rodando = false;

    function lerp(atual, alvo, t) {
        return atual + (alvo - atual) * t;
    }

    function registrar(el) {
        var strength = parseFloat(el.getAttribute('data-magnetic-strength'));
        var raio = parseFloat(el.getAttribute('data-magnetic-radius'));
        var item = {
            el: el,
            strength: isNaN(strength) ? STRENGTH_PADRAO : strength,
            raio: isNaN(raio) ? RAIO_PADRAO : raio,
            cx: 0, cy: 0,        // centro de repouso (sem translate)
            curX: 0, curY: 0,    // posição atual aplicada
            tgtX: 0, tgtY: 0     // posição-alvo
        };
        itens.push(item);

        // Garante o retorno suave ao sair do elemento
        el.addEventListener('mouseleave', function () {
            item.tgtX = 0;
            item.tgtY = 0;
            iniciarLoop();
        });
    }

    function iniciarLoop() {
        if (!rodando) {
            rodando = true;
            requestAnimationFrame(loop);
        }
    }

    function loop() {
        var movendo = false;

        for (var i = 0; i < itens.length; i++) {
            var it = itens[i];

            var nx = lerp(it.curX, it.tgtX, LERP);
            var ny = lerp(it.curY, it.tgtY, LERP);

            if (Math.abs(nx - it.curX) > 0.05 || Math.abs(ny - it.curY) > 0.05) {
                movendo = true;
            }

            it.curX = nx;
            it.curY = ny;
            it.el.style.transform = 'translate3d(' + nx.toFixed(2) + 'px,' + ny.toFixed(2) + 'px,0)';
        }

        if (movendo) {
            requestAnimationFrame(loop);
        } else {
            rodando = false;
        }
    }

    function onMove(ev) {
        var mx = ev.clientX;
        var my = ev.clientY;

        var algumAlvo = false;

        for (var i = 0; i < itens.length; i++) {
            var it = itens[i];
            var rect = it.el.getBoundingClientRect();

            // Centro de repouso = centro do retângulo menos o translate atual
            it.cx = rect.left + rect.width / 2 - it.curX;
            it.cy = rect.top + rect.height / 2 - it.curY;

            var dx = mx - it.cx;
            var dy = my - it.cy;
            var dist = Math.sqrt(dx * dx + dy * dy);

            if (dist <= it.raio) {
                it.tgtX = dx * it.strength;
                it.tgtY = dy * it.strength;
                algumAlvo = true;
            } else {
                it.tgtX = 0;
                it.tgtY = 0;
            }
        }

        if (algumAlvo) {
            iniciarLoop();
        }
    }

    function inicializar() {
        // Aplica automaticamente aos botões primários (CTAs), além dos que já
        // possuem data-magnetic explícito, para que o efeito esteja presente
        // em todo o sistema sem edição manual de cada botão.
        document.querySelectorAll('.btn-primary').forEach(function (el) {
            if (!el.hasAttribute('data-magnetic')) {
                el.setAttribute('data-magnetic', '');
            }
        });

        var els = document.querySelectorAll('[data-magnetic]');
        els.forEach(registrar);

        if (itens.length) {
            document.addEventListener('mousemove', onMove, { passive: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', inicializar);
    } else {
        inicializar();
    }
})();
