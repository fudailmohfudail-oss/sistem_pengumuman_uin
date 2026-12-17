<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\ActivityLogger;
use App\Services\AdminSessionValidator;
use App\Services\SsrfProtectionService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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

    private function hasDangerousPdfContent(UploadedFile $file): bool
    {
        $path = $file->getRealPath();
        if (! $path || ! is_readable($path)) {
            return true;
        }

        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return true;
        }
        $data = fread($handle, 5 * 1024 * 1024 + 1024);
        fclose($handle);

        if (! is_string($data)) {
            return true;
        }

        return (bool) preg_match('/\/(JavaScript|JS|Launch|RichMedia|XFA)(?=[\s\/<\[\(]|$)/i', $data);
    }

    private function resolveStoredPdfRelativePath(?string $storedPath): ?string
    {
        if (empty($storedPath)) {
            return null;
        }

        $safeFileName = basename($storedPath);
        if (! preg_match('/^[A-Za-z0-9._-]+\.pdf$/i', $safeFileName)) {
            return null;
        }

        return 'documents/' . $safeFileName;
    }

    private function resolveVerifiedAbsolutePdfPath(string $relativePath): ?string
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($relativePath)) {
            return null;
        }

        $realBase = realpath($disk->path('documents'));
        $realFile = realpath($disk->path($relativePath));

        if ($realBase === false || $realFile === false) {
            return null;
        }

        if (! str_starts_with($realFile, $realBase . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $realFile;
    }

    private function deleteStoredPdf(?string $storedPath): void
    {
        $relativePath = $this->resolveStoredPdfRelativePath($storedPath);
        if ($relativePath !== null && $this->resolveVerifiedAbsolutePdfPath($relativePath) !== null) {
            Storage::disk('local')->delete($relativePath);
        }
    }

    private function sanitizeSearch(?string $raw): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F<>"\'`\\\\]+/u', '', (string) $raw);
        return mb_substr(trim((string) $clean), 0, 100);
    }

    public function index(Request $request)
    {
        $search   = $this->sanitizeSearch($request->input('search', ''));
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
            ->appends(array_filter([
                'search'   => $search !== '' ? $search : null,
                'category' => $category !== '' ? $category : null,
            ]));

        return view('announcements.index', compact('announcements', 'search', 'category'));
    }

    public function show($id)
    {
        $announcement = Announcement::where('status', 'published')->findOrFail($id);
        return view('announcements.show', compact('announcement'));
    }

    public function document(Request $request, $id)
    {
        $isAdmin = AdminSessionValidator::validate($request, true)['valid'];

        if ($isAdmin) {
            $announcement = $this->managed()->findOrFail($id);
        } else {
            $announcement = Announcement::where('status', 'published')->findOrFail($id);
        }

        $relativePath = $this->resolveStoredPdfRelativePath($announcement->file_pdf);
        if ($relativePath === null) {
            abort(404, 'Dokumen PDF tidak ditemukan.');
        }

        $absolutePath = $this->resolveVerifiedAbsolutePdfPath($relativePath);
        if ($absolutePath === null) {
            abort(404, 'Berkas dokumen tidak tersedia di server.');
        }

        $downloadName = 'Pengumuman-' . (int) $announcement->id . '.pdf';
        $disposition  = $request->boolean('download') ? 'attachment' : 'inline';
        $cacheControl = $announcement->status === 'draft'
            ? 'no-store, no-cache, must-revalidate, max-age=0'
            : 'private, max-age=300';

        return response()->file($absolutePath, [
            'Content-Type'            => 'application/pdf',
            'Content-Disposition'     => $disposition . '; filename="' . $downloadName . '"',
            'X-Content-Type-Options'  => 'nosniff',
            'X-Frame-Options'         => 'SAMEORIGIN',
            'Cache-Control'           => $cacheControl,
            'Content-Security-Policy' => "default-src 'none'; object-src 'self'; frame-ancestors 'self'; base-uri 'none'; form-action 'none'",
        ]);
    }

    public function adminIndex(Request $request)
    {
        $search        = $this->sanitizeSearch($request->input('search', ''));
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
            ->appends(array_filter([
                'search' => $search !== '' ? $search : null,
            ]));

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

            if ($this->hasDangerousPdfContent($uploaded)) {
                ActivityLogger::record(
                    $request,
                    'MALICIOUS_PDF_BLOCKED',
                    'WARNING',
                    'File PDF ditolak saat tambah pengumuman karena mengandung skrip/konten aktif berbahaya.'
                );

                return back()->withInput()->withErrors([
                    'file_pdf' => 'File PDF ditolak karena terdeteksi mengandung skrip atau konten aktif yang tidak diizinkan.',
                ]);
            }

            $fileHash = hash_file('sha256', $uploaded->getRealPath()) ?: null;
            $pdfPath  = $uploaded->store('documents', 'local');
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

            if ($this->hasDangerousPdfContent($uploaded)) {
                ActivityLogger::record(
                    $request,
                    'MALICIOUS_PDF_BLOCKED',
                    'WARNING',
                    "File PDF dengan skrip/konten aktif ditolak saat update pengumuman #{$id}."
                );

                return back()->withInput()->withErrors([
                    'file_pdf' => 'File PDF ditolak karena terdeteksi mengandung skrip atau konten aktif yang tidak diizinkan.',
                ]);
            }

            $this->deleteStoredPdf($pdfPath);

            $fileHash = hash_file('sha256', $uploaded->getRealPath()) ?: null;
            $pdfPath  = $uploaded->store('documents', 'local');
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

        $this->deleteStoredPdf($announcement->file_pdf);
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
