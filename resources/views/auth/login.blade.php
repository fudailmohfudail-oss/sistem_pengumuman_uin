<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - UIN Datokarama Palu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gold: #c59b27;
            --dark-gold: #9a7619;
        }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #0f172a, #1e293b); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px 0; }
        .card-login { border: none; border-radius: 12px; box-shadow: 0 15px 35px rgba(0,0,0,0.3); border-top: 4px solid var(--primary-gold); }
        .btn-gold { background-color: var(--primary-gold); color: #ffffff; font-weight: 600; }
        .btn-gold:hover { background-color: var(--dark-gold); color: #ffffff; }
        .captcha-img { border-radius: 8px; border: 1px solid #cbd5e1; height: 54px; width: auto; background: #f1f5f9; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card card-login p-4 bg-white">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <span class="badge rounded-pill text-bg-dark mb-2 px-3 py-1">Secure Session Management • CAPTCHA &amp; 2FA</span>
                            <h4 class="fw-bold text-dark mb-1">Panel Administrator</h4>
                            <p class="text-muted small mb-0">Sistem Informasi Pengumuman Resmi UIN Datokarama Palu</p>
                        </div>

                        @php
                            $noticeMessages = [
                                'concurrent'       => 'Sesi Anda dihentikan otomatis karena akun ini baru saja login di browser atau perangkat lain (Single Active Session).',
                                'logged_out'       => 'Sesi telah berakhir atau Anda sudah keluar dari sistem. Halaman admin tidak dapat diakses sebelum login ulang.',
                                'timeout'          => 'Sesi Anda telah berakhir otomatis karena tidak ada aktivitas selama 15 menit. Silakan login kembali.',
                                'expired'          => 'Masa berlaku sesi maksimal telah habis. Silakan login kembali demi keamanan.',
                                'hijack'           => 'Aktivitas sesi mencurigakan terdeteksi. Sesi Anda dihentikan demi keamanan.',
                                'password_changed' => 'Kata sandi akun Anda telah diperbarui. Silakan login kembali menggunakan kata sandi baru.',
                            ];
                            $noticeCode = (string) request('session_notice', '');
                            $noticeText = $noticeMessages[$noticeCode] ?? null;
                        @endphp

                        @if(session('error'))
                            <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @elseif($noticeText)
                            <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
                                {{ $noticeText }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        @if(session('success'))
                            <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="alert alert-danger py-2 small">
                                <ul class="mb-0 ps-3">
                                    @foreach($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('admin.login.submit') }}" method="POST" autocomplete="off">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary" for="email">Email Administrator</label>
                                <input type="email" id="email" name="email" class="form-control py-2" placeholder="admin@uin.ac.id" value="{{ old('email') }}" required maxlength="150">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary" for="password">Kata Sandi</label>
                                <input type="password" id="password" name="password" class="form-control py-2" placeholder="••••••••" required maxlength="128">
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold small text-secondary" for="captcha">Kode Keamanan (CAPTCHA)</label>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <img id="captchaImg" src="{{ route('captcha.image') }}" alt="Kode CAPTCHA" class="captcha-img">
                                    <button type="button" id="refreshCaptchaBtn" class="btn btn-outline-secondary btn-sm">Muat Ulang</button>
                                </div>
                                <input type="text" id="captcha" name="captcha" class="form-control py-2 text-uppercase" placeholder="Masukkan 6 karakter di atas" required maxlength="6" autocomplete="off">
                                <div class="form-text small">Tidak peka huruf besar/kecil. Kode berlaku 5 menit &amp; sekali pakai.</div>
                            </div>

                            <button type="submit" class="btn btn-gold w-100 py-2 shadow-sm">Masuk Sistem</button>
                        </form>

                        <div class="text-center mt-4">
                            <a href="{{ route('user.index') }}" class="text-decoration-none small text-muted">&larr; Kembali ke Beranda Publik</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            var btn = document.getElementById('refreshCaptchaBtn');
            var img = document.getElementById('captchaImg');
            if (btn && img) {
                btn.addEventListener('click', function () {
                    img.src = "{{ route('captcha.image') }}?t=" + Date.now();
                });
            }
        })();
    </script>
</body>
</html>
