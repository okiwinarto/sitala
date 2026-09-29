<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\AgreementDocument;
use App\Models\AgreementRequirement;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExternalPartnerPortalController extends Controller
{
    /**
     * Tampilkan halaman portal unggah berkas mandiri untuk pihak kedua / mitra.
     */
    public function show(string $token): View
    {
        $agreement = Agreement::where('guest_upload_token', $token)->first();

        if (!$agreement) {
            abort(404, 'Tautan portal unggah mitra tidak ditemukan atau tidak valid.');
        }

        if (!$agreement->isGuestUploadTokenValid()) {
            return view('portal.expired', compact('agreement'));
        }

        $agreement->load([
            'partner',
            'department',
            'pic',
            'requirements',
            'documents' => function ($q) {
                $q->where('is_external_upload', true)->orWhere('category', 'persyaratan')->orderBy('created_at', 'desc');
            },
        ]);

        return view('portal.mitra_upload', compact('agreement'));
    }

    /**
     * Proses pengunggahan berkas oleh mitra pihak kedua.
     */
    public function upload(Request $request, string $token): RedirectResponse
    {
        $agreement = Agreement::where('guest_upload_token', $token)->firstOrFail();

        if (!$agreement->isGuestUploadTokenValid()) {
            return back()->with('error', 'Tautan portal ini telah kedaluwarsa. Silakan hubungi bagian Humas / Kerja Sama RSUD Sidawangi.');
        }

        if ($agreement->status !== 'proses' && $agreement->status !== 'aktif') {
            return back()->with('error', 'Pengunggahan berkas tidak diizinkan karena status kerja sama saat ini: ' . ucfirst($agreement->status));
        }

        $request->validate([
            'uploader_name' => ['required', 'string', 'max:150'],
            'uploader_contact' => ['nullable', 'string', 'max:50'],
            'requirement_id' => ['nullable', 'integer', 'exists:agreement_requirements,id'],
            'custom_title' => ['nullable', 'string', 'max:255'],
            'uploader_note' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'mimes:pdf,docx', 'max:10240'], // 10 MB
        ], [
            'uploader_name.required' => 'Nama lengkap pengunggah berkas wajib diisi.',
            'file.required' => 'Pilih berkas PDF atau DOCX yang akan diunggah.',
            'file.mimes' => 'Format file yang diizinkan hanya PDF atau DOCX.',
            'file.max' => 'Ukuran berkas maksimal adalah 10 MB.',
        ]);

        $requirement = null;
        if ($request->filled('requirement_id')) {
            $requirement = $agreement->requirements()->where('id', $request->input('requirement_id'))->first();
        }

        $title = $requirement ? $requirement->title : ($request->input('custom_title') ?: 'Dokumen Persyaratan Mitra');
        $uploadedFile = $request->file('file');
        $dir = "agreements/{$agreement->id}";
        $path = $uploadedFile->store($dir, 'local');

        $currentMaxVersion = $agreement->documents()
            ->where('category', 'persyaratan')
            ->where('title', $title)
            ->max('version') ?? 0;

        $uploaderInfo = "Pengunggah: {$request->input('uploader_name')}";
        if ($request->filled('uploader_contact')) {
            $uploaderInfo .= " ({$request->input('uploader_contact')})";
        }
        if ($request->filled('uploader_note')) {
            $uploaderInfo .= " - Catatan: {$request->input('uploader_note')}";
        }

        $doc = AgreementDocument::create([
            'agreement_id' => $agreement->id,
            'category' => 'persyaratan',
            'title' => $title,
            'file_path' => $path,
            'file_name' => $uploadedFile->getClientOriginalName(),
            'file_size' => $uploadedFile->getSize(),
            'mime_type' => $uploadedFile->getMimeType(),
            'version' => $currentMaxVersion + 1,
            'uploaded_by_id' => null,
            'is_external_upload' => true,
            'uploader_note' => $uploaderInfo,
        ]);

        // Centang checklist otomatis jika upload dikaitkan dengan butir persyaratan
        if ($requirement) {
            $requirement->update([
                'is_fulfilled' => true,
                'fulfilled_at' => now(),
                'notes' => "Diunggah oleh pihak mitra ({$request->input('uploader_name')})",
            ]);
        }

        // Catat Audit Trail
        ActivityLog::create([
            'user_id' => null,
            'action' => 'document.external_uploaded',
            'subject_type' => Agreement::class,
            'subject_id' => $agreement->id,
            'properties' => [
                'document_id' => $doc->id,
                'title' => $doc->title,
                'uploader_name' => $request->input('uploader_name'),
                'file_name' => $doc->file_name,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Buat notifikasi internal ke PIC dan Humas RSUD
        $recipients = User::whereIn('role', ['admin', 'humas'])->get();
        if ($agreement->pic && !$recipients->contains('id', $agreement->pic_user_id)) {
            $recipients->push($agreement->pic);
        }

        foreach ($recipients as $user) {
            NotificationLog::create([
                'user_id' => $user->id,
                'agreement_id' => $agreement->id,
                'channel' => 'internal',
                'recipient' => $user->email ?: $user->name,
                'subject' => 'Berkas Diunggah oleh Mitra',
                'message' => "Mitra {$agreement->partner->name} ({$request->input('uploader_name')}) telah mengunggah berkas '{$doc->title}' pada MoU {$agreement->reference_no}.",
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        }

        return back()->with('success', "Berkas '{$doc->title}' berhasil diunggah ke sistem RSUD Sidawangi. Terima kasih atas partisipasi Anda!");
    }
}
