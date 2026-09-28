<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Sub Bagian Humas & Kerja Sama',
                'code' => 'HUMAS',
                'head_name' => 'H. Suherman, S.Sos., M.M.',
                'head_nip' => '197505121998031004',
                'phone' => '0231-8881234',
                'description' => 'Koordinator inisiasi kemitraan dan publikasi RSUD Sidawangi',
                'is_active' => true,
            ],
            [
                'name' => 'Sub Bagian Hukum & Organisasi',
                'code' => 'HUKUM',
                'head_name' => 'Dra. Hj. Ratna Juwita, S.H., M.H.',
                'head_nip' => '198002152005012008',
                'phone' => '0231-8881235',
                'description' => 'Penelaahan hukum dan penyusunan draf perjanjian RSUD Sidawangi',
                'is_active' => true,
            ],
            [
                'name' => 'Bagian Pendidikan, Pelatihan & Penelitian',
                'code' => 'DIKLAT',
                'head_name' => 'dr. H. Hendra Wijaya, Sp.P',
                'head_nip' => '197809102006041011',
                'phone' => '0231-8881236',
                'description' => 'Pengusung kerja sama pendidikan kedokteran, keperawatan, dan riset kesehatan',
                'is_active' => true,
            ],
            [
                'name' => 'Bidang Pelayanan Medis & Keperawatan',
                'code' => 'YANMED',
                'head_name' => 'dr. Hj. Nurul Hidayati, Sp.A',
                'head_nip' => '198203202008012015',
                'phone' => '0231-8881237',
                'description' => 'Pengusung kerja sama rujukan pasien dan jejaring layanan kesehatan',
                'is_active' => true,
            ],
            [
                'name' => 'Bidang Penunjang Medis & Sarana',
                'code' => 'JANGMED',
                'head_name' => 'dr. Agus Setiawan, Sp.PK',
                'head_nip' => '197904122005021003',
                'phone' => '0231-8881238',
                'description' => 'Pengusung kerja sama laboratorium rujukan dan radiologi',
                'is_active' => true,
            ],
            [
                'name' => 'Instalasi Farmasi',
                'code' => 'FARMASI',
                'head_name' => 'Apt. Dewi Lestari, S.Farm., M.Clin.Pharm.',
                'head_nip' => '198507082010012022',
                'phone' => '0231-8881239',
                'description' => 'Pengusung kemitraan pengadaan perbekalan farmasi dan obat',
                'is_active' => true,
            ],
            [
                'name' => 'Bagian Keuangan & Perencanaan',
                'code' => 'KEU',
                'head_name' => 'Ahmad Fauzi, S.E., M.Ak.',
                'head_nip' => '197611052001121002',
                'phone' => '0231-8881240',
                'description' => 'Penyelarasan anggaran dan kepatuhan finansial kemitraan',
                'is_active' => true,
            ],
        ];

        foreach ($departments as $dept) {
            Department::updateOrCreate(['code' => $dept['code']], $dept);
        }
    }
}
