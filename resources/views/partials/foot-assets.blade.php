@php
    $bsJsFull = public_path('vendor/bootstrap/bootstrap.bundle.min.js');
    $bsJsVer  = is_file($bsJsFull) ? substr((string) md5_file($bsJsFull), 0, 8) : '539';
@endphp
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}?v={{ $bsJsVer }}" defer></script>
