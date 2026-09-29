<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\Partner;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportAndExportTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $admin;
    protected User $humas;
    protected Partner $partner;
    protected Department $departmentA;
    protected Department $departmentB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('role', 'admin')->first();
        $this->humas = User::where('role', 'humas')->first();
        $this->partner = Partner::first();

        $this->departmentA = Department::first();
        $this->departmentB = Department::create([
            'name' => 'Instalasi Rekam Medis & SIMRS',
            'code' => 'SIMRS',
            'is_active' => true,
        ]);
    }

    public function test_authenticated_user_can_view_report_page(): void
    {
        // Buat beberapa MoU dengan variasi status
        Agreement::create([
            'reference_no' => 'TALA/REP/001',
            'official_no' => 'HK.01/RSUD/REP-001/2026',
            'title' => 'Kerja Sama Pelayanan Hemodialisa',
            'partner_id' => $this->partner->id,
            'department_id' => $this->departmentA->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'aktif',
            'stage' => '6',
            'start_date' => Carbon::now()->subMonths(3),
            'end_date' => Carbon::now()->addMonths(9),
            'is_auto_renewal' => false,
            'stage_entered_at' => Carbon::now()->subMonths(3),
        ]);

        Agreement::create([
            'reference_no' => 'TALA/REP/002',
            'title' => 'Usulan Sistem Informasi Radiologi',
            'partner_id' => $this->partner->id,
            'department_id' => $this->departmentB->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'proses',
            'stage' => '2',
            'stage_entered_at' => now(),
        ]);

        $response = $this->actingAs($this->humas)->get(route('reports.index'));

        $response->assertStatus(200);
        $response->assertSee('Laporan');
        $response->assertSee('Unduh Excel (.xlsx)');
        $response->assertSee('Unduh PDF Resmi');
        $response->assertSee('Kerja Sama Pelayanan Hemodialisa');
        $response->assertSee('Usulan Sistem Informasi Radiologi');
        $response->assertSee('PIC Mitra');
        if ($this->partner->pic_name) {
            $response->assertSee($this->partner->pic_name);
        }
    }

    public function test_report_searches_by_pic_mitra_name_and_contact(): void
    {
        $customPartner = Partner::create([
            'name' => 'PT Bio Farma Persero',
            'category' => 'faskes',
            'address' => 'Jl. Pasteur No. 28 Bandung',
            'city' => 'Bandung',
            'pic_name' => 'Ahmad Suhendra, M.Biomed',
            'pic_phone' => '081299887766',
            'pic_email' => 'suhendra@biofarma.co.id',
            'status' => 'aktif',
        ]);

        $customAgr = Agreement::create([
            'reference_no' => 'TALA/REP/BIO-01',
            'title' => 'Pengadaan Vaksin & Riset Klinis Biofarma',
            'partner_id' => $customPartner->id,
            'department_id' => $this->departmentA->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'aktif',
            'stage' => '6',
            'start_date' => Carbon::now()->subMonths(1),
            'end_date' => Carbon::now()->addMonths(11),
            'is_auto_renewal' => false,
            'stage_entered_at' => Carbon::now()->subMonths(1),
        ]);

        // Cari berdasarkan nama PIC Mitra
        $response = $this->actingAs($this->humas)->get(route('reports.index', [
            'search' => 'Suhendra',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Pengadaan Vaksin & Riset Klinis Biofarma');
        $response->assertSee('Ahmad Suhendra, M.Biomed');
        $response->assertSee('081299887766');
    }

    public function test_report_filters_by_department_and_status(): void
    {
        // MoU Bagian A (Aktif)
        Agreement::create([
            'reference_no' => 'TALA/REP/DEPTA',
            'title' => 'MoU Khusus Bagian A Aktif',
            'partner_id' => $this->partner->id,
            'department_id' => $this->departmentA->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'aktif',
            'stage' => '6',
            'start_date' => Carbon::now()->subMonths(1),
            'end_date' => Carbon::now()->addMonths(11),
            'is_auto_renewal' => false,
            'stage_entered_at' => Carbon::now()->subMonths(1),
        ]);

        // MoU Bagian B (Batal)
        Agreement::create([
            'reference_no' => 'TALA/REP/DEPTB',
            'title' => 'MoU Khusus Bagian B Batal',
            'partner_id' => $this->partner->id,
            'department_id' => $this->departmentB->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'batal',
            'stage' => '3',
            'stage_entered_at' => Carbon::now()->subMonths(2),
        ]);

        // Filter: Hanya Bagian A
        $responseDeptA = $this->actingAs($this->humas)->get(route('reports.index', [
            'department_id' => $this->departmentA->id,
        ]));
        $responseDeptA->assertStatus(200);
        $responseDeptA->assertSee('MoU Khusus Bagian A Aktif');
        $responseDeptA->assertDontSee('MoU Khusus Bagian B Batal');

        // Filter: Status Batal
        $responseBatal = $this->actingAs($this->humas)->get(route('reports.index', [
            'status' => 'batal',
        ]));
        $responseBatal->assertStatus(200);
        $responseBatal->assertSee('MoU Khusus Bagian B Batal');
        $responseBatal->assertDontSee('MoU Khusus Bagian A Aktif');
    }

    public function test_report_exports_excel_file_stream(): void
    {
        Agreement::create([
            'reference_no' => 'TALA/XLS/001',
            'official_no' => 'HK.01/RSUD/XLS/2026',
            'title' => 'MoU Untuk Ekspor Excel',
            'partner_id' => $this->partner->id,
            'department_id' => $this->departmentA->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'aktif',
            'stage' => '6',
            'start_date' => Carbon::now()->subMonths(2),
            'end_date' => Carbon::now()->addMonths(10),
            'is_auto_renewal' => false,
            'stage_entered_at' => Carbon::now()->subMonths(2),
        ]);

        $response = $this->actingAs($this->humas)->get(route('reports.excel', [
            'department_id' => $this->departmentA->id,
            'status' => 'aktif',
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('Laporan_MoU_RSUD_Sidawangi', $response->headers->get('Content-Disposition'));
    }

    public function test_report_exports_pdf_file_stream(): void
    {
        Agreement::create([
            'reference_no' => 'TALA/PDF/001',
            'official_no' => 'HK.01/RSUD/PDF/2026',
            'title' => 'MoU Untuk Ekspor PDF',
            'partner_id' => $this->partner->id,
            'department_id' => $this->departmentA->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'aktif',
            'stage' => '6',
            'start_date' => Carbon::now()->subMonths(2),
            'end_date' => Carbon::now()->addMonths(10),
            'is_auto_renewal' => false,
            'stage_entered_at' => Carbon::now()->subMonths(2),
        ]);

        $response = $this->actingAs($this->humas)->get(route('reports.pdf', [
            'status' => 'all',
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Laporan_MoU_RSUD_Sidawangi', $response->headers->get('Content-Disposition'));
    }

    public function test_report_searches_and_displays_partner_official_no(): void
    {
        $agreement = Agreement::create([
            'reference_no' => 'TALA/DUAL/001',
            'official_no' => '045/RSUD/2026',
            'partner_official_no' => '999/MITRA/VI/2026',
            'title' => 'Kerja Sama Riset Laboratorium Terpadu',
            'partner_id' => $this->partner->id,
            'department_id' => $this->departmentA->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'aktif',
            'stage' => '6',
            'start_date' => Carbon::now()->subMonths(1),
            'end_date' => Carbon::now()->addMonths(11),
            'is_auto_renewal' => false,
            'stage_entered_at' => Carbon::now()->subMonths(1),
        ]);

        // Cari berdasarkan nomor resmi Mitra
        $response = $this->actingAs($this->humas)->get(route('reports.index', [
            'search' => '999/MITRA',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Kerja Sama Riset Laboratorium Terpadu');
        $response->assertSee('999/MITRA/VI/2026');
        $response->assertSee('045/RSUD/2026');
    }
}
