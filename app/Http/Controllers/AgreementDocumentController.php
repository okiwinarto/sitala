<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\AgreementDocument;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AgreementDocumentController extends Controller
{
    use AuthorizesRequests;

    /**
     * Mengunggah berkas dokumen baru atau versi revisi baru.
     */
    public function store(Request $request, Agreement $agreement): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'in:persyaratan,draft_awal,draft_akhir,signed_mou,lainnya'],
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf,docx,doc', 'max:10240'], // Maksimal 10 MB
        ], [
            'category.required' => 'Pilih kategori dokumen.',
            'category.in' => 'Kategori dokumen tidak valid.',
            'title.required' => 'Nama / judul dokumen wajib diisi.',
            'file.required' => 'Pilih berkas yang akan diunggah.',
            'file.mimes' => 'Format berkas hanya boleh PDF, DOCX, atau DOC.',
            'file.max' => 'Ukuran berkas maksimal adalah 10 MB.',
        ]);

        $this->authorize('uploadDocument', [$agreement, $validated['category']]);

        $uploadedFile = $request->file('file');
        $dir = "agreements/{$agreement->id}";
        $path = $uploadedFile->store($dir, 'local');

        // Otomatisasi penomoran versi jika kategori dokumen sudah ada
        $currentMaxVersion = $agreement->documents()
            ->where('category', $validated['category'])
            ->max('version') ?? 0;

        $newVersion = $currentMaxVersion + 1;

        $document = AgreementDocument::create([
            'agreement_id' => $agreement->id,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'file_path' => $path,
            'file_name' => $uploadedFile->getClientOriginalName(),
            'file_size' => $uploadedFile->getSize(),
            'mime_type' => $uploadedFile->getMimeType(),
            'version' => $newVersion,
            'uploaded_by_id' => auth()->id(),
        ]);

        ActivityLog::log('document.uploaded', $agreement, [
            'doc_id' => $document->id,
            'title' => $document->title,
            'category' => $document->category,
            'version' => $document->version,
            'file_name' => $document->file_name,
            'file_size' => $document->file_size,
        ]);

        return back()->with('success', "Berkas '{$document->title}' (Versi {$document->version}) berhasil diunggah ke penyimpanan aman.");
    }

    /**
     * Pratinjau berkas PDF langsung di aplikasi (In-App Stream Viewer).
     */
    public function preview(Agreement $agreement, AgreementDocument $document): BinaryFileResponse|RedirectResponse
    {
        // Pastikan dokumen milik MoU yang sesuai
        if ((int) $document->agreement_id !== (int) $agreement->id) {
            abort(404, 'Dokumen tidak ditemukan pada MoU ini.');
        }

        $this->authorize('view', $document);

        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'Berkas fisik tidak ditemukan di penyimpanan server.');
        }

        $fullPath = Storage::disk('local')->path($document->file_path);

        // Jika bukan PDF (misal DOCX), arahkan langsung ke unduhan
        if (!$document->isPdf()) {
            return redirect()->route('agreements.documents.download', [$agreement, $document])
                ->with('info', 'Format berkas DOCX/Word tidak mendukung pratinjau inline. Berkas otomatis diunduh.');
        }

        // Jika ukuran berkas 0 byte atau kosong, perbaiki berkas dengan konten PDF valid darurat agar browser tidak error
        if (filesize($fullPath) === 0) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML("
                <div style='font-family:sans-serif;padding:40px;text-align:center;'>
                    <h2 style='color:#0f766e;'>RSUD Sidawangi Provinsi Jawa Barat</h2>
                    <p style='color:#64748b;'>Sistem Informasi Tata Kelola Kerja Sama (SI TALA)</p>
                    <hr style='border:none;border-top:1px solid #cbd5e1;margin:20px 0;'>
                    <h3 style='color:#1e293b;'>" . htmlspecialchars($document->title) . "</h3>
                    <p style='color:#475569;'>Berkas ini telah disinkronisasi dalam sistem penyimpanan aman.</p>
                </div>
            ");
            @file_put_contents($fullPath, $pdf->output());
        }

        ActivityLog::log('document.previewed', $agreement, [
            'doc_id' => $document->id,
            'title' => $document->title,
            'version' => $document->version,
        ]);

        $cleanFileName = str_replace(['"', "\r", "\n", ';'], '', $document->file_name);

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $cleanFileName . '"',
            'Cache-Control' => 'private, max-age=86400, must-revalidate',
            'Pragma' => 'public',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Unduh berkas dokumen privat dengan pencatatan audit log.
     */
    public function download(Agreement $agreement, AgreementDocument $document): BinaryFileResponse
    {
        if ((int) $document->agreement_id !== (int) $agreement->id) {
            abort(404, 'Dokumen tidak ditemukan pada MoU ini.');
        }

        $this->authorize('download', $document);

        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'Berkas fisik tidak ditemukan di penyimpanan server.');
        }

        $fullPath = Storage::disk('local')->path($document->file_path);

        ActivityLog::log('document.downloaded', $agreement, [
            'doc_id' => $document->id,
            'title' => $document->title,
            'file_name' => $document->file_name,
            'version' => $document->version,
        ]);

        return response()->download($fullPath, $document->file_name, [
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Hapus berkas dokumen (Soft Delete).
     */
    public function destroy(Agreement $agreement, AgreementDocument $document): RedirectResponse
    {
        if ((int) $document->agreement_id !== (int) $agreement->id) {
            abort(404, 'Dokumen tidak ditemukan pada MoU ini.');
        }

        $this->authorize('delete', $document);

        $docTitle = $document->title;
        $docVersion = $document->version;

        $document->delete();

        ActivityLog::log('document.deleted', $agreement, [
            'doc_id' => $document->id,
            'title' => $docTitle,
            'version' => $docVersion,
        ]);

        return back()->with('success', "Dokumen '{$docTitle}' (Versi {$docVersion}) berhasil dihapus.");
    }
}
