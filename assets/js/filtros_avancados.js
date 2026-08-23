/**
 * Tesouraria Pro — Componente reutilizável de Filtros Avançados
 *
 * Renderiza um painel de filtros (período, categoria, conta, status e campos
 * opcionais) e, ao aplicar, recarrega a página atual com os parâmetros de
 * filtro na query string. Pode ser reaproveitado nas listagens de receitas,
 * despesas e mensalidades.
 *
 * Uso:
 *   Tesouraria.FiltrosAvancados.init({
 *     target: '#filtrosAvancados',
 *     fields: ['periodo', 'categoria', 'conta', 'status'],
 *     values: { data_inicio:'', data_fim:'', categoria:'', conta:'', status:'' },
 *     options: { categorias:[{id,nome}], contas:[{id,nome}], status:[{value,label}] }
 *   });
 */
(function () {
    'use strict';

    window.Tesouraria = window.Tesouraria || {};

    var CHAVES = ['data_inicio', 'data_fim', 'categoria', 'conta', 'status', 'fornecedor', 'membro'];

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function escapeAttr(s) { return escapeHtml(s).replace(/"/g, '&quot;'); }

    function renderField(f, opts, values) {
        switch (f) {
            case 'periodo':
                return ''
                    + '<div class="col-6 col-md-3"><label class="form-label small">Data inicial</label>'
                    + '<input type="date" class="form-control" name="data_inicio" value="' + escapeAttr(values.data_inicio || '') + '"></div>'
                    + '<div class="col-6 col-md-3"><label class="form-label small">Data final</label>'
                    + '<input type="date" class="form-control" name="data_fim" value="' + escapeAttr(values.data_fim || '') + '"></div>';

            case 'categoria': {
                var oc = '<option value="0">Todas</option>';
                (opts.categorias || []).forEach(function (c) {
                    var sel = String(values.categoria) === String(c.id) ? ' selected' : '';
                    oc += '<option value="' + c.id + '"' + sel + '>' + escapeHtml(c.nome) + '</option>';
                });
                return '<div class="col-6 col-md-3"><label class="form-label small">Categoria</label>'
                    + '<select class="form-select" name="categoria">' + oc + '</select></div>';
            }

            case 'conta': {
                var oco = '<option value="0">Todas</option>';
                (opts.contas || []).forEach(function (c) {
                    var sel = String(values.conta) === String(c.id) ? ' selected' : '';
                    oco += '<option value="' + c.id + '"' + sel + '>' + escapeHtml(c.nome) + '</option>';
                });
                return '<div class="col-6 col-md-3"><label class="form-label small">Conta</label>'
                    + '<select class="form-select" name="conta">' + oco + '</select></div>';
            }

            case 'status': {
                var os = '<option value="">Todos</option>';
                (opts.status || []).forEach(function (s) {
                    var sel = values.status === s.value ? ' selected' : '';
                    os += '<option value="' + escapeAttr(s.value) + '"' + sel + '>' + escapeHtml(s.label) + '</option>';
                });
                return '<div class="col-6 col-md-3"><label class="form-label small">Status</label>'
                    + '<select class="form-select" name="status">' + os + '</select></div>';
            }

            case 'fornecedor':
                return '<div class="col-6 col-md-3"><label class="form-label small">Fornecedor</label>'
                    + '<input type="text" class="form-control" name="fornecedor" value="' + escapeAttr(values.fornecedor || '') + '" placeholder="Nome do fornecedor"></div>';

            case 'membro':
                return '<div class="col-6 col-md-3"><label class="form-label small">Membro</label>'
                    + '<input type="text" class="form-control" name="membro" value="' + escapeAttr(values.membro || '') + '" placeholder="Nome do membro"></div>';

            default:
                return '';
        }
    }

    function init(cfg) {
        var el = typeof cfg.target === 'string' ? document.querySelector(cfg.target) : cfg.target;
        if (!el) { return; }

        var fields = cfg.fields || ['periodo', 'categoria', 'conta', 'status'];
        var opts = cfg.options || {};
        var values = cfg.values || {};

        var html = '<form class="row g-2" id="faForm">';
        fields.forEach(function (f) { html += renderField(f, opts, values); });
        html += '<div class="col-12 d-flex gap-2 mt-1">'
            + '<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-funnel me-1"></i> Filtrar</button>'
            + '<button type="button" class="btn btn-link text-secondary" id="faLimpar">Limpar</button>'
            + '</div></form>';

        el.innerHTML = html;

        el.querySelector('#faForm').addEventListener('submit', function (e) {
            e.preventDefault();
            aplicar();
        });
        el.querySelector('#faLimpar').addEventListener('click', function () {
            var params = new URLSearchParams(window.location.search);
            CHAVES.forEach(function (k) { params.delete(k); });
            params.delete('pagina');
            window.location.search = params.toString();
        });

        function aplicar() {
            var form = document.getElementById('faForm');
            var params = new URLSearchParams(window.location.search);
            CHAVES.forEach(function (k) { params.delete(k); });
            params.delete('pagina');

            var data = new FormData(form);
            data.forEach(function (v, k) {
                v = String(v).trim();
                if (v === '') { return; }
                if (k === 'categoria' || k === 'conta') {
                    if (v !== '0') { params.set(k, v); }
                } else {
                    params.set(k, v);
                }
            });
            window.location.search = params.toString();
        }
    }

    Tesouraria.FiltrosAvancados = { init: init };
})();
