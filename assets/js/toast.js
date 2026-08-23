/**
 * Tesouraria Pro — Sistema de Toasts Animados (toast)
 *
 * Utilitário isolado, sem dependência de lógica de negócio:
 *   showToast({ message, type, duration })
 *     - message : string (usado via textContent — sem risco de XSS)
 *     - type    : 'info' | 'success' | 'warning' | 'error' (default 'info')
 *     - duration: ms de auto-dismiss (default 4000). 0 / falsy = persistente
 *
 * Recursos:
 *   - empilha no canto (topo-direita) com slide + fade
 *   - ao remover, os toasts restantes reorganizam suavemente (técnica FLIP)
 *   - barra de progresso de auto-dismiss, pausada no :hover
 *   - role="status" / aria-live="polite"
 *   - respeita prefers-reduced-motion
 */

(function () {
    'use strict';

    var ICONS = {
        info: 'ℹ',
        success: '✓',
        warning: '⚠',
        error: '✕'
    };

    var container = null;

    function getContainer() {
        if (container) {
            return container;
        }
        container = document.createElement('div');
        container.id = 'tp-toast-container';
        container.className = 'tp-toast-container';
        container.setAttribute('role', 'region');
        container.setAttribute('aria-label', 'Notificações');
        container.setAttribute('aria-live', 'polite');
        container.setAttribute('aria-atomic', 'false');
        document.body.appendChild(container);
        return container;
    }

    // FLIP: registra posições antes da mutação, aplica inverso e reproduz.
    function flip(mutate) {
        var items = Array.prototype.slice.call(container.children);
        var first = items.map(function (el) {
            return el.getBoundingClientRect().top;
        });
        mutate();
        items.forEach(function (el, i) {
            if (!el.parentNode) {
                return;
            }
            var last = el.getBoundingClientRect().top;
            var dy = first[i] - last;
            if (!dy) {
                return;
            }
            el.style.transition = 'none';
            el.style.transform = 'translateY(' + dy + 'px)';
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    el.style.transition = '';
                    el.style.transform = '';
                });
            });
        });
    }

    function dismiss(toast) {
        if (toast._dismissing) {
            return;
        }
        toast._dismissing = true;

        // Tira o toast do fluxo (absolute) mantendo sua posição visual,
        // para que os demais possam reorganizar enquanto ele sai.
        var contRect = container.getBoundingClientRect();
        var r = toast.getBoundingClientRect();
        toast.style.position = 'absolute';
        toast.style.top = (r.top - contRect.top + container.scrollTop) + 'px';
        toast.style.left = (r.left - contRect.left + container.scrollLeft) + 'px';
        toast.style.width = r.width + 'px';
        toast.style.margin = '0';

        // FLIP dos toasts remanescentes
        var siblings = Array.prototype.slice.call(container.children).filter(function (c) {
            return c !== toast;
        });
        var first = siblings.map(function (el) {
            return el.getBoundingClientRect().top;
        });
        var last = siblings.map(function (el) {
            return el.getBoundingClientRect().top;
        });
        siblings.forEach(function (el, i) {
            var dy = first[i] - last[i];
            if (!dy) {
                return;
            }
            el.style.transition = 'none';
            el.style.transform = 'translateY(' + dy + 'px)';
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    el.style.transition = '';
                    el.style.transform = '';
                });
            });
        });

        toast.classList.add('is-leaving');

        var removed = false;
        function remove() {
            if (removed) {
                return;
            }
            removed = true;
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }
        toast.addEventListener('transitionend', function (e) {
            if (e.target === toast && (e.propertyName === 'transform' || e.propertyName === 'opacity')) {
                remove();
            }
        });
        setTimeout(remove, 600);
    }

    function showToast(opts) {
        opts = opts || {};
        var message = opts.message != null ? String(opts.message) : '';
        var type = ICONS.hasOwnProperty(opts.type) ? opts.type : 'info';
        var duration = (typeof opts.duration === 'number' && opts.duration > 0) ? opts.duration : 0;

        var c = getContainer();

        var toast = document.createElement('div');
        toast.className = 'tp-toast tp-toast--' + type;
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');

        var icon = document.createElement('span');
        icon.className = 'tp-toast__icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = ICONS[type];

        var body = document.createElement('div');
        body.className = 'tp-toast__body';
        body.textContent = message;

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'tp-toast__close';
        close.setAttribute('aria-label', 'Fechar notificação');
        close.innerHTML = '&times;';
        close.addEventListener('click', function () {
            dismiss(toast);
        });

        toast.appendChild(icon);
        toast.appendChild(body);
        toast.appendChild(close);

        var progress = document.createElement('span');
        progress.className = 'tp-toast__progress';
        progress.setAttribute('aria-hidden', 'true');
        toast.appendChild(progress);

        if (duration > 0) {
            progress.style.animationDuration = duration + 'ms';
            progress.addEventListener('animationend', function () {
                dismiss(toast);
            });
        } else {
            progress.style.display = 'none';
        }

        flip(function () {
            c.insertBefore(toast, c.firstChild);
        });

        requestAnimationFrame(function () {
            toast.classList.add('is-visible');
        });

        return toast;
    }

    window.showToast = showToast;
})();
