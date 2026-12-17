@php
    $assetVer = static function (string $relPath): string {
        $full = public_path($relPath);
        return is_file($full) ? substr((string) md5_file($full), 0, 8) : '1';
    };
@endphp
<link href="{{ asset('css/fonts.css') }}?v={{ $assetVer('css/fonts.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}?v={{ $assetVer('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('css/app-theme.css') }}?v={{ $assetVer('css/app-theme.css') }}" rel="stylesheet">
