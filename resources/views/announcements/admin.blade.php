<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - UIN Datokarama Palu</title>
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
        .navbar-uin { background-color: var(--uin-green); border-bottom: 3px solid var(--uin-green-dark); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.04); }
        .stat-card { border-left: 4px solid var(--uin-green); }
        .btn-uin { background-color: var(--uin-green); color: #ffffff; font-weight: 600; }
        .btn-uin:hover { background-color: var(--uin-green-dark); color: #ffffff; }
        .badge-category { background-color: var(--uin-green-light); color: var(--uin-green); font-weight: 600; border: 1px solid var(--uin-border); }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-uin shadow-sm">
        <div class="container py-2">
            <a class="navbar-brand fw-bold fs-6 text-white" href="{{ route('admin.index') }}">
                UIN DATOKARAMA PALU <span class="fw-normal text-white-50">| Panel Administrator</span>
            </a>
            <div class="ms-auto d-flex flex-wrap gap-2 align-items-center">
                @if(session('admin_role') === 'category')
                    <span class="badge bg-light text-success px-3 py-2 rounded-pill">Perwakilan: {{ session('admin_category') }}</span>
                @else
                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Super Admin</span>
                @endif
                @if(session('admin_role') === 'super')
                    <a href="{{ route('admin.logs.index') }}" class="btn btn-outline-warning btn-sm px-3 rounded-pill fw-semibold">Log Aktivitas</a>
                @endif
                <a href="{{ route('user.index') }}" class="btn btn-outline-light btn-sm px-3 rounded-pill" target="_blank" rel="noopener noreferrer">Lihat Web Publik &nearr;</a>
                <form action="{{ route('admin.logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm px-3 rounded-pill fw-semibold">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4 rounded-3 shadow-sm" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger rounded-3 shadow-sm mb-4">
                <ul class="mb-0 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white">
                    <div class="card-body p-2">
                        <span class="text-muted small fw-semibold">Total Informasi</span>
                        <h2 class="fw-bold text-dark mt-1 mb-0">{{ $totalPengumuman }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white" style="border-left-color: #198754;">
                    <div class="card-body p-2">
                        <span class="text-muted small fw-semibold">Dipublikasikan</span>
                        <h2 class="fw-bold text-success mt-1 mb-0">{{ $totalPublished }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white" style="border-left-color: #ffc107;">
                    <div class="card-body p-2">
                        <span class="text-muted small fw-semibold">Arsip Draft</span>
                        <h2 class="fw-bold text-warning mt-1 mb-0">{{ $totalDraft }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white" style="border-left-color: #dc3545;">
                    <div class="card-body p-2">
                        <span class="text-muted small fw-semibold">Prioritas Utama</span>
                        <h2 class="fw-bold text-danger mt-1 mb-0">{{ $totalPrioritas }}</h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card p-3">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3 text-dark fs-6">Tambah Dokumen / Informasi</h5>
                        <form action="{{ route('admin.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">Judul Pengumuman</label>
                                <input type="text" name="title" class="form-control" placeholder="Contoh: Surat Edaran Perkuliahan" value="{{ old('title') }}" required maxlength="255">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">Nomor Surat (Opsional)</label>
                                <input type="text" name="document_number" class="form-control" placeholder="Contoh: B-123/UIN.03/..." value="{{ old('document_number') }}" maxlength="120">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">Instansi Penerbit (Opsional)</label>
                                <input type="text" name="publisher" class="form-control" placeholder="Contoh: Fakultas Tarbiyah" value="{{ old('publisher') }}" maxlength="150">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">Tautan Referensi Eksternal (Opsional)</label>
                                <input type="url" name="reference_url" class="form-control" placeholder="https://uindatokarama.ac.id/..." value="{{ old('reference_url') }}" maxlength="500">
                                <div class="form-text small">Hanya URL publik http/https (dilindungi Anti-SSRF).</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">Unggah Dokumen PDF (Opsional)</label>
                                <input type="file" name="file_pdf" class="form-control" accept=".pdf,application/pdf">
                                <div class="form-text small">PDF asli terverifikasi Magic Bytes &amp; SHA-256, maks 5MB.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">Kategori</label>
                                @if(session('admin_role') === 'category')
                                    <input type="text" class="form-control" value="{{ session('admin_category') }}" readonly>
                                @else
                                <select name="category" class="form-select" required>
                                    <option value="Akademik" {{ old('category') === 'Akademik' ? 'selected' : '' }}>Akademik</option>
                                    <option value="Kemahasiswaan" {{ old('category') === 'Kemahasiswaan' ? 'selected' : '' }}>Kemahasiswaan</option>
                                    <option value="Beasiswa" {{ old('category') === 'Beasiswa' ? 'selected' : '' }}>Beasiswa</option>
                                    <option value="Umum" {{ old('category') === 'Umum' ? 'selected' : '' }}>Umum</option>
                                </select>
                                @endif
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">Status Publikasi</label>
                                <select name="status" class="form-select" required>
                                    <option value="published" {{ old('status') === 'published' ? 'selected' : '' }}>Publikasikan</option>
                                    <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Simpan sebagai Draft</option>
                                </select>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" name="is_priority" class="form-check-input" id="isPriority" {{ old('is_priority') ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold text-danger" for="isPriority">Tandai sebagai Pengumuman Penting</label>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">Isi Ringkas / Keterangan</label>
                                <textarea name="content" class="form-control" rows="4" placeholder="Tulis isi pengumuman..." required>{{ old('content') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-uin w-100 py-2 shadow-sm rounded-pill">Simpan Data</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card p-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <h5 class="card-title fw-bold text-dark m-0 fs-6">Kelola Daftar Informasi</h5>
                            <form action="{{ route('admin.index') }}" method="GET" class="d-flex gap-1">
                                <input type="text" name="search" class="form-control form-control-sm rounded-pill px-3" placeholder="Cari..." value="{{ $search ?? '' }}">
                                <button type="submit" class="btn btn-sm btn-uin rounded-pill px-3">Cari</button>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Judul &amp; Nomor Surat</th>
                                        <th>Status / Berkas</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($announcements as $item)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark">
                                                @if($item->is_priority) <span class="badge bg-danger">PENTING</span> @endif
                                                {{ $item->title }}
                                            </div>
                                            <span class="text-muted">Nomor: {{ $item->document_number ?? '-' }} | Kategori: {{ $item->category }}</span>
                                        </td>
                                        <td>
                                            <div>{{ ucfirst($item->status) }}</div>
                                            @if($item->file_pdf)
                                                <a href="{{ route('user.document', $item->id) }}" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none fw-semibold">Lihat PDF</a>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-1">
                                                <a href="{{ route('admin.edit', $item->id) }}" class="btn btn-warning btn-sm text-white px-2 py-0" style="font-size: 12px;">Edit</a>
                                                <form action="{{ route('admin.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus data ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm px-2 py-0" style="font-size: 12px;">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">Belum ada data tersedia.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            {{ $announcements->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @include('partials.session-guard')
</body>
</html>
