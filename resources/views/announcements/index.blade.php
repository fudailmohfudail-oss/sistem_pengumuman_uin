<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pengumuman Resmi - UIN Datokarama Palu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --uin-green: #0b4619;
            --uin-green-dark: #073111;
            --uin-green-light: #e8f5e9;
            --uin-border: #c8e6c9;
        }
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .navbar { background: #ffffff !important; border-bottom: 2px solid #e2e8f0; }
        .hero-section { background: linear-gradient(135deg, var(--uin-green-dark), var(--uin-green)); color: white; padding: 60px 0; border-bottom: 4px solid #a37000; margin-bottom: 40px; }
        .card-announcement { border: none; border-radius: 12px; background: #ffffff; transition: transform 0.2s ease, box-shadow 0.2s ease; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.04); border-left: 4px solid #cbd5e1; }
        .card-announcement:hover { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08); }
        .border-priority { border-left-color: var(--uin-green) !important; background-color: var(--uin-green-light); }
        .badge-category { background-color: var(--uin-green-light); color: var(--uin-green); font-weight: 600; border: 1px solid var(--uin-border); }
        .btn-uin { background-color: #0d6efd; color: #ffffff; font-weight: 600; }
        .btn-uin:hover { background-color: #0b5ed7; color: #ffffff; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light sticky-top shadow-sm">
        <div class="container py-2">
            <a class="navbar-brand fw-bold text-dark fs-5 d-flex align-items-center gap-2" href="{{ route('user.index') }}">
                <span style="color: var(--uin-green);">UIN DATOKARAMA</span> <span class="text-secondary fw-normal fs-6">| Papan Informasi</span>
            </a>
            <div class="ms-auto">
                <a href="{{ route('admin.login') }}" class="btn btn-outline-dark btn-sm px-4 rounded-pill fw-semibold">Login Admin</a>
            </div>
        </div>
    </nav>

    <div class="hero-section text-center">
        <div class="container">
            <h1 class="fw-bold display-6 mb-2">Papan Pengumuman Resmi</h1>
            <p class="text-white-50 fs-6 mb-4">Pusat informasi akademik, surat edaran, dan pengumuman resmi civitas akademika UIN Datokarama Palu.</p>

            <div class="row justify-content-center">
                <div class="col-md-8">
                    <form action="{{ route('user.index') }}" method="GET" class="row g-2 justify-content-center">
                        <div class="col-md-5">
                            <input type="text" name="search" class="form-control rounded-pill px-3 py-2 border-0 shadow-sm" placeholder="Cari informasi atau nomor surat..." value="{{ $search ?? '' }}">
                        </div>
                        <div class="col-md-3">
                            <select name="category" class="form-select rounded-pill px-3 py-2 border-0 shadow-sm">
                                <option value="">Semua Kategori</option>
                                <option value="Akademik" {{ ($category ?? '') == 'Akademik' ? 'selected' : '' }}>Akademik</option>
                                <option value="Kemahasiswaan" {{ ($category ?? '') == 'Kemahasiswaan' ? 'selected' : '' }}>Kemahasiswaan</option>
                                <option value="Beasiswa" {{ ($category ?? '') == 'Beasiswa' ? 'selected' : '' }}>Beasiswa</option>
                                <option value="Umum" {{ ($category ?? '') == 'Umum' ? 'selected' : '' }}>Umum</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-uin w-100 rounded-pill py-2 shadow-sm">Saring</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4 small" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-warning alert-dismissible fade show rounded-3 shadow-sm mb-4 small" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @elseif(request('session_notice') === 'timeout')
                    <div class="alert alert-warning alert-dismissible fade show rounded-3 shadow-sm mb-4 small" role="alert">
                        Sesi admin berakhir otomatis karena layar diam (tidak ada aktivitas) selama 15 menit. Silakan klik <strong>Login Admin</strong> untuk masuk kembali.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @forelse($announcements as $item)
                    <div class="card card-announcement p-4 mb-4 {{ $item->is_priority ? 'border-priority' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                @if($item->is_priority)
                                    <span class="badge bg-success text-white me-2 fw-bold">PENTING</span>
                                @endif
                                <span class="badge badge-category px-3 py-1 rounded-pill">{{ $item->category }}</span>
                            </div>
                            <small class="text-muted fw-medium">{{ $item->created_at->format('d M Y, H:i') }} WITA</small>
                        </div>
                        <h3 class="card-title fw-bold text-dark fs-4 mb-2">{{ $item->title }}</h3>
                        
                        @if($item->document_number)
                            <p class="text-muted small mb-2">Nomor Surat: {{ $item->document_number }} | Penerbit: {{ $item->publisher ?? 'UIN Datokarama Palu' }}</p>
                        @endif

                        <p class="card-text text-secondary mb-3 text-truncate">{{ $item->content }}</p>
                        <div>
                            <a href="{{ route('user.show', $item->id) }}" class="text-dark fw-bold text-decoration-none small">Baca Selengkapnya &rarr;</a>
                        </div>
                    </div>
                @empty
                    <div class="card card-announcement text-center py-5">
                        <div class="card-body">
                            <h5 class="fw-bold text-dark">Informasi Tidak Ditemukan</h5>
                            <p class="text-muted small mb-0">Belum ada pengumuman yang sesuai dengan pencarian Anda.</p>
                        </div>
                    </div>
                @endforelse

                <div class="d-flex justify-content-center mt-4">
                    {{ $announcements->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>

    <footer class="text-center py-4 bg-white border-top text-muted small">
        <p class="mb-0">&copy; 2026 Universitas Islam Negeri (UIN) Datokarama Palu. Hak Cipta Dilindungi.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
