<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $humasDept = Department::where('code', 'HUMAS')->first();
        $hukumDept = Department::where('code', 'HUKUM')->first();
        $diklatDept = Department::where('code', 'DIKLAT')->first();
        $yanmedDept = Department::where('code', 'YANMED')->first();

        $defaultPassword = Hash::make('password');

        $users = [
            [
                'name' => 'Administrator TI',
                'email' => 'admin@rsudsidawangi.id',
                'password' => $defaultPassword,
                'role' => 'admin',
                'department_id' => null,
                'position' => 'Pranata Komputer Ahli Pertama',
                'phone_wa' => '081234567890',
                'telegram_chat_id' => '123456789',
                'channels_config' => ['internal' => true, 'email' => true, 'whatsapp' => true, 'telegram' => true],
                'is_active' => true,
            ],
            [
                'name' => 'Staf Humas & Kemitraan',
                'email' => 'humas@rsudsidawangi.id',
                'password' => $defaultPassword,
                'role' => 'humas',
                'department_id' => $humasDept?->id,
                'position' => 'Koordinator Administrasi Kerja Sama',
                'phone_wa' => '081234567891',
                'telegram_chat_id' => '123456781',
                'channels_config' => ['internal' => true, 'email' => true, 'whatsapp' => true, 'telegram' => false],
                'is_active' => true,
            ],
            [
                'name' => 'Tim Legal / Bagian Hukum',
                'email' => 'legal@rsudsidawangi.id',
                'password' => $defaultPassword,
                'role' => 'legal',
                'department_id' => $hukumDept?->id,
                'position' => 'Analis Hukum Ahli Muda',
                'phone_wa' => '081234567892',
                'telegram_chat_id' => '123456782',
                'channels_config' => ['internal' => true, 'email' => true, 'whatsapp' => true, 'telegram' => false],
                'is_active' => true,
            ],
            [
                'name' => 'Direktur RSUD Sidawangi',
                'email' => 'direktur@rsudsidawangi.id',
                'password' => $defaultPassword,
                'role' => 'pimpinan',
                'department_id' => null,
                'position' => 'Direktur Utama RSUD Sidawangi',
                'phone_wa' => '081234567893',
                'telegram_chat_id' => null,
                'channels_config' => ['internal' => true, 'email' => true, 'whatsapp' => true, 'telegram' => false],
                'is_active' => true,
            ],
            [
                'name' => 'PIC Unit Diklat (Pendidikan & Riset)',
                'email' => 'diklat@rsudsidawangi.id',
                'password' => $defaultPassword,
                'role' => 'unit',
                'department_id' => $diklatDept?->id,
                'position' => 'Pengelola Pelatihan & Praktik Klinis',
                'phone_wa' => '081234567894',
                'telegram_chat_id' => null,
                'channels_config' => ['internal' => true, 'email' => true, 'whatsapp' => false, 'telegram' => false],
                'is_active' => true,
            ],
            [
                'name' => 'PIC Unit Pelayanan Medis',
                'email' => 'yanmed@rsudsidawangi.id',
                'password' => $defaultPassword,
                'role' => 'unit',
                'department_id' => $yanmedDept?->id,
                'position' => 'Koordinator Rujukan & Jejaring RS',
                'phone_wa' => '081234567895',
                'telegram_chat_id' => null,
                'channels_config' => ['internal' => true, 'email' => true, 'whatsapp' => false, 'telegram' => false],
                'is_active' => true,
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(['email' => $userData['email']], $userData);
        }
    }
}
