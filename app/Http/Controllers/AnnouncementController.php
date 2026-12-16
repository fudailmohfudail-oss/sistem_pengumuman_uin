<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\ActivityLogger;
use App\Services\SsrfProtectionService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    private function adminCategory(): ?string
    {
        if (session('admin_role') === 'category') {
            $category = session('admin_category');
            abort_if(blank($category), 403, 'Akun belum memiliki kategori.');
            return $category;
        }
        return null;
    }

    private function managed()
    {
        $query = Announcement::query();
        if ($category = $this->adminCategory()) {
            $query->where('category', $category);
        }
        return $query;
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    private function hasValidPdfSignature(UploadedFile $file): bool
    {
        $path = $file->getRealPath();
        if (! $path || ! is_readable($path)) {
            return false;
        }

        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return false;
        }
        $header = fread($handle, 5);
        fclose($handle);

        return $header === '%PDF-';
    }

    public function index(Request $request)
    {
        $search   = mb_substr(trim((string) $request->input('search', '')), 0, 100);
        $category = (string) $request->input('category', '');

        if ($category !== '' && ! in_array($category, Announcement::ALLOWED_CATEGORIES, true)) {
            $category = '';
        }

        $escapedSearch = $search !== '' ? $this->escapeLike($search) : '';

        $announcements = Announcement::where('status', 'published')
            ->when($escapedSearch !== '', function ($query) use ($escapedSearch) {
                return $query->where(function ($q) use ($escapedSearch) {
                    $q->where('title', 'like', "%{$escapedSearch}%")
                      ->orWhere('content', 'like', "%{$escapedSearch}%")
                      ->orWhere('document_number', 'like', "%{$escapedSearch}%");
                });
            })
            ->when($category !== '', function ($query) use ($category) {
                return $query->where('category', $category);
            })
            ->orderBy('is_priority', 'desc')
            ->latest()
            ->paginate(6)
            ->withQueryString();

        return view('announcements.index', compact('announcements', 'search', 'category'));
    }

    public function show($id)
    {
        $announcement = Announcement::where('status', 'published')->findOrFail($id);
        return view('announcements.show', compact('announcement'));
    }

    public function document(Request $request, $id)
    {
        $isAdmin = (bool) session('admin_logged_in') && (
            session('admin_role') === 'category' ||
            (session('admin_role') === 'super' && (bool) session('admin_otp_verified'))
        );

        if ($isAdmin && session('admin_user_id')) {
            $uid          = (int) session('admin_user_id');
            $sessionToken = (string) session('active_session_token', '');
            $latestToken  = (string) Cache::get("active_session_user_{$uid}", '');
            if ($sessionToken === '' || $latestToken === '' || ! hash_equals($latestToken, $sessionToken)) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $isAdmin = false;
            }
        }

        if ($isAdmin) {
            $announcement = $this->managed()->findOrFail($id);
        } else {
            $announcement = Announcement::where('status', 'published')->findOrFail($id);
        }

        if (empty($announcement->file_pdf)) {
            abort(404, 'Dokumen PDF tidak ditemukan.');
        }

        $safeFileName = basename($announcement->file_pdf);
        $relativePath = 'documents/' . $safeFileName;

        if (! Storage::disk('public')->exists($relativePath)) {
            abort(404, 'Berkas dokumen tidak tersedia di server.');
        }

        $absolutePath = Storage::disk('public')->path($relativePath);
        $downloadName = 'Pengumuman-' . $announcement->id . '.pdf';
        $disposition  = $request->boolean('download') ? 'attachment' : 'inline';

        return response()->file($absolutePath, [
            'Content-Type'           => 'application/pdf',
            'Content-Disposition'    => $disposition . '; filename="' . $downloadName . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function adminIndex(Request $request)
    {
        $search        = mb_substr(trim((string) $request->input('search', '')), 0, 100);
        $escapedSearch = $search !== '' ? $this->escapeLike($search) : '';

        $totalPengumuman = $this->managed()->count();
        $totalPublished  = $this->managed()->where('status', 'published')->count();
        $totalDraft      = $this->managed()->where('status', 'draft')->count();
        $totalPrioritas  = $this->managed()->where('is_priority', true)->count();

        $announcements = $this->managed()
            ->when($escapedSearch !== '', function ($query) use ($escapedSearch) {
                return $query->where('title', 'like', "%{$escapedSearch}%");
            })
            ->orderBy('is_priority', 'desc')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('announcements.admin', compact(
            'announcements',
            'search',
            'totalPengumuman',
            'totalPublished',
            'totalDraft',
            'totalPrioritas'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'           => ['required', 'string', 'min:5', 'max:255'],
            'content'         => ['required', 'string', 'min:10', 'max:20000'],
            'category'        => $this->adminCategory()
                ? ['nullable']
                : ['required', Rule::in(Announcement::ALLOWED_CATEGORIES)],
            'status'          => ['required', Rule::in(Announcement::ALLOWED_STATUSES)],
            'document_number' => ['nullable', 'string', 'max:120'],
            'publisher'       => ['nullable', 'string', 'max:150'],
            'reference_url'   => ['nullable', 'string', 'max:500'],
            'file_pdf'        => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
        ]);

        $urlCheck = SsrfProtectionService::validateExternalUrl($request->input('reference_url'));
        if (! $urlCheck['valid']) {
            ActivityLogger::record(
                $request,
                'SSRF_BLOCKED',
                'WARNING',
                'URL referensi ditolak saat tambah pengumuman: ' . $request->input('reference_url')
            );

            return back()->withInput()->withErrors(['reference_url' => $urlCheck['message']]);
        }

        $pdfPath  = null;
        $fileHash = null;
        if ($request->hasFile('file_pdf')) {
            $uploaded = $request->file('file_pdf');
            if (! $this->hasValidPdfSignature($uploaded)) {
                ActivityLogger::record(
                    $request,
                    'INVALID_FILE_UPLOAD',
                    'WARNING',
                    'File ditolak karena header binary bukan PDF valid (Magic Bytes gagal).'
                );

                return back()->withInput()->withErrors([
                    'file_pdf' => 'File tidak valid! Isi berkas tidak memiliki tanda tangan PDF asli (%PDF-).',
                ]);
            }

            $fileHash = hash_file('sha256', $uploaded->getRealPath()) ?: null;
            $pdfPath  = $uploaded->store('documents', 'public');
        }

        $announcement = Announcement::create([
            'title'           => trim((string) $request->input('title')),
            'content'         => trim((string) $request->input('content')),
            'category'        => $this->adminCategory() ?? $request->input('category'),
            'status'          => $request->input('status'),
            'is_priority'     => $request->boolean('is_priority'),
            'document_number' => $request->filled('document_number') ? trim((string) $request->input('document_number')) : null,
            'publisher'       => $request->filled('publisher') ? trim((string) $request->input('publisher')) : null,
            'file_pdf'        => $pdfPath,
            'file_hash'       => $fileHash,
            'reference_url'   => $urlCheck['url'],
        ]);

        ActivityLogger::record(
            $request,
            'CREATE_ANNOUNCEMENT',
            'SUCCESS',
            "Menambahkan pengumuman #{$announcement->id} [{$announcement->category}]: {$announcement->title}"
        );

        return redirect()->route('admin.index')->with('success', 'Dokumen/Pengumuman berhasil dipublikasikan!');
    }

    public function edit(Request $request, $id)
    {
        $announcement = $this->managed()->find($id);
        if (! $announcement) {
            ActivityLogger::record($request, 'UNAUTHORIZED_ACCESS', 'WARNING', "Percobaan edit pengumuman ID #{$id} di luar hak akses/tidak ditemukan.");
            abort(403, 'Anda tidak memiliki izin untuk mengedit pengumuman ini.');
        }

        return view('announcements.edit', compact('announcement'));
    }

    public function update(Request $request, $id)
    {
        $announcement = $this->managed()->find($id);
        if (! $announcement) {
            ActivityLogger::record($request, 'UNAUTHORIZED_ACCESS', 'WARNING', "Percobaan update pengumuman ID #{$id} di luar hak akses.");
            abort(403, 'Anda tidak memiliki izin untuk memperbarui pengumuman ini.');
        }

        $request->validate([
            'title'           => ['required', 'string', 'min:5', 'max:255'],
            'content'         => ['required', 'string', 'min:10', 'max:20000'],
            'category'        => $this->adminCategory()
                ? ['nullable']
                : ['required', Rule::in(Announcement::ALLOWED_CATEGORIES)],
            'status'          => ['required', Rule::in(Announcement::ALLOWED_STATUSES)],
            'document_number' => ['nullable', 'string', 'max:120'],
            'publisher'       => ['nullable', 'string', 'max:150'],
            'reference_url'   => ['nullable', 'string', 'max:500'],
            'file_pdf'        => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
        ]);

        $urlCheck = SsrfProtectionService::validateExternalUrl($request->input('reference_url'));
        if (! $urlCheck['valid']) {
            ActivityLogger::record(
                $request,
                'SSRF_BLOCKED',
                'WARNING',
                "URL referensi ditolak saat update pengumuman #{$id}: " . $request->input('reference_url')
            );

            return back()->withInput()->withErrors(['reference_url' => $urlCheck['message']]);
        }

        $pdfPath  = $announcement->file_pdf;
        $fileHash = $announcement->file_hash;

        if ($request->hasFile('file_pdf')) {
            $uploaded = $request->file('file_pdf');
            if (! $this->hasValidPdfSignature($uploaded)) {
                ActivityLogger::record(
                    $request,
                    'INVALID_FILE_UPLOAD',
                    'WARNING',
                    "Upload file palsu ditolak saat update pengumuman #{$id}."
                );

                return back()->withInput()->withErrors([
                    'file_pdf' => 'File tidak valid! Isi berkas bukan dokumen PDF asli (%PDF-).',
                ]);
            }

            if ($pdfPath && Storage::disk('public')->exists($pdfPath)) {
                Storage::disk('public')->delete($pdfPath);
            }

            $fileHash = hash_file('sha256', $uploaded->getRealPath()) ?: null;
            $pdfPath  = $uploaded->store('documents', 'public');
        }

        $announcement->update([
            'title'           => trim((string) $request->input('title')),
            'content'         => trim((string) $request->input('content')),
            'category'        => $this->adminCategory() ?? $request->input('category'),
            'status'          => $request->input('status'),
            'is_priority'     => $request->boolean('is_priority'),
            'document_number' => $request->filled('document_number') ? trim((string) $request->input('document_number')) : null,
            'publisher'       => $request->filled('publisher') ? trim((string) $request->input('publisher')) : null,
            'file_pdf'        => $pdfPath,
            'file_hash'       => $fileHash,
            'reference_url'   => $urlCheck['url'],
        ]);

        ActivityLogger::record(
            $request,
            'UPDATE_ANNOUNCEMENT',
            'SUCCESS',
            "Memperbarui pengumuman #{$announcement->id} [{$announcement->category}]: {$announcement->title}"
        );

        return redirect()->route('admin.index')->with('success', 'Dokumen/Pengumuman berhasil diperbarui!');
    }

    public function destroy(Request $request, $id)
    {
        $announcement = $this->managed()->find($id);
        if (! $announcement) {
            ActivityLogger::record($request, 'UNAUTHORIZED_ACCESS', 'WARNING', "Percobaan hapus pengumuman ID #{$id} di luar hak akses.");
            abort(403, 'Anda tidak memiliki izin untuk menghapus pengumuman ini.');
        }

        $title    = $announcement->title;
        $category = $announcement->category;

        if ($announcement->file_pdf && Storage::disk('public')->exists($announcement->file_pdf)) {
            Storage::disk('public')->delete($announcement->file_pdf);
        }
        $announcement->delete();

        ActivityLogger::record(
            $request,
            'DELETE_ANNOUNCEMENT',
            'SUCCESS',
            "Menghapus pengumuman #{$id} [{$category}]: {$title}"
        );

        return redirect()->route('admin.index')->with('success', 'Pengumuman berhasil dihapus!');
    }
}
