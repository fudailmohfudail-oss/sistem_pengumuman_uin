(function () {
    'use strict';

    document.querySelectorAll('.js-confirm-delete').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Hapus data ini?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
})();
