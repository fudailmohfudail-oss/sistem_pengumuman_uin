<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengumuman &mdash; Panel Admin UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body>
    @include('partials.admin-header', ['activeTab' => 'announcements'])

    <main class="site-main">
        <div class="breadcrumb-bar">
            <div class="container">
                <a href="{{ route('admin.index') }}">Kelola Pengumuman</a>
                <span class="breadcrumb-sep">/</span>
                <span class="text-dark">Edit Dokumen #{{ $announcement->id }}</span>
            </div>
        </div>

        <div class="container py-4">
            <div class="edit-sheet">
                <div class="page-head">
                    <div>
                        <span class="kicker">Pembaruan Dokumen</span>
                        <h1 class="page-head-title">Edit Pengumuman</h1>
                    </div>
                    <a href="{{ route('admin.index') }}" class="btn-outline-pine btn-compact">Batal &amp; Kembali</a>
                </div>

                @if($errors->any())
                    <div class="notice notice-danger mb-4" role="alert">
                        <div>
                            <strong class="d-block mb-1">Periksa kembali isian formulir:</strong>
                            <ul class="mb-0 ps-3 small">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <div class="panel-box">
                    <div class="panel-box-body p-3 p-md-4">
                        <form action="{{ route('admin.update', $announcement->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label-editorial" for="title">Judul Pengumuman</label>
                                <input type="text" id="title" name="title" class="form-control" value="{{ old('title', $announcement->title) }}" required maxlength="255">
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label-editorial" for="document_number">Nomor Surat</label>
                                    <input type="text" id="document_number" name="document_number" class="form-control font-mono-code" value="{{ old('document_number', $announcement->document_number) }}" maxlength="120">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label-editorial" for="publisher">Instansi Penerbit</label>
                                    <input type="text" id="publisher" name="publisher" class="form-control" value="{{ old('publisher', $announcement->publisher) }}" maxlength="150">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label-editorial" for="reference_url">Tautan Referensi Eksternal <span class="text-muted-ink fw-normal">(Opsional)</span></label>
                                <input type="url" id="reference_url" name="reference_url" class="form-control" value="{{ old('reference_url', $announcement->reference_url) }}" placeholder="https://uindatokarama.ac.id/..." maxlength="500">
                                <div class="form-hint">Hanya URL publik https:// (terverifikasi Anti-SSRF).</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label-editorial" for="file_pdf">Ganti File PDF <span class="text-muted-ink fw-normal">(Opsional)</span></label>
                                @if($announcement->file_pdf)
                                    <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                                        <a href="{{ route('user.document', $announcement->id) }}" target="_blank" rel="noopener noreferrer" class="link-pine small">Lihat File PDF Saat Ini &nearr;</a>
                                        @if($announcement->file_hash)
                                            <span class="code-inline">SHA-256: {{ substr($announcement->file_hash, 0, 16) }}&hellip;</span>
                                        @endif
                                    </div>
                                @endif
                                <input type="file" id="file_pdf" name="file_pdf" class="form-control" accept=".pdf,application/pdf">
                                <div class="form-hint">Kosongkan bila tidak ingin mengganti lampiran. Maks. 5 MB.</div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label-editorial" for="category">Kategori</label>
                                    @if(session('admin_role') === 'category')
                                        <input type="text" id="category" class="form-control" value="{{ $announcement->category }}" readonly>
                                    @else
                                        <select id="category" name="category" class="form-select" required>
                                            <option value="Akademik" {{ old('category', $announcement->category) == 'Akademik' ? 'selected' : '' }}>Akademik</option>
                                            <option value="Kemahasiswaan" {{ old('category', $announcement->category) == 'Kemahasiswaan' ? 'selected' : '' }}>Kemahasiswaan</option>
                                            <option value="Beasiswa" {{ old('category', $announcement->category) == 'Beasiswa' ? 'selected' : '' }}>Beasiswa</option>
                                            <option value="Umum" {{ old('category', $announcement->category) == 'Umum' ? 'selected' : '' }}>Umum</option>
                                        </select>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label-editorial" for="status">Status Publikasi</label>
                                    <select id="status" name="status" class="form-select" required>
                                        <option value="published" {{ old('status', $announcement->status) == 'published' ? 'selected' : '' }}>Published</option>
                                        <option value="draft" {{ old('status', $announcement->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" name="is_priority" class="form-check-input" id="isPriority" {{ old('is_priority', $announcement->is_priority) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="isPriority">Tandai sebagai Pengumuman Prioritas</label>
                            </div>

                            <div class="mb-4">
                                <label class="form-label-editorial" for="content">Isi Keterangan</label>
                                <textarea id="content" name="content" class="form-control" rows="7" required>{{ old('content', $announcement->content) }}</textarea>
                            </div>

                            <div class="d-flex align-items-center flex-wrap gap-2 pt-2 border-top">
                                <button type="submit" class="btn-pine">Simpan Perubahan</button>
                                <a href="{{ route('admin.index') }}" class="btn-outline-pine">Batal</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    @include('partials.public-footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
    @include('partials.session-guard')
</body>
</html>
