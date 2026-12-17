@php
    $activeTab = $activeTab ?? 'announcements';
@endphp
<header>
    <nav class="navbar navbar-expand-lg admin-topbar" aria-label="Navigasi Administrator">
        <div class="container py-1">
            <a class="navbar-brand" href="{{ route('admin.index') }}">
                @include('partials.brand-mark', ['variant' => 'light', 'size' => 32])
                <span>
                    <span class="admin-brand-title">UIN Datokarama Palu</span>
                    <span class="admin-brand-sub">Panel Administrator</span>
                </span>
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#adminTopbarNav"
                aria-controls="adminTopbarNav"
                aria-expanded="false"
                aria-label="Buka menu navigasi"
            >
                <svg class="icon-svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>

            <div class="collapse navbar-collapse" id="adminTopbarNav">
                <div class="ms-auto d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-2 pt-3 pt-lg-0 pb-2 pb-lg-0">
                    @if(session('admin_role') === 'category')
                        <span class="role-chip">Perwakilan &middot; {{ session('admin_category') }}</span>
                    @else
                        <span class="role-chip">Super Admin</span>
                    @endif

                    <a href="{{ route('user.index') }}" class="btn-topbar-ghost" target="_blank" rel="noopener noreferrer">
                        <span>Web Publik</span>
                        <svg class="icon-svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M7 17L17 7"/><path d="M7 7h10v10"/>
                        </svg>
                    </a>

                    <form action="{{ route('admin.logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn-topbar-logout">
                            <svg class="icon-svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <div class="admin-subnav">
        <div class="container">
            <nav class="admin-subnav-links" aria-label="Menu Panel">
                <a href="{{ route('admin.index') }}" class="admin-subnav-link {{ $activeTab === 'announcements' ? 'is-active' : '' }}">
                    <svg class="icon-svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                    </svg>
                    <span>Kelola Pengumuman</span>
                </a>

                @if(session('admin_role') === 'super')
                    <a href="{{ route('admin.logs.index') }}" class="admin-subnav-link {{ $activeTab === 'logs' ? 'is-active' : '' }}">
                        <svg class="icon-svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                        <span>Log Aktivitas &amp; Akun</span>
                    </a>
                @endif
            </nav>
        </div>
    </div>
</header>
