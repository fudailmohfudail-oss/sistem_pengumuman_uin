<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 &mdash; Akses Ditolak &mdash; UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body class="theme-error">
    <main class="error-sheet">
        <div class="mb-3">
            @include('partials.brand-mark', ['variant' => 'dark', 'size' => 36])
        </div>
        <div class="error-code">403</div>
        <div class="error-rule" aria-hidden="true"></div>
        <h1 class="error-title">Akses Ditolak</h1>
        <p class="error-desc">Anda tidak memiliki hak akses untuk membuka halaman atau sumber daya ini.</p>
        <a href="{{ route('user.index') }}" class="btn-pine">Kembali ke Beranda</a>
    </main>
</body>
</html>
