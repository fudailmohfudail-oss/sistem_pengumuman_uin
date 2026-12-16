<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Dokumen &amp; Pengumuman - UIN Datokarama Palu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --uin-green: #0b4619;
            --uin-green-dark: #073111;
        }
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .navbar-uin { background-color: var(--uin-green); border-bottom: 3px solid var(--uin-green-dark); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.04); }
        .btn-uin { background-color: var(--uin-green); color: #ffffff; font-weight: 600; }
        .btn-uin:hover { background-color: var(--uin-green-dark); color: #ffffff; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-uin shadow-sm">
        <div class="container py-2">
            <a class="navbar-brand fw-bold fs-6 text-white" href="{{ route('admin.index') }}">
                UIN DATOKARAMA PALU <span class="fw-normal text-white-50">| Panel Administrator</span>
            </a>
            <div class="ms-auto">
                <a href="{{ route('admin.index') }}" class="btn btn-outline-light btn-sm px-3 rounded-pill">Batal</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                @if ($errors->any())
                    <div class="alert alert-danger rounded-3 shadow-sm mb-4">
                        <ul class="mb-0 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="card p-4 p-md-5">
                    <h4 class="fw-bold mb-4 text-dark fs-5">Edit Dokumen / Informasi</h4>

                    <form action="{{ route('admin.update', $announcement->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Judul Pengumuman</label>
                            <input type="text" name="title" class="form-control" value="{{ old('title', $announcement->title) }}" required maxlength="255">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Nomor Surat</label>
                            <input type="text" name="document_number" class="form-control" value="{{ old('document_number', $announcement->document_number) }}" maxlength="120">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Instansi Penerbit</label>
                            <input type="text" name="publisher" class="form-control" value="{{ old('publisher', $announcement->publisher) }}" maxlength="150">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Tautan Referensi Eksternal (Opsional)</label>
                            <input type="url" name="reference_url" class="form-control" value="{{ old('reference_url', $announcement->reference_url) }}" placeholder="https://uindatokarama.ac.id/..." maxlength="500">
                            <div class="form-text small">Hanya URL publik http/https (dilindungi Anti-SSRF).</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Ganti File PDF (Opsional)</label>
                            @if($announcement->file_pdf)
                                <div class="mb-2">
                                    <a href="{{ route('user.document', $announcement->id) }}" target="_blank" rel="noopener noreferrer" class="small text-success fw-semibold text-decoration-none">Lihat File PDF Saat Ini</a>
                                    @if($announcement->file_hash)
                                        <span class="badge text-bg-light border ms-2 text-muted" style="font-size: 11px;">SHA-256: {{ substr($announcement->file_hash, 0, 16) }}...</span>
                                    @endif
                                </div>
                            @endif
                            <input type="file" name="file_pdf" class="form-control" accept=".pdf,application/pdf">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Kategori</label>
                            @if(session('admin_role') === 'category')
                                <input type="text" class="form-control" value="{{ $announcement->category }}" readonly>
                            @else
                            <select name="category" class="form-select" required>
                                <option value="Akademik" {{ old('category', $announcement->category) == 'Akademik' ? 'selected' : '' }}>Akademik</option>
                                <option value="Kemahasiswaan" {{ old('category', $announcement->category) == 'Kemahasiswaan' ? 'selected' : '' }}>Kemahasiswaan</option>
                                <option value="Beasiswa" {{ old('category', $announcement->category) == 'Beasiswa' ? 'selected' : '' }}>Beasiswa</option>
                                <option value="Umum" {{ old('category', $announcement->category) == 'Umum' ? 'selected' : '' }}>Umum</option>
                            </select>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Status Publikasi</label>
                            <select name="status" class="form-select" required>
                                <option value="published" {{ old('status', $announcement->status) == 'published' ? 'selected' : '' }}>Published</option>
                                <option value="draft" {{ old('status', $announcement->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="is_priority" class="form-check-input" id="isPriority" {{ old('is_priority', $announcement->is_priority) ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold text-danger" for="isPriority">Tandai sebagai Pengumuman Penting</label>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-secondary">Isi Keterangan</label>
                            <textarea name="content" class="form-control" rows="6" required>{{ old('content', $announcement->content) }}</textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-uin px-4 py-2 rounded-pill shadow-sm">Simpan Perubahan</button>
                            <a href="{{ route('admin.index') }}" class="btn btn-light px-4 py-2 rounded-pill border">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @include('partials.session-guard')
</body>
</html>
