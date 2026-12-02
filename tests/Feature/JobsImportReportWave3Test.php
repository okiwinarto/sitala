<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationJob;
use App\Models\Agreement;
use App\Models\Department;
use App\Models\Partner;
use App\Models\User;
use App\Services\AgreementImportService;
use App\Services\AgreementStageService;
use App\Services\Notification\NotificationService;
use App\Services\Report\AgreementReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class JobsImportReportWave3Test extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_external_notifications_dispatch_queued_job_when_async(): void
    {
        Queue::fake();

        $humas = User::where('role', 'humas')->first();
        $humas->update([
            'channels_config' => ['internal' => true, 'email' => true, 'whatsapp' => false, 'telegram' => false],
        ]);

        app(NotificationService::class)->send(
            user: $humas,
            subject: 'Tes Queue Asinkron',
            message: 'Pesan antrean.'
        );

        Queue::assertPushed(SendNotificationJob::class);

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $humas->id,
            'channel' => 'internal',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $humas->id,
            'channel' => 'email',
            'status' => 'pending',
        ]);
    }

    public function test_stage_transition_dispatches_notification_to_next_role(): void
    {
        $humas = User::where('role', 'humas')->first();
        $legal = User::where('role', 'legal')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $agreement = AgreementStageService::createAgreement([
            'title' => 'Uji Notifikasi Pindah Tahap',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'category' => 'Pendidikan & Penelitian',
            'scope' => 'Ruang lingkup uji notifikasi.',
            'planned_duration_months' => 12,
        ], $humas);

        // Advance Stage 1 -> 2 (Humas), then fulfill & advance 2 -> 3 (Legal)
        AgreementStageService::advanceStage($agreement, $humas);

        // Pelaku aksi ($humas) juga ikut menerima notifikasi saat peran tujuannya adalah humas
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $humas->id,
            'agreement_id' => $agreement->id,
            'channel' => 'internal',
            'subject' => "[Perpindahan Tahap] MoU {$agreement->reference_no} ke Pengumpulan Persyaratan",
        ]);

        $agreement->requirements()->update(['is_fulfilled' => true]);
        AgreementStageService::advanceStage($agreement->fresh(), $humas);

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $legal->id,
            'agreement_id' => $agreement->id,
            'channel' => 'internal',
        ]);
    }

    public function test_stalled_reminder_fires_again_when_stalled_in_subsequent_stage_and_legal_gets_expiry(): void
    {
        $legal = User::where('role', 'legal')->first();
        $partner = Partner::first();
        $dept = Department::first();

        $stalled = Agreement::create([
            'reference_no' => 'TALA/W3/STALL',
            'title' => 'MoU Macet Berulang',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'stage' => '2',
            'status' => 'proses',
            'stage_entered_at' => Carbon::today()->subDays(15),
        ]);

        $this->artisan('tala:check-expiry')->assertExitCode(0);
        $this->assertDatabaseHas('reminder_logs', [
            'agreement_id' => $stalled->id,
            'reminder_type' => 'stalled',
            'threshold_days' => 14,
            'cycle_date' => Carbon::today()->subDays(15)->toDateString(),
        ]);

        // Advance to Stage 3 and stall again with new stage_entered_at
        $stalled->update([
            'stage' => '3',
            'stage_entered_at' => Carbon::today()->subDays(16),
        ]);

        $this->artisan('tala:check-expiry')->assertExitCode(0);
        $this->assertDatabaseHas('reminder_logs', [
            'agreement_id' => $stalled->id,
            'reminder_type' => 'stalled',
            'threshold_days' => 14,
            'cycle_date' => Carbon::today()->subDays(16)->toDateString(),
        ]);

        // Expiry alerts must include Legal role
        $expiring = Agreement::create([
            'reference_no' => 'TALA/W3/EXP',
            'official_no' => '077/RSUD/W3/2026',
            'title' => 'MoU Mendekati Akhir Untuk Legal',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'stage' => '6',
            'status' => 'aktif',
            'start_date' => Carbon::today()->subMonths(11),
            'end_date' => Carbon::today()->addDays(14),
        ]);

        $this->artisan('tala:check-expiry')->assertExitCode(0);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $legal->id,
            'agreement_id' => $expiring->id,
        ]);
    }

    public function test_import_parses_indonesian_dates_serial_dates_semicolon_csv_and_rejects_duplicates(): void
    {
        $humas = User::where('role', 'humas')->first();
        $dept = Department::first();
        $partner = Partner::first();

        // Ambiguous DD/MM/YYYY: 03/05/2025 must become 2025-05-03 (3 May), not 2025-03-05
        $parsedIndo = AgreementImportService::parseSpreadsheetDate('03/05/2025');
        $this->assertNotNull($parsedIndo);
        $this->assertEquals('2025-05-03', $parsedIndo->toDateString());

        // Excel serial date 45658 => 2025-01-01
        $parsedSerial = AgreementImportService::parseSpreadsheetDate(45658);
        $this->assertNotNull($parsedSerial);
        $this->assertEquals('2025-01-01', $parsedSerial->toDateString());

        // Existing official_no in DB
        Agreement::create([
            'reference_no' => 'TALA/W3/EXIST',
            'official_no' => 'DUP/RSUD/2026',
            'title' => 'MoU Lama',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'stage' => '6',
            'status' => 'aktif',
        ]);

        // Semicolon CSV with quoted semicolon inside title + one duplicate row
        $csv = "No;Nama Mitra;Kategori Mitra;Kode Unit;Judul;Nomor Resmi RSUD;Nomor Resmi Mitra;Tgl Mulai;Tgl Berakhir;Durasi;Auto;Sanggah;Lingkup\n";
        $csv .= "1;Universitas Cirebon;pendidikan;{$dept->code};\"Kerja Sama; Riset Klinik\";UNIK/RSUD/2026;UNIK/M/2026;03/05/2025;02/05/2027;24;TIDAK;30;Lingkup A\n";
        $csv .= "2;Universitas Cirebon;pendidikan;{$dept->code};Duplikat DB;DUP/RSUD/2026;;01/06/2025;01/06/2026;12;TIDAK;30;Lingkup B\n";

        $file = UploadedFile::fake()->createWithContent('semicolon.csv', $csv);
        $parsed = AgreementImportService::parseAndValidate($file);

        $this->assertEquals(1, $parsed['valid_count']);
        $this->assertEquals(1, $parsed['invalid_count']);
        $this->assertEquals('2025-05-03', $parsed['valid_rows'][0]['start_date']);
        $this->assertEquals('Kerja Sama; Riset Klinik', $parsed['valid_rows'][0]['title']);

        $imported = AgreementImportService::executeBatchImport($parsed['valid_rows'], $humas);
        $this->assertEquals(1, $imported);
    }

    public function test_excel_formula_injection_is_neutralized_and_invalid_report_dates_are_handled(): void
    {
        $this->assertEquals("'=SUM(A1:A5)", AgreementReportService::sanitizeExcelValue('=SUM(A1:A5)'));
        $this->assertEquals("'+6281234567890", AgreementReportService::sanitizeExcelValue('+6281234567890'));
        $this->assertEquals("'-1+1", AgreementReportService::sanitizeExcelValue('-1+1'));
        $this->assertEquals("'@cmd", AgreementReportService::sanitizeExcelValue('@cmd'));
        $this->assertEquals('Normal Title', AgreementReportService::sanitizeExcelValue('Normal Title'));

        $humas = User::where('role', 'humas')->first();
        $res = $this->actingAs($humas)->get(route('reports.index', ['start_date' => 'not-a-date']));
        $res->assertSessionHasErrors('start_date');
    }
}
