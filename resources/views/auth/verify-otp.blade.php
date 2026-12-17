<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP &mdash; UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body class="theme-auth">
    <div class="auth-shell">
        @include('partials.auth-aside')

        <main class="auth-main">
            <div class="auth-card">
                <span class="kicker">Verifikasi Dua Langkah</span>
                <h2 class="auth-heading">Masukkan Kode OTP</h2>
                <p class="auth-sub">
                    Kode 6 digit telah dikirim ke <strong class="text-dark">{{ $maskedEmail }}</strong>. Berlaku 5 menit (maksimal 5 percobaan).
                </p>

                @if(!empty($demoOtp))
                    <div class="notice notice-warning mb-3" role="alert">
                        <div>
                            <strong class="d-block small">Mode Demo Lokal</strong>
                            <span class="small">Kode OTP aktif:</span>
                            <span class="code-inline fw-semibold ms-1">{{ $demoOtp }}</span>
                            <div class="form-hint">Set <span class="code-inline">OTP_DEMO_MODE=false</span> di produksi.</div>
                        </div>
                    </div>
                @endif

                @if(session('info'))
                    <div class="notice notice-info mb-3" role="alert">
                        <div>{{ session('info') }}</div>
                    </div>
                @endif

                @if(session('error'))
                    <div class="notice notice-danger mb-3" role="alert">
                        <div>{{ session('error') }}</div>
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

                <form action="{{ route('admin.otp.verify') }}" method="POST" autocomplete="off">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label-editorial" for="otp">Kode OTP (6 Angka)</label>
                        <input type="text" id="otp" name="otp" class="form-control otp-input" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required autofocus>
                    </div>
                    <button type="submit" class="btn-pine w-100">Verifikasi &amp; Lanjutkan</button>
                </form>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4 pt-3 border-top">
                    <form action="{{ route('admin.otp.resend') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn-outline-pine btn-compact">Kirim Ulang OTP</button>
                    </form>

                    <form action="{{ route('admin.otp.cancel') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="link-danger-plain">Batal &amp; Kembali</button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>
