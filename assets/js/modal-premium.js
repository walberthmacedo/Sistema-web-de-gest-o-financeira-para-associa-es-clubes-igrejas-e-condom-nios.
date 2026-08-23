/**
 * Tesouraria Pro — Modais com Transições Suaves (modal-premium)
 *
 * Apenas ESPERA as classes de estado nos modais Bootstrap, acopladas
 * aos eventos de abrir/fechar já existentes. A lógica de abertura,
 * fechamento, focus trap, Esc e clique no backdrop CONTINUA sendo do
 * Bootstrap (que já aguarda transitionend antes de display:none).
 *
 * Classes adicionadas (hooks semânticos, usados opcionalmente via CSS):
 *   show.bs.modal    -> .modal--entering (remove .modal--visible/.modal--leaving)
 *   shown.bs.modal   -> .modal--visible
 *   hide.bs.modal    -> .modal--leaving (remove .modal--visible)
 *   hidden.bs.modal  -> limpa .modal--entering/.modal--leaving
 */

(function () {
    'use strict';

    var modals = Array.prototype.slice.call(document.querySelectorAll('.modal'));
    if (!modals.length) {
        return;
    }

    // Sem Bootstrap, não há eventos para escutar (o CSS de fallback ainda vale)
    if (!(window.bootstrap && window.bootstrap.Modal)) {
        return;
    }

    modals.forEach(function (modal) {
        modal.addEventListener('show.bs.modal', function () {
            // Aguarda 2 frames para o estado oculto ser pintado ANTES de
            // aplicar .modal--entering (senão a transição de entrada não roda).
            modal.classList.remove('modal--visible', 'modal--leaving');
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    modal.classList.add('modal--entering');
                });
            });
        });
        modal.addEventListener('shown.bs.modal', function () {
            modal.classList.remove('modal--entering');
            modal.classList.add('modal--visible');
        });
        modal.addEventListener('hide.bs.modal', function () {
            modal.classList.remove('modal--visible');
            modal.classList.add('modal--leaving');
        });
        modal.addEventListener('hidden.bs.modal', function () {
            modal.classList.remove('modal--leaving', 'modal--entering');
        });
    });
})();
