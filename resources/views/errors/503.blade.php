<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>503 &mdash; Layanan Sedang Pemeliharaan &mdash; UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body class="theme-error">
    <main class="error-sheet">
        <div class="mb-3">
            @include('partials.brand-mark', ['variant' => 'dark', 'size' => 36])
        </div>
        <div class="error-code">503</div>
        <div class="error-rule" aria-hidden="true"></div>
        <h1 class="error-title">Layanan Sedang Pemeliharaan</h1>
        <p class="error-desc">Sistem sedang dalam pemeliharaan singkat. Silakan muat ulang beberapa saat lagi.</p>
        <a href="{{ route('user.index') }}" class="btn-pine">Kembali ke Beranda</a>
    </main>
</body>
</html>
