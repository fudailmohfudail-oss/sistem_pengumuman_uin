<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    private function ensureSuperAdmin(Request $request, string $context): void
    {
        if (session('admin_role') !== 'super' || ! session('admin_otp_verified')) {
            ActivityLogger::record($request, 'UNAUTHORIZED_ACCESS', 'WARNING', $context);
            abort(403, 'Akses ditolak. Fitur ini dikhususkan hanya untuk Super Admin.');
        }
    }

    public function index(Request $request)
    {
        $this->ensureSuperAdmin($request, 'Percobaan akses halaman Log Aktivitas oleh akun non-Super Admin.');

        $status = strtoupper(trim((string) $request->input('status', '')));
        if (! in_array($status, ['SUCCESS', 'FAILED', 'WARNING'], true)) {
            $status = '';
        }

        $action = strtoupper(trim((string) preg_replace('/[\x00-\x1F\x7F<>"\'`\\\\]+/u', '', (string) $request->input('action', ''))));
        $search = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F<>"\'`\\\\]+/u', '', (string) $request->input('search', ''))), 0, 100);

        $totalLogs    = ActivityLog::count();
        $totalSuccess = ActivityLog::where('status', 'SUCCESS')->count();
        $totalFailed  = ActivityLog::where('status', 'FAILED')->count();
        $totalWarning = ActivityLog::where('status', 'WARNING')->count();

        $availableActions = ActivityLog::select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        // Daftar seluruh akun perwakilan kategori untuk fitur ubah kata sandi
        $categoryAccounts = User::where('role', 'category_admin')
            ->orderBy('category')
            ->get(['id', 'name', 'email', 'category']);
        $categoryAccountsById = $categoryAccounts->keyBy('id');

        $escapedSearch = $search !== '' ? addcslashes($search, '%_\\') : '';

        $logs = ActivityLog::query()
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($escapedSearch !== '', function ($q) use ($escapedSearch) {
                $q->where(function ($sub) use ($escapedSearch) {
                    $sub->where('email', 'like', "%{$escapedSearch}%")
                        ->orWhere('ip_address', 'like', "%{$escapedSearch}%")
                        ->orWhere('action', 'like', "%{$escapedSearch}%")
                        ->orWhere('role', 'like', "%{$escapedSearch}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->appends(array_filter([
                'status' => $status !== '' ? $status : null,
                'action' => $action !== '' ? $action : null,
                'search' => $search !== '' ? $search : null,
            ]));

        return view('announcements.logs', compact(
            'logs',
            'status',
            'action',
            'search',
            'availableActions',
            'categoryAccounts',
            'categoryAccountsById',
            'totalLogs',
            'totalSuccess',
            'totalFailed',
            'totalWarning'
        ));
    }

    /**
     * Mengubah kata sandi akun perwakilan kategori (hanya sandi, email tidak diubah).
     * Dikhususkan hanya untuk Super Admin (OWASP A01 & A07).
     */
    public function updateCategoryPassword(Request $request, int $userId): RedirectResponse
    {
        $this->ensureSuperAdmin($request, "Percobaan ubah sandi akun ID #{$userId} oleh non-Super Admin.");

        $targetUser = User::where('id', $userId)
            ->where('role', 'category_admin')
            ->first();

        if (! $targetUser) {
            ActivityLogger::record(
                $request,
                'UNAUTHORIZED_ACCESS',
                'WARNING',
                "Target ubah sandi ID #{$userId} bukan akun kategori atau tidak ditemukan."
            );

            return back()->with('error', 'Akun kategori tidak ditemukan atau tidak diperbolehkan untuk diubah.');
        }

        $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'max:128',
                'confirmed',
                'regex:/[A-Za-z]/',
                'regex:/[0-9]/',
            ],
        ], [
            'password.required'  => 'Kata sandi baru wajib diisi.',
            'password.min'       => 'Kata sandi baru minimal harus 8 karakter.',
            'password.max'       => 'Kata sandi baru maksimal 128 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.regex'     => 'Kata sandi baru harus mengandung kombinasi huruf dan angka.',
        ]);

        // Hanya ubah kolom password (otomatis di-hash Bcrypt 12 rounds oleh cast 'hashed' di model User)
        // Email, nama, role, dan kategori tetap tidak diubah.
        $targetUser->password = (string) $request->input('password');
        $targetUser->save();

        // Gugurkan segera token sesi tunggal aktif agar endpoint lain (mis. /dokumen) langsung menolak sesi lama
        Cache::forget("active_session_user_{$targetUser->id}");

        ActivityLogger::record(
            $request,
            'UPDATE_CATEGORY_PASSWORD',
            'SUCCESS',
            "Super Admin memperbarui kata sandi akun kategori {$targetUser->category} ({$targetUser->email})."
        );

        return back()->with(
            'success',
            "Kata sandi untuk akun {$targetUser->category} ({$targetUser->email}) berhasil diperbarui!"
        );
    }

    /**
     * Export CSV khusus Super Admin dengan perlindungan CSV Injection (Formula Neutralization).
     */
    public function export(Request $request): StreamedResponse
    {
        $this->ensureSuperAdmin($request, 'Percobaan ekspor CSV log aktivitas oleh akun non-Super Admin.');

        ActivityLogger::record($request, 'EXPORT_ACTIVITY_LOGS', 'SUCCESS', 'Super Admin mengekspor log aktivitas keamanan ke CSV.');

        $filename = 'activity-logs-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Waktu', 'Email', 'Role', 'Aksi', 'Status', 'IP Address', 'User Agent']);

            $maxRows  = 1000;
            $exported = 0;

            ActivityLog::orderByDesc('id')->chunk(200, function ($rows) use ($handle, $maxRows, &$exported) {
                foreach ($rows as $row) {
                    if ($exported >= $maxRows) {
                        return false;
                    }
                    fputcsv($handle, [
                        $row->id,
                        optional($row->created_at)->format('Y-m-d H:i:s'),
                        self::neutralizeCsvCell((string) ($row->email ?? '-')),
                        self::neutralizeCsvCell((string) ($row->role ?? '-')),
                        self::neutralizeCsvCell((string) $row->action),
                        self::neutralizeCsvCell((string) $row->status),
                        self::neutralizeCsvCell((string) ($row->ip_address ?? '')),
                        self::neutralizeCsvCell((string) ($row->user_agent ?? '')),
                    ]);
                    $exported++;
                }
                return $exported < $maxRows;
            });

            fclose($handle);
        }, $filename, [
            'Content-Type'           => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private static function neutralizeCsvCell(string $value): string
    {
        if ($value === '') {
            return $value;
        }

        $danger  = ['=', '+', '-', '@', "\t", "\r", "\n"];
        $trimmed = ltrim($value, " \t\r\n");

        if (in_array($value[0], $danger, true) || ($trimmed !== '' && in_array($trimmed[0], $danger, true))) {
            return "'" . $value;
        }

        return $value;
    }
}
