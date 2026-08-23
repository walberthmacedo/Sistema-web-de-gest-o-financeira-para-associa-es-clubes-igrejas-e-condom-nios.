/**
 * Tesouraria Pro — Mega Menu premium (.mega)
 *
 * Anima a abertura/fechamento do mega menu com:
 *  - opacity + translateY(-8px)→0 + leve scale (via CSS, .is-open)
 *  - altura dinâmica via scrollHeight (sem saltos ao trocar de aba)
 *
 * O script NÃO reescreve qual submenu abre para qual categoria: essa
 * associação é declarada no HTML pelos atributos data-mega-sub (no botão
 * da aba aponta para o id do subpainel). O JS apenas mostra/anchura o
 * subpainel referenciado e anima.
 *
 * - Abre no hover e no click; fecha ao sair, ao clicar fora ou com Esc.
 * - Mantém aria-expanded sincronizado no gatilho e nas abas.
 * - Não altera roteamento: os links internos (.mega__item) navegam normalmente.
 */

(function () {
    'use strict';

    var menus = Array.prototype.slice.call(document.querySelectorAll('[data-mega]'));
    if (!menus.length) {
        return;
    }

    var mqReduce = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    menus.forEach(function (container) {
        var trigger = container.querySelector('[data-mega-trigger]');
        var panel = container.querySelector('.mega__panel');
        var tabs = Array.prototype.slice.call(container.querySelectorAll('[data-mega-tab]'));
        var subs = Array.prototype.slice.call(container.querySelectorAll('[data-mega-sub]'));
        if (!trigger || !panel) {
            return;
        }

        var activeSub = null;
        var closeTimer = null;

        function ativarAba(tab, animar) {
            var id = tab.getAttribute('data-mega-sub');
            var sub = id ? document.getElementById(id) : null;
            if (!sub) { return; }

            // Captura a altura atual ANTES de trocar o subpainel (para animar de→para)
            var alturaAtual = (!mqReduce && container.classList.contains('is-open'))
                ? panel.scrollHeight : 0;

            tabs.forEach(function (t) {
                t.classList.remove('is-active');
                t.setAttribute('aria-expanded', 'false');
            });
            subs.forEach(function (s) {
                if (s !== sub) {
                    s.classList.remove('is-active');
                    s.hidden = true;
                }
            });

            tab.classList.add('is-active');
            tab.setAttribute('aria-expanded', 'true');
            sub.hidden = false;
            sub.classList.add('is-active');
            activeSub = sub;

            if (animar && container.classList.contains('is-open') && !mqReduce) {
                // Força valor px atual p/ poder transicionar suavemente até a nova altura
                panel.style.height = alturaAtual + 'px';
                void panel.offsetHeight;
                panel.style.height = panel.scrollHeight + 'px';
                // o transitionend define height:auto (ver handler abaixo)
            }
        }

        function alturaAlvo() {
            return panel.scrollHeight;
        }

        function abrir() {
            if (container.classList.contains('is-open')) { return; }
            clearTimeout(closeTimer);

            if (!activeSub && tabs.length) {
                ativarAba(tabs[0], false); // define o sub ativo (sem animar ainda)
            }

            panel.hidden = false;
            container.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');

            if (mqReduce) {
                panel.style.height = 'auto';
                return;
            }
            // Prepara altura 0 e anima até a altura real do conteúdo
            panel.style.height = '0px';
            void panel.offsetHeight;            // força reflow
            panel.style.height = alturaAlvo() + 'px';
        }

        function fechar() {
            if (!container.classList.contains('is-open')) { return; }
            container.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');

            if (mqReduce) {
                panel.hidden = true;
                panel.style.height = '';
                return;
            }
            // Anima de volta para 0; o transitionend esconde o painel
            panel.style.height = alturaAlvo() + 'px';
            void panel.offsetHeight;
            panel.style.height = '0px';
        }

        function alternar() {
            container.classList.contains('is-open') ? fechar() : abrir();
        }

        // Após animação de altura: deixa auto (aberto) ou esconde (fechado)
        panel.addEventListener('transitionend', function (e) {
            if (e.propertyName !== 'height') { return; }
            if (container.classList.contains('is-open')) {
                panel.style.height = 'auto';
            } else {
                panel.hidden = true;
                panel.style.height = '';
            }
        });

        // ---- Eventos de abertura/fechamento (hover + click) ----
        container.addEventListener('mouseenter', function () {
            clearTimeout(closeTimer);
            abrir();
        });
        container.addEventListener('mouseleave', function () {
            closeTimer = setTimeout(fechar, 160);
        });

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            alternar();
        });

        tabs.forEach(function (tab) {
            // Hover/focus na aba troca o subpainel; click também (acessível)
            tab.addEventListener('mouseenter', function () { ativarAba(tab, true); });
            tab.addEventListener('focus', function () { ativarAba(tab, true); });
            tab.addEventListener('click', function (e) {
                e.preventDefault();
                ativarAba(tab, true);
                if (!container.classList.contains('is-open')) { abrir(); }
            });
        });

        // Fecha ao clicar fora ou com Esc
        document.addEventListener('click', function (e) {
            if (!container.contains(e.target)) { fechar(); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' || e.key === 'Esc') { fechar(); }
        });
    });
})();
