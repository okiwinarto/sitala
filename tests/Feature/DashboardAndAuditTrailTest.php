<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\Department;
use App\Models\Partner;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndAuditTrailTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $admin;
    protected User $humas;
    protected User $legal;
    protected User $direktur;
    protected User $picDiklat;
    protected Partner $partner;
    protected Department $department;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('role', 'admin')->first();
        $this->humas = User::where('role', 'humas')->first();
        $this->legal = User::where('role', 'legal')->first();
        $this->direktur = User::whereIn('role', ['pimpinan', 'direktur'])->first();
        $this->picDiklat = User::whereIn('role', ['unit', 'pic'])->first();

        $this->department = Department::first();
        $this->partner = Partner::first();
    }

    public function test_authenticated_user_can_view_dashboard_with_accurate_metrics(): void
    {
        // 1. Buat MoU Proses (Tahap 1 untuk Humas)
        Agreement::create([
            'reference_no' => 'TALA/DASH/001',
            'title' => 'MoU Dalam Proses Telaah',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'proses',
            'stage' => '1',
            'stage_entered_at' => now(),
        ]);

        // 2. Buat MoU Aktif Segera Berakhir (30 hari lagi)
        Agreement::create([
            'reference_no' => 'TALA/DASH/002',
            'official_no' => 'HK.01/RSUD/ACT-30/2026',
            'partner_official_no' => 'MITRA/DASH/002/2026',
            'title' => 'MoU Aktif Segera Berakhir',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'aktif',
            'stage' => '6',
            'start_date' => Carbon::now()->subMonths(11),
            'end_date' => Carbon::now()->addDays(30),
            'is_auto_renewal' => false,
            'stage_entered_at' => Carbon::now()->subMonths(11),
        ]);

        // 3. Buat MoU Kedaluwarsa
        Agreement::create([
            'reference_no' => 'TALA/DASH/003',
            'official_no' => 'HK.01/RSUD/EXP/2025',
            'title' => 'MoU Telah Kedaluwarsa',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'kedaluwarsa',
            'stage' => '6',
            'start_date' => Carbon::now()->subYears(2),
            'end_date' => Carbon::now()->subMonths(1),
            'is_auto_renewal' => false,
            'stage_entered_at' => Carbon::now()->subYears(2),
        ]);

        $response = $this->actingAs($this->humas)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Selamat Datang,');
        $response->assertSee('Proyeksi Masa Berlaku MoU');
        $response->assertSee('Funnel 6 Tahap MoU');
        $response->assertSee('MoU Dalam Proses Telaah');
        $response->assertSee('MoU Aktif Segera Berakhir');
        $response->assertSee('RSD: HK.01/RSUD/ACT-30/2026');
        $response->assertSee('Mitra: MITRA/DASH/002/2026');
    }

    public function test_dashboard_filters_action_queue_for_legal_and_pimpinan(): void
    {
        // Berkas di Tahap 3 (Drafting Awal - Tim Legal)
        $legalAgreement = Agreement::create([
            'reference_no' => 'TALA/LEGAL/001',
            'title' => 'Berkas Khusus Tim Legal',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'proses',
            'stage' => '3',
            'stage_entered_at' => now(),
        ]);

        // Berkas di Tahap 5 (Penandatanganan)
        $pimpinanAgreement = Agreement::create([
            'reference_no' => 'TALA/DIR/001',
            'title' => 'Berkas Khusus Direktur TTD',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'proses',
            'stage' => '5',
            'stage_entered_at' => now(),
        ]);

        // Legal login: harus melihat Berkas Khusus Tim Legal
        $responseLegal = $this->actingAs($this->legal)->get(route('dashboard'));
        $responseLegal->assertStatus(200);
        $responseLegal->assertSee('Berkas Khusus Tim Legal');

        // Direktur login: harus melihat Berkas Khusus Direktur TTD
        $responseDir = $this->actingAs($this->direktur)->get(route('dashboard'));
        $responseDir->assertStatus(200);
        $responseDir->assertSee('Berkas Khusus Direktur TTD');
    }

    public function test_admin_can_view_and_filter_activity_audit_trail(): void
    {
        // Log sensitive action
        ActivityLog::create([
            'user_id' => $this->admin->id,
            'action' => 'agreement.cancelled',
            'subject_type' => Agreement::class,
            'subject_id' => 999,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit Test Browser',
            'details' => ['reason' => 'Mitra membatalkan sepihak'],
            'created_at' => now(),
        ]);

        // Non-admin should get 403 Forbidden
        $responseForbidden = $this->actingAs($this->humas)->get(route('logs.activity'));
        $responseForbidden->assertStatus(403);

        // Admin can access
        $responseAdmin = $this->actingAs($this->admin)->get(route('logs.activity'));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('Pusat Audit Trail');
        $responseAdmin->assertSee('agreement.cancelled');
        $responseAdmin->assertSee('Aksi Kritis');

        // Filter by action
        $responseFilter = $this->actingAs($this->admin)->get(route('logs.activity', ['action' => 'agreement.cancelled']));
        $responseFilter->assertStatus(200);
        $responseFilter->assertSee('agreement.cancelled');
    }

    public function test_admin_can_view_and_update_system_settings(): void
    {
        // Non-admin should get 403 Forbidden
        $responseForbidden = $this->actingAs($this->humas)->get(route('settings.index'));
        $responseForbidden->assertStatus(403);

        // Admin can access
        $responseAdmin = $this->actingAs($this->admin)->get(route('settings.index'));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('Identitas Faskes & Kontak Resmi', false);

        // Admin updates settings
        $responseUpdate = $this->actingAs($this->admin)->put(route('settings.update'), [
            'institution_name' => 'RSD Sidawangi Provinsi Jawa Barat - Terakreditasi Paripurna',
            'hospital_code' => '3209014',
            'official_notification_email' => 'kemitraan@rsudsidawangi.id',
            'default_notice_period_days' => 45,
            'stalled_warning_threshold_days' => 14,
            'stalled_escalation_threshold_days' => 21,
            'reminder_thresholds' => '180, 90, 60, 30, 14, 7, 0',
            'telegram_bot_token' => 'test_bot_token_123',
            'whatsapp_gateway_url' => 'https://api.fonnte.com/send',
            'whatsapp_api_token' => 'test_token_abc',
        ]);

        $responseUpdate->assertRedirect();
        $responseUpdate->assertSessionHas('success');

        // Check value in Setting model
        $this->assertEquals(
            'RSD Sidawangi Provinsi Jawa Barat - Terakreditasi Paripurna',
            Setting::get('institution_name')
        );
        $this->assertEquals(45, Setting::get('default_notice_period_days'));

        // Check activity log recorded
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'settings.updated',
        ]);
    }
}
