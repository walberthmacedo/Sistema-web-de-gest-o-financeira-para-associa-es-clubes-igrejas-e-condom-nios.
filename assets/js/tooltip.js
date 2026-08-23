/**
 * Tesouraria Pro — Tooltips Inteligentes (tooltip)
 *
 * Tooltips para [data-tooltip="texto"], com:
 *   - fade + leve translação (6px) na direção oposta ao posicionamento
 *   - auto-posicionamento (topo/base/esquerda/direita) via getBoundingClientRect(),
 *     com flip automático quando bate na borda da viewport
 *   - delay de exibição (200ms)
 *   - suporte a teclado (:focus / focusin, não só :hover) + Esc para fechar
 *   - a11y: injeta o texto num elemento único role="tooltip" e aponta o gatilho
 *     via aria-describedby (sem duplicar texto para leitores de tela)
 *
 * Posição preferencial pode ser forçada com data-tooltip-pos="top|bottom|left|right".
 */

(function () {
    'use strict';

    var TIP_ID = 'tp-tooltip';
    var DELAY = 200;
    var GAP = 10;
    var SLIDE = 6;

    function createTip() {
        var tip = document.createElement('div');
        tip.id = TIP_ID;
        tip.className = 'tp-tooltip';
        tip.setAttribute('role', 'tooltip');
        tip.setAttribute('aria-hidden', 'true');
        document.body.appendChild(tip);
        return tip;
    }

    var tip = createTip();
    var showTimer = null;
    var hideTimer = null;
    var activeTrigger = null;

    function isFocusable(el) {
        if (el.hasAttribute('tabindex')) {
            return el.getAttribute('tabindex') !== '-1';
        }
        return /^(A|BUTTON|INPUT|SELECT|TEXTAREA|SUMMARY)$/.test(el.tagName);
    }

    function fits(space, size) {
        return space >= size + GAP;
    }

    function position(trigger) {
        var rect = trigger.getBoundingClientRect();
        var placement = (trigger.getAttribute('data-tooltip-pos') || 'top').toLowerCase();
        var allowed = ['top', 'bottom', 'left', 'right'];
        if (allowed.indexOf(placement) === -1) {
            placement = 'top';
        }

        // Mede o tooltip já visível (opacity 0 ainda ocupa layout)
        tip.style.left = '0px';
        tip.style.top = '0px';
        var tw = tip.offsetWidth;
        var th = tip.offsetHeight;

        var vw = window.innerWidth;
        var vh = window.innerHeight;
        var space = {
            top: rect.top,
            bottom: vh - rect.bottom,
            left: rect.left,
            right: vw - rect.right
        };

        var chosen = placement;
        if (!fits(space[placement], placement === 'left' || placement === 'right' ? tw : th)) {
            // fallback: primeira direção que cabe, senão a de maior espaço
            var order = ['top', 'bottom', 'right', 'left'];
            chosen = null;
            for (var i = 0; i < order.length; i++) {
                var p = order[i];
                if (fits(space[p], p === 'left' || p === 'right' ? tw : th)) {
                    chosen = p;
                    break;
                }
            }
            if (!chosen) {
                var best = 'top';
                var max = -1;
                allowed.forEach(function (p) {
                    if (space[p] > max) {
                        max = space[p];
                        best = p;
                    }
                });
                chosen = best;
            }
        }

        var top = 0;
        var left = 0;
        if (chosen === 'top') {
            left = rect.left + rect.width / 2 - tw / 2;
            top = rect.top - th - GAP;
        } else if (chosen === 'bottom') {
            left = rect.left + rect.width / 2 - tw / 2;
            top = rect.bottom + GAP;
        } else if (chosen === 'left') {
            left = rect.left - tw - GAP;
            top = rect.top + rect.height / 2 - th / 2;
        } else {
            left = rect.right + GAP;
            top = rect.top + rect.height / 2 - th / 2;
        }

        // clamp à viewport
        left = Math.max(6, Math.min(left, vw - tw - 6));
        top = Math.max(6, Math.min(top, vh - th - 6));

        tip.classList.remove('tp-tip--top', 'tp-tip--bottom', 'tp-tip--left', 'tp-tip--right');
        tip.classList.add('tp-tip--' + chosen);
        tip.style.left = left + 'px';
        tip.style.top = top + 'px';
    }

    function show(trigger) {
        if (activeTrigger === trigger) {
            return;
        }
        if (activeTrigger && activeTrigger !== trigger) {
            activeTrigger.removeAttribute('aria-describedby');
        }
        activeTrigger = trigger;
        tip.textContent = trigger.getAttribute('data-tooltip') || '';
        position(trigger);
        trigger.setAttribute('aria-describedby', TIP_ID);
        tip.setAttribute('aria-hidden', 'false');
        tip.classList.add('is-visible');
    }

    function hide() {
        if (!activeTrigger) {
            return;
        }
        activeTrigger.removeAttribute('aria-describedby');
        activeTrigger = null;
        tip.setAttribute('aria-hidden', 'true');
        tip.classList.remove('is-visible');
    }

    function scheduleShow(trigger) {
        clearTimeout(showTimer);
        clearTimeout(hideTimer);
        if (activeTrigger && activeTrigger !== trigger) {
            hide();
        }
        showTimer = setTimeout(function () {
            show(trigger);
        }, DELAY);
    }

    function scheduleHide(trigger) {
        clearTimeout(showTimer);
        hideTimer = setTimeout(function () {
            if (activeTrigger === trigger) {
                hide();
            }
        }, 80);
    }

    function initTrigger(trigger) {
        if (trigger.hasAttribute('data-tooltip-ready')) {
            return;
        }
        trigger.setAttribute('data-tooltip-ready', '1');
        if (!isFocusable(trigger)) {
            trigger.setAttribute('tabindex', '0');
        }
    }

    function scan() {
        var nodes = document.querySelectorAll('[data-tooltip]');
        for (var i = 0; i < nodes.length; i++) {
            initTrigger(nodes[i]);
        }
    }

    function closestTrigger(el) {
        while (el && el !== document) {
            if (el.hasAttribute && el.hasAttribute('data-tooltip')) {
                return el;
            }
            el = el.parentNode;
        }
        return null;
    }

    document.addEventListener('mouseover', function (e) {
        var t = closestTrigger(e.target);
        if (t) {
            scheduleShow(t);
        }
    });
    document.addEventListener('mouseout', function (e) {
        var t = closestTrigger(e.target);
        if (!t) {
            return;
        }
        var to = e.relatedTarget;
        if (!to || !t.contains(to)) {
            scheduleHide(t);
        }
    });
    document.addEventListener('focusin', function (e) {
        var t = closestTrigger(e.target);
        if (t) {
            scheduleShow(t);
        }
    });
    document.addEventListener('focusout', function (e) {
        var t = closestTrigger(e.target);
        if (!t) {
            return;
        }
        var to = e.relatedTarget;
        if (!to || !t.contains(to)) {
            scheduleHide(t);
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            clearTimeout(showTimer);
            hide();
        }
    });
    window.addEventListener('scroll', function () {
        if (activeTrigger) {
            position(activeTrigger);
        }
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scan);
    } else {
        scan();
    }

    // Reescaneia conteúdo dinâmico, se necessário
    window.TpTooltip = { refresh: scan };
})();
