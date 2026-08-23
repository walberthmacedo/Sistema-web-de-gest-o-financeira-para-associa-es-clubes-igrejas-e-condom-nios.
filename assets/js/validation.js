/**
 * Tesouraria Pro — Validação Animada / ARIA (validation)
 *
 * Não duplica nem substitui a lógica de validação: apenas REFLETE o estado
 * real (nativo / Bootstrap) em ARIA, acoplado aos eventos já existentes:
 *   - input  : quando o campo passa a ser válido, limpa aria-invalid/describedby
 *   - invalid: (capture, não borbulha) marca aria-invalid e liga a mensagem
 *   - blur   : reavalia após interação do usuário
 * O CSS (.tp-float) faz a animação reagir a :user-valid / :user-invalid,
 * .is-valid / .is-invalid e ao .was-validated do Bootstrap.
 */

(function () {
    'use strict';

    function fieldMsg(el) {
        var wrap = el.closest('.tp-float');
        return wrap ? wrap.querySelector('.tp-float-msg') : null;
    }

    function setDescribedBy(el, id, add) {
        var cur = (el.getAttribute('aria-describedby') || '').trim();
        var ids = cur ? cur.split(/\s+/) : [];
        var i = ids.indexOf(id);
        if (add && i === -1) {
            ids.push(id);
        }
        if (!add && i !== -1) {
            ids.splice(i, 1);
        }
        if (ids.length) {
            el.setAttribute('aria-describedby', ids.join(' '));
        } else {
            el.removeAttribute('aria-describedby');
        }
    }

    function reflect(el) {
        if (!el.checkValidity) {
            return;
        }
        var msg = fieldMsg(el);
        if (!el.checkValidity()) {
            el.setAttribute('aria-invalid', 'true');
            if (msg && msg.id) {
                setDescribedBy(el, msg.id, true);
            }
        } else {
            el.setAttribute('aria-invalid', 'false');
            if (msg && msg.id) {
                setDescribedBy(el, msg.id, false);
            }
        }
    }

    function isField(el) {
        return el && el.matches && el.matches('input, textarea, select');
    }

    document.addEventListener('input', function (e) {
        if (isField(e.target)) {
            reflect(e.target);
        }
    });
    document.addEventListener('invalid', function (e) {
        if (isField(e.target)) {
            reflect(e.target);
        }
    }, true);
    document.addEventListener('blur', function (e) {
        if (isField(e.target)) {
            reflect(e.target);
        }
    }, true);
})();
