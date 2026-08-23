/**
 * Tesouraria Pro — Efeito Confetti / Celebração (confetti)
 *
 * Utilitário isolado, sem dependências:
 *   triggerConfetti({ x, y, particleCount, colors })
 *     - x, y          : origem em coordenadas de viewport (px). Omissos = centro.
 *     - particleCount : quantidade de partículas (default 120).
 *     - colors        : array de cores (default paleta da marca).
 *
 * Física simples (gravidade, rotação, arrasto/drag) em <canvas> único e
 * compartilhado, via requestAnimationFrame. O canvas é position:fixed,
 * pointer-events:none e é removido do DOM ao terminar.
 * Em prefers-reduced-motion: quantidade drásticamente reduzida, sem rotação
 * e com física mais suave (ou seja, "reduzido drasticamente").
 */

(function () {
    'use strict';

    var DEFAULT_COLORS = ['#0d3b4c', '#2a9d8f', '#e9c46a', '#f4a261', '#e76f51', '#ffffff'];
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var canvas = null;
    var ctx = null;
    var particles = [];
    var raf = null;
    var running = false;

    function resize() {
        var dpr = window.devicePixelRatio || 1;
        canvas.width = Math.floor(window.innerWidth * dpr);
        canvas.height = Math.floor(window.innerHeight * dpr);
        canvas.style.width = window.innerWidth + 'px';
        canvas.style.height = window.innerHeight + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function ensureCanvas() {
        if (canvas) {
            return;
        }
        canvas = document.createElement('canvas');
        canvas.className = 'tp-confetti';
        canvas.setAttribute('aria-hidden', 'true');
        document.body.appendChild(canvas);
        ctx = canvas.getContext('2d');
        resize();
        window.addEventListener('resize', resize);
    }

    function triggerConfetti(opts) {
        opts = opts || {};
        var count = (typeof opts.particleCount === 'number') ? opts.particleCount : 120;
        var colors = (opts.colors && opts.colors.length) ? opts.colors : DEFAULT_COLORS;
        var x = (typeof opts.x === 'number') ? opts.x : window.innerWidth / 2;
        var y = (typeof opts.y === 'number') ? opts.y : window.innerHeight / 3;

        if (reduce) {
            count = Math.min(count, 18);
        }

        ensureCanvas();

        for (var i = 0; i < count; i++) {
            var spread = (Math.random() * 2 - 1) * (Math.PI / 3); // cone -60..60°
            var dir = -Math.PI / 2 + spread;                      // aponta para cima
            var speed = (reduce ? 3 : 6) + Math.random() * (reduce ? 3 : 6);
            particles.push({
                x: x,
                y: y,
                vx: Math.cos(dir) * speed,
                vy: Math.sin(dir) * speed,
                size: 6 + Math.random() * 6,
                color: colors[(Math.random() * colors.length) | 0],
                rot: Math.random() * Math.PI * 2,
                vrot: reduce ? 0 : (Math.random() * 0.3 - 0.15),
                shape: Math.random() > 0.7 ? 'circle' : 'rect',
                life: 0,
                ttl: 130 + Math.random() * 60
            });
        }

        if (!running) {
            running = true;
            loop();
        }
    }

    function loop() {
        ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);

        var gravity = reduce ? 0.06 : 0.12;
        var drag = reduce ? 0.992 : 0.985;
        var alive = 0;

        for (var i = 0; i < particles.length; i++) {
            var p = particles[i];
            p.vy += gravity;
            p.vx *= drag;
            p.vy *= drag;
            p.x += p.vx;
            p.y += p.vy;
            p.rot += p.vrot;
            p.life++;

            if (p.y > window.innerHeight + 40 || p.life > p.ttl) {
                continue;
            }
            alive++;

            var alpha = 1;
            if (p.life > p.ttl - 30) {
                alpha = (p.ttl - p.life) / 30;
            }

            ctx.save();
            ctx.globalAlpha = alpha;
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rot);
            ctx.fillStyle = p.color;
            if (p.shape === 'circle') {
                ctx.beginPath();
                ctx.arc(0, 0, p.size / 2, 0, Math.PI * 2);
                ctx.fill();
            } else {
                ctx.fillRect(-p.size / 2, -p.size / 4, p.size, p.size / 2);
            }
            ctx.restore();
        }

        particles = particles.filter(function (p) {
            return !(p.y > window.innerHeight + 40 || p.life > p.ttl);
        });

        if (alive > 0) {
            raf = requestAnimationFrame(loop);
        } else {
            running = false;
            cleanup();
        }
    }

    function cleanup() {
        if (raf) {
            cancelAnimationFrame(raf);
        }
        raf = null;
        if (canvas && canvas.parentNode) {
            canvas.parentNode.removeChild(canvas);
        }
        canvas = null;
        ctx = null;
        particles = [];
        window.removeEventListener('resize', resize);
    }

    window.triggerConfetti = triggerConfetti;
})();
