/* ============================================================
   Tesouraria Pro — Scripts customizados
   ============================================================ */
(function () {
    'use strict';

    // Fecha o offcanvas da sidebar ao clicar em um item no mobile
    document.querySelectorAll('.sidebar .nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
            var sidebar = document.getElementById('sidebar');
            if (sidebar && window.bootstrap && window.bootstrap.Offcanvas) {
                var off = window.bootstrap.Offcanvas.getInstance(sidebar);
                if (off) {
                    off.hide();
                }
            }
        });
    });

    // Máscaras de CPF e telefone
    function aplicarMascaraCpf(valor) {
        var v = valor.replace(/\D/g, '').slice(0, 11);
        v = v.replace(/(\d{3})(\d)/, '$1.$2');
        v = v.replace(/(\d{3})(\d)/, '$1.$2');
        v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        return v;
    }

    function aplicarMascaraTelefone(valor) {
        var v = valor.replace(/\D/g, '').slice(0, 11);
        if (v.length <= 10) {
            v = v.replace(/(\d{0,2})(\d{0,4})(\d{0,4})/, function (_, a, b, c) {
                var r = a ? '(' + a : '';
                if (b) { r += ') ' + b; }
                if (c) { r += '-' + c; }
                return r;
            });
        } else {
            v = v.replace(/(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3');
        }
        return v;
    }

    document.querySelectorAll('input[data-mask="cpf"]').forEach(function (el) {
        el.addEventListener('input', function () {
            el.value = aplicarMascaraCpf(el.value);
        });
    });

    document.querySelectorAll('input[data-mask="telefone"]').forEach(function (el) {
        el.addEventListener('input', function () {
            el.value = aplicarMascaraTelefone(el.value);
        });
    });
})();
