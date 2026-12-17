<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 &mdash; Halaman Tidak Ditemukan &mdash; UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body class="theme-error">
    <main class="error-sheet">
        <div class="mb-3">
            @include('partials.brand-mark', ['variant' => 'dark', 'size' => 36])
        </div>
        <div class="error-code">404</div>
        <div class="error-rule" aria-hidden="true"></div>
        <h1 class="error-title">Halaman Tidak Ditemukan</h1>
        <p class="error-desc">Informasi atau halaman yang Anda cari tidak ditemukan atau sudah dihapus.</p>
        <a href="{{ route('user.index') }}" class="btn-pine">Kembali ke Beranda</a>
    </main>
</body>
</html>
