<?php

namespace Database\Seeders;

use App\Models\Partner;
use Illuminate\Database\Seeder;

class PartnerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $partners = [
            [
                'name' => 'Fakultas Kedokteran Universitas Swadaya Gunung Jati',
                'category' => 'pendidikan',
                'address' => 'Jl. Pemuda No. 32, Sunyaragi, Kec. Kesambi',
                'city' => 'Kota Cirebon',
                'pic_name' => 'Dr. H. Ahmad Fauzan, M.Kes.',
                'pic_phone' => '081321000111',
                'pic_email' => 'fk@ugj.ac.id',
                'notes' => 'Mitra Rumah Sakit Pendidikan Utama untuk Dokter Muda / Co-Assistant',
                'status' => 'aktif',
            ],
            [
                'name' => 'Poltekkes Kemenkes Tasikmalaya Kampus Cirebon',
                'category' => 'pendidikan',
                'address' => 'Jl. Pemuda No. 38',
                'city' => 'Kota Cirebon',
                'pic_name' => 'Hj. Siti Maesaroh, S.Kp., M.Kep.',
                'pic_phone' => '081321000222',
                'pic_email' => 'keperawatan@poltekkestasikmalaya.ac.id',
                'notes' => 'Mitra Praktik Klinik Mahasiswa Keperawatan & Kebidanan',
                'status' => 'aktif',
            ],
            [
                'name' => 'BPJS Kesehatan Kantor Cabang Cirebon',
                'category' => 'faskes',
                'address' => 'Jl. Dr. Sudarsono No. 42',
                'city' => 'Kota Cirebon',
                'pic_name' => 'Budi Santoso, S.Kom., M.M.',
                'pic_phone' => '081321000333',
                'pic_email' => 'kc-cirebon@bpjs-kesehatan.go.id',
                'notes' => 'Penyelenggaraan Jaminan Kesehatan Nasional (JKN) dan Fasilitas Rujukan Tingkat Lanjut',
                'status' => 'aktif',
            ],
            [
                'name' => 'RSUP Dr. Hasan Sadikin Bandung',
                'category' => 'faskes',
                'address' => 'Jl. Pasteur No. 38',
                'city' => 'Kota Bandung',
                'pic_name' => 'dr. Tri Wahyudi, Sp.B',
                'pic_phone' => '081321000444',
                'pic_email' => 'rujukan@rshs.or.id',
                'notes' => 'Mitra Pengampuan Pelayanan Prioritas Kardiovaskular, Kanker, dan Paru',
                'status' => 'aktif',
            ],
            [
                'name' => 'PT Kimia Farma Trading & Distribution',
                'category' => 'vendor',
                'address' => 'Kawasan Industri Cirebon Blok C-2',
                'city' => 'Kabupaten Cirebon',
                'pic_name' => 'Rian Hidayat, S.Si.',
                'pic_phone' => '081321000555',
                'pic_email' => 'kftd.cirebon@kimiafarma.co.id',
                'notes' => 'Penyedia Perbekalan Farmasi, Obat E-Katalog, dan Reagen Laboratorium',
                'status' => 'aktif',
            ],
            [
                'name' => 'Dinas Kesehatan Provinsi Jawa Barat',
                'category' => 'pemerintah',
                'address' => 'Jl. Pasteur No. 25',
                'city' => 'Kota Bandung',
                'pic_name' => 'H. Dadan Gunawan, SKM, M.Epid.',
                'pic_phone' => '081321000666',
                'pic_email' => 'yankes@diskes.jabarprov.go.id',
                'notes' => 'Program Kolaborasi Penanggulangan Penyakit Menular dan Kesehatan Paru Masyarakat',
                'status' => 'aktif',
            ],
        ];

        foreach ($partners as $partner) {
            Partner::updateOrCreate(['name' => $partner['name']], $partner);
        }
    }
}
