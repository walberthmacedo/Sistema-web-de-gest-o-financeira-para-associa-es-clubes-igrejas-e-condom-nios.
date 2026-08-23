/**
 * Tesouraria Pro — Partículas Interativas (particles)
 *
 * Fundo "constelação": pontos que se conectam por linhas e reagem à
 * proximidade do cursor. Fica em <canvas> isolado, como camada de fundo
 * (pointer-events: none) DENTRO de #particles-container.
 *
 * Configurável via atributos data-* no container:
 *   data-particles-density : divisor de área p/ nº de partículas (default 13000)
 *   data-particles-link    : distância máx. de ligação entre pontos (px, 130)
 *   data-particles-mouse   : raio de influência do cursor (px, 160)
 *   data-particles-max     : teto de partículas (110)
 *   data-particles-mode    : 'attract' (puxa p/ o cursor) | 'repel' (empurra)
 * Cores via CSS custom properties no container:
 *   --tp-particles-line (rgb) e --tp-particles-dot (rgb)
 *
 * Otimizações:
 *   - nº de partículas limitado conforme a área da tela
 *   - devicePixelRatio limitado a 2
 *   - loop pausado via visibilitychange (aba oculta) e IntersectionObserver
 *     (container fora da viewport)
 * Desativa em:
 *   - prefers-reduced-motion
 *   - navigator.hardwareConcurrency baixo (<= 4)
 */

(function () {
    'use strict';

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    if (typeof navigator.hardwareConcurrency === 'number' && navigator.hardwareConcurrency <= 4) {
        return; // dispositivo de baixa performance
    }

    var container = document.getElementById('particles-container');
    if (!container) {
        return;
    }

    // ---- Configuração (data-* + CSS vars) ----
    var opt = {
        density: parseFloat(container.dataset.particlesDensity) || 13000,
        link: parseFloat(container.dataset.particlesLink) || 130,
        mouse: parseFloat(container.dataset.particlesMouse) || 160,
        max: parseInt(container.dataset.particlesMax, 10) || 110,
        mode: container.dataset.particlesMode === 'repel' ? 'repel' : 'attract'
    };

    var cs = getComputedStyle(container);
    var LINE_RGB = cs.getPropertyValue('--tp-particles-line').trim() || '42, 157, 143';
    var DOT_RGB = cs.getPropertyValue('--tp-particles-dot').trim() || '13, 59, 76';

    var canvas = document.createElement('canvas');
    canvas.className = 'tp-particles';
    canvas.setAttribute('aria-hidden', 'true');
    container.appendChild(canvas);
    var ctx = canvas.getContext('2d');

    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var width = 0;
    var height = 0;
    var particles = [];
    var mouse = { x: -9999, y: -9999, active: false };

    var raf = null;
    var running = false;
    var pageVisible = true;
    var onScreen = true;

    function resize() {
        var rect = container.getBoundingClientRect();
        width = rect.width;
        height = rect.height;
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        build();
    }

    function build() {
        var area = width * height;
        var count = Math.round(area / opt.density);
        count = Math.max(20, Math.min(count, opt.max));
        particles = [];
        for (var i = 0; i < count; i++) {
            particles.push({
                x: Math.random() * width,
                y: Math.random() * height,
                vx: (Math.random() - 0.5) * 0.4,
                vy: (Math.random() - 0.5) * 0.4,
                r: Math.random() * 1.6 + 1.2
            });
        }
    }

    function step() {
        ctx.clearRect(0, 0, width, height);

        var i, p;
        for (i = 0; i < particles.length; i++) {
            p = particles[i];
            p.x += p.vx;
            p.y += p.vy;
            if (p.x < 0 || p.x > width) { p.vx *= -1; }
            if (p.y < 0 || p.y > height) { p.vy *= -1; }

            if (mouse.active) {
                // 'attract' puxa em direção ao cursor; 'repel' empurra para longe
                var sx = (opt.mode === 'repel') ? (p.x - mouse.x) : (mouse.x - p.x);
                var sy = (opt.mode === 'repel') ? (p.y - mouse.y) : (mouse.y - p.y);
                var d2 = sx * sx + sy * sy;
                if (d2 < opt.mouse * opt.mouse && d2 > 0.01) {
                    var d = Math.sqrt(d2);
                    var force = (opt.mouse - d) / opt.mouse * (opt.mode === 'repel' ? 0.6 : 0.35);
                    p.x += (sx / d) * force;
                    p.y += (sy / d) * force;
                }
            }
        }

        // ligações entre partículas
        for (i = 0; i < particles.length; i++) {
            var a = particles[i];
            for (var j = i + 1; j < particles.length; j++) {
                var b = particles[j];
                var lx = a.x - b.x;
                var ly = a.y - b.y;
                var ld2 = lx * lx + ly * ly;
                if (ld2 < opt.link * opt.link) {
                    var ld = Math.sqrt(ld2);
                    var alpha = (1 - ld / opt.link) * 0.5;
                    ctx.strokeStyle = 'rgba(' + LINE_RGB + ', ' + alpha + ')';
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    ctx.moveTo(a.x, a.y);
                    ctx.lineTo(b.x, b.y);
                    ctx.stroke();
                }
            }
            ctx.fillStyle = 'rgba(' + DOT_RGB + ', 0.7)';
            ctx.beginPath();
            ctx.arc(a.x, a.y, a.r, 0, Math.PI * 2);
            ctx.fill();
        }

        // ligações com o cursor + ponto do cursor
        if (mouse.active) {
            for (i = 0; i < particles.length; i++) {
                var pp = particles[i];
                var mx = pp.x - mouse.x;
                var my = pp.y - mouse.y;
                var md2 = mx * mx + my * my;
                if (md2 < opt.mouse * opt.mouse) {
                    var md = Math.sqrt(md2);
                    var ma = (1 - md / opt.mouse) * 0.7;
                    ctx.strokeStyle = 'rgba(' + DOT_RGB + ', ' + ma + ')';
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    ctx.moveTo(pp.x, pp.y);
                    ctx.lineTo(mouse.x, mouse.y);
                    ctx.stroke();
                }
            }
            ctx.fillStyle = 'rgba(' + DOT_RGB + ', 0.9)';
            ctx.beginPath();
            ctx.arc(mouse.x, mouse.y, 2.5, 0, Math.PI * 2);
            ctx.fill();
        }

        raf = requestAnimationFrame(step);
    }

    function start() {
        if (!running) {
            running = true;
            raf = requestAnimationFrame(step);
        }
    }

    function stop() {
        running = false;
        if (raf) {
            cancelAnimationFrame(raf);
        }
        raf = null;
    }

    function updateRun() {
        if (pageVisible && onScreen) {
            start();
        } else {
            stop();
        }
    }

    window.addEventListener('mousemove', function (e) {
        var rect = container.getBoundingClientRect();
        var x = e.clientX - rect.left;
        var y = e.clientY - rect.top;
        if (x >= 0 && y >= 0 && x <= width && y <= height) {
            mouse.x = x;
            mouse.y = y;
            mouse.active = true;
        } else {
            mouse.active = false;
        }
    });
    window.addEventListener('mouseout', function () {
        mouse.active = false;
    });

    window.addEventListener('resize', resize);
    document.addEventListener('visibilitychange', function () {
        pageVisible = !document.hidden;
        updateRun();
    });

    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            onScreen = entries[0].isIntersecting;
            updateRun();
        }, { threshold: 0 });
        io.observe(container);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', resize);
    } else {
        resize();
    }
})();
