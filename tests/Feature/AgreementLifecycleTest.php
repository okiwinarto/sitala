<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\AgreementDocument;
use App\Models\AgreementRequirement;
use App\Models\Department;
use App\Models\Partner;
use App\Models\User;
use App\Services\AgreementStageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AgreementLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * Test process listing and Kanban board can be rendered.
     */
    public function test_can_render_process_index_and_kanban_view(): void
    {
        $humas = User::where('role', 'humas')->first();

        // Kanban view
        $response = $this->actingAs($humas)->get('/agreements/process?view=kanban');
        $response->assertStatus(200);
        $response->assertSee('Papan Kanban');

        // Table view
        $responseTable = $this->actingAs($humas)->get('/agreements/process?view=table');
        $responseTable->assertStatus(200);
        $responseTable->assertSee('Nomor Referensi');
    }

    /**
     * Test agreement detail page (show.blade.php) renders cleanly without view errors.
     */
    public function test_can_render_agreement_detail_page(): void
    {
        $humas = User::where('role', 'humas')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $agreement = Agreement::create([
            'reference_no' => 'TALA/2026/0888',
            'title' => 'Pengujian Render View Show Detail',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Pendidikan',
            'stage' => '1',
            'status' => 'proses',
            'created_by_id' => $humas->id,
            'stage_entered_at' => now(),
        ]);

        $response = $this->actingAs($humas)->get('/agreements/' . $agreement->id);
        $response->assertStatus(200);
        $response->assertSee($agreement->reference_no);
        $response->assertSee('Ringkasan MoU');
        $response->assertSee('Persyaratan');
        $response->assertSee('Dokumen');
    }

    /**
     * Test Humas can initiate MoU, generating automatic reference number and checklist.
     */
    public function test_humas_can_initiate_mou_with_auto_ref_and_auto_checklist(): void
    {
        $humas = User::where('role', 'humas')->first();
        $partner = Partner::where('category', 'pendidikan')->first();
        $dept = Department::where('code', 'DIKLAT')->first();

        $response = $this->actingAs($humas)->post('/agreements', [
            'title' => 'Kerja Sama Stase Mahasiswa Kedokteran 2026',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Pendidikan & Penelitian',
            'scope' => 'Penyelenggaraan stase kepaniteraan klinik mahasiswa kedokteran.',
            'planned_duration_months' => 24,
        ]);

        $agreement = Agreement::where('title', 'Kerja Sama Stase Mahasiswa Kedokteran 2026')->first();
        $this->assertNotNull($agreement);
        $this->assertStringStartsWith('TALA/', $agreement->reference_no);
        $this->assertEquals('1', $agreement->stage);
        $this->assertEquals('proses', $agreement->status);

        // Checklist auto generated for pendidikan (5 items)
        $this->assertGreaterThan(0, $agreement->requirements()->count());

        $response->assertRedirect('/agreements/' . $agreement->id);
    }

    /**
     * Test duplicate detection API.
     */
    public function test_duplicate_detection_api(): void
    {
        $humas = User::where('role', 'humas')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $agreement = AgreementStageService::createAgreement([
            'title' => 'MoU Eksisting Rumah Sakit',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Pendidikan & Penelitian',
            'scope' => 'Ruang lingkup kerja sama.',
            'planned_duration_months' => 12,
        ], $humas);

        $response = $this->actingAs($humas)->getJson("/agreements/check-duplicate?partner_id={$partner->id}&title=Eksisting");
        $response->assertStatus(200);
        $response->assertJson(['has_duplicate' => true]);
    }

    /**
     * Test Gate 2: cannot advance if mandatory requirements are incomplete.
     */
    public function test_gate_2_enforcement_cannot_advance_with_unfulfilled_mandatory_requirements(): void
    {
        $humas = User::where('role', 'humas')->first();
        $partner = Partner::where('category', 'pendidikan')->first();
        $dept = Department::first();

        $agreement = AgreementStageService::createAgreement([
            'title' => 'Uji Gate Persyaratan',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Pendidikan & Penelitian',
            'scope' => 'Ruang lingkup lengkap.',
            'planned_duration_months' => 12,
        ], $humas);

        // Move to Stage 2
        AgreementStageService::advanceStage($agreement, $humas);
        $this->assertEquals('2', $agreement->fresh()->stage);

        // Try to advance from Stage 2 while requirements are false -> should fail
        $response = $this->actingAs($humas)->post("/agreements/{$agreement->id}/advance");
        $response->assertSessionHas('error');
        $this->assertEquals('2', $agreement->fresh()->stage);

        // Fulfill all mandatory requirements
        $agreement->requirements()->update(['is_fulfilled' => true]);

        // Advance should now succeed to Stage 3
        $responseSuccess = $this->actingAs($humas)->post("/agreements/{$agreement->id}/advance");
        $responseSuccess->assertSessionHas('success');
        $this->assertEquals('3', $agreement->fresh()->stage);
    }

    /**
     * Test Gate 3: cannot advance from Stage 3 without draft_awal document.
     */
    public function test_gate_3_enforcement_requires_draft_awal_document(): void
    {
        Storage::fake('local');
        $legal = User::where('role', 'legal')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $agreement = AgreementStageService::createAgreement([
            'title' => 'Uji Gate Legal Drafting',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Pendidikan & Penelitian',
            'scope' => 'Ruang lingkup terisi.',
            'planned_duration_months' => 12,
        ], $legal);

        $agreement->update(['stage' => '3']);

        // Attempt advance without draft_awal document -> fails
        $response = $this->actingAs($legal)->post("/agreements/{$agreement->id}/advance");
        $response->assertSessionHas('error');
        $this->assertEquals('3', $agreement->fresh()->stage);

        // Upload draft_awal
        $file = UploadedFile::fake()->create('draft_awal_v1.pdf', 500, 'application/pdf');
        $uploadResponse = $this->actingAs($legal)->post("/agreements/{$agreement->id}/documents", [
            'category' => 'draft_awal',
            'title' => 'Draf Awal Telaah Hukum.pdf',
            'file' => $file,
        ]);
        $uploadResponse->assertSessionHas('success');

        // Now advance should succeed to Stage 4
        $advanceResponse = $this->actingAs($legal)->post("/agreements/{$agreement->id}/advance");
        $advanceResponse->assertSessionHas('success');
        $this->assertEquals('4', $agreement->fresh()->stage);
    }

    /**
     * Test rollback stage requires reason and logs to stage_logs.
     */
    public function test_rollback_stage_requires_reason(): void
    {
        $legal = User::where('role', 'legal')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $agreement = AgreementStageService::createAgreement([
            'title' => 'Uji Rollback',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Pendidikan & Penelitian',
            'scope' => 'Ruang lingkup.',
            'planned_duration_months' => 12,
        ], $legal);

        $agreement->update(['stage' => '3']);

        // Empty reason -> validation error
        $response = $this->actingAs($legal)->post("/agreements/{$agreement->id}/rollback", [
            'reason' => '',
        ]);
        $response->assertSessionHasErrors('reason');
        $this->assertEquals('3', $agreement->fresh()->stage);

        // Valid reason -> rollbacks to Stage 2
        $responseValid = $this->actingAs($legal)->post("/agreements/{$agreement->id}/rollback", [
            'reason' => 'Ada dokumen pendukung akreditasi yang harus direvisi oleh mitra.',
        ]);
        $responseValid->assertSessionHas('success');
        $this->assertEquals('2', $agreement->fresh()->stage);

        $this->assertDatabaseHas('agreement_stage_logs', [
            'agreement_id' => $agreement->id,
            'from_stage' => '3',
            'to_stage' => '2',
            'action' => 'kembali',
        ]);
    }

    /**
     * Test Stage 5 completion marks agreement as active and sets dates.
     */
    public function test_stage_5_completion_activates_agreement(): void
    {
        Storage::fake('local');
        $pimpinan = User::where('role', 'pimpinan')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $agreement = AgreementStageService::createAgreement([
            'title' => 'Uji Penandatanganan Resmi',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Pelayanan Rujukan Medis',
            'scope' => 'Ruang lingkup rujukan.',
            'planned_duration_months' => 24,
        ], $pimpinan);

        $agreement->update(['stage' => '5']);

        $file = UploadedFile::fake()->create('scan_ttd_basah.pdf', 1200, 'application/pdf');

        $response = $this->actingAs($pimpinan)->post("/agreements/{$agreement->id}/complete", [
            'official_no' => '045/MoU/RSUD/2026',
            'partner_official_no' => '112/DIR/MITRA/2026',
            'signed_date' => '2026-09-28',
            'start_date' => '2026-10-01',
            'planned_duration_months' => 24,
            'is_auto_renewal' => 1,
            'notice_period_days' => 30,
            'signed_file' => $file,
        ]);

        $response->assertRedirect('/agreements/' . $agreement->id);
        $agreement->refresh();

        $this->assertEquals('6', $agreement->stage);
        $this->assertEquals('aktif', $agreement->status);
        $this->assertEquals('045/MoU/RSUD/2026', $agreement->official_no);
        $this->assertEquals('112/DIR/MITRA/2026', $agreement->partner_official_no);
        $this->assertEquals('RSD: 045/MoU/RSUD/2026 | Mitra: 112/DIR/MITRA/2026', $agreement->fullOfficialNumbers());
        $this->assertTrue($agreement->is_auto_renewal);
        $this->assertNotNull($agreement->end_date);
        $this->assertEquals(1, $agreement->documents()->where('category', 'signed_mou')->count());
    }

    /**
     * Test cancellation and reopening of an agreement.
     */
    public function test_cancel_and_reopen_agreement(): void
    {
        $pimpinan = User::where('role', 'pimpinan')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $agreement = AgreementStageService::createAgreement([
            'title' => 'Uji Batal dan Buka Kembali',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Lainnya',
            'scope' => 'Ruang lingkup.',
            'planned_duration_months' => 12,
        ], $pimpinan);

        // Cancel
        $cancelResponse = $this->actingAs($pimpinan)->post("/agreements/{$agreement->id}/cancel", [
            'cancel_reason' => 'Mitra membatalkan rencana ekspansi layanan.',
        ]);
        $cancelResponse->assertSessionHas('warning');
        $this->assertEquals('batal', $agreement->fresh()->status);

        // Reopen
        $reopenResponse = $this->actingAs($pimpinan)->post("/agreements/{$agreement->id}/reopen");
        $reopenResponse->assertSessionHas('success');
        $this->assertEquals('proses', $agreement->fresh()->status);
    }

    /**
     * Test reference number generation handles gaps and avoids duplicate key collisions.
     */
    public function test_reference_number_generation_handles_gaps_and_avoids_duplicate(): void
    {
        $year = date('Y');
        $partner = Partner::first();
        $dept = Department::first();
        $humas = User::where('role', 'humas')->first();

        // Create an agreement with high sequence e.g. 0037
        Agreement::create([
            'reference_no' => "TALA/{$year}/0037",
            'title' => 'Test High Sequence',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Pendidikan',
            'stage' => '1',
            'status' => 'proses',
            'created_by_id' => $humas->id,
            'stage_entered_at' => now(),
        ]);

        // Even though count of agreements in this test might be small (e.g. 1 or 2),
        // next generated reference number must be 0038, not 0002 or 0037
        $ref = AgreementStageService::generateReferenceNo();
        $this->assertEquals("TALA/{$year}/0038", $ref);

        // Also test creating agreement via service
        $newAgreement = AgreementStageService::createAgreement([
            'title' => 'Usulan Baru Pasca Gap',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Lainnya',
            'scope' => 'Ruang lingkup pengujian.',
            'planned_duration_months' => 12,
        ], $humas);

        $this->assertEquals("TALA/{$year}/0038", $newAgreement->reference_no);

        // Next one should be 0039
        $nextRef = AgreementStageService::generateReferenceNo();
        $this->assertEquals("TALA/{$year}/0039", $nextRef);
    }
}
