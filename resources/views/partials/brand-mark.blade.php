@php
    $isLight = ($variant ?? 'dark') === 'light';
    $dim     = (int) ($size ?? 34);
    $bg      = $isLight ? '#16442c' : '#0f3320';
    $stroke  = $isLight ? '#e3d7b8' : '#c9a959';
    $inner   = '#ffffff';
@endphp
<span class="brand-mark" aria-hidden="true">
    <svg width="{{ $dim }}" height="{{ $dim }}" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="0.75" y="0.75" width="34.5" height="34.5" rx="3.25" fill="{{ $bg }}" stroke="{{ $stroke }}" stroke-width="1.25"/>
        <rect x="11.5" y="11.5" width="13" height="13" stroke="{{ $stroke }}" stroke-width="1.25"/>
        <rect x="11.5" y="11.5" width="13" height="13" transform="rotate(45 18 18)" stroke="{{ $inner }}" stroke-width="1.25"/>
        <circle cx="18" cy="18" r="2.2" fill="{{ $stroke }}"/>
    </svg>
</span>
