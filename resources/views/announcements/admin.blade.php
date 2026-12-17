<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengumuman &mdash; Panel Admin UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body>
    @include('partials.admin-header', ['activeTab' => 'announcements'])

    <main class="site-main">
        <div class="container py-4">
            <div class="page-head">
                <div>
                    <span class="kicker">Manajemen Publikasi</span>
                    <h1 class="page-head-title">Kelola Pengumuman</h1>
                    <p class="page-head-desc">
                        @if(session('admin_role') === 'category')
                            Terbitkan, perbarui, dan arsipkan pengumuman resmi khusus kanal {{ session('admin_category') }}.
                        @else
                            Terbitkan, perbarui, dan arsipkan pengumuman resmi di seluruh kanal informasi universitas.
                        @endif
                    </p>
                </div>
            </div>

            @if(session('success'))
                <div class="notice notice-success alert alert-dismissible fade show mb-4" role="alert">
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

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

            <section class="kpi-strip" aria-label="Ringkasan Statistik Pengumuman">
                <div class="kpi-cell">
                    <span class="kpi-label">Total Dokumen</span>
                    <span class="kpi-value">{{ $totalPengumuman }}</span>
                </div>
                <div class="kpi-cell">
                    <span class="kpi-label">Dipublikasikan</span>
                    <span class="kpi-value kpi-value-ok">{{ $totalPublished }}</span>
                </div>
                <div class="kpi-cell">
                    <span class="kpi-label">Arsip Draft</span>
                    <span class="kpi-value kpi-value-warn">{{ $totalDraft }}</span>
                </div>
                <div class="kpi-cell">
                    <span class="kpi-label">Prioritas Utama</span>
                    <span class="kpi-value kpi-value-err">{{ $totalPrioritas }}</span>
                </div>
            </section>

            <div class="row g-4 align-items-start">
                <div class="col-lg-4">
                    <div class="panel-box mb-0">
                        <div class="panel-box-header">
                            <h2 class="panel-box-title">Tambah Pengumuman Baru</h2>
                        </div>
                        <div class="panel-box-body">
                            <form action="{{ route('admin.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf

                                <div class="mb-3">
                                    <label class="form-label-editorial" for="title">Judul Pengumuman</label>
                                    <input type="text" id="title" name="title" class="form-control" placeholder="Contoh: Surat Edaran Perkuliahan" value="{{ old('title') }}" required maxlength="255">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label-editorial" for="document_number">Nomor Surat <span class="text-muted-ink fw-normal">(Opsional)</span></label>
                                    <input type="text" id="document_number" name="document_number" class="form-control font-mono-code" placeholder="B-123/UIN.03/..." value="{{ old('document_number') }}" maxlength="120">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label-editorial" for="publisher">Instansi Penerbit <span class="text-muted-ink fw-normal">(Opsional)</span></label>
                                    <input type="text" id="publisher" name="publisher" class="form-control" placeholder="Contoh: Fakultas Tarbiyah" value="{{ old('publisher') }}" maxlength="150">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label-editorial" for="reference_url">Tautan Referensi <span class="text-muted-ink fw-normal">(Opsional)</span></label>
                                    <input type="url" id="reference_url" name="reference_url" class="form-control" placeholder="https://uindatokarama.ac.id/..." value="{{ old('reference_url') }}" maxlength="500">
                                    <div class="form-hint">Hanya URL publik https:// (terverifikasi Anti-SSRF).</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label-editorial" for="file_pdf">Lampiran PDF <span class="text-muted-ink fw-normal">(Opsional)</span></label>
                                    <input type="file" id="file_pdf" name="file_pdf" class="form-control form-control-sm" accept=".pdf,application/pdf">
                                    <div class="form-hint">PDF asli maks. 5 MB. Terverifikasi Magic Bytes &amp; SHA-256.</div>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label-editorial" for="category">Kategori</label>
                                        @if(session('admin_role') === 'category')
                                            <input type="text" id="category" class="form-control form-control-sm" value="{{ session('admin_category') }}" readonly>
                                        @else
                                            <select id="category" name="category" class="form-select form-select-sm" required>
                                                <option value="Akademik" {{ old('category') === 'Akademik' ? 'selected' : '' }}>Akademik</option>
                                                <option value="Kemahasiswaan" {{ old('category') === 'Kemahasiswaan' ? 'selected' : '' }}>Kemahasiswaan</option>
                                                <option value="Beasiswa" {{ old('category') === 'Beasiswa' ? 'selected' : '' }}>Beasiswa</option>
                                                <option value="Umum" {{ old('category') === 'Umum' ? 'selected' : '' }}>Umum</option>
                                            </select>
                                        @endif
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label-editorial" for="status">Status</label>
                                        <select id="status" name="status" class="form-select form-select-sm" required>
                                            <option value="published" {{ old('status') === 'published' ? 'selected' : '' }}>Publikasikan</option>
                                            <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Simpan Draft</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3 form-check">
                                    <input type="checkbox" name="is_priority" class="form-check-input" id="isPriority" {{ old('is_priority') ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold" for="isPriority">Tandai sebagai Pengumuman Prioritas</label>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label-editorial" for="content">Isi / Keterangan</label>
                                    <textarea id="content" name="content" class="form-control" rows="4" placeholder="Tulis isi pengumuman..." required>{{ old('content') }}</textarea>
                                </div>

                                <button type="submit" class="btn-pine w-100">Simpan Pengumuman</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="panel-box mb-0">
                        <div class="panel-box-header flex-wrap gap-2">
                            <h2 class="panel-box-title">Daftar Dokumen</h2>
                            <form action="{{ route('admin.index') }}" method="GET" class="d-flex gap-2 align-items-center" role="search">
                                <label for="adminSearch" class="visually-hidden">Cari judul pengumuman</label>
                                <input type="search" id="adminSearch" name="search" class="form-control form-control-sm" placeholder="Cari judul..." value="{{ $search ?? '' }}" maxlength="100">
                                <button type="submit" class="btn-outline-pine btn-compact">Cari</button>
                                @if(!empty($search))
                                    <a href="{{ route('admin.index') }}" class="btn-outline-pine btn-compact">Reset</a>
                                @endif
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table-editorial">
                                <thead>
                                    <tr>
                                        <th>Judul &amp; Metadata</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($announcements as $item)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                                                    @if($item->is_priority)
                                                        <span class="tag-priority">Prioritas</span>
                                                    @endif
                                                    <span class="tag-category">{{ $item->category }}</span>
                                                    @if($item->document_number)
                                                        <span class="text-xs-mono text-muted-ink ms-1">{{ $item->document_number }}</span>
                                                    @endif
                                                </div>
                                                <div class="fw-semibold text-dark">{{ $item->title }}</div>
                                                <div class="text-xs-mono text-muted-ink mt-1">
                                                    {{ $item->created_at->format('d M Y, H:i') }} WITA
                                                </div>
                                            </td>
                                            <td class="text-nowrap">
                                                @if($item->status === 'published')
                                                    <span class="status-pill status-ok"><span class="status-dot"></span>Published</span>
                                                @else
                                                    <span class="status-pill status-warn"><span class="status-dot"></span>Draft</span>
                                                @endif
                                                @if($item->file_pdf)
                                                    <div class="mt-1">
                                                        <a href="{{ route('user.document', $item->id) }}" target="_blank" rel="noopener noreferrer" class="link-pine text-xs-mono">Lihat PDF &nearr;</a>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <a href="{{ route('admin.edit', $item->id) }}" class="btn-outline-pine btn-compact">Edit</a>
                                                    <form action="{{ route('admin.destroy', $item->id) }}" method="POST" class="js-confirm-delete m-0" data-confirm="Hapus data ini?">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn-outline-danger-soft">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted-ink py-5">
                                                Belum ada data pengumuman yang tersedia.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if($announcements->hasPages())
                            <div class="px-3 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <span class="text-xs-mono text-muted-ink">
                                    Halaman {{ $announcements->currentPage() }} dari {{ $announcements->lastPage() }}
                                </span>
                                {{ $announcements->onEachSide(1)->links('pagination::bootstrap-5') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </main>

    @include('partials.public-footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
    <script src="{{ asset('js/admin.js') }}" defer></script>
    @include('partials.session-guard')
</body>
</html>
