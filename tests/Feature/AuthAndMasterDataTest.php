<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\Partner;
use App\Models\RequirementTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndMasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * Test login view can be rendered.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('SI TALA');
    }

    /**
     * Test successful authentication.
     */
    public function test_user_can_authenticate_with_valid_credentials(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@rsudsidawangi.id',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    /**
     * Test invalid password authentication.
     */
    public function test_user_cannot_authenticate_with_invalid_password(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@rsudsidawangi.id',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Test inactive user cannot authenticate.
     */
    public function test_inactive_user_cannot_login(): void
    {
        $user = User::where('email', 'diklat@rsudsidawangi.id')->first();
        $user->update(['is_active' => false]);

        $response = $this->post('/login', [
            'email' => 'diklat@rsudsidawangi.id',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Test user logout.
     */
    public function test_user_can_logout(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    /**
     * Test user can view and update their profile.
     */
    public function test_user_can_update_profile(): void
    {
        $user = User::where('email', 'humas@rsudsidawangi.id')->first();

        $response = $this->actingAs($user)->put('/profile', [
            'name' => 'Staf Humas Senior RSUD',
            'position' => 'Koordinator Kemitraan Strategis',
            'phone_wa' => '089988776655',
            'telegram_chat_id' => '987654321',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Staf Humas Senior RSUD',
            'phone_wa' => '089988776655',
        ]);
    }

    /**
     * Test user can update channels and trigger test ping.
     */
    public function test_user_can_update_channels_and_send_test_ping(): void
    {
        $user = User::where('email', 'humas@rsudsidawangi.id')->first();

        $response = $this->actingAs($user)->put('/profile/channels', [
            'channel_email' => 1,
            'channel_whatsapp' => 1,
            'channel_telegram' => 0,
        ]);

        $response->assertSessionHas('success');

        // Test ping email
        $ping = $this->actingAs($user)->post('/profile/test-channel', [
            'channel' => 'email',
        ]);
        $ping->assertSessionHas('success');

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $user->id,
            'channel' => 'email',
            'status' => 'sent',
        ]);
    }

    /**
     * Test Admin can manage users (CRUD).
     */
    public function test_admin_can_create_and_manage_users(): void
    {
        $admin = User::where('role', 'admin')->first();
        $dept = Department::first();

        $response = $this->actingAs($admin)->post('/users', [
            'name' => 'Dokter Spesialis Baru',
            'email' => 'spesialis@rsudsidawangi.id',
            'password' => 'password123',
            'role' => 'unit',
            'department_id' => $dept->id,
            'position' => 'Dokter Pendidik Klinis',
            'phone_wa' => '081299990000',
            'is_active' => 1,
        ]);

        $response->assertRedirect('/users');
        $this->assertDatabaseHas('users', [
            'email' => 'spesialis@rsudsidawangi.id',
            'role' => 'unit',
        ]);
    }

    /**
     * Test non-admin accessing user management receives 403 Forbidden.
     */
    public function test_non_admin_cannot_access_user_management(): void
    {
        $humas = User::where('role', 'humas')->first();

        $response = $this->actingAs($humas)->get('/users');
        $response->assertStatus(403);
    }

    /**
     * Test partner CRUD and FR-11 deletion protection.
     */
    public function test_partner_crud_and_deletion_protection(): void
    {
        $humas = User::where('role', 'humas')->first();

        // Create partner
        $response = $this->actingAs($humas)->post('/partners', [
            'name' => 'Universitas Indonesia Mitra Baru',
            'category' => 'pendidikan',
            'city' => 'Depok',
            'pic_name' => 'Prof. Dr. Hendri',
            'status' => 'aktif',
        ]);

        $response->assertRedirect('/partners');
        $partner = Partner::where('name', 'Universitas Indonesia Mitra Baru')->first();
        $this->assertNotNull($partner);

        // Delete partner without agreements -> should succeed
        $deleteResponse = $this->actingAs($humas)->delete('/partners/' . $partner->id);
        $deleteResponse->assertRedirect('/partners');
        $this->assertSoftDeleted('partners', ['id' => $partner->id]);

        // Partner with agreement -> deletion blocked (FR-11)
        $existingPartner = Partner::first();
        $dept = Department::first();

        Agreement::create([
            'reference_no' => 'TALA/2026/0999',
            'title' => 'Uji Proteksi Hapus',
            'partner_id' => $existingPartner->id,
            'department_id' => $dept->id,
            'stage' => '1',
            'status' => 'proses',
        ]);

        $blockedDelete = $this->actingAs($humas)->delete('/partners/' . $existingPartner->id);
        $blockedDelete->assertSessionHas('error');
        $this->assertDatabaseHas('partners', ['id' => $existingPartner->id]);
    }

    /**
     * Test department management.
     */
    public function test_department_management_by_admin(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->post('/departments', [
            'name' => 'Instalasi Radiologi Terpadu',
            'code' => 'RADIOLOGI',
            'head_name' => 'dr. Radiolog, Sp.Rad',
        ]);

        $response->assertRedirect('/departments');
        $this->assertDatabaseHas('departments', ['code' => 'RADIOLOGI']);
    }

    /**
     * Test requirement template management by category.
     */
    public function test_requirement_template_management(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->post('/templates', [
            'partner_category' => 'pendidikan',
            'document_name' => 'Surat Bebas Narkoba Mahasiswa',
            'is_mandatory' => 1,
            'order_index' => 99,
        ]);

        $response->assertRedirect('/templates?category=pendidikan');
        $this->assertDatabaseHas('requirement_templates', [
            'document_name' => 'Surat Bebas Narkoba Mahasiswa',
            'partner_category' => 'pendidikan',
        ]);
    }
}
