<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\AgreementDocument;
use App\Models\Department;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentSecurityAndViewerTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $admin;
    protected User $humas;
    protected User $legal;
    protected User $direktur;
    protected User $picDiklat;
    protected User $picOther;
    protected Agreement $agreement;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->admin = User::where('role', 'admin')->first();
        $this->humas = User::where('role', 'humas')->first();
        $this->legal = User::where('role', 'legal')->first();
        $this->direktur = User::whereIn('role', ['pimpinan', 'direktur'])->first();
        $this->picDiklat = User::whereIn('role', ['unit', 'pic'])->first();

        // Buat department lain dan PIC lain untuk pengujian isolasi hak akses
        $otherDept = Department::create([
            'name' => 'Instalasi Sanitasi Lingkungan',
            'code' => 'SAN',
            'is_active' => true,
        ]);

        $this->picOther = User::create([
            'name' => 'PIC Sanitasi',
            'email' => 'pic.sanitasi@rsudsidawangi.id',
            'password' => bcrypt('password'),
            'role' => 'unit',
            'department_id' => $otherDept->id,
            'is_active' => true,
        ]);

        $partner = Partner::first();

        $this->agreement = Agreement::create([
            'reference_no' => 'TALA/2026/0099',
            'title' => 'Kerja Sama Riset Klinis UGJ 2026',
            'partner_id' => $partner->id,
            'department_id' => $this->picDiklat->department_id,
            'category' => 'Pendidikan',
            'stage' => '3',
            'status' => 'proses',
            'created_by_id' => $this->humas->id,
            'stage_entered_at' => now(),
        ]);
    }

    public function test_guest_cannot_preview_or_download_documents(): void
    {
        $fakePdf = UploadedFile::fake()->create('draft_mou.pdf', 500, 'application/pdf');
        $path = $fakePdf->store("agreements/{$this->agreement->id}", 'local');

        $doc = AgreementDocument::create([
            'agreement_id' => $this->agreement->id,
            'category' => 'draft_awal',
            'title' => 'Draf Awal MoU Riset.pdf',
            'file_path' => $path,
            'file_name' => 'draft_mou.pdf',
            'file_size' => 500 * 1024,
            'mime_type' => 'application/pdf',
            'version' => 1,
            'uploaded_by_id' => $this->legal->id,
        ]);

        // Tamu tanpa login ditolak dan diarahkan ke login
        $previewRes = $this->get(route('agreements.documents.preview', [$this->agreement, $doc]));
        $previewRes->assertRedirect(route('login'));

        $downloadRes = $this->get(route('agreements.documents.download', [$this->agreement, $doc]));
        $downloadRes->assertRedirect(route('login'));
    }

    public function test_unauthorized_pic_from_different_department_is_forbidden_403(): void
    {
        $fakePdf = UploadedFile::fake()->create('rahasia.pdf', 300, 'application/pdf');
        $path = $fakePdf->store("agreements/{$this->agreement->id}", 'local');

        $doc = AgreementDocument::create([
            'agreement_id' => $this->agreement->id,
            'category' => 'draft_awal',
            'title' => 'Draf Rahasia Internal.pdf',
            'file_path' => $path,
            'file_name' => 'rahasia.pdf',
            'file_size' => 300 * 1024,
            'mime_type' => 'application/pdf',
            'version' => 1,
            'uploaded_by_id' => $this->legal->id,
        ]);

        // PIC dari unit lain tidak berhak melihat MoU unit Diklat (403 Forbidden)
        $this->actingAs($this->picOther);

        $previewRes = $this->get(route('agreements.documents.preview', [$this->agreement, $doc]));
        $previewRes->assertStatus(403);

        $downloadRes = $this->get(route('agreements.documents.download', [$this->agreement, $doc]));
        $downloadRes->assertStatus(403);
    }

    public function test_authorized_roles_can_preview_pdf_inline_stream(): void
    {
        $fakePdf = UploadedFile::fake()->create('draft_telaah.pdf', 800, 'application/pdf');
        $path = $fakePdf->store("agreements/{$this->agreement->id}", 'local');

        $doc = AgreementDocument::create([
            'agreement_id' => $this->agreement->id,
            'category' => 'draft_awal',
            'title' => 'Draf Telaah Hukum v1.pdf',
            'file_path' => $path,
            'file_name' => 'draft_telaah.pdf',
            'file_size' => 800 * 1024,
            'mime_type' => 'application/pdf',
            'version' => 1,
            'uploaded_by_id' => $this->legal->id,
        ]);

        // Legal melihat pratinjau inline PDF
        $this->actingAs($this->legal);
        $res = $this->get(route('agreements.documents.preview', [$this->agreement, $doc]));

        $res->assertStatus(200);
        $res->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline', $res->headers->get('Content-Disposition'));

        // Cek audit log aktivitas tercatat
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'document.previewed',
            'subject_type' => Agreement::class,
            'subject_id' => $this->agreement->id,
            'user_id' => $this->legal->id,
        ]);
    }

    public function test_authorized_user_can_download_document_and_logs_audit(): void
    {
        $fakeFile = UploadedFile::fake()->create('notulensi_rapat.docx', 400, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $path = $fakeFile->store("agreements/{$this->agreement->id}", 'local');

        $doc = AgreementDocument::create([
            'agreement_id' => $this->agreement->id,
            'category' => 'lainnya',
            'title' => 'Notulensi Rapat Pembahasan.docx',
            'file_path' => $path,
            'file_name' => 'notulensi_rapat.docx',
            'file_size' => 400 * 1024,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'version' => 1,
            'uploaded_by_id' => $this->humas->id,
        ]);

        // Direktur mengunduh berkas
        $this->actingAs($this->direktur);
        $res = $this->get(route('agreements.documents.download', [$this->agreement, $doc]));

        $res->assertStatus(200);
        $this->assertStringContainsString('attachment', $res->headers->get('Content-Disposition'));

        // Verifikasi audit log tercatat
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'document.downloaded',
            'subject_type' => Agreement::class,
            'subject_id' => $this->agreement->id,
            'user_id' => $this->direktur->id,
        ]);
    }

    public function test_upload_document_validation_and_max_file_size(): void
    {
        $this->actingAs($this->legal);

        // Uji 1: File terlarang (format bukan pdf/docx/doc)
        $invalidFile = UploadedFile::fake()->create('script.exe', 100, 'application/x-msdownload');
        $res = $this->post(route('agreements.documents.store', $this->agreement), [
            'category' => 'draft_awal',
            'title' => 'File Malware',
            'file' => $invalidFile,
        ]);
        $res->assertSessionHasErrors('file');

        // Uji 2: File lebih dari 10 MB (11 MB = 11264 KB)
        $oversizedFile = UploadedFile::fake()->create('huge_draft.pdf', 12000, 'application/pdf');
        $res2 = $this->post(route('agreements.documents.store', $this->agreement), [
            'category' => 'draft_awal',
            'title' => 'File Terlalu Besar',
            'file' => $oversizedFile,
        ]);
        $res2->assertSessionHasErrors('file');
    }

    public function test_document_versioning_increments_automatically_per_category(): void
    {
        $this->actingAs($this->legal);

        // Upload Draft Awal Versi 1
        $file1 = UploadedFile::fake()->create('draft_v1.pdf', 500, 'application/pdf');
        $res1 = $this->post(route('agreements.documents.store', $this->agreement), [
            'category' => 'draft_awal',
            'title' => 'Draf Usulan Awal Bagian Hukum',
            'file' => $file1,
        ]);
        $res1->assertSessionHasNoErrors();

        $doc1 = AgreementDocument::where('agreement_id', $this->agreement->id)
            ->where('category', 'draft_awal')
            ->first();
        $this->assertEquals(1, $doc1->version);

        // Upload Draft Awal Revisi (Versi 2)
        $file2 = UploadedFile::fake()->create('draft_v2_revisi.pdf', 600, 'application/pdf');
        $res2 = $this->post(route('agreements.documents.store', $this->agreement), [
            'category' => 'draft_awal',
            'title' => 'Draf Hasil Revisi Pembahasan Bersama Mitra',
            'file' => $file2,
        ]);
        $res2->assertSessionHasNoErrors();

        $doc2 = AgreementDocument::where('agreement_id', $this->agreement->id)
            ->where('category', 'draft_awal')
            ->orderBy('id', 'desc')
            ->first();
        $this->assertEquals(2, $doc2->version);

        // Upload kategori berbeda (draft_akhir) harus mulai dari versi 1
        $fileFinal = UploadedFile::fake()->create('draft_final.pdf', 700, 'application/pdf');
        $this->post(route('agreements.documents.store', $this->agreement), [
            'category' => 'draft_akhir',
            'title' => 'Draf Final Siap Tanda Tangan Direktur',
            'file' => $fileFinal,
        ]);

        $docFinal = AgreementDocument::where('agreement_id', $this->agreement->id)
            ->where('category', 'draft_akhir')
            ->first();
        $this->assertEquals(1, $docFinal->version);
    }

    public function test_document_deletion_and_authorization(): void
    {
        $fakePdf = UploadedFile::fake()->create('draft_salah.pdf', 200, 'application/pdf');
        $path = $fakePdf->store("agreements/{$this->agreement->id}", 'local');

        $doc = AgreementDocument::create([
            'agreement_id' => $this->agreement->id,
            'category' => 'draft_awal',
            'title' => 'Draf Salah Upload.pdf',
            'file_path' => $path,
            'file_name' => 'draft_salah.pdf',
            'file_size' => 200 * 1024,
            'mime_type' => 'application/pdf',
            'version' => 1,
            'uploaded_by_id' => $this->legal->id,
        ]);

        // PIC unit lain tidak boleh menghapus dokumen
        $this->actingAs($this->picOther);
        $res = $this->delete(route('agreements.documents.destroy', [$this->agreement, $doc]));
        $res->assertStatus(403);

        // Pengunggah dokumen (Legal) menghapus dokumen miliknya
        $this->actingAs($this->legal);
        $res2 = $this->delete(route('agreements.documents.destroy', [$this->agreement, $doc]));
        $res2->assertRedirect();
        $res2->assertSessionHas('success');

        // Verifikasi soft deleted
        $this->assertSoftDeleted('agreement_documents', [
            'id' => $doc->id,
        ]);

        // Verifikasi audit log penghapusan tercatat
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'document.deleted',
            'subject_type' => Agreement::class,
            'subject_id' => $this->agreement->id,
            'user_id' => $this->legal->id,
        ]);
    }
}
