/**
 * Tesouraria Pro — Morph Icon (<morph-icon>)
 *
 * Custom Element reutilizável que anima a troca entre dois estados de ícone SVG
 * (ex.: play/pause, menu/x, heart/heart-filled) usando:
 *   - cross-fade de `opacity` entre dois <path> sobrepostos, e
 *   - efeito de "desenho" via `stroke-dashoffset`.
 *
 * Não depende de bibliotecas externas. Os estados são informados por
 * `data-icon-from` / `data-icon-to` (chaves do registry ICONS). Opcional:
 * `data-morph-duration` (ms, padrão 400).
 *
 * O clique apenas alterna o estado visual e NÃO chama stopPropagation, então
 * qualquer handler de negócio já existente (no próprio elemento ou em ancestrais)
 * continua disparando normalmente. Um evento `morph-toggle` também é emitido.
 */

(function () {
    'use strict';

    var SVG_NS = 'http://www.w3.org/2000/svg';

    // Registry de ícones (viewBox 0 0 24 24). fill:true => preenchido.
    var ICONS = {
        'play':          { d: 'M8 5v14l11-7z', fill: true },
        'pause':         { d: 'M6 5h4v14H6zM14 5h4v14h-4z', fill: true },
        'menu':          { d: 'M3 6h18M3 12h18M3 18h18', fill: false },
        'x':             { d: 'M6 6l12 12M18 6L6 18', fill: false },
        'heart':         { d: 'M12 21s-7-4.5-9.5-9C1 8.5 2.5 5 6 5c2 0 3 1 4 2 1-1 2-2 4-2 3.5 0 5 3.5 3.5 7-2.5 4.5-9.5 9-9.5 9z', fill: false },
        'heart-filled':  { d: 'M12 21s-7-4.5-9.5-9C1 8.5 2.5 5 6 5c2 0 3 1 4 2 1-1 2-2 4-2 3.5 0 5 3.5 3.5 7-2.5 4.5-9.5 9-9.5 9z', fill: true }
    };

    function buildPath(state) {
        var p = document.createElementNS(SVG_NS, 'path');
        p.setAttribute('d', state.d);
        if (state.fill) {
            p.setAttribute('fill', 'currentColor');
            p.setAttribute('stroke', 'none');
        } else {
            p.setAttribute('fill', 'none');
            p.setAttribute('stroke', 'currentColor');
            p.setAttribute('stroke-width', '2');
            p.setAttribute('stroke-linecap', 'round');
            p.setAttribute('stroke-linejoin', 'round');
        }
        return p;
    }

    class MorphIcon extends HTMLElement {
        connectedCallback() {
            if (this._inicializado) { return; }
            this._inicializado = true;

            var fromKey = this.getAttribute('data-icon-from') || 'menu';
            var toKey = this.getAttribute('data-icon-to') || 'x';
            var dur = parseInt(this.getAttribute('data-morph-duration'), 10) || 400;

            var fromState = ICONS[fromKey] || ICONS.menu;
            var toState = ICONS[toKey] || ICONS.x;

            this.style.setProperty('--morph-dur', dur + 'ms');

            var svg = document.createElementNS(SVG_NS, 'svg');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('class', 'mi-svg');
            svg.setAttribute('aria-hidden', 'true');
            svg.setAttribute('focusable', 'false');

            var pFrom = buildPath(fromState);
            pFrom.setAttribute('class', 'mi-from');
            var pTo = buildPath(toState);
            pTo.setAttribute('class', 'mi-to');

            svg.appendChild(pFrom);
            svg.appendChild(pTo);
            this.appendChild(svg);

            // Prepara o efeito de "desenho" no path de destino (stroke-dashoffset)
            try {
                var len = pTo.getTotalLength();
                pTo.style.setProperty('--mi-len', len);
            } catch (e) { /* getTotalLength pode não estar disponível */ }

            this.setAttribute('role', 'button');
            this.setAttribute('tabindex', '0');
            this.setAttribute('aria-pressed', 'false');

            var self = this;
            this.addEventListener('click', function () {
                self._toggle();
            });
            this.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter' || ev.key === ' ') {
                    ev.preventDefault();
                    self._toggle();
                }
            });
        }

        _toggle() {
            var paraTo = this.classList.toggle('is-to');
            this.setAttribute('aria-pressed', paraTo ? 'true' : 'false');
            this.dispatchEvent(new CustomEvent('morph-toggle', {
                bubbles: true,
                detail: { state: paraTo ? this.getAttribute('data-icon-to') : this.getAttribute('data-icon-from') }
            }));
        }

        get state() {
            return this.classList.contains('is-to')
                ? this.getAttribute('data-icon-to')
                : this.getAttribute('data-icon-from');
        }

        set state(v) {
            this.classList.toggle('is-to', v === this.getAttribute('data-icon-to'));
        }
    }

    if (typeof customElements !== 'undefined' && !customElements.get('morph-icon')) {
        customElements.define('morph-icon', MorphIcon);
    }

    // Expõe o registry para extensão (ex.: window.MorphIconIcons['novo'] = {...})
    window.MorphIconIcons = ICONS;
})();
