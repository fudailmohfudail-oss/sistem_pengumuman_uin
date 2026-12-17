(function () {
    'use strict';

    var form = document.getElementById('changePasswordForm');
    var catInput = document.getElementById('modalCategory');
    var emailInput = document.getElementById('modalEmail');
    var pwInput = document.getElementById('newPassword');
    var pwConfirm = document.getElementById('confirmPassword');

    if (!form) {
        return;
    }

    document.querySelectorAll('.btn-open-pw-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = btn.getAttribute('data-action') || '';
            if (catInput) catInput.value = btn.getAttribute('data-category') || '';
            if (emailInput) emailInput.value = btn.getAttribute('data-email') || '';
            if (pwInput) pwInput.value = '';
            if (pwConfirm) pwConfirm.value = '';
        });
    });
})();
