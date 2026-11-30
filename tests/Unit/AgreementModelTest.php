<?php

namespace Tests\Unit;

use App\Models\Agreement;
use App\Services\AgreementImportService;
use App\Services\Report\AgreementReportService;
use Carbon\Carbon;
use Tests\TestCase;

class AgreementModelTest extends TestCase
{
    public function test_days_in_current_stage_uses_calendar_days(): void
    {
        $agreement = new Agreement([
            'stage_entered_at' => Carbon::today()->subDays(14)->setTime(23, 30),
        ]);

        $this->assertEquals(14, $agreement->daysInCurrentStage());
    }

    public function test_is_stalled_only_applies_to_in_process_stages_1_to_5(): void
    {
        $stalled = new Agreement([
            'status' => 'proses',
            'stage' => '3',
            'stage_entered_at' => Carbon::today()->subDays(14),
        ]);
        $this->assertTrue($stalled->isStalled(14));

        $renewingStage6 = new Agreement([
            'status' => 'proses',
            'stage' => '6',
            'stage_entered_at' => Carbon::today()->subDays(30),
        ]);
        $this->assertFalse($renewingStage6->isStalled(14));

        $active = new Agreement([
            'status' => 'aktif',
            'stage' => '6',
            'stage_entered_at' => Carbon::today()->subDays(30),
        ]);
        $this->assertFalse($active->isStalled(14));
    }

    public function test_expiry_status_covers_all_states(): void
    {
        $batal = new Agreement(['status' => 'batal']);
        $this->assertEquals('batal', $batal->expiryStatus()['key']);

        $proses = new Agreement(['status' => 'proses', 'stage' => '2']);
        $this->assertEquals('proses', $proses->expiryStatus()['key']);

        $kedaluwarsa = new Agreement([
            'status' => 'kedaluwarsa',
            'end_date' => Carbon::today()->addMonths(3),
        ]);
        $this->assertEquals('kedaluwarsa', $kedaluwarsa->expiryStatus()['key']);

        $kritis = new Agreement([
            'status' => 'aktif',
            'end_date' => Carbon::today()->addDays(5),
        ]);
        $this->assertEquals('kritis', $kritis->expiryStatus()['key']);

        $segera = new Agreement([
            'status' => 'aktif',
            'end_date' => Carbon::today()->addDays(20),
        ]);
        $this->assertEquals('segera', $segera->expiryStatus()['key']);

        $pantau = new Agreement([
            'status' => 'aktif',
            'end_date' => Carbon::today()->addDays(60),
        ]);
        $this->assertEquals('pantau', $pantau->expiryStatus()['key']);

        $aman = new Agreement([
            'status' => 'aktif',
            'end_date' => Carbon::today()->addDays(150),
        ]);
        $this->assertEquals('aman', $aman->expiryStatus()['key']);

        $unknown = new Agreement(['status' => 'aktif']);
        $this->assertEquals('unknown', $unknown->expiryStatus()['key']);
    }

    public function test_notice_period_date_calculation(): void
    {
        $agreement = new Agreement([
            'is_auto_renewal' => true,
            'end_date' => Carbon::parse('2026-12-31'),
            'notice_period_days' => 30,
        ]);

        $this->assertEquals('2026-12-01', $agreement->noticePeriodDate()?->toDateString());
    }

    public function test_import_date_parser_and_excel_formula_sanitizer(): void
    {
        $this->assertEquals('2025-05-03', AgreementImportService::parseSpreadsheetDate('03/05/2025')?->toDateString());
        $this->assertEquals('2025-01-01', AgreementImportService::parseSpreadsheetDate(45658)?->toDateString());
        $this->assertNull(AgreementImportService::parseSpreadsheetDate('bukan-tanggal'));

        $this->assertEquals("'=1+1", AgreementReportService::sanitizeExcelValue('=1+1'));
        $this->assertEquals("'+6281111", AgreementReportService::sanitizeExcelValue('+6281111'));
        $this->assertEquals('Aman', AgreementReportService::sanitizeExcelValue('Aman'));
    }
}
