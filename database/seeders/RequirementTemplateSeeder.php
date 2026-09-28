<?php

namespace Database\Seeders;

use App\Models\RequirementTemplate;
use Illuminate\Database\Seeder;

class RequirementTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templates = [
            // Kategori: Pendidikan
            [
                'partner_category' => 'pendidikan',
                'document_name' => 'Surat Permohonan Resmi Kerja Sama dari Pimpinan Institusi / Dekan',
                'is_mandatory' => true,
                'description' => 'Surat bertanda tangan rektor/dekan/direktur politeknik dengan kop resmi',
                'order_index' => 1,
            ],
            [
                'partner_category' => 'pendidikan',
                'document_name' => 'Salinan Izin Operasional / SK Pendirian Perguruan Tinggi dari Kemendikbudristek/Kemenkes',
                'is_mandatory' => true,
                'description' => 'Izin penyelenggaraan program studi yang masih berlaku',
                'order_index' => 2,
            ],
            [
                'partner_category' => 'pendidikan',
                'document_name' => 'Sertifikat Akreditasi Institusi dan Program Studi (BAN-PT / LAM-PTKes minimal B/Baik Sekali)',
                'is_mandatory' => true,
                'description' => 'Bukti mutu penyelenggaraan pendidikan kesehatan',
                'order_index' => 3,
            ],
            [
                'partner_category' => 'pendidikan',
                'document_name' => 'Kurikulum Praktik / Buku Pedoman Kepaniteraan Klinik Mahasiswa',
                'is_mandatory' => false,
                'description' => 'Rincian target kompetensi dan jam praktik stase di RSUD Sidawangi',
                'order_index' => 4,
            ],
            [
                'partner_category' => 'pendidikan',
                'document_name' => 'Daftar Nama & SIP Dosen Pendidik Klinis (Clinical Instructor / DPK)',
                'is_mandatory' => true,
                'description' => 'Data pembimbing akademik yang mendampingi mahasiswa',
                'order_index' => 5,
            ],

            // Kategori: Faskes Rujukan / Asuransi
            [
                'partner_category' => 'faskes',
                'document_name' => 'Salinan Izin Operasional Rumah Sakit / Klinik Pratama/Utama yang Masih Berlaku',
                'is_mandatory' => true,
                'description' => 'Diterbitkan oleh DPMPTSP / Dinas Kesehatan',
                'order_index' => 1,
            ],
            [
                'partner_category' => 'faskes',
                'document_name' => 'Salinan SK Penetapan Kelas Rumah Sakit',
                'is_mandatory' => true,
                'description' => 'SK Menteri Kesehatan atau Pemda terkait kelas faskes perujuk/tujuan',
                'order_index' => 2,
            ],
            [
                'partner_category' => 'faskes',
                'document_name' => 'Sertifikat Akreditasi Rumah Sakit (KARS / STARKES / Lembaga Independen)',
                'is_mandatory' => true,
                'description' => 'Bukti kepatuhan mutu layanan faskes',
                'order_index' => 3,
            ],
            [
                'partner_category' => 'faskes',
                'document_name' => 'Surat Penunjukan Narahubung Layanan Rujukan 24 Jam (PIC Ambulans & IGD)',
                'is_mandatory' => true,
                'description' => 'Nama dokter/perawat kontak cepat SISRUTE / rujukan darurat',
                'order_index' => 4,
            ],

            // Kategori: Vendor / Penyedia Farmasi & Alkes
            [
                'partner_category' => 'vendor',
                'document_name' => 'Nomor Induk Berusaha (NIB) Berbasis Risiko',
                'is_mandatory' => true,
                'description' => 'Izin usaha resmi dari sistem OSS Republik Indonesia',
                'order_index' => 1,
            ],
            [
                'partner_category' => 'vendor',
                'document_name' => 'Nomor Pokok Wajib Pajak (NPWP) Perusahaan & Bukti SPT Terakhir',
                'is_mandatory' => true,
                'description' => 'Kepatuhan perpajakan badan usaha',
                'order_index' => 2,
            ],
            [
                'partner_category' => 'vendor',
                'document_name' => 'Sertifikat Cara Distribusi Alat Kesehatan yang Baik (CDAKB) / CDOB (Obat)',
                'is_mandatory' => true,
                'description' => 'Sertifikat wajib distributor alkes/obat dari Kemenkes RI',
                'order_index' => 3,
            ],
            [
                'partner_category' => 'vendor',
                'document_name' => 'Surat Kuasa / Surat Penunjukan Resmi dari Pabrikan / Prinsipal Pemegang Merk',
                'is_mandatory' => true,
                'description' => 'Bukti legalitas keagenan resmi',
                'order_index' => 4,
            ],
            [
                'partner_category' => 'vendor',
                'document_name' => 'Pakta Integritas Bebas Suap & Gratifikasi Bermaterai 10.000',
                'is_mandatory' => true,
                'description' => 'Komitmen anti-korupsi RSUD Sidawangi',
                'order_index' => 5,
            ],

            // Kategori: Pemerintah
            [
                'partner_category' => 'pemerintah',
                'document_name' => 'Kerangka Acuan Kerja (KAK) / Dokumen Nota Kesepahaman Bersama',
                'is_mandatory' => true,
                'description' => 'Rincian maksud, tujuan, ruang lingkup, dan pembiayaan program',
                'order_index' => 1,
            ],
            [
                'partner_category' => 'pemerintah',
                'document_name' => 'Surat Tugas / SK Penunjukan Pejabat Penandatangan Kerja Sama',
                'is_mandatory' => true,
                'description' => 'Dasar wewenang pejabat yang mewakili instansi pemerintah',
                'order_index' => 2,
            ],
        ];

        foreach ($templates as $item) {
            RequirementTemplate::updateOrCreate(
                [
                    'partner_category' => $item['partner_category'],
                    'document_name' => $item['document_name'],
                ],
                $item
            );
        }
    }
}
