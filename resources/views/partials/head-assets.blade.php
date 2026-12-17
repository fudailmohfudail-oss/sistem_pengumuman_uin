@php
    $bsCssVer  = file_exists(public_path('vendor/bootstrap/bootstrap.min.css')) ? filemtime(public_path('vendor/bootstrap/bootstrap.min.css')) : '5.3.9';
    $fontsVer  = file_exists(public_path('css/fonts.css')) ? filemtime(public_path('css/fonts.css')) : '1';
    $themeVer  = file_exists(public_path('css/app-theme.css')) ? filemtime(public_path('css/app-theme.css')) : '1';
@endphp
<link href="{{ asset('css/fonts.css') }}?v={{ $fontsVer }}" rel="stylesheet">
<link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}?v={{ $bsCssVer }}" rel="stylesheet">
<link href="{{ asset('css/app-theme.css') }}?v={{ $themeVer }}" rel="stylesheet">
