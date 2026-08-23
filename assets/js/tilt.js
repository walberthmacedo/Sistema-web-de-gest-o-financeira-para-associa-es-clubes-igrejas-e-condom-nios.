/**
 * Tesouraria Pro — Tilt 3D em cards [data-tilt]
 *
 * Inclina o card sutilmente conforme a posição do cursor (rotateX/rotateY),
 * com brilho especular opcional seguindo o ponteiro. A suavização é feita
 * com requestAnimationFrame (sem setInterval), retornando ao repouso no
 * mouseleave.
 *
 * Atributos suportados:
 *   data-tilt        -> habilita o efeito
 *   data-tilt-max    -> inclinação máxima em graus (padrão 8, intervalo -max..+max)
 *
 * O brilho especular usa ::after (radial-gradient) com pointer-events: none.
 * O card inteiro NUNCA recebe pointer-events: none.
 *
 * Desativa em dispositivos sem hover (touch) e em prefers-reduced-motion.
 */
(function () {
    'use strict';

    var mqReduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
    var mqHover = window.matchMedia && window.matchMedia('(hover: hover)');
    if ((mqReduce && mqReduce.matches) || (mqHover && !mqHover.matches)) {
        return; // reduced-motion ou dispositivo sem hover (touch): não inicializa
    }

    var cards = Array.prototype.slice.call(document.querySelectorAll('[data-tilt]'));
    if (!cards.length) {
        return;
    }

    var PERSPECTIVE = 1000;
    var SCALE = 1.02;
    var EASE = 0.15;

    function lerp(a, b, t) {
        return a + (b - a) * t;
    }

    cards.forEach(function (card) {
        var max = parseFloat(card.getAttribute('data-tilt-max'));
        if (!isFinite(max) || max <= 0) {
            max = 8;
        }

        var targetRX = 0, targetRY = 0, targetScale = 1;
        var curRX = 0, curRY = 0, curScale = 1;
        var raf = null;

        function applyTransform() {
            card.style.transform =
                'perspective(' + PERSPECTIVE + 'px) rotateX(' + curRX.toFixed(2) + 'deg) ' +
                'rotateY(' + curRY.toFixed(2) + 'deg) scale(' + curScale.toFixed(3) + ')';
        }

        function loop() {
            curRX = lerp(curRX, targetRX, EASE);
            curRY = lerp(curRY, targetRY, EASE);
            curScale = lerp(curScale, targetScale, EASE);

            var settled =
                Math.abs(curRX - targetRX) < 0.05 &&
                Math.abs(curRY - targetRY) < 0.05 &&
                Math.abs(curScale - targetScale) < 0.002;

            if (settled) {
                curRX = targetRX;
                curRY = targetRY;
                curScale = targetScale;
                applyTransform();
                raf = null;
                return;
            }
            applyTransform();
            raf = requestAnimationFrame(loop);
        }

        function start() {
            if (raf === null) {
                raf = requestAnimationFrame(loop);
            }
        }

        function onEnter() {
            // O rAF já suaviza; desliga a transição CSS de transform para não
            // duplicar a suavização (conflitaria com reveal/scroll-reveal).
            card.style.transition = 'transform 0s, box-shadow .3s ease';
            targetScale = SCALE;
            card.classList.add('is-tilting');
            start();
        }

        function onMove(e) {
            var rect = card.getBoundingClientRect();
            var px = (e.clientX - rect.left) / rect.width;   // 0..1
            var py = (e.clientY - rect.top) / rect.height;   // 0..1
            targetRY = (px - 0.5) * 2 * max;        // eixo Y segue X
            targetRX = -(py - 0.5) * 2 * max;       // eixo X segue Y (invertido)
            card.style.setProperty('--tilt-glare-x', (px * 100).toFixed(1) + '%');
            card.style.setProperty('--tilt-glare-y', (py * 100).toFixed(1) + '%');
            start();
        }

        function onLeave() {
            targetRX = 0;
            targetRY = 0;
            targetScale = 1;
            card.classList.remove('is-tilting');
            start();
        }

        card.addEventListener('mouseenter', onEnter);
        card.addEventListener('mousemove', onMove);
        card.addEventListener('mouseleave', onLeave);
    });
})();
