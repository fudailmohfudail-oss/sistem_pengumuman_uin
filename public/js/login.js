(function () {
    'use strict';

    var btn = document.getElementById('refreshCaptchaBtn');
    var img = document.getElementById('captchaImg');
    if (btn && img) {
        btn.addEventListener('click', function () {
            var baseUrl = img.getAttribute('data-captcha-url') || '/captcha/image';
            img.src = baseUrl + '?t=' + Date.now();
        });
    }
})();
