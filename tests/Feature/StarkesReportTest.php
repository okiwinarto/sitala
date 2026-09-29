<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\AgreementEvaluation;
use App\Models\Department;
use App\Models\Partner;
use App\Models\Pks;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StarkesReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Department $department;
    protected Partner $partner1;
    protected Partner $partner2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->department = Department::firstOrCreate(
            ['code' => 'MEDIS'],
            ['name' => 'Pelayanan Medis']
        );

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'department_id' => $this->department->id,
        ]);

        $this->partner1 = Partner::create([
            'name' => 'Klinik Rujukan Utama',
            'category' => 'faskes',
            'address' => 'Cirebon',
        ]);

        $this->partner2 = Partner::create([
            'name' => 'CV Jasa Pengamanan',
            'category' => 'vendor',
            'address' => 'Cirebon',
        ]);
    }

    public function test_can_filter_reports_by_starkes_contract_type(): void
    {
        // 1 Kontrak Klinis (TKRS 6)
        $klinis = Agreement::create([
            'reference_no' => 'TALA/2026/0201',
            'title' => 'Kerja Sama Pelayanan Radiologi',
            'partner_id' => $this->partner1->id,
            'department_id' => $this->department->id,
            'category' => 'Fasilitas Kesehatan Rujukan',
            'stage' => '6',
            'status' => 'aktif',
            'starkes_contract_type' => 'klinis',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
        ]);

        // 1 Kontrak Manajemen (TKRS 7)
        $manajemen = Agreement::create([
            'reference_no' => 'TALA/2026/0202',
            'title' => 'Kerja Sama Pengamanan Gedung RSUD',
            'partner_id' => $this->partner2->id,
            'department_id' => $this->department->id,
            'category' => 'Pengadaan & Vendor',
            'stage' => '6',
            'status' => 'aktif',
            'starkes_contract_type' => 'manajemen',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
        ]);

        // Beri evaluasi untuk kontrak klinis
        AgreementEvaluation::create([
            'agreement_id' => $klinis->id,
            'evaluator_id' => $this->admin->id,
            'evaluation_date' => now()->toDateString(),
            'period' => 'Tahunan 2026',
            'score_rights_obligations' => 5,
            'score_timeliness' => 5,
            'score_communication' => 5,
            'score_compliance' => 5,
            'score_service_impact' => 5,
            'average_score' => 5.0,
            'recommendation' => 'perpanjang_tanpa_catatan',
            'notes' => 'Sangat patuh pada standar akreditasi.',
        ]);

        // Request filter: klinis
        $responseKlinis = $this->actingAs($this->admin)->get(route('reports.index', ['starkes_type' => 'klinis']));
        $responseKlinis->assertStatus(200);
        $responseKlinis->assertSee('Kerja Sama Pelayanan Radiologi');
        $responseKlinis->assertDontSee('Kerja Sama Pengamanan Gedung RSUD');
        $responseKlinis->assertSee('STARKES Klinis');
        $responseKlinis->assertSee('Ter-evaluasi');

        // Request filter: manajemen
        $responseManajemen = $this->actingAs($this->admin)->get(route('reports.index', ['starkes_type' => 'manajemen']));
        $responseManajemen->assertStatus(200);
        $responseManajemen->assertSee('Kerja Sama Pengamanan Gedung RSUD');
        $responseManajemen->assertDontSee('Kerja Sama Pelayanan Radiologi');
        $responseManajemen->assertSee('STARKES Manajemen');
        $responseManajemen->assertSee('Belum Evaluasi');
    }
}
