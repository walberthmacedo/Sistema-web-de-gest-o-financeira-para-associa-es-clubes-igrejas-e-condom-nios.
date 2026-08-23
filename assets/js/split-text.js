/**
 * Tesouraria Pro — Split Text Reveal ([data-split-text] + splitText)
 *
 * Divide o texto de um elemento em unidades (caracteres, palavras ou
 * linhas) e revela cada uma com stagger de 20–40ms + leve translateY
 * e fade. O disparo da revelação é feito por IntersectionObserver.
 *
 * Acessibilidade:
 * - O elemento pai recebe aria-label com o TEXTO COMPLETO.
 * - Cada span interno recebe aria-hidden="true", evitando que
 *   leitores de tela leiam o texto fragmentado (letra a letra).
 *
 * API global:
 *   splitText(element, { by: 'chars' | 'words' | 'lines' })
 *   - by padrão: 'chars' (ou data-split-by no elemento).
 *   - Preserva espaços via white-space: pre nos spans.
 *   - Retorna o próprio elemento.
 *
 * Auto-init: qualquer [data-split-text] é dividido no load e revelado
 * ao entrar na viewport (IntersectionObserver). Para uso manual,
 * chame splitText(el, {by}) e adicione a classe .is-revealed quando
 * desejar animar.
 *
 * O estado oculto só existe com a classe .split-ready (definida aqui),
 * então, se o JS não rodar, o texto fica visível normalmente.
 */

(function () {
    'use strict';

    var EASE = 'cubic-bezier(0.22, 1, 0.36, 1)';
    var STAGGER_PADRAO = 30; // 20–40ms

    /* -------------------- Função principal -------------------- */
    function splitText(element, options) {
        if (!element || element.nodeType !== 1) {
            return element;
        }
        options = options || {};
        var by = options.by ||
            element.getAttribute('data-split-by') ||
            'chars';

        var stagger = parseInt(element.getAttribute('data-split-stagger'), 10);
        if (!isFinite(stagger) || stagger <= 0) {
            stagger = STAGGER_PADRAO;
        }

        // Preserva o texto original apenas uma vez (permite re-dividir)
        var original = element.dataset.splitOriginal;
        if (original === undefined) {
            original = element.textContent;
            element.dataset.splitOriginal = original;
        }

        // Texto completo acessível (normalizado) para o aria-label
        var completo = original.replace(/\s+/g, ' ').trim();
        element.setAttribute('aria-label', completo);

        // Restaura e prepara
        element.textContent = original;
        element.classList.add('split-text', 'split-ready');
        element.style.setProperty('--split-stagger', stagger + 'ms');
        element.style.setProperty('--split-ease', EASE);

        if (by === 'lines') {
            dividirLinhas(element);
        } else if (by === 'words') {
            envolver(element, tokenizarPalavras(original));
        } else {
            // chars: cada caractere (incluindo espaços) vira um span
            envolver(element, Array.prototype.map.call(original, function (ch) {
                return { text: ch };
            }));
        }

        return element;
    }

    /* -------------------- Helpers -------------------- */
    function tokenizarPalavras(text) {
        // Divide preservando os espaços como tokens próprios
        return text.split(/(\s+)/).map(function (p) {
            return { text: p };
        }).filter(function (t) {
            return t.text !== '';
        });
    }

    function envolver(element, itens) {
        var frag = document.createDocumentFragment();
        var i = 0;
        itens.forEach(function (item) {
            var span = document.createElement('span');
            span.className = 'split-unit';
            span.setAttribute('aria-hidden', 'true');
            span.textContent = item.text;
            span.style.setProperty('--i', i);
            frag.appendChild(span);
            i++;
        });
        element.textContent = '';
        element.appendChild(frag);
    }

    function dividirLinhas(element) {
        // 1) Quebra em palavras (cada palavra é um span inline)
        var itens = tokenizarPalavras(element.dataset.splitOriginal);
        var spans = [];
        var frag = document.createDocumentFragment();
        itens.forEach(function (item) {
            var span = document.createElement('span');
            span.className = 'split-unit split-unit--word';
            span.setAttribute('aria-hidden', 'true');
            span.textContent = item.text;
            frag.appendChild(span);
            spans.push(span);
        });
        element.textContent = '';
        element.appendChild(frag);

        // 2) Mede offsetTop para agrupar palavras na mesma linha visual
        var linhas = [];
        var atual = null;
        var topAnterior = null;
        spans.forEach(function (span) {
            var top = span.offsetTop;
            if (topAnterior === null || Math.abs(top - topAnterior) > 2) {
                atual = [];
                linhas.push(atual);
                topAnterior = top;
            }
            atual.push(span);
        });

        // 3) Reembala: cada linha vira um bloco animado (com stagger)
        element.textContent = '';
        linhas.forEach(function (palavrasDaLinha, li) {
            var linha = document.createElement('span');
            linha.className = 'split-unit split-unit--line';
            linha.setAttribute('aria-hidden', 'true');
            linha.style.setProperty('--i', li);
            palavrasDaLinha.forEach(function (p) {
                linha.appendChild(p);
            });
            element.appendChild(linha);
        });
    }

    // Expõe a função globalmente para uso manual
    window.splitText = splitText;

    /* -------------------- Auto-init + Observer -------------------- */
    function iniciar() {
        var els = Array.prototype.slice.call(
            document.querySelectorAll('[data-split-text]')
        );
        if (!els.length) {
            return;
        }

        els.forEach(function (el) {
            var by = el.getAttribute('data-split-by') || 'chars';
            splitText(el, { by: by });
        });

        if (!('IntersectionObserver' in window)) {
            // Fallback: sem suporte, revela tudo de imediato
            els.forEach(function (el) {
                el.classList.add('is-revealed');
            });
            return;
        }

        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    io.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.2,
            rootMargin: '0px 0px -10% 0px'
        });

        els.forEach(function (el) {
            io.observe(el);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
