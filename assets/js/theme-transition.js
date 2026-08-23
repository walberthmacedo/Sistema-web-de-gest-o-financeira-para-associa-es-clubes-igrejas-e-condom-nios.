/**
 * Tesouraria Pro — Transição suave de tema (light/dark)
 *
 * Adiciona uma transição "premium" ao clicar no toggle de tema (#tpThemeToggle),
 * SEM reescrever a lógica de armazenamento de preferência já existente
 * (localStorage 'tp_tema', atributo data-theme e ícone).
 *
 * - Usa a View Transitions API (document.startViewTransition) quando disponível,
 *   criando um "clareamento circular" que expande a partir do botão (clip-path).
 * - Fallback: transição CSS suave (background-color/color, ~350ms) em navegadores
 *   sem suporte.
 * - Listener ADICIONAL em fase de captura: envolve a troca do atributo de tema
 *   dentro da View Transition e impede o handler original de também alternar
 *   (evitando duplo toggle), sem removê-lo.
 * - Desativa a animação em `prefers-reduced-motion: reduce`.
 */

(function () {
    'use strict';

    var toggle = document.getElementById('tpThemeToggle') ||
                 document.getElementById('theme-toggle');
    if (!toggle) {
        return;
    }

    var root = document.documentElement;
    var reduzido = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function proximoTemaEhEscuro() {
        return root.getAttribute('data-theme') !== 'dark';
    }

    function sincronizarIcone(escuro) {
        var icon = document.getElementById('tpThemeIcon');
        if (icon) {
            icon.className = escuro ? 'bi bi-sun fs-5' : 'bi bi-moon-stars fs-5';
        }
    }

    // Aplica o tema (mesma lógica de preferência já existente)
    function aplicarTema(escuro) {
        if (escuro) {
            root.setAttribute('data-theme', 'dark');
        } else {
            root.removeAttribute('data-theme');
        }
        try {
            localStorage.setItem('tp_tema', escuro ? 'dark' : 'light');
        } catch (e) { /* ignora falha de storage */ }
        sincronizarIcone(escuro);
    }

    // Fallback: transição CSS suave, sem View Transitions
    function fallback(escuro) {
        root.classList.add('tp-theme-anim');
        aplicarTema(escuro);
        window.setTimeout(function () {
            root.classList.remove('tp-theme-anim');
        }, 450);
    }

    // Define a origem do círculo a partir do centro do botão
    function definirOrigem(btn) {
        var rect = btn.getBoundingClientRect();
        var x = rect.left + rect.width / 2;
        var y = rect.top + rect.height / 2;
        var r = Math.hypot(
            Math.max(x, window.innerWidth - x),
            Math.max(y, window.innerHeight - y)
        );
        root.style.setProperty('--tp-toggle-x', x + 'px');
        root.style.setProperty('--tp-toggle-y', y + 'px');
        root.style.setProperty('--tp-toggle-r', r + 'px');
    }

    // Listener adicional (captura) — não reescreve o handler existente
    toggle.addEventListener('click', function (ev) {
        var escuro = proximoTemaEhEscuro();

        // Impede o handler original (fase bolha) de também alternar o tema,
        // evitando duplo toggle. O código original permanece intacto.
        if (ev.stopImmediatePropagation) {
            ev.stopImmediatePropagation();
        }

        if (reduzido || typeof document.startViewTransition !== 'function') {
            fallback(escuro);
            return;
        }

        definirOrigem(toggle);
        try {
            document.startViewTransition(function () {
                aplicarTema(escuro);
            });
        } catch (e) {
            fallback(escuro);
        }
    }, true);
})();
