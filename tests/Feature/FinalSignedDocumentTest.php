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

class FinalSignedDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $admin;
    protected User $humas;
    protected User $legal;
    protected User $picDiklat;
    protected User $picOther;
    protected Agreement $agreement;
    protected Department $deptDiklat;
    protected Department $deptOther;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->admin = User::where('role', 'admin')->first();
        $this->humas = User::where('role', 'humas')->first();
        $this->legal = User::where('role', 'legal')->first();
        $this->picDiklat = User::whereIn('role', ['unit', 'pic'])->first();
        $this->deptDiklat = $this->picDiklat->department;

        $this->deptOther = Department::create([
            'name' => 'Instalasi Laboratorium',
            'code' => 'LAB',
            'is_active' => true,
        ]);

        $this->picOther = User::create([
            'name' => 'PIC Laboratorium',
            'email' => 'pic.lab@rsudsidawangi.id',
            'password' => bcrypt('password'),
            'role' => 'unit',
            'department_id' => $this->deptOther->id,
            'is_active' => true,
        ]);

        $partner = Partner::first();

        $this->agreement = Agreement::create([
            'reference_no' => 'TALA/2026/0999',
            'title' => 'Kerja Sama Pendidikan Klinis FK UGJ 2026',
            'partner_id' => $partner->id,
            'department_id' => $this->deptDiklat->id,
            'category' => 'Pendidikan',
            'stage' => '6',
            'status' => 'aktif',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYears(2)->toDateString(),
            'created_by_id' => $this->humas->id,
            'stage_entered_at' => now(),
        ]);
    }

    public function test_guest_cannot_upload_signed_document(): void
    {
        $file = UploadedFile::fake()->create('mou_final.pdf', 1000, 'application/pdf');

        $response = $this->post(route('agreements.signed-document.upload', $this->agreement), [
            'signed_file' => $file,
        ]);

        $response->assertRedirect(route('login'));
        $this->assertEquals(0, AgreementDocument::where('category', 'signed_mou')->count());
    }

    public function test_admin_and_humas_can_upload_final_signed_mou(): void
    {
        $file = UploadedFile::fake()->create('mou_final_ugj_signed.pdf', 1500, 'application/pdf');

        $response = $this->actingAs($this->humas)->post(route('agreements.signed-document.upload', $this->agreement), [
            'signed_file' => $file,
            'title' => 'Naskah Asli MoU Bersama FK UGJ (Bertanda Tangan & Cap)',
            'signed_date' => '2026-09-25',
            'official_no' => '045/MoU/RSD/2026',
            'partner_official_no' => '088/FK-UGJ/IX/2026',
            'notes' => 'Naskah asli fisik rangkap 2 disimpan di brankas arsip hukum.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('agreement_documents', [
            'agreement_id' => $this->agreement->id,
            'category' => 'signed_mou',
            'file_name' => 'mou_final_ugj_signed.pdf',
            'version' => 1,
            'uploaded_by_id' => $this->humas->id,
            'uploader_note' => 'Naskah asli fisik rangkap 2 disimpan di brankas arsip hukum.',
        ]);

        // Pastikan agreement diperbarui
        $this->agreement->refresh();
        $this->assertEquals('045/MoU/RSD/2026', $this->agreement->official_no);
        $this->assertEquals('088/FK-UGJ/IX/2026', $this->agreement->partner_official_no);
        $this->assertEquals('2026-09-25', $this->agreement->signed_date->toDateString());
        $this->assertTrue($this->agreement->hasSignedDocument());
        $this->assertNotNull($this->agreement->latest_signed_document);

        // Pastikan audit activity log tercatat
        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => Agreement::class,
            'subject_id' => $this->agreement->id,
            'action' => 'agreement.signed_document_uploaded',
        ]);
    }

    public function test_legal_can_upload_final_signed_mou(): void
    {
        $file = UploadedFile::fake()->create('naskah_legal_sah.pdf', 800, 'application/pdf');

        $response = $this->actingAs($this->legal)->post(route('agreements.signed-document.upload', $this->agreement), [
            'signed_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('agreement_documents', [
            'agreement_id' => $this->agreement->id,
            'category' => 'signed_mou',
            'uploaded_by_id' => $this->legal->id,
        ]);
    }

    public function test_authorized_pic_can_upload_for_their_department_agreement(): void
    {
        $file = UploadedFile::fake()->create('naskah_unit_diklat.pdf', 1200, 'application/pdf');

        $response = $this->actingAs($this->picDiklat)->post(route('agreements.signed-document.upload', $this->agreement), [
            'signed_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    public function test_unrelated_pic_cannot_upload_signed_document_for_other_department(): void
    {
        $file = UploadedFile::fake()->create('naskah_illegal.pdf', 1200, 'application/pdf');

        $response = $this->actingAs($this->picOther)->post(route('agreements.signed-document.upload', $this->agreement), [
            'signed_file' => $file,
        ]);

        $response->assertForbidden();
    }

    public function test_upload_increments_version_for_revision(): void
    {
        $fileV1 = UploadedFile::fake()->create('mou_v1.pdf', 1000, 'application/pdf');
        $this->actingAs($this->humas)->post(route('agreements.signed-document.upload', $this->agreement), [
            'signed_file' => $fileV1,
        ]);

        $fileV2 = UploadedFile::fake()->create('mou_v2_addendum.pdf', 1100, 'application/pdf');
        $this->actingAs($this->humas)->post(route('agreements.signed-document.upload', $this->agreement), [
            'signed_file' => $fileV2,
            'title' => 'Naskah Revisi MoU Final Bertanda Tangan (v2)',
        ]);

        $this->agreement->refresh();
        $this->assertEquals(2, $this->agreement->signedDocuments()->count());
        $this->assertEquals(2, $this->agreement->latest_signed_document->version);
        $this->assertEquals('mou_v2_addendum.pdf', $this->agreement->latest_signed_document->file_name);
    }

    public function test_non_pdf_file_is_rejected(): void
    {
        $wordFile = UploadedFile::fake()->create('mou_final.docx', 1000, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $response = $this->actingAs($this->admin)->post(route('agreements.signed-document.upload', $this->agreement), [
            'signed_file' => $wordFile,
        ]);

        $response->assertSessionHasErrors('signed_file');
        $this->assertEquals(0, AgreementDocument::where('category', 'signed_mou')->count());
    }

    public function test_mou_detail_page_displays_prominent_final_signed_card_when_uploaded(): void
    {
        // Kondisi 1: Belum diunggah -> muncul peringatan vital
        $resBefore = $this->actingAs($this->humas)->get(route('agreements.show', $this->agreement));
        $resBefore->assertOk();
        $resBefore->assertSee('Berkas Naskah MoU Final Bertanda Tangan Belum Diunggah');
        $resBefore->assertSee('Unggah Berkas MoU Final Sekarang');

        // Unggah naskah final
        $file = UploadedFile::fake()->create('naskah_resmi_ugj_2026.pdf', 2000, 'application/pdf');
        $this->actingAs($this->humas)->post(route('agreements.signed-document.upload', $this->agreement), [
            'signed_file' => $file,
            'title' => 'Naskah Asli MoU Final UGJ 2026',
        ]);

        // Kondisi 2: Sudah diunggah -> banner vital hijau sah berkekuatan hukum muncul
        $resAfter = $this->actingAs($this->humas)->get(route('agreements.show', $this->agreement));
        $resAfter->assertOk();
        $resAfter->assertSee('Naskah Sah Berkekuatan Hukum');
        $resAfter->assertSee('Naskah Asli MoU Final Bertanda Tangan Kedua Belah Pihak');
        $resAfter->assertSee('naskah_resmi_ugj_2026.pdf');
        $resAfter->assertSee('Buka Pratinjau Naskah PDF');
        $resAfter->assertSee('Unduh Berkas Asli');
    }

    public function test_active_agreements_index_displays_final_file_column(): void
    {
        $response = $this->actingAs($this->humas)->get(route('agreements.active'));
        $response->assertOk();
        $response->assertSee('Berkas Final Sah');

        // Belum ada berkas
        $response->assertSee('Belum Ada');

        // Setelah diunggah berkas
        $file = UploadedFile::fake()->create('scan_mou_sah.pdf', 1000, 'application/pdf');
        $this->actingAs($this->humas)->post(route('agreements.signed-document.upload', $this->agreement), [
            'signed_file' => $file,
        ]);

        $responseAfter = $this->actingAs($this->humas)->get(route('agreements.active'));
        $responseAfter->assertOk();
        $responseAfter->assertSee('v1 Sah');
        $responseAfter->assertSee('Unduh');
    }
}
