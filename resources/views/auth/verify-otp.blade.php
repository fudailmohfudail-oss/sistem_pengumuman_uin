<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP (2FA) - UIN Datokarama Palu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gold: #c59b27;
            --dark-gold: #9a7619;
        }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #0f172a, #1e293b); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px 0; }
        .card-otp { border: none; border-radius: 12px; box-shadow: 0 15px 35px rgba(0,0,0,0.3); border-top: 4px solid var(--primary-gold); }
        .btn-gold { background-color: var(--primary-gold); color: #ffffff; font-weight: 600; }
        .btn-gold:hover { background-color: var(--dark-gold); color: #ffffff; }
        .otp-input { letter-spacing: 0.5rem; font-size: 1.5rem; font-weight: 700; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card card-otp p-4 bg-white">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <span class="badge rounded-pill text-bg-success mb-2 px-3 py-1">Verifikasi 2 Langkah (2FA OTP • Super Admin)</span>
                            <h4 class="fw-bold text-dark mb-1">Masukkan Kode OTP</h4>
                            <p class="text-muted small mb-0">
                                Kode 6 digit telah dikirim ke <strong>{{ $maskedEmail }}</strong>.<br>
                                Berlaku 5 menit (maksimal 5 percobaan).
                            </p>
                        </div>

                        @if(!empty($demoOtp))
                            <div class="alert alert-warning py-2 small text-center" role="alert">
                                <strong>Mode Demo Lokal (UAS):</strong> Kode OTP aktif Anda adalah
                                <span class="badge text-bg-dark fs-6 ms-1">{{ $demoOtp }}</span>
                                <div class="text-muted mt-1" style="font-size: 11px;">(Kode di database tersimpan dalam bentuk hash Bcrypt. Set <code>OTP_DEMO_MODE=false</code> di <code>.env</code> untuk produksi.)</div>
                            </div>
                        @endif

                        @if(session('info'))
                            <div class="alert alert-info py-2 small" role="alert">{{ session('info') }}</div>
                        @endif

                        @if(session('error'))
                            <div class="alert alert-danger py-2 small" role="alert">{{ session('error') }}</div>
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

                        <form action="{{ route('admin.otp.verify') }}" method="POST" autocomplete="off">
                            @csrf
                            <div class="mb-4">
                                <label class="form-label fw-semibold small text-secondary" for="otp">Kode OTP (6 Angka)</label>
                                <input type="text" id="otp" name="otp" class="form-control otp-input py-2" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required autofocus>
                            </div>
                            <button type="submit" class="btn btn-gold w-100 py-2 shadow-sm mb-2">Verifikasi &amp; Masuk Dashboard Super Admin</button>
                        </form>

                        <div class="d-flex justify-content-between align-items-center mt-3 gap-2">
                            <form action="{{ route('admin.otp.resend') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary btn-sm">Kirim Ulang OTP</button>
                            </form>

                            <form action="{{ route('admin.otp.cancel') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none">Batal &amp; Kembali</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
