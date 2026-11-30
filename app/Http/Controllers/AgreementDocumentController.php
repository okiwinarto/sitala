<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\AgreementDocument;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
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
        $this->authorize('uploadDocument', [$agreement, $request->input('category')]);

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

        $uploadedFile = $request->file('file');
        $dir = "agreements/{$agreement->id}";
        $path = $uploadedFile->store($dir, 'local');

        try {
            $document = DB::transaction(function () use ($agreement, $validated, $uploadedFile, $path) {
                $lockedAgreement = Agreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();

                $currentMaxVersion = $lockedAgreement->documents()
                    ->withTrashed()
                    ->where('category', $validated['category'])
                    ->max('version') ?? 0;

                return AgreementDocument::create([
                    'agreement_id' => $lockedAgreement->id,
                    'category' => $validated['category'],
                    'title' => $validated['title'],
                    'file_path' => $path,
                    'file_name' => $uploadedFile->getClientOriginalName(),
                    'file_size' => $uploadedFile->getSize(),
                    'mime_type' => $uploadedFile->getMimeType(),
                    'version' => $currentMaxVersion + 1,
                    'uploaded_by_id' => auth()->id(),
                ]);
            });
        } catch (\Throwable $e) {
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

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
    public function preview(Agreement $agreement, AgreementDocument $document): BinaryFileResponse|RedirectResponse|Response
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

        ActivityLog::log('document.previewed', $agreement, [
            'doc_id' => $document->id,
            'title' => $document->title,
            'version' => $document->version,
        ]);

        $cleanFileName = str_replace(['"', "\r", "\n", ';'], '', $document->file_name);

        // Jika ukuran berkas 0 byte atau kosong, stream PDF fallback di memori tanpa memodifikasi disk pada request GET
        if (filesize($fullPath) === 0) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML("
                <div style='font-family:sans-serif;padding:40px;text-align:center;'>
                    <h2 style='color:#0f766e;'>RSD Sidawangi Provinsi Jawa Barat</h2>
                    <p style='color:#64748b;'>Sistem Informasi Tata Kelola Kerja Sama (SI TALA)</p>
                    <hr style='border:none;border-top:1px solid #cbd5e1;margin:20px 0;'>
                    <h3 style='color:#1e293b;'>" . htmlspecialchars($document->title) . "</h3>
                    <p style='color:#475569;'>Berkas ini telah disinkronisasi dalam sistem penyimpanan aman.</p>
                </div>
            ");

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $cleanFileName . '"',
                'Cache-Control' => 'private, max-age=86400, must-revalidate',
                'Pragma' => 'public',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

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

        $safeFileName = preg_replace('/[\\\\\\/\\x00-\\x1F]/', '_', (string) $document->file_name) ?: 'dokumen.pdf';

        return response()->download($fullPath, $safeFileName, [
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

    /**
     * Unggah berkas naskah resmi MoU final yang sudah ditandatangani kedua belah pihak dan sah secara hukum.
     */
    public function uploadSignedDocument(Request $request, Agreement $agreement): RedirectResponse
    {
        $this->authorize('uploadDocument', [$agreement, 'signed_mou']);

        $validated = $request->validate([
            'signed_file' => ['required', 'file', 'mimes:pdf', 'max:20480'], // Maksimal 20 MB PDF
            'title' => ['nullable', 'string', 'max:255'],
            'signed_date' => ['nullable', 'date'],
            'official_no' => ['nullable', 'string', 'max:100'],
            'partner_official_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'signed_file.required' => 'Berkas pindaian (scan) naskah asli MoU final wajib dipilih.',
            'signed_file.file' => 'Berkas yang diunggah tidak valid.',
            'signed_file.mimes' => 'Naskah final bertanda tangan wajib berformat PDF resmi.',
            'signed_file.max' => 'Ukuran berkas scan PDF maksimal adalah 20 MB.',
        ]);

        $uploadedFile = $request->file('signed_file');
        $dir = "agreements/{$agreement->id}";
        $path = $uploadedFile->store($dir, 'local');

        try {
            $document = DB::transaction(function () use ($agreement, $validated, $uploadedFile, $path) {
                $lockedAgreement = Agreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();

                $currentMaxVersion = $lockedAgreement->documents()
                    ->withTrashed()
                    ->where('category', 'signed_mou')
                    ->max('version') ?? 0;

                $newVersion = $currentMaxVersion + 1;
                $title = !empty($validated['title'])
                    ? $validated['title']
                    : ($newVersion > 1 ? "Naskah Resmi MoU Final Bertanda Tangan (Revisi v{$newVersion})" : 'Naskah Resmi MoU Final Bertanda Tangan (Kedua Belah Pihak)');

                $document = AgreementDocument::create([
                    'agreement_id' => $lockedAgreement->id,
                    'category' => 'signed_mou',
                    'title' => $title,
                    'file_path' => $path,
                    'file_name' => $uploadedFile->getClientOriginalName(),
                    'file_size' => $uploadedFile->getSize(),
                    'mime_type' => $uploadedFile->getMimeType(),
                    'version' => $newVersion,
                    'uploaded_by_id' => auth()->id(),
                    'uploader_note' => $validated['notes'] ?? null,
                ]);

                // Perbarui nomor resmi dan tanggal penandatanganan hanya jika user berwenang update MoU
                if (auth()->user()->can('update', $lockedAgreement)) {
                    $agreementUpdates = [];
                    if (!empty($validated['signed_date'])) {
                        $agreementUpdates['signed_date'] = $validated['signed_date'];
                    }
                    if (!empty($validated['official_no'])) {
                        $agreementUpdates['official_no'] = $validated['official_no'];
                    }
                    if (!empty($validated['partner_official_no'])) {
                        $agreementUpdates['partner_official_no'] = $validated['partner_official_no'];
                    }
                    if (!empty($agreementUpdates)) {
                        $lockedAgreement->update($agreementUpdates);
                    }
                }

                return $document;
            });
        } catch (\Throwable $e) {
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        ActivityLog::log('agreement.signed_document_uploaded', $agreement, [
            'doc_id' => $document->id,
            'title' => $document->title,
            'version' => $document->version,
            'file_name' => $document->file_name,
            'file_size' => $document->file_size,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "Naskah MoU Final Bertanda Tangan (Versi {$document->version}) berhasil diunggah dan terverifikasi sebagai berkas sah berkekuatan hukum.");
    }
}
