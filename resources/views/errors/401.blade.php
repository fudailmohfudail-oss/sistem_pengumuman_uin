<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>401 &mdash; Autentikasi Diperlukan &mdash; UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body class="theme-error">
    <main class="error-sheet">
        <div class="mb-3">
            @include('partials.brand-mark', ['variant' => 'dark', 'size' => 36])
        </div>
        <div class="error-code">401</div>
        <div class="error-rule" aria-hidden="true"></div>
        <h1 class="error-title">Autentikasi Diperlukan</h1>
        <p class="error-desc">Anda harus masuk terlebih dahulu untuk mengakses halaman ini.</p>
        <a href="{{ route('admin.login') }}" class="btn-pine">Masuk Administrator</a>
    </main>
</body>
</html>
