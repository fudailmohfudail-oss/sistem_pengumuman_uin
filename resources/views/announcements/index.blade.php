<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pengumuman Resmi &mdash; UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body>
    @include('partials.public-masthead')

    @php
        $currentSearch   = $search ?? '';
        $currentCategory = $category ?? '';
        $categories      = [
            ''              => ['label' => 'Semua', 'desc' => 'Seluruh pengumuman resmi'],
            'Akademik'      => ['label' => 'Akademik', 'desc' => 'Perkuliahan, jadwal & kalender'],
            'Kemahasiswaan' => ['label' => 'Kemahasiswaan', 'desc' => 'Kegiatan, organisasi & layanan'],
            'Beasiswa'      => ['label' => 'Beasiswa', 'desc' => 'Bantuan pendidikan & seleksi'],
            'Umum'          => ['label' => 'Umum', 'desc' => 'Surat edaran & informasi kampus'],
        ];
    @endphp

    <main class="site-main">
        <section class="gazette-header">
            <div class="container">
                <div class="row align-items-end gy-3">
                    <div class="col-lg-8">
                        <span class="kicker">Lembaran Informasi &amp; Surat Edaran</span>
                        <h1 class="gazette-heading">Pengumuman Resmi</h1>
                        <p class="gazette-lead">
                            Publikasi resmi akademik, kemahasiswaan, beasiswa, dan surat edaran untuk seluruh sivitas akademika UIN Datokarama Palu.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <span class="text-xs-mono text-muted-ink">
                            Menampilkan {{ $announcements->total() }} dokumen terpublikasi
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section class="filter-bar" aria-label="Filter dan Pencarian">
            <div class="container">
                <div class="row align-items-center gy-3">
                    <div class="col-lg-7">
                        <nav class="filter-tabs" aria-label="Kategori Pengumuman">
                            @foreach($categories as $key => $meta)
                                @php
                                    $tabParams = array_filter([
                                        'category' => $key !== '' ? $key : null,
                                        'search'   => $currentSearch !== '' ? $currentSearch : null,
                                    ]);
                                @endphp
                                <a
                                    href="{{ route('user.index', $tabParams) }}"
                                    class="filter-tab {{ $currentCategory === $key ? 'is-active' : '' }}"
                                    @if($currentCategory === $key) aria-current="page" @endif
                                >
                                    {{ $meta['label'] }}
                                </a>
                            @endforeach
                        </nav>
                    </div>
                    <div class="col-lg-5">
                        <form action="{{ route('user.index') }}" method="GET" class="search-inline" role="search">
                            @if($currentCategory !== '')
                                <input type="hidden" name="category" value="{{ $currentCategory }}">
                            @endif
                            <div class="search-input-wrap">
                                <svg class="search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                </svg>
                                <label for="publicSearch" class="visually-hidden">Cari pengumuman atau nomor surat</label>
                                <input
                                    type="search"
                                    id="publicSearch"
                                    name="search"
                                    class="form-control form-control-sm"
                                    placeholder="Cari judul atau nomor surat..."
                                    value="{{ $currentSearch }}"
                                    maxlength="100"
                                >
                            </div>
                            <button type="submit" class="btn-pine btn-compact">Cari</button>
                            @if($currentSearch !== '' || $currentCategory !== '')
                                <a href="{{ route('user.index') }}" class="btn-outline-pine btn-compact" title="Reset filter">Reset</a>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <div class="container py-4 py-md-5">
            @if(session('success'))
                <div class="notice notice-success alert alert-dismissible fade show mb-4" role="alert">
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="notice notice-warning alert alert-dismissible fade show mb-4" role="alert">
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @elseif(request('session_notice') === 'timeout')
                <div class="notice notice-warning alert alert-dismissible fade show mb-4" role="alert">
                    <div>Sesi admin berakhir otomatis karena tidak ada aktivitas selama 15 menit. Gunakan menu <strong>Portal Admin</strong> untuk masuk kembali.</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="ledger-sheet">
                        @forelse($announcements as $item)
                            <article class="ledger-item {{ $item->is_priority ? 'is-priority' : '' }}">
                                <div class="ledger-meta">
                                    <div class="ledger-meta-left">
                                        @if($item->is_priority)
                                            <span class="tag-priority">Prioritas</span>
                                        @endif
                                        <span class="tag-category">{{ $item->category }}</span>
                                        @if($item->document_number)
                                            <span class="ledger-docnum">{{ $item->document_number }}</span>
                                        @endif
                                    </div>
                                    <time class="ledger-date" datetime="{{ $item->created_at->toIso8601String() }}">
                                        {{ $item->created_at->format('d M Y · H:i') }} WITA
                                    </time>
                                </div>

                                <h2 class="ledger-title">
                                    <a href="{{ route('user.show', $item->id) }}">{{ $item->title }}</a>
                                </h2>

                                <p class="ledger-excerpt">{{ $item->content }}</p>

                                <div class="ledger-foot">
                                    <div class="d-flex align-items-center flex-wrap gap-3">
                                        <span>{{ $item->publisher ?? 'UIN Datokarama Palu' }}</span>
                                        @if($item->file_pdf)
                                            <span class="d-inline-flex align-items-center gap-1 text-xs-mono">
                                                <svg class="icon-svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                                                </svg>
                                                Lampiran PDF
                                            </span>
                                        @endif
                                    </div>
                                    <a href="{{ route('user.show', $item->id) }}" class="ledger-readmore">
                                        <span>Baca selengkapnya</span>
                                        <svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                                        </svg>
                                    </a>
                                </div>
                            </article>
                        @empty
                            <div class="empty-state">
                                <div class="empty-state-icon" aria-hidden="true">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                    </svg>
                                </div>
                                <h2 class="font-serif h5 fw-semibold mb-1">Tidak Ada Pengumuman Ditemukan</h2>
                                <p class="text-muted-ink small mb-3">
                                    @if($currentSearch !== '' || $currentCategory !== '')
                                        Belum ada dokumen yang cocok dengan filter atau kata kunci pencarian Anda.
                                    @else
                                        Belum ada pengumuman yang dipublikasikan saat ini.
                                    @endif
                                </p>
                                @if($currentSearch !== '' || $currentCategory !== '')
                                    <a href="{{ route('user.index') }}" class="btn-outline-pine btn-compact">Tampilkan Semua</a>
                                @endif
                            </div>
                        @endforelse
                    </div>

                    @if($announcements->hasPages())
                        <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="text-xs-mono text-muted-ink">
                                Halaman {{ $announcements->currentPage() }} dari {{ $announcements->lastPage() }}
                            </span>
                            <div>
                                {{ $announcements->onEachSide(1)->links('pagination::bootstrap-5') }}
                            </div>
                        </div>
                    @endif
                </div>

                <aside class="col-lg-4" aria-label="Informasi Tambahan">
                    <div class="sidebar-sticky">
                        <div class="panel-box">
                            <div class="panel-box-header">
                                <h2 class="panel-box-title">Kanal Informasi</h2>
                            </div>
                            <div class="panel-box-body py-1">
                                <ul class="channel-list">
                                    @foreach($categories as $key => $meta)
                                        @if($key !== '')
                                            <li>
                                                <a href="{{ route('user.index', ['category' => $key]) }}" class="channel-link {{ $currentCategory === $key ? 'is-active' : '' }}">
                                                    <span>
                                                        {{ $meta['label'] }}
                                                        <span class="channel-desc">{{ $meta['desc'] }}</span>
                                                    </span>
                                                    <svg class="icon-svg text-muted-ink" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <polyline points="9 18 15 12 9 6"/>
                                                    </svg>
                                                </a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        </div>

                        <div class="panel-box">
                            <div class="panel-box-header">
                                <h2 class="panel-box-title">Keaslian Dokumen</h2>
                            </div>
                            <div class="panel-box-body">
                                <p class="small text-secondary-ink mb-2">
                                    Setiap lampiran PDF resmi dilengkapi sidik jari kriptografis <span class="code-inline">SHA-256</span> pada halaman detail untuk memverifikasi bahwa berkas tidak mengalami perubahan.
                                </p>
                                <p class="small text-muted-ink mb-0">
                                    Dokumen dipublikasikan langsung oleh administrator dan perwakilan unit/kategori resmi UIN Datokarama Palu.
                                </p>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    @include('partials.public-footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>
