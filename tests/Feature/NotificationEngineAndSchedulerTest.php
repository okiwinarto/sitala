<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\NotificationLog;
use App\Models\Partner;
use App\Models\ReminderLog;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationEngineAndSchedulerTest extends TestCase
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

    public function test_notification_service_dispatches_to_internal_and_configured_channels(): void
    {
        $agreement = Agreement::create([
            'reference_no' => 'MOU-REG-2026-TEST1',
            'title' => 'Kerja Sama Laboratorium',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'proses',
            'stage' => '1',
            'stage_entered_at' => now(),
        ]);

        $service = app(NotificationService::class);

        $results = $service->send(
            user: $this->humas,
            subject: 'Uji Coba Notifikasi',
            message: 'Pesan tes notifikasi',
            agreement: $agreement
        );

        $this->assertArrayHasKey('internal', $results);
        $this->assertEquals('sent', $results['internal']->status);

        // Check internal notification created in DB
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $this->humas->id,
            'channel' => 'internal',
            'subject' => 'Uji Coba Notifikasi',
            'status' => 'sent',
        ]);
    }

    public function test_in_app_notification_inbox_and_unread_feed(): void
    {
        $notif = NotificationLog::create([
            'user_id' => $this->humas->id,
            'channel' => 'internal',
            'recipient' => $this->humas->email,
            'subject' => 'Pemberitahuan Berkas Masuk',
            'message' => 'Berkas baru telah diajukan.',
            'status' => 'sent',
        ]);

        // Access inbox
        $response = $this->actingAs($this->humas)->get(route('notifications.index'));
        $response->assertStatus(200);
        $response->assertSee('Pemberitahuan Berkas Masuk');

        // Access JSON unread feed
        $feed = $this->actingAs($this->humas)->get(route('notifications.unread'));
        $feed->assertStatus(200);
        $feed->assertJson([
            'unread_count' => 1,
        ]);

        // Mark as read
        $markResponse = $this->actingAs($this->humas)->post(route('notifications.read', $notif));
        $markResponse->assertRedirect();

        $this->assertNotNull($notif->fresh()->read_at);

        // Feed should now have unread_count = 0
        $feed2 = $this->actingAs($this->humas)->get(route('notifications.unread'));
        $feed2->assertJson([
            'unread_count' => 0,
        ]);
    }

    public function test_mark_all_as_read(): void
    {
        NotificationLog::create([
            'user_id' => $this->humas->id,
            'channel' => 'internal',
            'recipient' => $this->humas->email,
            'subject' => 'Notif 1',
            'message' => 'Pesan 1',
            'status' => 'sent',
        ]);

        NotificationLog::create([
            'user_id' => $this->humas->id,
            'channel' => 'internal',
            'recipient' => $this->humas->email,
            'subject' => 'Notif 2',
            'message' => 'Pesan 2',
            'status' => 'sent',
        ]);

        $this->assertGreaterThanOrEqual(2, NotificationLog::where('user_id', $this->humas->id)->unread()->count());

        $this->actingAs($this->humas)->post(route('notifications.read-all'));

        $this->assertEquals(0, NotificationLog::where('user_id', $this->humas->id)->unread()->count());
    }

    public function test_artisan_check_expiry_marks_past_mou_as_kedaluwarsa(): void
    {
        $pastAgreement = Agreement::create([
            'reference_no' => 'MOU-REG-2026-PAST',
            'official_no' => 'HK.01/RSUD/PAST/2024',
            'title' => 'Kerja Sama Kedaluwarsa',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'aktif',
            'stage' => '6',
            'start_date' => Carbon::now()->subYears(2),
            'end_date' => Carbon::now()->subDay(), // Expired yesterday
            'is_auto_renewal' => false,
            'stage_entered_at' => Carbon::now()->subYears(2),
        ]);

        $this->artisan('tala:check-expiry')
            ->expectsOutputToContain('Pengecekan selesai:')
            ->assertExitCode(0);

        $this->assertEquals('kedaluwarsa', $pastAgreement->fresh()->status);
    }

    public function test_artisan_check_expiry_sends_expiry_warning_for_approaching_deadline(): void
    {
        $expiringAgreement = Agreement::create([
            'reference_no' => 'MOU-REG-2026-EXP30',
            'official_no' => 'HK.01/RSUD/EXP30/2026',
            'title' => 'Kerja Sama Menjelang Akhir',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'aktif',
            'stage' => '6',
            'start_date' => Carbon::now()->subMonths(11),
            'end_date' => Carbon::now()->addDays(30), // 30 days remaining (H-30)
            'is_auto_renewal' => false,
            'stage_entered_at' => Carbon::now()->subMonths(11),
        ]);

        $this->artisan('tala:check-expiry')->assertExitCode(0);

        // Should have created a ReminderLog
        $this->assertDatabaseHas('reminder_logs', [
            'agreement_id' => $expiringAgreement->id,
            'reminder_type' => 'expiry',
            'threshold_days' => 30,
        ]);

        // Running it again should NOT send duplicate H-30 notification
        $remindersCountBefore = ReminderLog::where('agreement_id', $expiringAgreement->id)
            ->where('reminder_type', 'expiry')
            ->where('threshold_days', 30)
            ->count();
            
        $this->artisan('tala:check-expiry')->assertExitCode(0);
        
        $remindersCountAfter = ReminderLog::where('agreement_id', $expiringAgreement->id)
            ->where('reminder_type', 'expiry')
            ->where('threshold_days', 30)
            ->count();
            
        $this->assertEquals($remindersCountBefore, $remindersCountAfter);
    }

    public function test_artisan_check_expiry_escalates_stalled_process(): void
    {
        // Create an agreement that has been stalled in Stage 2 for 22 days
        $stalledAgreement = Agreement::create([
            'reference_no' => 'MOU-REG-2026-STALL22',
            'title' => 'Usulan Terhenti di Telaah Hukum',
            'partner_id' => $this->partner->id,
            'department_id' => $this->department->id,
            'created_by_id' => $this->humas->id,
            'type' => 'mou',
            'status' => 'proses',
            'stage' => '2',
            'stage_entered_at' => Carbon::now()->subDays(22),
        ]);

        $this->artisan('tala:check-expiry')->assertExitCode(0);

        // An escalation notification should be logged for direksi / pimpinan
        $this->assertDatabaseHas('notification_logs', [
            'agreement_id' => $stalledAgreement->id,
            'subject' => "🚨 [ESKALASI PIMPINAN] MoU Tertahan Lebih Dari 21 Hari ({$stalledAgreement->reference_no})",
        ]);
    }

    public function test_artisan_send_weekly_digest_runs_successfully(): void
    {
        $this->artisan('tala:send-weekly-digest')
            ->expectsOutputToContain('Ringkasan mingguan berhasil dikirimkan ke')
            ->assertExitCode(0);

        // Check digest was sent
        $this->assertDatabaseHas('notification_logs', [
            'subject' => "📊 [Ringkasan Mingguan SI TALA] Status Kerja Sama RSD Sidawangi (" . Carbon::today()->translatedFormat('d F Y') . ")",
        ]);
    }

    public function test_admin_can_view_notification_logs_and_resend(): void
    {
        $log = NotificationLog::create([
            'user_id' => $this->humas->id,
            'channel' => 'email',
            'recipient' => 'test@rsud.id',
            'subject' => 'Pemberitahuan Uji Coba',
            'message' => 'Isi pesan log',
            'status' => 'failed',
            'error_message' => 'Connection timeout',
        ]);

        // Non-admin should be forbidden (403)
        $respForbidden = $this->actingAs($this->humas)->get(route('logs.notifications'));
        $respForbidden->assertStatus(403);

        // Admin can access
        $respAdmin = $this->actingAs($this->admin)->get(route('logs.notifications'));
        $respAdmin->assertStatus(200);
        $respAdmin->assertSee('Pemberitahuan Uji Coba');

        // Admin resends notification
        $resendResp = $this->actingAs($this->admin)->post(route('logs.notifications.resend', $log));
        $resendResp->assertRedirect();
        $resendResp->assertSessionHas('success');

        // Status should now be updated to sent (simulated fallback adapter returns sent)
        $this->assertEquals('sent', $log->fresh()->status);
    }

    public function test_weekly_digest_and_notification_cta_never_leak_localhost_and_use_sitala_domain(): void
    {
        config(['app.url' => 'http://localhost:8000']);
        $this->assertEquals('sitala.okiwinarto.com', NotificationService::appDisplayHost());

        $this->artisan('tala:send-weekly-digest')->assertExitCode(0);

        $digestLog = NotificationLog::where('subject', 'like', '%Ringkasan Mingguan SI TALA%')->first();
        $this->assertNotNull($digestLog);
        $this->assertStringContainsString(
            'Silakan login ke Aplikasi SITALA di sitala.okiwinarto.com untuk tindakan selengkapnya.',
            $digestLog->message
        );
        $this->assertStringNotContainsString('localhost:8000', $digestLog->message);

        config(['app.url' => 'https://portal.rsdsidawangi.id']);
        $this->assertEquals('portal.rsdsidawangi.id', NotificationService::appDisplayHost());
    }
}
