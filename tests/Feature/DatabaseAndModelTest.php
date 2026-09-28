<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\AgreementComment;
use App\Models\AgreementDocument;
use App\Models\AgreementRequirement;
use App\Models\AgreementStageLog;
use App\Models\Department;
use App\Models\Partner;
use App\Models\ReminderLog;
use App\Models\RequirementTemplate;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseAndModelTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    /**
     * Test department seeder and attributes.
     */
    public function test_departments_are_seeded_correctly(): void
    {
        $this->assertDatabaseHas('departments', [
            'code' => 'DIKLAT',
        ]);

        $diklat = Department::where('code', 'DIKLAT')->first();
        $this->assertNotNull($diklat);
        $this->assertTrue($diklat->is_active);
    }

    /**
     * Test user roles and relationships.
     */
    public function test_users_and_roles_are_seeded_correctly(): void
    {
        $admin = User::where('email', 'admin@rsudsidawangi.id')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isHumas());

        $humas = User::where('email', 'humas@rsudsidawangi.id')->first();
        $this->assertNotNull($humas);
        $this->assertTrue($humas->isHumas());
        $this->assertEquals('HUMAS', $humas->department->code);

        $legal = User::where('email', 'legal@rsudsidawangi.id')->first();
        $this->assertNotNull($legal);
        $this->assertTrue($legal->isLegal());

        $pimpinan = User::where('email', 'direktur@rsudsidawangi.id')->first();
        $this->assertNotNull($pimpinan);
        $this->assertTrue($pimpinan->isPimpinan());

        $unit = User::where('email', 'diklat@rsudsidawangi.id')->first();
        $this->assertNotNull($unit);
        $this->assertTrue($unit->isUnit());
    }

    /**
     * Test partners and requirement templates.
     */
    public function test_partners_and_requirement_templates_are_available(): void
    {
        $this->assertDatabaseHas('partners', [
            'category' => 'pendidikan',
        ]);

        $templates = RequirementTemplate::forCategory('pendidikan')->get();
        $this->assertNotEmpty($templates);
        $this->assertTrue($templates->first()->is_mandatory);
    }

    /**
     * Test system settings helper.
     */
    public function test_settings_helper_functions(): void
    {
        $hospitalName = Setting::get('hospital_name');
        $this->assertEquals('RSUD Sidawangi Provinsi Jawa Barat', $hospitalName);

        $stalledDays = Setting::get('stalled_threshold_days');
        $this->assertEquals(14, $stalledDays);

        $thresholds = Setting::get('reminder_threshold_days');
        $this->assertIsArray($thresholds);
        $this->assertContains(30, $thresholds);

        // Test dynamic setting write
        Setting::set('test_dynamic_key', 'aktif', 'string');
        $this->assertEquals('aktif', Setting::get('test_dynamic_key'));
    }

    /**
     * Test complete agreement relational cycle and status helpers.
     */
    public function test_agreement_lifecycle_and_relations(): void
    {
        $partner = Partner::first();
        $department = Department::first();
        $humas = User::role('humas')->first();

        $agreement = Agreement::create([
            'reference_no' => 'TALA/2026/0001',
            'official_no' => '045/MoU/RSUD/2026',
            'title' => 'Kerja Sama Pendidikan Klinis Dokter Muda',
            'partner_id' => $partner->id,
            'department_id' => $department->id,
            'category' => 'Pendidikan & Penelitian',
            'scope' => 'Penyelenggaraan stase kepaniteraan klinik dokter muda di RSUD Sidawangi',
            'stage' => '1',
            'status' => 'proses',
            'pic_user_id' => $humas->id,
            'planned_duration_months' => 24,
            'start_date' => Carbon::today(),
            'end_date' => Carbon::today()->addYears(2),
            'created_by_id' => $humas->id,
        ]);

        $this->assertNotNull($agreement->id);
        $this->assertEquals('Penjajakan Awal', $agreement->stage_name);
        $this->assertEquals('proses', $agreement->status);

        // Add requirement
        $requirement = AgreementRequirement::create([
            'agreement_id' => $agreement->id,
            'title' => 'Surat Permohonan Kerja Sama Resmi',
            'is_mandatory' => true,
            'is_fulfilled' => true,
            'fulfilled_at' => now(),
            'fulfilled_by_id' => $humas->id,
        ]);
        $this->assertCount(1, $agreement->requirements);

        // Add document
        $document = AgreementDocument::create([
            'agreement_id' => $agreement->id,
            'category' => 'persyaratan',
            'title' => 'Surat Pengantar Permohonan.pdf',
            'file_path' => 'agreements/1/surat.pdf',
            'file_name' => 'surat.pdf',
            'file_size' => 150000,
            'mime_type' => 'application/pdf',
            'uploaded_by_id' => $humas->id,
        ]);
        $this->assertCount(1, $agreement->documents);

        // Add stage log
        AgreementStageLog::create([
            'agreement_id' => $agreement->id,
            'from_stage' => '1',
            'to_stage' => '2',
            'action' => 'lanjut',
            'actor_id' => $humas->id,
            'notes' => 'Ruang lingkup disepakati, melangkah ke pengumpulan berkas',
        ]);
        $this->assertCount(1, $agreement->stageLogs);

        // Add comment
        AgreementComment::create([
            'agreement_id' => $agreement->id,
            'user_id' => $humas->id,
            'comment_text' => 'Berkas akreditasi universitas terlampir dan sudah diverifikasi.',
        ]);
        $this->assertCount(1, $agreement->comments);

        // Add reminder log
        ReminderLog::create([
            'agreement_id' => $agreement->id,
            'reminder_type' => 'expiry',
            'threshold_days' => 30,
            'cycle_date' => $agreement->end_date,
        ]);
        $this->assertCount(1, $agreement->reminders);

        // Add activity log
        $log = ActivityLog::log('agreement.created', $agreement, ['ref' => $agreement->reference_no], $humas);
        $this->assertNotNull($log->id);
    }
}
