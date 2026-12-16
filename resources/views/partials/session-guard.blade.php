<form id="autoIdleTimeoutForm" action="{{ route('admin.session.timeout') }}" method="POST" class="d-none">
    @csrf
</form>

<script>
(function () {
    var IDLE_LIMIT_MS = 15 * 60 * 1000; // 15 menit (900.000 ms)
    var PING_INTERVAL_MS = 3000;        // Cek status sesi tiap 3 detik
    var ACTIVITY_KEY = 'uin_admin_last_activity';
    var LOGOUT_KEY = 'uin_admin_logout_broadcast';
    var LOGIN_LOGOUT_URL = "{{ route('admin.login', ['session_notice' => 'logged_out']) }}";
    var LANDING_TIMEOUT_URL = "{{ route('user.index', ['session_notice' => 'timeout']) }}";
    var PING_URL = "{{ route('admin.session.ping') }}";
    var isTerminating = false;

    function forceRedirect(targetUrl) {
        if (isTerminating) return;
        isTerminating = true;
        window.location.replace(targetUrl || LOGIN_LOGOUT_URL);
    }

    function broadcastLogout() {
        try {
            localStorage.setItem(LOGOUT_KEY, String(Date.now()));
        } catch (e) {}
    }

    function recordActivity() {
        var now = Date.now();
        try {
            localStorage.setItem(ACTIVITY_KEY, String(now));
        } catch (e) {}
        return now;
    }

    function getLastActivity() {
        try {
            var stored = parseInt(localStorage.getItem(ACTIVITY_KEY) || '0', 10);
            if (stored > 0) return stored;
        } catch (e) {}
        return Date.now();
    }

    // 1. Selalu verifikasi ke server saat halaman tampil (termasuk tombol Back / bfcache)
    window.addEventListener('pageshow', function () {
        verifySessionWithServer();
    });

    // 2. Sinkronisasi antar-tab: Jika 1 tab klik Keluar, seluruh tab lain langsung keluar
    document.querySelectorAll('form[action$="/admin/logout"]').forEach(function (form) {
        form.addEventListener('submit', function () {
            broadcastLogout();
        });
    });

    window.addEventListener('storage', function (event) {
        if (event.key === LOGOUT_KEY && event.newValue) {
            forceRedirect(LOGIN_LOGOUT_URL);
        }
    });

    // 3. Pantau aktivitas pengguna & jalankan Auto-Logout ke Landing Page saat layar diam 15 menit
    var lastLocalMark = recordActivity();
    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (evtName) {
        window.addEventListener(evtName, function () {
            var now = Date.now();
            if (now - lastLocalMark > 2000) {
                lastLocalMark = recordActivity();
            }
        }, { passive: true });
    });

    setInterval(function () {
        if (isTerminating) return;
        var elapsed = Date.now() - getLastActivity();
        if (elapsed >= IDLE_LIMIT_MS) {
            isTerminating = true;
            broadcastLogout();
            var timeoutForm = document.getElementById('autoIdleTimeoutForm');
            if (timeoutForm) {
                timeoutForm.submit();
            } else {
                window.location.replace(LANDING_TIMEOUT_URL);
            }
        }
    }, 1000);

    // 4. Verifikasi ke server (Single Active Session & Validitas Sesi) tiap 3 detik dan saat tab fokus
    function verifySessionWithServer() {
        if (isTerminating) return;
        fetch(PING_URL, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).then(function (res) {
            if (res.status === 401 || res.status === 419) {
                return res.json().catch(function () {
                    return { redirect: LOGIN_LOGOUT_URL };
                }).then(function (data) {
                    forceRedirect((data && data.redirect) ? data.redirect : LOGIN_LOGOUT_URL);
                });
            }
            if (res.redirected) {
                forceRedirect(res.url || LOGIN_LOGOUT_URL);
            }
        }).catch(function () {
            // Abaikan sementara jika koneksi lokal terputus sesaat
        });
    }

    setInterval(verifySessionWithServer, PING_INTERVAL_MS);

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            verifySessionWithServer();
        }
    });
    window.addEventListener('focus', verifySessionWithServer);
})();
</script>
