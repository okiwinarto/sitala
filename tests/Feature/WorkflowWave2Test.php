<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\AgreementDocument;
use App\Models\Department;
use App\Models\Partner;
use App\Models\User;
use App\Services\AgreementStageService;
use Carbon\Carbon;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowWave2Test extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_stage_5_cannot_be_bypassed_via_advance_stage(): void
    {
        $humas = User::where('role', 'humas')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $agreement = Agreement::create([
            'reference_no' => 'TALA/W2/001',
            'title' => 'MoU Tahap 5 Anti Bypass',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'scope' => 'Ruang lingkup',
            'stage' => '5',
            'status' => 'proses',
            'stage_entered_at' => now(),
            'created_by_id' => $humas->id,
        ]);

        $gate = AgreementStageService::evaluateGate($agreement);
        $this->assertFalse($gate['can_advance']);

        $this->expectException(Exception::class);
        AgreementStageService::advanceStage($agreement, $humas);
    }

    public function test_illegal_state_transitions_are_blocked(): void
    {
        $admin = User::where('role', 'admin')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $cancelled = Agreement::create([
            'reference_no' => 'TALA/W2/002',
            'title' => 'MoU Dibatalkan',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'scope' => 'Ruang lingkup',
            'stage' => '1',
            'status' => 'batal',
            'cancellation_reason' => 'Batal sepihak',
            'stage_entered_at' => now(),
        ]);

        try {
            AgreementStageService::advanceStage($cancelled, $admin);
            $this->fail('Cancelled agreement should not advance.');
        } catch (Exception $e) {
            $this->assertStringContainsString('proses', $e->getMessage());
        }

        $active = Agreement::create([
            'reference_no' => 'TALA/W2/003',
            'title' => 'MoU Aktif Tahap 6',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'scope' => 'Ruang lingkup',
            'stage' => '6',
            'status' => 'aktif',
            'start_date' => Carbon::today()->subMonth(),
            'end_date' => Carbon::today()->addMonths(11),
            'stage_entered_at' => now(),
        ]);

        try {
            AgreementStageService::rollbackStage($active, $admin, 'Coba rollback aktif');
            $this->fail('Active Stage 6 agreement should not rollback.');
        } catch (Exception $e) {
            $this->assertStringContainsString('proses', $e->getMessage());
        }
    }

    public function test_reopen_stage_6_cancelled_agreement_restores_aktif_or_kedaluwarsa(): void
    {
        $admin = User::where('role', 'admin')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $cancelledFuture = Agreement::create([
            'reference_no' => 'TALA/W2/004',
            'title' => 'MoU Aktif Dibatalkan Lalu Dibuka Kembali',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'stage' => '6',
            'status' => 'batal',
            'end_date' => Carbon::today()->addMonths(6),
            'stage_entered_at' => now(),
        ]);

        $reopened = AgreementStageService::reopenAgreement($cancelledFuture, $admin);
        $this->assertEquals('aktif', $reopened->status);

        $cancelledPast = Agreement::create([
            'reference_no' => 'TALA/W2/005',
            'title' => 'MoU Expired Dibatalkan Lalu Dibuka Kembali',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'stage' => '6',
            'status' => 'batal',
            'end_date' => Carbon::today()->subDays(5),
            'stage_entered_at' => now(),
        ]);

        $reopenedPast = AgreementStageService::reopenAgreement($cancelledPast, $admin);
        $this->assertEquals('kedaluwarsa', $reopenedPast->status);
    }

    public function test_signed_document_relation_works_even_with_higher_draft_versions(): void
    {
        $admin = User::where('role', 'admin')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $agreement = Agreement::create([
            'reference_no' => 'TALA/W2/006',
            'title' => 'MoU Multi Revisi Draft',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'stage' => '6',
            'status' => 'aktif',
            'end_date' => Carbon::today()->addYear(),
            'stage_entered_at' => now(),
        ]);

        $signed = AgreementDocument::create([
            'agreement_id' => $agreement->id,
            'category' => 'signed_mou',
            'title' => 'Signed MoU v1',
            'file_path' => 'agreements/test/signed.pdf',
            'file_name' => 'signed.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'version' => 1,
            'uploaded_by_id' => $admin->id,
        ]);

        AgreementDocument::create([
            'agreement_id' => $agreement->id,
            'category' => 'draft_awal',
            'title' => 'Draft v2',
            'file_path' => 'agreements/test/draft2.pdf',
            'file_name' => 'draft2.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'version' => 2,
            'uploaded_by_id' => $admin->id,
        ]);

        AgreementDocument::create([
            'agreement_id' => $agreement->id,
            'category' => 'draft_akhir',
            'title' => 'Draft Akhir v3',
            'file_path' => 'agreements/test/draft3.pdf',
            'file_name' => 'draft3.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'version' => 3,
            'uploaded_by_id' => $admin->id,
        ]);

        $loaded = Agreement::with('signedDocument')->find($agreement->id);
        $this->assertNotNull($loaded->signedDocument);
        $this->assertEquals($signed->id, $loaded->signedDocument->id);
        $this->assertTrue($loaded->hasSignedDocument());
    }

    public function test_expiry_status_respects_kedaluwarsa_even_with_future_end_date(): void
    {
        $partner = Partner::first();
        $dept = Department::first();

        $archived = Agreement::create([
            'reference_no' => 'TALA/W2/007',
            'title' => 'MoU Diarsipkan Karena Perpanjangan Selesai',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'stage' => '6',
            'status' => 'kedaluwarsa',
            'end_date' => Carbon::today()->addMonths(4),
            'stage_entered_at' => now(),
        ]);

        $badge = $archived->expiryStatus();
        $this->assertEquals('kedaluwarsa', $badge['key']);
    }

    public function test_dashboard_scopes_unit_kpis_and_uses_prd_role_stages(): void
    {
        $deptA = Department::first();
        $deptB = Department::create([
            'name' => 'Instalasi Laboratorium',
            'code' => 'LAB',
            'is_active' => true,
        ]);

        $unitA = User::factory()->create([
            'role' => 'unit',
            'department_id' => $deptA->id,
            'is_active' => true,
        ]);

        $humas = User::where('role', 'humas')->first();
        $legal = User::where('role', 'legal')->first();
        $partner = Partner::first();

        Agreement::create([
            'reference_no' => 'TALA/W2/DASH-B',
            'title' => 'MoU Rahasia Laboratorium',
            'partner_id' => $partner->id,
            'department_id' => $deptB->id,
            'stage' => '1',
            'status' => 'proses',
            'stage_entered_at' => now(),
        ]);

        Agreement::create([
            'reference_no' => 'TALA/W2/DASH-EXP-B',
            'title' => 'MoU Kritis Laboratorium',
            'partner_id' => $partner->id,
            'department_id' => $deptB->id,
            'stage' => '6',
            'status' => 'aktif',
            'end_date' => Carbon::today()->addDays(10),
            'stage_entered_at' => now(),
        ]);

        Agreement::create([
            'reference_no' => 'TALA/W2/DASH-LGL',
            'title' => 'MoU Drafting Awal Legal',
            'partner_id' => $partner->id,
            'department_id' => $deptA->id,
            'stage' => '3',
            'status' => 'proses',
            'stage_entered_at' => now(),
        ]);

        $unitRes = $this->actingAs($unitA)->get(route('dashboard'));
        $unitRes->assertStatus(200);
        $unitRes->assertDontSee('MoU Rahasia Laboratorium');
        $unitRes->assertDontSee('MoU Kritis Laboratorium');

        $legalRes = $this->actingAs($legal)->get(route('dashboard'));
        $legalRes->assertStatus(200);
        $legalRes->assertSee('MoU Drafting Awal Legal');
        $legalRes->assertDontSee('MoU Rahasia Laboratorium');

        $humasRes = $this->actingAs($humas)->get(route('dashboard'));
        $humasRes->assertStatus(200);
        $humasRes->assertSee('MoU Rahasia Laboratorium');
    }

    public function test_department_can_be_deactivated_when_is_active_is_omitted(): void
    {
        $admin = User::where('role', 'admin')->first();
        $dept = Department::create([
            'name' => 'Unit Uji Nonaktif',
            'code' => 'UJINON',
            'is_active' => true,
        ]);

        $res = $this->actingAs($admin)->put(route('departments.update', $dept), [
            'name' => 'Unit Uji Nonaktif',
            'code' => 'UJINON',
        ]);

        $res->assertRedirect(route('departments.index'));
        $this->assertFalse((bool) $dept->fresh()->is_active);
    }
}
