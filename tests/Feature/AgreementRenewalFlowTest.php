<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\Partner;
use App\Models\User;
use App\Services\AgreementStageService;
use Carbon\Carbon;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AgreementRenewalFlowTest extends TestCase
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
     * Test alur perpanjangan untuk MoU kedaluwarsa:
     * - Status MoU lama otomatis berubah dari 'kedaluwarsa' menjadi 'proses' (bukan kedaluwarsa lagi).
     * - Draf perpanjangan baru unik dibuat di Tahap 2 dengan status 'proses'.
     * - MoU lama tidak lagi muncul di tab 'Kedaluwarsa'.
     */
    public function test_renewing_expired_agreement_changes_status_to_proses_and_creates_unique_renewal(): void
    {
        $this->actingAs($this->humas);

        $expiredAgreement = Agreement::create([
            'reference_no' => 'TALA/2024/0001',
            'official_no' => '445/001/MOU/2024',
            'title' => 'MoU Kerja Sama Pelayanan Medis 2024',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'category' => 'Pelayanan Kesehatan & Rujukan Medis',
            'stage' => '6',
            'status' => 'kedaluwarsa',
            'start_date' => Carbon::now()->subYears(2),
            'end_date' => Carbon::now()->subDays(10),
            'planned_duration_months' => 24,
            'created_by_id' => $this->humas->id,
        ]);

        $this->assertEquals('kedaluwarsa', $expiredAgreement->status);

        // Ajukan perpanjangan
        $response = $this->post(route('agreements.renew', $expiredAgreement));
        $response->assertRedirect();

        // 1. Verifikasi status MoU asli berubah menjadi 'proses' (bukan kedaluwarsa lagi)
        $expiredAgreement->refresh();
        $this->assertEquals('proses', $expiredAgreement->status);
        $this->assertEquals('Dalam Perpanjangan', $expiredAgreement->expiryStatus()['label']);
        $this->assertTrue($expiredAgreement->hasActiveRenewal());

        // 2. Verifikasi hanya ada 1 entitas perpanjangan baru di Tahap 2
        $renewals = Agreement::where('renewal_of_id', $expiredAgreement->id)->get();
        $this->assertCount(1, $renewals);

        $renewal = $renewals->first();
        $this->assertEquals('2', $renewal->stage);
        $this->assertEquals('proses', $renewal->status);
        $this->assertEquals($expiredAgreement->partner_id, $renewal->partner_id);

        // 3. Verifikasi pada halaman MoU Aktif: MoU lama tidak muncul di tab 'expired' maupun tab utama 'all' (MoU Aktif)
        $expiredTabRes = $this->get(route('agreements.active', ['tab' => 'expired']));
        $expiredTabRes->assertDontSee($expiredAgreement->official_no);

        $activeTabRes = $this->get(route('agreements.active'));
        $activeTabRes->assertDontSee($expiredAgreement->official_no);

        // 4. Verifikasi muncul di tab 'renewing' (Dalam Perpanjangan)
        $renewingTabRes = $this->get(route('agreements.active', ['tab' => 'renewing']));
        $renewingTabRes->assertSee($expiredAgreement->official_no);
        $renewingTabRes->assertSee('Di Proses');
    }

    /**
     * Test alur perpanjangan untuk MoU yang menjelang kedaluwarsa (masih aktif tapi end_date dekat):
     * - Status MoU lama otomatis berubah dari 'aktif' menjadi 'proses'.
     * - MoU lama tidak lagi muncul di tab utama 'all' (MoU Aktif), melainkan hanya di tab 'renewing'.
     */
    public function test_renewing_expiring_soon_agreement_changes_status_to_proses(): void
    {
        $this->actingAs($this->humas);

        $expiringAgreement = Agreement::create([
            'reference_no' => 'TALA/2024/0002',
            'official_no' => '445/002/MOU/2024',
            'title' => 'MoU Kerja Sama Diklat Pendidikan 2024',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'category' => 'Pendidikan, Pelatihan, dan Penelitian Klinis',
            'stage' => '6',
            'status' => 'aktif',
            'start_date' => Carbon::now()->subYears(2),
            'end_date' => Carbon::now()->addDays(20), // 20 hari lagi kedaluwarsa
            'planned_duration_months' => 24,
            'created_by_id' => $this->humas->id,
        ]);

        $response = $this->post(route('agreements.renew', $expiringAgreement));
        $response->assertRedirect();

        $expiringAgreement->refresh();
        $this->assertEquals('proses', $expiringAgreement->status);
        $this->assertTrue($expiringAgreement->hasActiveRenewal());

        // Verifikasi tidak muncul di tabel MoU Aktif (tab all)
        $allTabRes = $this->get(route('agreements.active'));
        $allTabRes->assertDontSee($expiringAgreement->official_no);

        // Verifikasi hanya muncul di tab 'renewing'
        $renewingTabRes = $this->get(route('agreements.active', ['tab' => 'renewing']));
        $renewingTabRes->assertSee($expiringAgreement->official_no);
    }

    /**
     * Test pencegahan perpanjangan ganda (Anti-duplikasi):
     * - Perpanjangan hanya bisa masuk ke dalam proses dengan 1 proses unik.
     * - Tidak bisa mengajukan perpanjangan kedua jika yang pertama masih berproses.
     */
    public function test_cannot_create_duplicate_renewal_process_for_same_agreement(): void
    {
        $this->actingAs($this->humas);

        $originalAgreement = Agreement::create([
            'reference_no' => 'TALA/2024/0003',
            'official_no' => '445/003/MOU/2024',
            'title' => 'MoU Kerja Sama Lab Klinis 2024',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'category' => 'Pelayanan Kesehatan & Rujukan Medis',
            'stage' => '6',
            'status' => 'kedaluwarsa',
            'start_date' => Carbon::now()->subYears(2),
            'end_date' => Carbon::now()->subDays(5),
            'planned_duration_months' => 24,
            'created_by_id' => $this->humas->id,
        ]);

        // Perpanjangan pertama: Berhasil
        $firstAttempt = $this->post(route('agreements.renew', $originalAgreement));
        $firstAttempt->assertRedirect();

        $renewalCount = Agreement::where('renewal_of_id', $originalAgreement->id)->count();
        $this->assertEquals(1, $renewalCount);

        // Perpanjangan kedua: Harus ditolak dan dicegah (tidak membuat draf ganda)
        $secondAttempt = $this->post(route('agreements.renew', $originalAgreement));
        $secondAttempt->assertRedirect();
        $secondAttempt->assertSessionHas('error');

        // Jumlah perpanjangan tetap 1 (unik)
        $this->assertEquals(1, Agreement::where('renewal_of_id', $originalAgreement->id)->count());

        // Verifikasi pada level Service juga melempar Exception jika dipanggil langsung
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('sudah memiliki proses perpanjangan aktif');
        AgreementStageService::createRenewalAgreement($originalAgreement, $this->humas);
    }

    /**
     * Test siklus penyelesaian perpanjangan:
     * - Saat perpanjangan selesai ditandatangani (Tahap 6), status perpanjangan baru menjadi 'aktif'.
     * - Status MoU lama diperbarui menjadi 'kedaluwarsa' (resmi diarsipkan digantikan MoU baru).
     */
    public function test_completing_renewal_activates_new_agreement_and_expires_old_agreement(): void
    {
        $this->actingAs($this->humas);

        $oldAgreement = Agreement::create([
            'reference_no' => 'TALA/2024/0004',
            'official_no' => '445/004/MOU/2024',
            'title' => 'MoU Vendor Farmasi 2024',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'category' => 'Penyedia Alat Kesehatan, Obat, dan Logistik',
            'stage' => '6',
            'status' => 'kedaluwarsa',
            'start_date' => Carbon::now()->subYears(2),
            'end_date' => Carbon::now()->subDays(30),
            'planned_duration_months' => 24,
            'created_by_id' => $this->humas->id,
        ]);

        // Ajukan perpanjangan
        $renewal = AgreementStageService::createRenewalAgreement($oldAgreement, $this->humas);
        $oldAgreement->refresh();
        $this->assertEquals('proses', $oldAgreement->status);

        // Simulasikan alur kerja mencapai Tahap 5 (Pengajuan TTD)
        $renewal->update(['stage' => '5']);

        // Selesaikan perpanjangan menjadi Tahap 6 Aktif
        $fakePdf = UploadedFile::fake()->create('mou_sah.pdf', 500, 'application/pdf');

        $completedRenewal = AgreementStageService::completeAgreement(
            $renewal,
            [
                'official_no' => '445/004/MOU/2026',
                'signed_date' => Carbon::today()->toDateString(),
                'start_date' => Carbon::today()->toDateString(),
                'planned_duration_months' => 24,
            ],
            $fakePdf,
            $this->humas
        );

        $this->assertEquals('6', $completedRenewal->stage);
        $this->assertEquals('aktif', $completedRenewal->status);

        // MoU lama otomatis resmi berstatus 'kedaluwarsa' (telah digantikan)
        $oldAgreement->refresh();
        $this->assertEquals('kedaluwarsa', $oldAgreement->status);
    }

    /**
     * Test pembatalan usulan perpanjangan:
     * - Jika usulan perpanjangan dibatalkan, status MoU lama dikembalikan ke status semula.
     */
    public function test_cancelling_renewal_reverts_original_agreement_status(): void
    {
        $oldAgreement = Agreement::create([
            'reference_no' => 'TALA/2024/0005',
            'official_no' => '445/005/MOU/2024',
            'title' => 'MoU Riset Klinis 2024',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'category' => 'Pendidikan, Pelatihan, dan Penelitian Klinis',
            'stage' => '6',
            'status' => 'kedaluwarsa',
            'start_date' => Carbon::now()->subYears(2),
            'end_date' => Carbon::now()->subDays(15),
            'planned_duration_months' => 24,
            'created_by_id' => $this->humas->id,
        ]);

        $renewal = AgreementStageService::createRenewalAgreement($oldAgreement, $this->humas);
        $oldAgreement->refresh();
        $this->assertEquals('proses', $oldAgreement->status);

        // Batalkan usulan perpanjangan
        AgreementStageService::cancelAgreement($renewal, 'Pihak mitra tidak sepakat syarat addendum baru.', $this->humas);

        $renewal->refresh();
        $this->assertEquals('batal', $renewal->status);

        // Status MoU lama kembali menjadi 'kedaluwarsa' karena end_date sudah lewat
        $oldAgreement->refresh();
        $this->assertEquals('kedaluwarsa', $oldAgreement->status);
    }
}
