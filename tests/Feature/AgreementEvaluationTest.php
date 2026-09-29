<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\AgreementEvaluation;
use App\Models\Department;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgreementEvaluationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Department $department;
    protected Partner $partner;
    protected Agreement $agreement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->department = Department::firstOrCreate(
            ['code' => 'YANMED'],
            ['name' => 'Bidang Pelayanan Medik']
        );

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'department_id' => $this->department->id,
        ]);

        $this->partner = Partner::create([
            'name' => 'Laboratorium Klinik Pramita Cirebon',
            'category' => 'faskes',
            'address' => 'Jl. Kartini No. 10 Cirebon',
            'pic_name' => 'dr. Anton',
        ]);

        $this->agreement = Agreement::create([
            'reference_no' => 'TALA/2026/0101',
            'title' => 'Kerja Sama Pelayanan Laboratorium Rujukan Khusus',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'category' => 'Fasilitas Kesehatan Rujukan',
            'stage' => '6',
            'status' => 'aktif',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
        ]);
    }

    public function test_can_store_agreement_evaluation(): void
    {
        $response = $this->actingAs($this->admin)->post(route('agreements.evaluations.store', $this->agreement), [
            'evaluation_date' => now()->toDateString(),
            'period' => 'Tahunan 2026',
            'score_rights_obligations' => 5,
            'score_timeliness' => 4,
            'score_communication' => 5,
            'score_compliance' => 5,
            'score_service_impact' => 4,
            'recommendation' => 'perpanjang_tanpa_catatan',
            'notes' => 'Pelayanan laboratorium rujukan sangat memuaskan, turn around time hasil lab sesuai SLA.',
            'action_plan' => 'Tingkatkan integrasi bridging hasil lab ke sistem SIMRS.',
        ]);

        $response->assertSessionHas('success');

        // Check evaluation created with correct average score: (5+4+5+5+4)/5 = 4.60
        $this->assertDatabaseHas('agreement_evaluations', [
            'agreement_id' => $this->agreement->id,
            'period' => 'Tahunan 2026',
            'average_score' => 4.60,
            'recommendation' => 'perpanjang_tanpa_catatan',
        ]);
    }

    public function test_can_delete_evaluation(): void
    {
        $eval = AgreementEvaluation::create([
            'agreement_id' => $this->agreement->id,
            'evaluator_id' => $this->admin->id,
            'evaluation_date' => now()->toDateString(),
            'period' => 'Uji Hapus',
            'score_rights_obligations' => 4,
            'score_timeliness' => 4,
            'score_communication' => 4,
            'score_compliance' => 4,
            'score_service_impact' => 4,
            'average_score' => 4.00,
            'recommendation' => 'tinjau_ulang',
            'notes' => 'Catatan telaah uji coba.',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('agreements.evaluations.destroy', [$this->agreement, $eval]));

        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('agreement_evaluations', ['id' => $eval->id]);
    }
}
