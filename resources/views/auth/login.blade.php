<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Administrator &mdash; UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body class="theme-auth">
    <div class="auth-shell">
        @include('partials.auth-aside')

        <main class="auth-main">
            <div class="auth-card">
                <span class="kicker">Portal Pengelola</span>
                <h2 class="auth-heading">Masuk Administrator</h2>
                <p class="auth-sub">Gunakan akun resmi yang terdaftar untuk mengelola pengumuman.</p>

                @php
                    $noticeMessages = [
                        'concurrent'       => 'Sesi Anda dihentikan otomatis karena akun ini login di perangkat atau browser lain.',
                        'logged_out'       => 'Sesi telah berakhir atau Anda sudah keluar. Silakan masuk kembali.',
                        'timeout'          => 'Sesi berakhir otomatis karena tidak ada aktivitas selama 15 menit.',
                        'expired'          => 'Masa berlaku sesi maksimal telah habis. Silakan masuk kembali.',
                        'hijack'           => 'Aktivitas sesi mencurigakan terdeteksi. Sesi Anda dihentikan demi keamanan.',
                        'password_changed' => 'Kata sandi akun Anda telah diperbarui. Silakan masuk menggunakan sandi baru.',
                    ];
                    $noticeCode = (string) request('session_notice', '');
                    $noticeText = $noticeMessages[$noticeCode] ?? null;
                @endphp

                @if(session('error'))
                    <div class="notice notice-danger alert alert-dismissible fade show mb-3" role="alert">
                        <div>{{ session('error') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @elseif($noticeText)
                    <div class="notice notice-warning alert alert-dismissible fade show mb-3" role="alert">
                        <div>{{ $noticeText }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @if(session('success'))
                    <div class="notice notice-success alert alert-dismissible fade show mb-3" role="alert">
                        <div>{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="notice notice-danger mb-3" role="alert">
                        <ul class="mb-0 ps-3 small">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.login.submit') }}" method="POST" autocomplete="off">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label-editorial" for="email">Email Administrator</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="nama@uin.ac.id" value="{{ old('email') }}" required maxlength="150" autofocus>
                    </div>

                    <div class="mb-3">
                        <label class="form-label-editorial" for="password">Kata Sandi</label>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan kata sandi" required maxlength="128">
                    </div>

                    <div class="mb-4">
                        <label class="form-label-editorial" for="captcha">Kode Verifikasi (CAPTCHA)</label>
                        <div class="captcha-row">
                            <img id="captchaImg" src="{{ route('captcha.image') }}" data-captcha-url="{{ route('captcha.image') }}" alt="Kode CAPTCHA" class="captcha-img">
                            <button type="button" id="refreshCaptchaBtn" class="btn-outline-pine btn-compact">
                                <svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                                </svg>
                                <span>Muat Ulang</span>
                            </button>
                        </div>
                        <input type="text" id="captcha" name="captcha" class="form-control font-mono-code text-uppercase" placeholder="Masukkan 6 karakter" required maxlength="6" autocomplete="off">
                        <div class="form-hint">Tidak peka huruf besar/kecil. Berlaku 5 menit dan sekali pakai.</div>
                    </div>

                    <button type="submit" class="btn-pine w-100">Masuk ke Panel Admin</button>
                </form>

                <div class="mt-4 pt-3 border-top text-center">
                    <a href="{{ route('user.index') }}" class="auth-back-link">
                        <svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
                        </svg>
                        <span>Kembali ke Beranda Publik</span>
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
    <script src="{{ asset('js/login.js') }}" defer></script>
</body>
</html>
