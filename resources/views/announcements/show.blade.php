<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $announcement->title }} &mdash; UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body>
    @include('partials.public-masthead', ['showBack' => true])

    <main class="site-main">
        <div class="breadcrumb-bar">
            <div class="container">
                <a href="{{ route('user.index') }}">Beranda</a>
                <span class="breadcrumb-sep">/</span>
                <a href="{{ route('user.index', ['category' => $announcement->category]) }}">{{ $announcement->category }}</a>
                <span class="breadcrumb-sep">/</span>
                <span class="text-dark">Detail Pengumuman</span>
            </div>
        </div>

        <div class="container py-4 py-md-5">
            <article class="article-sheet">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    @if($announcement->is_priority)
                        <span class="tag-priority">Prioritas</span>
                    @endif
                    <span class="tag-category">{{ $announcement->category }}</span>
                </div>

                <h1 class="article-title">{{ $announcement->title }}</h1>

                <div class="memo-grid">
                    <div class="memo-cell">
                        <span class="memo-label">Nomor Surat</span>
                        <span class="memo-value font-mono-code">{{ $announcement->document_number ?? '—' }}</span>
                    </div>
                    <div class="memo-cell">
                        <span class="memo-label">Instansi Penerbit</span>
                        <span class="memo-value">{{ $announcement->publisher ?? 'UIN Datokarama Palu' }}</span>
                    </div>
                    <div class="memo-cell">
                        <span class="memo-label">Tanggal Terbit</span>
                        <span class="memo-value">{{ $announcement->created_at->format('d F Y, H:i') }} WITA</span>
                    </div>
                    <div class="memo-cell">
                        <span class="memo-label">Kategori</span>
                        <span class="memo-value">{{ $announcement->category }}</span>
                    </div>
                </div>

                <div class="article-body">{{ $announcement->content }}</div>

                @if($announcement->reference_url && \App\Services\SsrfProtectionService::isSafeDisplayUrl($announcement->reference_url))
                    <div class="ref-callout">
                        <div class="min-w-0">
                            <span class="memo-label">Tautan Referensi Resmi</span>
                            <div class="ref-url">{{ $announcement->reference_url }}</div>
                        </div>
                        <a href="{{ $announcement->reference_url }}" target="_blank" rel="noopener noreferrer nofollow" class="btn-outline-pine btn-compact">
                            <span>Buka Tautan</span>
                            <svg class="icon-svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M7 17L17 7"/><path d="M7 7h10v10"/>
                            </svg>
                        </a>
                    </div>
                @endif

                @if($announcement->file_pdf)
                    <section class="attachment-box" aria-label="Lampiran Dokumen PDF">
                        <div class="attachment-head">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex align-items-center gap-2 fw-semibold text-dark small">
                                    <svg class="icon-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                                    </svg>
                                    <span>Lampiran Dokumen Resmi (PDF)</span>
                                </div>
                                @if($announcement->file_hash)
                                    <div class="hash-strip" title="Hash SHA-256 untuk verifikasi integritas berkas">
                                        SHA-256: {{ $announcement->file_hash }}
                                    </div>
                                @endif
                            </div>
                            <a href="{{ route('user.document', ['id' => $announcement->id, 'download' => 1]) }}" class="btn-pine btn-compact">
                                <svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                                <span>Unduh PDF</span>
                            </a>
                        </div>
                        <iframe src="{{ route('user.document', $announcement->id) }}" class="pdf-preview-frame" title="Pratinjau Dokumen PDF"></iframe>
                    </section>
                @endif

                <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <a href="{{ route('user.index') }}" class="auth-back-link">
                        <svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
                        </svg>
                        <span>Kembali ke daftar pengumuman</span>
                    </a>
                    <span class="text-xs-mono text-muted-ink">ID Dokumen #{{ $announcement->id }}</span>
                </div>
            </article>
        </div>
    </main>

    @include('partials.public-footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>
