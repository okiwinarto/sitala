<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\Partner;
use App\Models\Pks;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PksManagementTest extends TestCase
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
            ['code' => 'FARMASI'],
            ['name' => 'Instalasi Farmasi']
        );

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'department_id' => $this->department->id,
        ]);

        $this->partner = Partner::create([
            'name' => 'PT Kimia Farma Trading & Distribution',
            'category' => 'vendor',
            'address' => 'Jl. Veteran No. 1 Cirebon',
            'pic_name' => 'Bambang Irawan',
            'phone' => '081234567000',
        ]);

        $this->agreement = Agreement::create([
            'reference_no' => 'TALA/2026/0100',
            'official_no' => '045/MoU/RSUD-KF/2026',
            'partner_official_no' => 'KF/DIR/2026/088',
            'title' => 'MoU Penyediaan Obat dan Perbekalan Farmasi',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'category' => 'Pengadaan & Vendor',
            'stage' => '6',
            'status' => 'aktif',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
        ]);
    }

    public function test_authenticated_user_can_view_pks_index(): void
    {
        Pks::create([
            'agreement_id' => $this->agreement->id,
            'pks_number' => 'PKS/FAR/2026/001',
            'title' => 'PKS Pengadaan Obat Generik Triwulan I',
            'department_id' => $this->department->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(6)->toDateString(),
            'contract_value' => 250000000,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->get(route('pks.index'));

        $response->assertStatus(200);
        $response->assertSee('Rekapitulasi Perjanjian Kerja Sama (PKS)');
        $response->assertSee('PKS/FAR/2026/001');
        $response->assertSee('PKS Pengadaan Obat Generik Triwulan I');
        $response->assertSee('RSUD: 045/MoU/RSUD-KF/2026');
        $response->assertSee('Mitra: KF/DIR/2026/088');
    }

    public function test_can_create_pks_under_agreement(): void
    {
        $file = UploadedFile::fake()->create('naskah_pks.pdf', 300, 'application/pdf');

        $response = $this->actingAs($this->admin)->post(route('agreements.pks.store', $this->agreement), [
            'pks_number' => 'PKS/FAR/2026/002',
            'title' => 'PKS Teknis Distribusi Obat Siaga Bencana',
            'scope_of_work' => 'Penyaluran logistik farmasi darurat.',
            'department_id' => $this->department->id,
            'pic_name' => 'Apt. Siti Rahma, S.Farm',
            'pic_phone' => '081234567899',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'contract_value' => 75000000,
            'status' => 'aktif',
            'file' => $file,
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pks', [
            'agreement_id' => $this->agreement->id,
            'pks_number' => 'PKS/FAR/2026/002',
            'title' => 'PKS Teknis Distribusi Obat Siaga Bencana',
            'contract_value' => 75000000,
            'status' => 'aktif',
        ]);
    }

    public function test_can_delete_pks(): void
    {
        $pks = Pks::create([
            'agreement_id' => $this->agreement->id,
            'pks_number' => 'PKS/FAR/2026/003',
            'title' => 'PKS Uji Coba',
            'department_id' => $this->department->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('pks.destroy', $pks));

        $response->assertSessionHas('success');
        $this->assertSoftDeleted('pks', ['id' => $pks->id]);
    }
}
