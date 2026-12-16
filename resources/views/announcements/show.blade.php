<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $announcement->title }} - UIN Datokarama Palu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gold: #c59b27;
            --light-gold: #fdfaf0;
            --accent-border: #f3e8c8;
        }
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .navbar { background: #ffffff !important; border-bottom: 2px solid var(--accent-border); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.04); }
        .badge-category { background-color: var(--light-gold); color: #9a7619; font-weight: 600; border: 1px solid var(--accent-border); }
        .btn-gold { background-color: var(--primary-gold); color: #ffffff; font-weight: 600; }
        .btn-gold:hover { background-color: #9a7619; color: #ffffff; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
        <div class="container py-2">
            <a class="navbar-brand fw-bold text-dark fs-5" href="{{ route('user.index') }}">
                <span style="color: var(--primary-gold);">UIN DATOKARAMA</span> PALU
            </a>
            <a href="{{ route('user.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Kembali ke Beranda</a>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card p-4 p-md-5 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge badge-category px-3 py-2 rounded-pill">{{ $announcement->category }}</span>
                        <span class="text-muted small fw-medium">{{ $announcement->created_at->format('d M Y, H:i') }} WITA</span>
                    </div>

                    <h1 class="fw-bold text-dark mb-3">{{ $announcement->title }}</h1>

                    @if($announcement->document_number || $announcement->publisher)
                        <div class="alert alert-light border small py-2 px-3 mb-4 rounded-3 text-secondary">
                            <strong>Nomor Surat:</strong> {{ $announcement->document_number ?? '-' }} &bull;
                            <strong>Instansi Penerbit:</strong> {{ $announcement->publisher ?? 'UIN Datokarama Palu' }}
                        </div>
                    @endif

                    <hr class="my-3 text-muted opacity-25">

                    <div class="text-secondary fs-6 mb-4" style="white-space: pre-line; line-height: 1.8;">
                        {{ $announcement->content }}
                    </div>

                    @if($announcement->reference_url)
                        <div class="alert alert-light border rounded-3 small mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <strong class="text-dark">Tautan Referensi Resmi:</strong>
                                <span class="text-muted">{{ $announcement->reference_url }}</span>
                            </div>
                            <a href="{{ $announcement->reference_url }}" target="_blank" rel="noopener noreferrer nofollow" class="btn btn-outline-dark btn-sm rounded-pill px-3">Buka Tautan &nearr;</a>
                        </div>
                    @endif

                    @if($announcement->file_pdf)
                        <div class="p-4 bg-light rounded-4 border d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                            <div>
                                <h6 class="fw-bold mb-1 text-dark">Lampiran Dokumen Resmi (PDF)</h6>
                                <p class="text-muted small mb-1">Dokumen dapat diunduh atau dilihat langsung melalui pratinjau di bawah.</p>
                                @if($announcement->file_hash)
                                    <div class="text-muted" style="font-size: 11px;">Integritas SHA-256: <code>{{ $announcement->file_hash }}</code></div>
                                @endif
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('user.document', ['id' => $announcement->id, 'download' => 1]) }}" class="btn btn-gold btn-sm px-3">Unduh PDF</a>
                            </div>
                        </div>

                        <div class="card border shadow-sm overflow-hidden">
                            <div class="card-header bg-dark text-white fw-semibold small">Pratinjau Dokumen</div>
                            <div class="card-body p-0">
                                <iframe src="{{ route('user.document', $announcement->id) }}" width="100%" height="600px" style="border: none;"></iframe>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</body>
</html>
