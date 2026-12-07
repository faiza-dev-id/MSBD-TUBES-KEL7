<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public static function definitions(): array
    {
        return [
            'admin' => 'Administrator',
            'kepsek' => 'Kepala Sekolah',
            'pks_kurikulum' => 'Pembantu Kepala Sekolah bidang kurikulum',
            'pks_kesiswaan' => 'Pembantu Kepala Sekolah bidang kesiswaan',
            'pks_sarpras' => 'Pembantu Kepala Sekolah bidang sarana dan prasarana',
            'tu' => 'Tata Usaha',
            'wali_kelas' => 'Wali Kelas',
            'guru_mapel' => 'Guru Mata Pelajaran',
            'siswa' => 'Siswa',
        ];
    }

    public function run(): void
    {
        foreach (self::definitions() as $role => $description) {
            DB::table('role')->updateOrInsert(
                ['nama_role' => $role],
                ['deskripsi' => $description]
            );
        }
    }
}
