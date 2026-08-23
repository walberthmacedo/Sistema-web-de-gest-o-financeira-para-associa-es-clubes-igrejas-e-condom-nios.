/**
 * Tesouraria Pro — Ripple effect (onda expansiva)
 *
 * Aplica um efeito ripple a qualquer elemento com a classe `.ripple-effect`,
 * usando DELEGAÇÃO de eventos no document (um único listener).
 *
 * - Não chama stopPropagation() e não interfere em handlers de clique existentes.
 * - Cria dinamicamente um <span> posicionado no ponto exato do clique.
 * - Define `position: relative; overflow: hidden` via classe utilitária (.ripple-host).
 * - Remove o <span> do DOM ao término da animação (Promise de .animate() ou animationend).
 * - Respeita `prefers-reduced-motion: reduce` (sem expansão, apenas leve destaque).
 */

(function () {
    'use strict';

    var DURACAO = 600;

    var reduzido = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /**
     * Garante que o elemento-alvo tenha posicionamento relativo e corte de overflow.
     */
    function preparar(alvo) {
        if (!alvo.classList.contains('ripple-host')) {
            alvo.classList.add('ripple-host');
        }
    }

    /**
     * Marca automaticamente os principais elementos clicáveis com `.ripple-effect`,
     * para que "todos os botões" ganhem o efeito sem editar o HTML existente.
     */
    function marcarBotoes() {
        // Apenas elementos que podem conter filhos (<input> é void e não aceita <span>)
        var seletor = 'button, .btn, a.btn, .dropdown-item, .page-link';
        document.querySelectorAll(seletor).forEach(function (el) {
            if (!el.classList.contains('ripple-effect')) {
                el.classList.add('ripple-effect');
            }
        });
    }

    /**
     * Elementos que não podem receber filhos (void elements) — nesses o ripple é ignorado.
     */
    function podeConterFilhos(el) {
        return el && el.tagName !== 'INPUT' && el.tagName !== 'IMG' && el.tagName !== 'BR';
    }

    /**
     * Cria e anima a onda ripple dentro do elemento-alvo.
     */
    function criarRipple(alvo, ev) {
        var rect = alvo.getBoundingClientRect();
        var x = (typeof ev.clientX === 'number' ? ev.clientX : rect.left + rect.width / 2) - rect.left;
        var y = (typeof ev.clientY === 'number' ? ev.clientY : rect.top + rect.height / 2) - rect.top;

        // Diâmetro suficiente para cobrir o elemento a partir do ponto clicado
        var tamanho = Math.max(rect.width, rect.height) * 2;

        var span = document.createElement('span');
        span.className = 'ripple-wave';
        span.style.width = tamanho + 'px';
        span.style.height = tamanho + 'px';
        span.style.left = (x - tamanho / 2) + 'px';
        span.style.top = (y - tamanho / 2) + 'px';

        // Garante que o conteúdo do botão fique acima da onda
        span.style.zIndex = '0';

        alvo.appendChild(span);

        function remover() {
            if (span.parentNode) {
                span.parentNode.removeChild(span);
            }
        }

        // Movimento reduzido: sem escala, apenas leve destaque que some
        if (reduzido) {
            span.classList.add('ripple-reduced');
            span.addEventListener('animationend', remover, { once: true });
            setTimeout(remover, 600); // fallback
            return;
        }

        if (typeof span.animate === 'function') {
            var anim = span.animate(
                [
                    { transform: 'scale(0)', opacity: 0.4 },
                    { transform: 'scale(1)', opacity: 0 }
                ],
                { duration: DURACAO, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
            );
            if (anim.finished && typeof anim.finished.then === 'function') {
                anim.finished.then(remover).catch(remover);
            } else {
                setTimeout(remover, DURACAO);
            }
        } else {
            // Fallback: @keyframes (classe .ripple-anim)
            span.classList.add('ripple-anim');
            span.addEventListener('animationend', remover, { once: true });
            setTimeout(remover, DURACAO + 50);
        }
    }

    /**
     * Listener único de delegação: dispara o ripple no elemento .ripple-effect mais próximo.
     */
    document.addEventListener('click', function (ev) {
        var alvo = ev.target.closest ? ev.target.closest('.ripple-effect') : null;
        if (!alvo) {
            return;
        }
        // Não dispara em botões desabilitados
        if (alvo.disabled) {
            return;
        }
        // Elementos void (input, img) não comportam o <span> — ignora
        if (!podeConterFilhos(alvo)) {
            return;
        }
        preparar(alvo);
        criarRipple(alvo, ev);
    }, false);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', marcarBotoes);
    } else {
        marcarBotoes();
    }
})();
