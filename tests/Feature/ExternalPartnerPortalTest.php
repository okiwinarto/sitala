<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\AgreementRequirement;
use App\Models\Department;
use App\Models\NotificationLog;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExternalPartnerPortalTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Department $department;
    protected Partner $partner;
    protected Agreement $agreement;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->department = Department::firstOrCreate(
            ['code' => 'DIKLAT'],
            ['name' => 'Bagian Diklat & Kerjasama']
        );

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'department_id' => $this->department->id,
        ]);

        $this->partner = Partner::create([
            'name' => 'Fakultas Kedokteran Universitas Swadaya Gunung Jati',
            'category' => 'pendidikan',
            'address' => 'Jl. Pemuda No. 32 Cirebon',
            'pic_name' => 'Dr. Hendra, M.Kes',
            'phone' => '081234567890',
            'email' => 'fk@ugj.ac.id',
        ]);

        $this->agreement = Agreement::create([
            'reference_no' => 'TALA/2026/0099',
            'official_no' => '045/MoU/UGJ/2026',
            'partner_official_no' => 'UGJ/FK/2026/01',
            'title' => 'Kerja Sama Pendidikan Klinik Mahasiswa Kedokteran',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'category' => 'Pendidikan & Penelitian',
            'stage' => '2',
            'status' => 'proses',
            'pic_user_id' => $this->admin->id,
            'created_by_id' => $this->admin->id,
        ]);

        $this->agreement->generateGuestUploadToken(14);
    }

    public function test_external_partner_can_view_portal_without_login(): void
    {
        $token = $this->agreement->guest_upload_token;

        $response = $this->get(route('portal.mitra.show', $token));

        $response->assertStatus(200);
        $response->assertSee('Portal Unggah Berkas Mitra');
        $response->assertSee('RSD SIDAWANGI');
        $response->assertSee($this->agreement->title);
        $response->assertSee($this->partner->name);
        $response->assertSee('No. RSD:');
        $response->assertSee('045/MoU/UGJ/2026');
        $response->assertSee('No. Mitra:');
        $response->assertSee('UGJ/FK/2026/01');
    }

    public function test_portal_returns_404_for_invalid_token(): void
    {
        $response = $this->get(route('portal.mitra.show', 'invalid-token-123456'));

        $response->assertStatus(404);
    }

    public function test_portal_shows_expired_view_if_token_is_past(): void
    {
        $this->agreement->update([
            'guest_upload_token_expires_at' => now()->subDay(),
        ]);

        $response = $this->get(route('portal.mitra.show', $this->agreement->guest_upload_token));

        $response->assertStatus(200);
        $response->assertSee('Tautan Telah Kedaluwarsa');
        $response->assertDontSee('045/MoU/UGJ/2026');
        $response->assertDontSee('UGJ/FK/2026/01');
    }

    public function test_external_partner_can_upload_document_via_magic_link(): void
    {
        $requirement = AgreementRequirement::create([
            'agreement_id' => $this->agreement->id,
            'title' => 'Surat Pengantar & Profil Fakultas',
            'is_mandatory' => true,
            'is_fulfilled' => false,
        ]);

        $file = UploadedFile::fake()->create('surat_pengantar.pdf', 500, 'application/pdf');

        $response = $this->post(route('portal.mitra.upload', $this->agreement->guest_upload_token), [
            'uploader_name' => 'Budi Santoso (Staf Tata Usaha FK UGJ)',
            'uploader_contact' => '081299887766',
            'requirement_id' => $requirement->id,
            'uploader_note' => 'Lampiran surat resmi dekanat.',
            'file' => $file,
        ]);

        $response->assertSessionHas('success');

        // Check document stored
        $this->assertDatabaseHas('agreement_documents', [
            'agreement_id' => $this->agreement->id,
            'title' => 'Surat Pengantar & Profil Fakultas',
            'is_external_upload' => true,
        ]);

        // Check requirement stays unfulfilled until Humas verifies, with note recorded
        $this->assertFalse($requirement->fresh()->is_fulfilled);
        $this->assertNull($requirement->fresh()->fulfilled_at);
        $this->assertStringContainsString('menunggu verifikasi Humas', (string) $requirement->fresh()->notes);

        // Check notification created
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $this->admin->id,
            'channel' => 'internal',
            'subject' => 'Berkas Diunggah oleh Mitra',
        ]);
    }
}
