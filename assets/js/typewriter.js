/**
 * Tesouraria Pro — Efeito Typewriter ([data-typewriter])
 *
 * Revela o texto caractere a caractere, com loop de múltiplas frases
 * (data-typewriter-words) e efeito de apagar reverso. O cursor pisca
 * via CSS (@keyframes tw-blink), totalmente separado deste JS.
 *
 * Acessibilidade / SEO:
 * - O texto COMPLETO (todas as frases) é mantido no DOM: o JS move o
 *   conteúdo original para um <span class="typewriter__sr"> (visually
 *   hidden) e cria um <span class="typewriter__visual" aria-hidden>,
 *   que recebe a digitação. Assim leitores de tela e crawlers veem o
 *   texto inteiro, e se o JS falhar o texto real continua visível.
 *
 * - Em prefers-reduced-motion, a animação é pulada e a primeira frase
 *   é exibida estática (o cursor fica visível, sem piscar — via CSS).
 *
 * Atributos:
 *   data-typewriter-words       JSON array de frases ["F1","F2"]
 *   data-typewriter-speed       ms/caractere (padrão 70)
 *   data-typewriter-pause       ms de pausa ao fim da frase (1500)
 *   data-typewriter-delete-speed ms/caractere ao apagar (speed/2)
 */

(function () {
    'use strict';

    var reduzido = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var els = Array.prototype.slice.call(
        document.querySelectorAll('[data-typewriter]')
    );
    if (!els.length) {
        return;
    }

    function obterFrases(el) {
        var raw = el.getAttribute('data-typewriter-words');
        if (raw) {
            try {
                var arr = JSON.parse(raw);
                if (Array.isArray(arr) && arr.length) {
                    return arr.map(function (v) { return String(v); });
                }
            } catch (e) { /* ignora JSON inválido */ }
        }
        // Fallback: usa o próprio texto do elemento como frase única
        var t = (el.textContent || '').replace(/\s+/g, ' ').trim();
        return t ? [t] : [];
    }

    function configNum(el, nome, padrao, minimo) {
        var v = parseInt(el.getAttribute(nome), 10);
        if (!isFinite(v) || v < 0) {
            v = padrao;
        }
        if (typeof minimo === 'number') {
            v = Math.max(minimo, v);
        }
        return v;
    }

    function iniciar(el) {
        if (el.dataset.twPronto) {
            return; // evita re-inicialização
        }
        el.dataset.twPronto = '1';

        var frases = obterFrases(el);
        if (!frases.length) {
            return;
        }

        var speed = configNum(el, 'data-typewriter-speed', 70, 0);
        var pause = configNum(el, 'data-typewriter-pause', 1500, 0);
        var deleteSpeed = configNum(
            el, 'data-typewriter-delete-speed',
            Math.max(30, Math.round(speed / 2)), 0
        );

        // Texto completo acessível (todas as frases) — para SEO/leitores de tela
        var textoAcessivel = frases.join(' ');

        // Estrutura: [sr-only real] + [visual aria-hidden] + [cursor aria-hidden]
        var sr = document.createElement('span');
        sr.className = 'typewriter__sr';
        sr.textContent = textoAcessivel;

        var visual = document.createElement('span');
        visual.className = 'typewriter__visual';
        visual.setAttribute('aria-hidden', 'true');

        var cursor = document.createElement('span');
        cursor.className = 'typewriter__cursor';
        cursor.setAttribute('aria-hidden', 'true');

        el.textContent = '';
        el.appendChild(sr);
        el.appendChild(visual);
        el.appendChild(cursor);
        el.classList.add('typewriter');

        // Reduced motion: mostra a primeira frase estática (sem loop/digitação)
        if (reduzido) {
            visual.textContent = frases[0];
            return;
        }

        var fi = 0;     // índice da frase
        var ci = 0;     // caracteres atualmente visíveis
        var apagando = false;

        function passo() {
            var frase = frases[fi];

            if (!apagando) {
                ci++;
                visual.textContent = frase.slice(0, ci);
                if (ci >= frase.length) {
                    apagando = true;
                    el._twTimer = setTimeout(passo, pause);
                    return;
                }
                el._twTimer = setTimeout(passo, speed);
                return;
            }

            ci--;
            visual.textContent = frase.slice(0, ci);
            if (ci <= 0) {
                apagando = false;
                fi = (fi + 1) % frases.length;
                el._twTimer = setTimeout(passo, speed);
                return;
            }
            el._twTimer = setTimeout(passo, deleteSpeed);
        }

        el._twTimer = setTimeout(passo, speed);
    }

    els.forEach(iniciar);

    // Boa prática: limpa timers se o documento for descarregado
    window.addEventListener('beforeunload', function () {
        els.forEach(function (el) {
            if (el._twTimer) {
                clearTimeout(el._twTimer);
            }
        });
    });
})();
