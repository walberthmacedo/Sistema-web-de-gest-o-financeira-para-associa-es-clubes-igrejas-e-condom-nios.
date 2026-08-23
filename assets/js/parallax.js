/**
 * Tesouraria Pro — Parallax multicamadas
 *
 * Aplica parallax suave a seções [data-parallax] cujas camadas internas
 * possuem [data-parallax-speed] (valor entre -1 e 1).
 *
 * - Um ÚNICO listener de scroll compartilhado, com throttle via
 *   requestAnimationFrame.
 * - Posição calculada com getBoundingClientRect() (relativa à viewport).
 * - Aplica transform: translate3d(0, Ypx, 0) em cada camada.
 * - will-change: transform é aplicado SOMENTE enquanto a seção está próxima
 *   da viewport, e removido ao sair.
 * - Desativado em telas < 768px e em prefers-reduced-motion: reduce.
 */

(function () {
    'use strict';

    var reduzido = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var telasPequenas = window.matchMedia &&
        window.matchMedia('(max-width: 767px)').matches;

    if (reduzido || telasPequenas) {
        return;
    }

    var secoes = document.querySelectorAll('[data-parallax]');
    if (!secoes.length) {
        return;
    }

    // Coleta camadas (seção + elemento + velocidade), ignorando seções vazias
    var itens = [];
    secoes.forEach(function (sec) {
        var camadas = sec.querySelectorAll('[data-parallax-speed]');
        camadas.forEach(function (el) {
            var speed = parseFloat(el.getAttribute('data-parallax-speed'));
            if (isNaN(speed)) { speed = 0; }
            if (speed < -1) { speed = -1; }
            if (speed > 1) { speed = 1; }
            itens.push({ sec: sec, el: el, speed: speed, ativo: false });
        });
    });

    if (!itens.length) {
        return;
    }

    var ticking = false;

    function atualizar() {
        ticking = false;
        var vh = window.innerHeight;

        for (var i = 0; i < itens.length; i++) {
            var it = itens[i];
            var rect = it.sec.getBoundingClientRect();

            // "Próxima da viewport": dentro de ~1,5 telas (abaixo ou acima)
            var proxima = rect.bottom > -vh && rect.top < vh * 1.5;

            if (proxima) {
                if (!it.ativo) {
                    it.ativo = true;
                    it.el.style.willChange = 'transform';
                }
                // Distância do centro da seção ao centro da viewport
                var centro = rect.top + rect.height / 2;
                var rel = centro - vh / 2;
                var y = -(rel * it.speed);
                it.el.style.transform = 'translate3d(0,' + y.toFixed(2) + 'px,0)';
            } else if (it.ativo) {
                // Saiu da área relevante: remove will-change e zera o transform
                it.ativo = false;
                it.el.style.willChange = 'auto';
                it.el.style.transform = '';
            }
        }
    }

    function onScroll() {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(atualizar);
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    atualizar(); // posição inicial
})();
