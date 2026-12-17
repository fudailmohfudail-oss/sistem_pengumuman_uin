@php
    $bsJsVer = file_exists(public_path('vendor/bootstrap/bootstrap.bundle.min.js')) ? filemtime(public_path('vendor/bootstrap/bootstrap.bundle.min.js')) : '5.3.9';
@endphp
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}?v={{ $bsJsVer }}" defer></script>
