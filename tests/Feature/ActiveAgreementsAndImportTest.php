<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\Department;
use App\Models\Partner;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ActiveAgreementsAndImportTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $humas;
    protected User $legal;
    protected Partner $partner;
    protected Department $department;

    protected function setUp(): void
    {
        parent::setUp();

        $this->humas = User::where('role', 'humas')->first();
        $this->legal = User::where('role', 'legal')->first();
        $this->partner = Partner::first();
        $this->department = Department::first();
    }

    /**
     * Test render halaman pemantauan MoU aktif dengan metrik ringkasan.
     */
    public function test_can_render_active_agreements_index_with_tabs_and_statistics(): void
    {
        $this->actingAs($this->humas);

        $res = $this->get(route('agreements.active'));
        $res->assertStatus(200);
        $res->assertSee('Manajemen & Pemantauan MoU Aktif');
        $res->assertSee('Semua MoU Aktif');
        $res->assertSee('Segera Berakhir');
        $res->assertSee('Kedaluwarsa');
        $res->assertSee('Klausul Auto-Renewal');
    }

    /**
     * Test pemfilteran tab cerdas (MoU segera berakhir <= 90 hari).
     */
    public function test_filter_active_agreements_by_tab_expiring_soon(): void
    {
        $this->actingAs($this->humas);

        // MoU 1: Berakhir dalam 20 hari (segera berakhir)
        $mouSoon = Agreement::create([
            'reference_no' => 'TALA/2026/0111',
            'official_no' => '011/MoU/RSUD/2025',
            'title' => 'Kerja Sama Segera Habis Masa Berlaku',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'stage' => '6',
            'status' => 'aktif',
            'start_date' => Carbon::now()->subMonths(11),
            'end_date' => Carbon::now()->addDays(20),
            'planned_duration_months' => 12,
            'created_by_id' => $this->humas->id,
        ]);

        // MoU 2: Berakhir dalam 300 hari (masih aman)
        $mouSafe = Agreement::create([
            'reference_no' => 'TALA/2026/0222',
            'official_no' => '022/MoU/RSUD/2026',
            'title' => 'Kerja Sama Masa Berlaku Masih Panjang',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'stage' => '6',
            'status' => 'aktif',
            'start_date' => Carbon::now(),
            'end_date' => Carbon::now()->addDays(300),
            'planned_duration_months' => 12,
            'created_by_id' => $this->humas->id,
        ]);

        // Akses tab segera berakhir
        $res = $this->get(route('agreements.active', ['tab' => 'expiring']));
        $res->assertStatus(200);
        $res->assertSee('Kerja Sama Segera Habis Masa Berlaku');
        $res->assertDontSee('Kerja Sama Masa Berlaku Masih Panjang');
    }

    /**
     * Test alur pengajuan perpanjangan MoU (Renewal Link).
     */
    public function test_user_can_initiate_agreement_renewal(): void
    {
        $this->actingAs($this->humas);

        $originalAgreement = Agreement::create([
            'reference_no' => 'TALA/2026/0333',
            'official_no' => '033/MoU/RSUD/2024',
            'title' => 'Kerja Sama Pengelolaan Laboratorium Diagnostik',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'category' => 'Pelayanan',
            'scope' => 'Pemeriksaan PCR dan patologi anatomi',
            'stage' => '6',
            'status' => 'aktif',
            'start_date' => Carbon::now()->subYears(2),
            'end_date' => Carbon::now()->addDays(15),
            'planned_duration_months' => 24,
            'created_by_id' => $this->humas->id,
        ]);

        $res = $this->post(route('agreements.renew', $originalAgreement));

        // Harus dialihkan ke detail MoU perpanjangan baru
        $res->assertRedirect();

        $renewal = Agreement::where('renewal_of_id', $originalAgreement->id)->first();
        $this->assertNotNull($renewal);
        $this->assertStringStartsWith('Perpanjangan:', $renewal->title);
        $this->assertEquals('2', $renewal->stage); // Langsung mulai di Tahap 2 (Pengumpulan Persyaratan)
        $this->assertEquals('proses', $renewal->status);
        $this->assertEquals($originalAgreement->partner_id, $renewal->partner_id);

        // Verifikasi log tahapan dan audit log
        $this->assertDatabaseHas('agreement_stage_logs', [
            'agreement_id' => $renewal->id,
            'action' => 'lanjut',
            'to_stage' => '2',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'agreement.renewal_initiated',
            'subject_type' => Agreement::class,
            'subject_id' => $renewal->id,
        ]);
    }

    /**
     * Test pengunduhan berkas template Excel resmi RSUD.
     */
    public function test_can_download_excel_import_template(): void
    {
        $this->actingAs($this->humas);

        $res = $this->get(route('agreements.import.template'));
        $res->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('Template_Impor_MoU_RSD_Sidawangi.xlsx', $res->headers->get('Content-Disposition'));
    }

    /**
     * Test impor massal data MoU eksisting dari berkas CSV.
     */
    public function test_can_bulk_import_agreements_from_csv(): void
    {
        $this->actingAs($this->humas);

        // Buat file CSV pengujian
        $csvData = "No,Nama Mitra,Kategori Mitra,Kode Unit Pengusung,Judul Kerja Sama,Nomor Resmi MoU,Tanggal Mulai,Tanggal Berakhir,Durasi (Bulan),Auto Renewal,Masa Sanggah Hari,Ruang Lingkup\n";
        $csvData .= "1,Universitas Majalengka,pendidikan,DIKLAT,Kerja Sama Penelitian Mahasiswa Kesehatan,088/MoU/UNMA/2024,2024-01-01,2025-01-01,12,TIDAK,30,Riset kesehatan masyarakat\n";
        $csvData .= "2,PT Medika Farma Sejahtera,vendor,FARMASI,Pengadaan Reagen Laboratorium Rutin,099/PKS/MFS/2026,2026-01-01,2027-01-01,12,YA,30,Penyediaan alat uji darah\n";

        $file = UploadedFile::fake()->createWithContent('data_mou_lama.csv', $csvData);

        $res = $this->post(route('agreements.import.process'), [
            'file' => $file,
        ]);

        $res->assertRedirect(route('agreements.active'));
        $res->assertSessionHas('success');

        // Verifikasi MoU 1 (Kedaluwarsa karena berakhir 2025-01-01)
        $mou1 = Agreement::where('official_no', '088/MoU/UNMA/2024')->first();
        $this->assertNotNull($mou1);
        $this->assertEquals('kedaluwarsa', $mou1->status);
        $this->assertEquals('6', $mou1->stage);
        $this->assertStringStartsWith('TALA/', $mou1->reference_no);

        // Verifikasi MoU 2 (Aktif karena berakhir 2027-01-01)
        $mou2 = Agreement::where('official_no', '099/PKS/MFS/2026')->first();
        $this->assertNotNull($mou2);
        $this->assertEquals('aktif', $mou2->status);
        $this->assertTrue($mou2->is_auto_renewal);
        $this->assertEquals(30, $mou2->notice_period_days);

        // Verifikasi audit log massal tercatat
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'agreement.bulk_imported',
        ]);
    }

    /**
     * Test penanganan baris data spreadsheet yang tidak lengkap / salah format.
     */
    public function test_import_handles_invalid_rows_gracefully(): void
    {
        $this->actingAs($this->humas);

        // Baris tanpa judul dan tanggal berakhir sebelum tanggal mulai
        $badCsv = "No,Nama Mitra,Kategori Mitra,Kode Unit Pengusung,Judul Kerja Sama,Nomor Resmi MoU,Tanggal Mulai,Tanggal Berakhir,Durasi (Bulan),Auto Renewal,Masa Sanggah Hari,Ruang Lingkup\n";
        $badCsv .= "1,Mitra Cacat Data,umum,DIKLAT,,000/ERR/2026,2026-10-01,2026-01-01,12,TIDAK,30,Data salah\n";

        $file = UploadedFile::fake()->createWithContent('bad_data.csv', $badCsv);

        $res = $this->post(route('agreements.import.process'), [
            'file' => $file,
        ]);

        $res->assertSessionHas('error');
        $res->assertSessionHas('invalid_rows');
    }

    /**
     * Test render petunjuk format kolom spreadsheet dengan penomoran resmi RSUD & Mitra.
     */
    public function test_can_render_import_page_with_guidance_for_dual_official_numbers(): void
    {
        $this->actingAs($this->humas);

        $res = $this->get(route('agreements.import.form'));
        $res->assertStatus(200);
        $res->assertSee('Petunjuk Format Kolom Spreadsheet');
        $res->assertSee('Nomor Resmi MoU RSD Sidawangi');
        $res->assertSee('Nomor Resmi MoU Mitra');
    }

    /**
     * Test impor massal data MoU dengan kolom nomor resmi RSUD dan nomor resmi Mitra.
     */
    public function test_can_bulk_import_agreements_with_dual_official_numbers_from_csv(): void
    {
        $this->actingAs($this->humas);

        $csvData = "No,Nama Mitra,Kategori Mitra,Kode Unit Pengusung,Judul Kerja Sama,Nomor Resmi MoU RSD Sidawangi,Nomor Resmi MoU Mitra,Tanggal Mulai,Tanggal Berakhir,Durasi (Bulan),Auto Renewal,Masa Sanggah Hari,Ruang Lingkup\n";
        $csvData .= "1,Poltekkes Kemenkes Tasikmalaya,pendidikan,DIKLAT,Praktik Kerja Lapangan Keperawatan,091/MoU/RSUD/2026,PKL/POLTEK/2026/01,2026-02-01,2028-02-01,24,YA,30,Pendidikan keperawatan klinik\n";

        $file = UploadedFile::fake()->createWithContent('data_dual_no.csv', $csvData);

        $res = $this->post(route('agreements.import.process'), [
            'file' => $file,
        ]);

        $res->assertRedirect(route('agreements.active'));
        $res->assertSessionHas('success');

        $mou = Agreement::where('official_no', '091/MoU/RSUD/2026')->first();
        $this->assertNotNull($mou);
        $this->assertEquals('PKL/POLTEK/2026/01', $mou->partner_official_no);
        $this->assertEquals('aktif', $mou->status);
        $this->assertEquals('RSUD: 091/MoU/RSUD/2026 | Mitra: PKL/POLTEK/2026/01', $mou->fullOfficialNumbers());
    }

    /**
     * Test impor massal dengan kategori 'umum' dan mitra baru tidak menyebabkan warning truncated column.
     */
    public function test_can_bulk_import_with_category_umum_and_partner_creation(): void
    {
        $this->actingAs($this->humas);

        $csvData = "No,Nama Mitra,Kategori Mitra,Kode Unit Pengusung,Judul Kerja Sama,Nomor Resmi MoU RSD Sidawangi,Nomor Resmi MoU Mitra,Tanggal Mulai,Tanggal Berakhir,Durasi (Bulan),Auto Renewal,Masa Sanggah Hari,Ruang Lingkup\n";
        $csvData .= "1,RSD Gunung Jati,umum,DIKLAT,Kerja Sama Rujukan Pasien,099/MoU/RSD/2026,112/GJ/2026,2026-01-01,2028-01-01,24,YA,30,Pelayanan kesehatan rujukan\n";

        $file = UploadedFile::fake()->createWithContent('data_rsd_gunung_jati.csv', $csvData);

        $res = $this->post(route('agreements.import.process'), [
            'file' => $file,
        ]);

        $res->assertRedirect(route('agreements.active'));
        $res->assertSessionHas('success');

        $partner = Partner::where('name', 'RSD Gunung Jati')->first();
        $this->assertNotNull($partner);
        $this->assertEquals('faskes', $partner->category);
    }
}
