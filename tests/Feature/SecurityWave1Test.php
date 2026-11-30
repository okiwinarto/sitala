<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\NotificationLog;
use App\Models\Partner;
use App\Models\Pks;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityWave1Test extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_unit_user_cannot_view_or_mutate_other_department_agreements_or_pks(): void
    {
        Storage::fake('local');

        $deptA = Department::first();
        $deptB = Department::create([
            'name' => 'Instalasi Gawat Darurat',
            'code' => 'IGD',
            'is_active' => true,
        ]);

        $unitA = User::factory()->create([
            'role' => 'unit',
            'department_id' => $deptA->id,
            'is_active' => true,
        ]);

        $partner = Partner::first();
        $agreementB = Agreement::create([
            'reference_no' => 'TALA/SEC/001',
            'title' => 'MoU Rahasia IGD',
            'partner_id' => $partner->id,
            'department_id' => $deptB->id,
            'category' => 'Pelayanan Medis',
            'stage' => '1',
            'status' => 'proses',
            'stage_entered_at' => now(),
        ]);

        $file = UploadedFile::fake()->create('pks_igd.pdf', 100, 'application/pdf');
        $pksPath = $file->store("agreements/{$agreementB->id}/pks", 'local');

        $pksB = Pks::create([
            'agreement_id' => $agreementB->id,
            'pks_number' => 'PKS/IGD/2026/01',
            'title' => 'PKS IGD Rahasia',
            'department_id' => $deptB->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'aktif',
            'file_path' => $pksPath,
            'file_name' => 'pks_igd.pdf',
        ]);

        $this->actingAs($unitA)->get(route('agreements.show', $agreementB))->assertStatus(403);
        $this->actingAs($unitA)->post(route('agreements.advance', $agreementB))->assertStatus(403);
        $this->actingAs($unitA)->post(route('agreements.cancel', $agreementB), ['cancel_reason' => 'Coba cancel'])->assertStatus(403);
        $this->actingAs($unitA)->post(route('agreements.renew', $agreementB))->assertStatus(403);
        $this->actingAs($unitA)->get(route('pks.download', $pksB))->assertStatus(403);

        // Unit index only shows own department
        $processRes = $this->actingAs($unitA)->get(route('agreements.process'));
        $processRes->assertStatus(200);
        $processRes->assertDontSee('MoU Rahasia IGD');

        $pksRes = $this->actingAs($unitA)->get(route('pks.index'));
        $pksRes->assertStatus(200);
        $pksRes->assertDontSee('PKS IGD Rahasia');

        // Unit report forced to own department
        $reportRes = $this->actingAs($unitA)->get(route('reports.index', ['department_id' => $deptB->id]));
        $reportRes->assertStatus(200);
        $reportRes->assertDontSee('MoU Rahasia IGD');
    }

    public function test_role_stage_rbac_matrix_and_import_restrictions(): void
    {
        $humas = User::where('role', 'humas')->first();
        $legal = User::where('role', 'legal')->first();
        $unit = User::factory()->create([
            'role' => 'unit',
            'department_id' => Department::first()->id,
            'is_active' => true,
        ]);

        $partner = Partner::first();
        $dept = Department::first();

        $stage1 = Agreement::create([
            'reference_no' => 'TALA/SEC/STG1',
            'title' => 'MoU Tahap 1',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'scope' => 'Ruang lingkup',
            'stage' => '1',
            'status' => 'proses',
            'stage_entered_at' => now(),
        ]);

        $stage3 = Agreement::create([
            'reference_no' => 'TALA/SEC/STG3',
            'title' => 'MoU Tahap 3',
            'partner_id' => $partner->id,
            'department_id' => $dept->id,
            'scope' => 'Ruang lingkup',
            'stage' => '3',
            'status' => 'proses',
            'stage_entered_at' => now(),
        ]);

        // Legal cannot advance Stage 1, Humas cannot advance Stage 3
        $this->actingAs($legal)->post(route('agreements.advance', $stage1))->assertStatus(403);
        $this->actingAs($humas)->post(route('agreements.advance', $stage3))->assertStatus(403);

        // Unit cannot access bulk import or partners CRUD
        $this->actingAs($unit)->get(route('agreements.import.form'))->assertStatus(403);
        $this->actingAs($unit)->get(route('partners.create'))->assertStatus(403);
        $this->actingAs($unit)->post(route('partners.store'), [
            'name' => 'Mitra Gelap',
            'category' => 'vendor',
            'status' => 'aktif',
        ])->assertStatus(403);
    }

    public function test_deactivated_user_is_logged_out_on_subsequent_requests(): void
    {
        $admin = User::where('role', 'admin')->first();
        $humas = User::where('role', 'humas')->first();
        $humas->forceFill(['remember_token' => 'sample_token'])->save();

        $this->actingAs($admin)->patch(route('users.toggle-status', $humas))
            ->assertRedirect();

        $this->assertFalse((bool) $humas->fresh()->is_active);
        $this->assertNull($humas->fresh()->remember_token);

        $response = $this->actingAs($humas->fresh())->get(route('dashboard'));
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_ssrf_url_rejected_and_api_secrets_encrypted_in_settings(): void
    {
        $admin = User::where('role', 'admin')->first();

        $badRes = $this->actingAs($admin)->put(route('settings.update'), [
            'institution_name' => 'RSD Sidawangi',
            'official_notification_email' => 'humas@rsudsidawangi.id',
            'default_notice_period_days' => 30,
            'stalled_warning_threshold_days' => 14,
            'stalled_escalation_threshold_days' => 21,
            'reminder_thresholds' => '180,90,30,7,0',
            'whatsapp_gateway_url' => 'http://127.0.0.1:8080/send',
        ]);
        $badRes->assertSessionHasErrors('whatsapp_gateway_url');

        $goodRes = $this->actingAs($admin)->put(route('settings.update'), [
            'institution_name' => 'RSD Sidawangi',
            'official_notification_email' => 'humas@rsudsidawangi.id',
            'default_notice_period_days' => 30,
            'stalled_warning_threshold_days' => 14,
            'stalled_escalation_threshold_days' => 21,
            'reminder_thresholds' => '180,90,30,7,0',
            'telegram_bot_token' => 'secret_tg_token_xyz',
            'whatsapp_gateway_url' => 'https://api.fonnte.com/send',
            'whatsapp_api_token' => 'secret_wa_token_xyz',
        ]);
        $goodRes->assertSessionHasNoErrors();

        $rawDbTg = Setting::get('telegram_bot_token');
        $this->assertNotEquals('secret_tg_token_xyz', $rawDbTg);
        $this->assertEquals('secret_tg_token_xyz', Crypt::decryptString($rawDbTg));

        $settingsPage = $this->actingAs($admin)->get(route('settings.index'));
        $settingsPage->assertStatus(200);
        $settingsPage->assertDontSee('secret_tg_token_xyz');
        $settingsPage->assertDontSee('secret_wa_token_xyz');
    }

    public function test_cannot_mark_another_users_notification_as_read(): void
    {
        $humas = User::where('role', 'humas')->first();
        $legal = User::where('role', 'legal')->first();

        $notif = NotificationLog::create([
            'user_id' => $humas->id,
            'channel' => 'internal',
            'recipient' => $humas->email,
            'subject' => 'Rahasia Humas',
            'message' => 'Pesan internal',
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $this->actingAs($legal)->post(route('notifications.read', $notif))->assertStatus(403);
    }

    public function test_login_page_hides_demo_credentials_in_non_local_environment(): void
    {
        app()->detectEnvironment(fn () => 'production');

        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertDontSee('Akun Uji Coba Cepat');
        $response->assertDontSee('value="password"', false);
    }
}
