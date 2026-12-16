<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas Keamanan (Super Admin) - UIN Datokarama Palu</title>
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
                UIN DATOKARAMA PALU <span class="fw-normal text-white-50">| Log Aktivitas Keamanan</span>
            </a>
            <div class="ms-auto d-flex flex-wrap gap-2 align-items-center">
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Khusus Super Admin</span>
                <a href="{{ route('admin.index') }}" class="btn btn-outline-light btn-sm px-3 rounded-pill">&larr; Dashboard Admin</a>
                <a href="{{ route('admin.logs.export') }}" class="btn btn-warning btn-sm px-3 rounded-pill fw-semibold text-dark">Ekspor CSV</a>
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

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4 rounded-3 shadow-sm" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mb-4 rounded-3 shadow-sm" role="alert">
                <strong class="small d-block mb-1">Gagal memperbarui kata sandi:</strong>
                <ul class="mb-0 small">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h4 class="fw-bold text-dark mb-1">Audit Trail &amp; Monitoring Keamanan (Super Admin)</h4>
                <p class="text-muted small mb-0">
                    Pantau aktivitas login dan alamat IP seluruh akun, serta ubah kata sandi akun kategori bila terindikasi kebocoran atau penyalahgunaan.
                </p>
            </div>
        </div>

        <!-- Ringkasan Statistik -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white">
                    <div class="card-body p-2">
                        <span class="text-muted small fw-semibold">Total Log Tercatat</span>
                        <h2 class="fw-bold text-dark mt-1 mb-0">{{ $totalLogs }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white" style="border-left-color: #198754;">
                    <div class="card-body p-2">
                        <span class="text-muted small fw-semibold">Aktivitas Sukses</span>
                        <h2 class="fw-bold text-success mt-1 mb-0">{{ $totalSuccess }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white" style="border-left-color: #dc3545;">
                    <div class="card-body p-2">
                        <span class="text-muted small fw-semibold">Percobaan Gagal</span>
                        <h2 class="fw-bold text-danger mt-1 mb-0">{{ $totalFailed }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white" style="border-left-color: #f59e0b;">
                    <div class="card-body p-2">
                        <span class="text-muted small fw-semibold">Peringatan Keamanan</span>
                        <h2 class="fw-bold text-warning mt-1 mb-0">{{ $totalWarning }}</h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kartu Ubah Kata Sandi Akun Kategori -->
        <div class="card p-3 mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h5 class="card-title fw-bold text-dark mb-0 fs-6">Kelola Kata Sandi Akun Kategori</h5>
                        <span class="text-muted small">Hanya kata sandi yang dapat diubah (alamat email akun kategori bersifat tetap).</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kategori</th>
                                <th>Nama Akun</th>
                                <th>Email (Tetap)</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categoryAccounts as $acc)
                            <tr>
                                <td><span class="badge badge-category px-3 py-1 rounded-pill">{{ $acc->category }}</span></td>
                                <td class="fw-semibold text-dark">{{ $acc->name }}</td>
                                <td><code>{{ $acc->email }}</code></td>
                                <td class="text-center">
                                    <button
                                        type="button"
                                        class="btn btn-uin btn-sm px-3 rounded-pill btn-open-pw-modal"
                                        data-bs-toggle="modal"
                                        data-bs-target="#changePasswordModal"
                                        data-action="{{ route('admin.accounts.password.update', $acc->id) }}"
                                        data-category="{{ $acc->category }}"
                                        data-email="{{ $acc->email }}"
                                    >
                                        Ubah Sandi
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">Belum ada akun perwakilan kategori terdaftar.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tabel Log Aktivitas -->
        <div class="card p-3">
            <div class="card-body">
                <form action="{{ route('admin.logs.index') }}" method="GET" class="row g-2 mb-4">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari email, IP, atau aksi..." value="{{ $search }}">
                    </div>
                    <div class="col-md-3">
                        <select name="action" class="form-select form-select-sm">
                            <option value="">Semua Jenis Aksi</option>
                            @foreach($availableActions as $act)
                                <option value="{{ $act }}" {{ $action === $act ? 'selected' : '' }}>{{ $act }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            <option value="SUCCESS" {{ $status === 'SUCCESS' ? 'selected' : '' }}>SUCCESS</option>
                            <option value="FAILED" {{ $status === 'FAILED' ? 'selected' : '' }}>FAILED</option>
                            <option value="WARNING" {{ $status === 'WARNING' ? 'selected' : '' }}>WARNING</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-uin w-100">Filter</button>
                        <a href="{{ route('admin.logs.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>Akun / Role</th>
                                <th>Aksi</th>
                                <th>Status</th>
                                <th>IP Address</th>
                                <th class="text-center">Keamanan Akun</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                            @php
                                $catAccount = $log->user_id ? $categoryAccountsById->get($log->user_id) : null;
                            @endphp
                            <tr>
                                <td class="text-nowrap text-muted">{{ optional($log->created_at)->format('d M Y, H:i:s') }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $log->email ?? '-' }}</div>
                                    <span class="text-muted" style="font-size: 11px;">{{ $log->role ?? 'guest' }}</span>
                                </td>
                                <td><code class="text-dark">{{ $log->action }}</code></td>
                                <td>
                                    @if($log->status === 'SUCCESS')
                                        <span class="badge text-bg-success">SUCCESS</span>
                                    @elseif($log->status === 'FAILED')
                                        <span class="badge text-bg-danger">FAILED</span>
                                    @else
                                        <span class="badge text-bg-warning text-dark">WARNING</span>
                                    @endif
                                </td>
                                <td class="text-nowrap"><code>{{ $log->ip_address }}</code></td>
                                <td class="text-center text-nowrap">
                                    @if($catAccount)
                                        <button
                                            type="button"
                                            class="btn btn-outline-success btn-sm px-2 py-0 btn-open-pw-modal"
                                            style="font-size: 12px;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#changePasswordModal"
                                            data-action="{{ route('admin.accounts.password.update', $catAccount->id) }}"
                                            data-category="{{ $catAccount->category }}"
                                            data-email="{{ $catAccount->email }}"
                                        >
                                            Ubah Sandi
                                        </button>
                                    @elseif(in_array($log->role, ['super', 'super_admin'], true))
                                        <span class="badge text-bg-light border text-muted">Super Admin</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada log aktivitas tercatat.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $logs->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ubah Kata Sandi Akun Kategori -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form id="changePasswordForm" method="POST" action="" autocomplete="off">
                    @csrf
                    @method('PUT')
                    <div class="modal-header text-white" style="background-color: var(--uin-green);">
                        <h6 class="modal-title fw-bold" id="changePasswordModalLabel">Ubah Kata Sandi Akun Kategori</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Kategori</label>
                            <input type="text" id="modalCategory" class="form-control bg-light" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Email Akun (Tidak Dapat Diubah)</label>
                            <input type="email" id="modalEmail" class="form-control bg-light" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary" for="newPassword">Kata Sandi Baru</label>
                            <input type="password" id="newPassword" name="password" class="form-control" placeholder="Minimal 8 karakter (huruf & angka)" required minlength="8" maxlength="128">
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold small text-secondary" for="confirmPassword">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" id="confirmPassword" name="password_confirmation" class="form-control" placeholder="Ulangi kata sandi baru" required minlength="8" maxlength="128">
                            <div class="form-text small">Sesi lama akun kategori yang masih aktif akan otomatis diminta login ulang dengan sandi baru.</div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-light border btn-sm px-3 rounded-pill" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-uin btn-sm px-4 rounded-pill">Simpan Sandi Baru</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            var form = document.getElementById('changePasswordForm');
            var catInput = document.getElementById('modalCategory');
            var emailInput = document.getElementById('modalEmail');
            var pwInput = document.getElementById('newPassword');
            var pwConfirm = document.getElementById('confirmPassword');

            document.querySelectorAll('.btn-open-pw-modal').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    form.action = btn.getAttribute('data-action') || '';
                    catInput.value = btn.getAttribute('data-category') || '';
                    emailInput.value = btn.getAttribute('data-email') || '';
                    pwInput.value = '';
                    pwConfirm.value = '';
                });
            });
        })();
    </script>
    @include('partials.session-guard')
</body>
</html>
