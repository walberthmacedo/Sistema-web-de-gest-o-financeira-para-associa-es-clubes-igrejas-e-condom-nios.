/**
 * Tesouraria Pro — Cursor Customizado (custom-cursor)
 *
 * <div id="custom-cursor"> fixo segue o mouse com leve delay (lerp) e cresce
 * sobre elementos interativos. Há também um ponto interno (#custom-cursor-dot)
 * que segue o cursor exatamente.
 *
 * - Só ativa em ponteiro fino: matchMedia('(pointer: fine)'); em touch o cursor
 *   nativo é mantido (a classe has-custom-cursor não é aplicada).
 * - Estado "hover" detectado via DELEGAÇÃO (mouseover/mouseout + closest em
 *   seletor de elementos interativos) — sem marcar cada elemento manualmente.
 * - Nunca captura cliques: pointer-events: none.
 * - O cursor nativo é escondido (cursor: none) SÓ enquanto o customizado está
 *   ativo; restaurado em telas touch/coarse.
 */

(function () {
    'use strict';

    var fine = window.matchMedia ? window.matchMedia('(pointer: fine)') : null;
    if (!fine || !fine.matches) {
        return; // não ativa em touch / ponteiro grosso
    }

    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var LERP = reduce ? 1 : 0.18;

    var cursor = document.createElement('div');
    cursor.id = 'custom-cursor';
    cursor.setAttribute('aria-hidden', 'true');

    var dot = document.createElement('div');
    dot.id = 'custom-cursor-dot';
    dot.setAttribute('aria-hidden', 'true');

    document.body.appendChild(cursor);
    document.body.appendChild(dot);

    document.documentElement.classList.add('has-custom-cursor');

    var INTERACTIVE = 'a, button, [role="button"], input, select, textarea, label, summary, [data-cursor="hover"]';

    var target = { x: window.innerWidth / 2, y: window.innerHeight / 2 };
    var pos = { x: target.x, y: target.y };
    var scale = 1;
    var targetScale = 1;
    var visible = false;

    window.addEventListener('mousemove', function (e) {
        target.x = e.clientX;
        target.y = e.clientY;
        if (!visible) {
            visible = true;
            cursor.classList.add('is-visible');
            dot.classList.add('is-visible');
        }
    }, { passive: true });

    document.addEventListener('mouseover', function (e) {
        if (e.target.closest && e.target.closest(INTERACTIVE)) {
            cursor.classList.add('is-hover');
        }
    });
    document.addEventListener('mouseout', function (e) {
        if (!e.target.closest) {
            return;
        }
        if (e.target.closest(INTERACTIVE)) {
            var to = e.relatedTarget;
            if (!to || !to.closest || !to.closest(INTERACTIVE)) {
                cursor.classList.remove('is-hover');
            }
        }
    });

    document.addEventListener('mousedown', function () {
        targetScale = 0.82;
    });
    document.addEventListener('mouseup', function () {
        targetScale = 1;
    });

    document.addEventListener('mouseout', function (e) {
        if (!e.relatedTarget) {
            visible = false;
            cursor.classList.remove('is-visible');
            dot.classList.remove('is-visible');
        }
    });

    function loop() {
        pos.x += (target.x - pos.x) * LERP;
        pos.y += (target.y - pos.y) * LERP;
        scale += (targetScale - scale) * 0.2;

        cursor.style.transform =
            'translate3d(' + pos.x + 'px,' + pos.y + 'px,0) translate(-50%,-50%) scale(' + scale + ')';
        dot.style.transform =
            'translate3d(' + target.x + 'px,' + target.y + 'px,0) translate(-50%,-50%)';

        requestAnimationFrame(loop);
    }
    requestAnimationFrame(loop);

    // Reage a mudança de tipo de ponteiro (mouse -> touch ou vice-versa)
    if (fine.addEventListener) {
        fine.addEventListener('change', function (ev) {
            if (ev.matches) {
                document.documentElement.classList.add('has-custom-cursor');
                cursor.style.display = '';
                dot.style.display = '';
            } else {
                document.documentElement.classList.remove('has-custom-cursor');
                cursor.style.display = 'none';
                dot.style.display = 'none';
            }
        });
    }
})();
