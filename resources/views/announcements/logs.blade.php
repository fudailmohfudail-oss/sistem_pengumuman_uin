<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas &amp; Akun &mdash; Super Admin UIN Datokarama Palu</title>
    @include('partials.head-assets')
</head>
<body>
    @include('partials.admin-header', ['activeTab' => 'logs'])

    <main class="site-main">
        <div class="container py-4">
            <div class="page-head">
                <div>
                    <span class="kicker">Khusus Super Admin</span>
                    <h1 class="page-head-title">Audit Trail &amp; Keamanan Akun</h1>
                    <p class="page-head-desc">
                        Pantau catatan aktivitas login serta alamat IP seluruh akun, dan perbarui kata sandi perwakilan kategori bila diperlukan.
                    </p>
                </div>
                <a href="{{ route('admin.logs.export') }}" class="btn-brass">
                    <svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    <span>Ekspor CSV</span>
                </a>
            </div>

            @if(session('success'))
                <div class="notice notice-success alert alert-dismissible fade show mb-4" role="alert">
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="notice notice-danger alert alert-dismissible fade show mb-4" role="alert">
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="notice notice-danger alert alert-dismissible fade show mb-4" role="alert">
                    <div>
                        <strong class="d-block mb-1">Gagal memperbarui kata sandi:</strong>
                        <ul class="mb-0 ps-3 small">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            <section class="kpi-strip" aria-label="Ringkasan Statistik Log">
                <div class="kpi-cell">
                    <span class="kpi-label">Total Log</span>
                    <span class="kpi-value">{{ $totalLogs }}</span>
                </div>
                <div class="kpi-cell">
                    <span class="kpi-label">Sukses</span>
                    <span class="kpi-value kpi-value-ok">{{ $totalSuccess }}</span>
                </div>
                <div class="kpi-cell">
                    <span class="kpi-label">Gagal</span>
                    <span class="kpi-value kpi-value-err">{{ $totalFailed }}</span>
                </div>
                <div class="kpi-cell">
                    <span class="kpi-label">Peringatan</span>
                    <span class="kpi-value kpi-value-warn">{{ $totalWarning }}</span>
                </div>
            </section>

            <section class="panel-box mb-4" aria-label="Kelola Akun Kategori">
                <div class="panel-box-header flex-wrap gap-2">
                    <div>
                        <h2 class="panel-box-title">Akun Perwakilan Kategori</h2>
                    </div>
                    <span class="text-xs-mono text-muted-ink">Hanya kata sandi yang dapat diubah</span>
                </div>

                <div class="table-responsive">
                    <table class="table-editorial">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th>Nama Akun</th>
                                <th>Email</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categoryAccounts as $acc)
                                <tr>
                                    <td><span class="tag-category">{{ $acc->category }}</span></td>
                                    <td class="fw-semibold">{{ $acc->name }}</td>
                                    <td><span class="code-inline">{{ $acc->email }}</span></td>
                                    <td class="text-end text-nowrap">
                                        <button
                                            type="button"
                                            class="btn-outline-pine btn-compact btn-open-pw-modal"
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
                                    <td colspan="4" class="text-center text-muted-ink py-4">Belum ada akun perwakilan kategori terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel-box mb-0" aria-label="Riwayat Log Aktivitas">
                <div class="panel-box-header">
                    <h2 class="panel-box-title">Riwayat Aktivitas Keamanan</h2>
                </div>

                <div class="p-3 border-bottom bg-white">
                    <form action="{{ route('admin.logs.index') }}" method="GET" class="row g-2" role="search">
                        <div class="col-md-4">
                            <label for="logSearch" class="visually-hidden">Cari email, IP, atau aksi</label>
                            <input type="search" id="logSearch" name="search" class="form-control form-control-sm" placeholder="Cari email, IP, atau aksi..." value="{{ $search }}" maxlength="100">
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <label for="logAction" class="visually-hidden">Filter jenis aksi</label>
                            <select id="logAction" name="action" class="form-select form-select-sm">
                                <option value="">Semua Jenis Aksi</option>
                                @foreach($availableActions as $act)
                                    <option value="{{ $act }}" {{ $action === $act ? 'selected' : '' }}>{{ $act }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <label for="logStatus" class="visually-hidden">Filter status</label>
                            <select id="logStatus" name="status" class="form-select form-select-sm">
                                <option value="">Semua Status</option>
                                <option value="SUCCESS" {{ $status === 'SUCCESS' ? 'selected' : '' }}>SUCCESS</option>
                                <option value="FAILED" {{ $status === 'FAILED' ? 'selected' : '' }}>FAILED</option>
                                <option value="WARNING" {{ $status === 'WARNING' ? 'selected' : '' }}>WARNING</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn-pine btn-compact flex-grow-1">Filter</button>
                            @if($search !== '' || $action !== '' || $status !== '')
                                <a href="{{ route('admin.logs.index') }}" class="btn-outline-pine btn-compact">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table-editorial">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Akun / Role</th>
                                <th>Aksi</th>
                                <th>Status</th>
                                <th>IP Address</th>
                                <th class="text-end">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                @php
                                    $catAccount = $log->user_id ? $categoryAccountsById->get($log->user_id) : null;
                                @endphp
                                <tr>
                                    <td class="text-nowrap text-xs-mono text-muted-ink">
                                        {{ optional($log->created_at)->format('d M Y, H:i:s') }}
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $log->email ?? '—' }}</div>
                                        <span class="text-xs-mono text-muted-ink">{{ $log->role ?? 'guest' }}</span>
                                    </td>
                                    <td><span class="code-inline">{{ $log->action }}</span></td>
                                    <td class="text-nowrap">
                                        @if($log->status === 'SUCCESS')
                                            <span class="status-pill status-ok"><span class="status-dot"></span>SUCCESS</span>
                                        @elseif($log->status === 'FAILED')
                                            <span class="status-pill status-err"><span class="status-dot"></span>FAILED</span>
                                        @else
                                            <span class="status-pill status-warn"><span class="status-dot"></span>WARNING</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap text-xs-mono">{{ $log->ip_address }}</td>
                                    <td class="text-end text-nowrap">
                                        @if($catAccount)
                                            <button
                                                type="button"
                                                class="btn-outline-pine btn-compact btn-open-pw-modal"
                                                data-bs-toggle="modal"
                                                data-bs-target="#changePasswordModal"
                                                data-action="{{ route('admin.accounts.password.update', $catAccount->id) }}"
                                                data-category="{{ $catAccount->category }}"
                                                data-email="{{ $catAccount->email }}"
                                            >
                                                Ubah Sandi
                                            </button>
                                        @elseif(in_array($log->role, ['super', 'super_admin'], true))
                                            <span class="status-pill status-neutral">Super Admin</span>
                                        @else
                                            <span class="text-muted-ink">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted-ink py-5">Belum ada log aktivitas tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($logs->hasPages())
                    <div class="px-3 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="text-xs-mono text-muted-ink">
                            Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}
                        </span>
                        {{ $logs->onEachSide(1)->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </section>
        </div>
    </main>

    @include('partials.public-footer')

    <!-- Modal Ubah Kata Sandi Akun Kategori -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-content-editorial">
                <form id="changePasswordForm" method="POST" action="" autocomplete="off">
                    @csrf
                    @method('PUT')
                    <div class="modal-header modal-header-pine">
                        <h2 class="modal-title" id="changePasswordModalLabel">Ubah Kata Sandi Akun</h2>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3 mb-3">
                            <div class="col-sm-5">
                                <label class="form-label-editorial" for="modalCategory">Kategori</label>
                                <input type="text" id="modalCategory" class="form-control form-control-sm" readonly>
                            </div>
                            <div class="col-sm-7">
                                <label class="form-label-editorial" for="modalEmail">Email Akun</label>
                                <input type="email" id="modalEmail" class="form-control form-control-sm" readonly>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-editorial" for="newPassword">Kata Sandi Baru</label>
                            <input type="password" id="newPassword" name="password" class="form-control" placeholder="Minimal 8 karakter (huruf & angka)" required minlength="8" maxlength="128">
                        </div>

                        <div class="mb-1">
                            <label class="form-label-editorial" for="confirmPassword">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" id="confirmPassword" name="password_confirmation" class="form-control" placeholder="Ulangi kata sandi baru" required minlength="8" maxlength="128">
                            <div class="form-hint">Sesi aktif akun ini akan segera dihentikan setelah sandi diperbarui.</div>
                        </div>
                    </div>
                    <div class="modal-footer modal-footer-editorial">
                        <button type="button" class="btn-outline-pine btn-compact" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-pine btn-compact">Simpan Sandi Baru</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
    <script src="{{ asset('js/logs.js') }}" defer></script>
    @include('partials.session-guard')
</body>
</html>
