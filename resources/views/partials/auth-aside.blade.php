<aside class="auth-aside" aria-label="Identitas Institusi">
    <div>
        <a href="{{ route('user.index') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none text-white">
            @include('partials.brand-mark', ['variant' => 'light', 'size' => 34])
            <span>
                <span class="admin-brand-title">UIN Datokarama Palu</span>
                <span class="admin-brand-sub">Papan Pengumuman Resmi</span>
            </span>
        </a>
    </div>

    <div class="auth-aside-body">
        <div class="auth-aside-rule" aria-hidden="true"></div>
        <h1 class="auth-aside-title">Sistem Publikasi &amp; Surat Edaran Resmi</h1>
        <p class="auth-aside-desc">
            Akses terbatas bagi Super Admin dan perwakilan kanal informasi resmi Universitas Islam Negeri Datokarama Palu.
        </p>
    </div>

    <div class="auth-aside-foot">
        UIN DATOKARAMA PALU &middot; SULAWESI TENGAH
    </div>
</aside>
