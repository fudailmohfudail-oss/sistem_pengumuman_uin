<div class="utility-strip">
    <div class="container d-flex align-items-center justify-content-between gap-2">
        <span>Universitas Islam Negeri Datokarama Palu</span>
        <span class="utility-right">Portal Resmi Informasi &amp; Surat Edaran</span>
    </div>
</div>

<header class="masthead">
    <div class="container">
        <div class="masthead-inner">
            <a class="masthead-brand" href="{{ route('user.index') }}">
                @include('partials.brand-mark', ['variant' => 'dark', 'size' => 36])
                <span>
                    <span class="masthead-title">UIN Datokarama Palu</span>
                    <span class="masthead-sub">Papan Pengumuman Resmi</span>
                </span>
            </a>

            <div class="d-flex align-items-center gap-2">
                @if(!empty($showBack))
                    <a href="{{ route('user.index') }}" class="btn-outline-pine btn-compact">
                        <svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
                        </svg>
                        <span>Beranda</span>
                    </a>
                @else
                    <a href="{{ route('admin.login') }}" class="btn-outline-pine btn-compact">
                        <svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span>Portal Admin</span>
                    </a>
                @endif
            </div>
        </div>
    </div>
</header>
