<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            [
                'key' => 'hospital_name',
                'value' => 'RSUD Sidawangi Provinsi Jawa Barat',
                'type' => 'string',
                'group' => 'hospital',
                'description' => 'Nama resmi instansi rumah sakit',
            ],
            [
                'key' => 'hospital_address',
                'value' => 'Jl. Raya Sidawangi No. 12, Sumber, Kabupaten Cirebon, Jawa Barat',
                'type' => 'string',
                'group' => 'hospital',
                'description' => 'Alamat operasional rumah sakit',
            ],
            [
                'key' => 'reminder_threshold_days',
                'value' => json_encode([180, 90, 60, 30, 14, 7, 0]),
                'type' => 'json',
                'group' => 'reminders',
                'description' => 'Daftar ambang hari sebelum tanggal berakhir MoU untuk pengiriman notifikasi otomatis',
            ],
            [
                'key' => 'stalled_threshold_days',
                'value' => '14',
                'type' => 'integer',
                'group' => 'reminders',
                'description' => 'Batas hari toleransi MoU tertahan di satu tahap sebelum peringatan dikirim ke PIC',
            ],
            [
                'key' => 'escalation_threshold_days',
                'value' => '21',
                'type' => 'integer',
                'group' => 'reminders',
                'description' => 'Batas hari toleransi MoU tertahan sebelum peringatan dieskalasi ke Pimpinan/Direktur',
            ],
            [
                'key' => 'auto_renewal_default_notice_days',
                'value' => '30',
                'type' => 'integer',
                'group' => 'reminders',
                'description' => 'Batas waktu sanggah bawaan (hari) sebelum klausul perpanjangan otomatis berjalan',
            ],
            [
                'key' => 'reference_no_format',
                'value' => 'TALA/{YEAR}/{SEQ}',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Format nomor referensi registrasi internal MoU di SI TALA',
            ],
            [
                'key' => 'gate_enforcement_enabled',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'general',
                'description' => 'Penguncian syarat lolos tahap (Gate) aktif atau dinonaktifkan sementara',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
