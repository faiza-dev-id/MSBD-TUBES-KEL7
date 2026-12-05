<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class DemoRoleAccountsSeeder extends Seeder
{
    private const TEACHER_RUMPUN = [
        'demo_kepsek' => 'Sejarah',
        'demo_pks_kurikulum' => 'Matematika',
        'demo_pks_kesiswaan' => 'PJOK',
        'demo_pks_sarpras' => 'Seni Budaya',
        'demo_wali_kelas' => 'Biologi',
        'demo_wali_kelas_2' => 'Kimia',
        'demo_guru_mapel' => 'Bahasa Indonesia',
        'demo_guru_fisika' => 'Fisika',
        'demo_guru_inggris' => 'Bahasa Inggris',
        'demo_guru_mandarin' => 'Bahasa Mandarin',
        'demo_guru_informatika' => 'Informatika',
        'demo_guru_agama' => 'Pendidikan Agama',
        'demo_guru_pancasila' => 'Pendidikan Pancasila',
    ];

    private const USERS = [
        'demo_admin' => ['primary' => 'admin', 'roles' => ['admin'], 'profile' => 'staff', 'name' => 'Administrator Demo', 'job' => 'Administrator'],
        'demo_kepsek' => ['primary' => 'kepsek', 'roles' => ['kepsek', 'guru_mapel'], 'profile' => 'staff_teacher', 'name' => 'Kepala Sekolah Demo', 'job' => 'Kepala Sekolah'],
        'demo_pks_kurikulum' => ['primary' => 'pks_kurikulum', 'roles' => ['pks_kurikulum', 'guru_mapel'], 'profile' => 'staff_teacher', 'name' => 'Guru Kurikulum Demo', 'job' => 'PKS Kurikulum'],
        'demo_pks_kesiswaan' => ['primary' => 'pks_kesiswaan', 'roles' => ['pks_kesiswaan', 'guru_mapel'], 'profile' => 'staff_teacher', 'name' => 'Guru Kesiswaan Demo', 'job' => 'PKS Kesiswaan'],
        'demo_pks_sarpras' => ['primary' => 'pks_sarpras', 'roles' => ['pks_sarpras', 'guru_mapel'], 'profile' => 'staff_teacher', 'name' => 'Guru Sarpras Demo', 'job' => 'PKS Sarpras'],
        'demo_tu' => ['primary' => 'tu', 'roles' => ['tu'], 'profile' => 'staff', 'name' => 'Staf TU Demo', 'job' => 'Tata Usaha'],
        'demo_wali_kelas' => ['primary' => 'wali_kelas', 'roles' => ['wali_kelas', 'guru_mapel'], 'profile' => 'teacher', 'name' => 'Wali Kelas Demo'],
        'demo_wali_kelas_2' => ['primary' => 'wali_kelas', 'roles' => ['wali_kelas', 'guru_mapel'], 'profile' => 'teacher', 'name' => 'Wali Kelas Demo 2'],
        'demo_guru_mapel' => ['primary' => 'guru_mapel', 'roles' => ['guru_mapel'], 'profile' => 'teacher', 'name' => 'Guru Mapel Demo'],
        'demo_guru_fisika' => ['primary' => 'guru_mapel', 'roles' => ['guru_mapel'], 'profile' => 'teacher', 'name' => 'Guru Fisika Demo'],
        'demo_guru_inggris' => ['primary' => 'guru_mapel', 'roles' => ['guru_mapel'], 'profile' => 'teacher', 'name' => 'Guru Bahasa Inggris Demo'],
        'demo_guru_mandarin' => ['primary' => 'guru_mapel', 'roles' => ['guru_mapel'], 'profile' => 'teacher', 'name' => 'Guru Mandarin Demo'],
        'demo_guru_informatika' => ['primary' => 'guru_mapel', 'roles' => ['guru_mapel'], 'profile' => 'teacher', 'name' => 'Guru Informatika Demo'],
        'demo_guru_agama' => ['primary' => 'guru_mapel', 'roles' => ['guru_mapel'], 'profile' => 'teacher', 'name' => 'Guru Agama Demo'],
        'demo_guru_pancasila' => ['primary' => 'guru_mapel', 'roles' => ['guru_mapel'], 'profile' => 'teacher', 'name' => 'Guru Pancasila Demo'],
        'demo_siswa' => ['primary' => 'siswa', 'roles' => ['siswa'], 'profile' => 'student', 'name' => 'Siswa Demo', 'nis' => 'DEMO-0001', 'nisn' => '9999999999'],
        'demo_siswa_rapor' => ['primary' => 'siswa', 'roles' => ['siswa'], 'profile' => 'student', 'name' => 'Siswa Rapor Demo', 'nis' => 'DEMO-0002', 'nisn' => '9999999998'],
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Akun demo hanya boleh dibuat pada environment local.');
        }

        $password = config('demo.role_password');

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException('Atur DEMO_ROLE_PASSWORD di .env lokal agar akun demo dapat dibuat.');
        }

        $this->ensurePostgreSqlWriteAccess();

        DB::transaction(function () use ($password): void {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::select("SELECT set_config('app.user_id', '', true), set_config('app.username', 'demo-role-accounts-seeder', true), set_config('app.role', '', true)");
            }

            $requiredRoles = collect(self::USERS)->flatMap(fn (array $user): array => [$user['primary'], ...$user['roles']])->unique();
            $roleIds = DB::table('role')->whereIn('nama_role', $requiredRoles)->pluck('id_role', 'nama_role');

            if ($roleIds->count() !== $requiredRoles->count()) {
                throw new RuntimeException('Semua role P2 harus tersedia sebelum seeding akun demo.');
            }

            $userIds = [];

            foreach (self::USERS as $username => $user) {
                $attributes = [
                    'id_role' => $roleIds[$user['primary']],
                    'password_hash' => Hash::make($password),
                    'is_aktif' => true,
                    'diubah_pada' => now(),
                ];
                $existingId = DB::table('pengguna')->where('username', $username)->value('id_pengguna');

                if ($existingId === null) {
                    $attributes['username'] = $username;
                    $attributes['dibuat_pada'] = now();
                    $idPengguna = DB::table('pengguna')->insertGetId($attributes, 'id_pengguna');
                } else {
                    DB::table('pengguna')->where('id_pengguna', $existingId)->update($attributes);
                    $idPengguna = (int) $existingId;
                }

                if (! is_numeric($idPengguna)) {
                    throw new RuntimeException("Akun demo {$user['primary']} gagal dibuat.");
                }

                $userIds[$username] = (int) $idPengguna;
            }

            foreach (self::USERS as $username => $user) {
                $idPengguna = $userIds[$username];

                if (in_array($user['profile'], ['staff', 'staff_teacher'], true)) {
                    $this->ensureStaffProfile($idPengguna, $user['name'], $user['job']);
                }

                if (in_array($user['profile'], ['teacher', 'staff_teacher'], true)) {
                    $this->ensureTeacherProfile($idPengguna, $user['name'], $username);
                }

                if ($user['profile'] === 'student') {
                    $this->ensureStudentProfile($idPengguna, $user, $username);
                }

                foreach ($user['roles'] as $roleName) {
                    DB::table('pengguna_role')->insertOrIgnore([
                        'id_pengguna' => $idPengguna,
                        'id_role' => $roleIds[$roleName],
                        'sumber' => 'manual',
                        'dibuat_pada' => now(),
                    ]);
                }
            }
        });
    }

    private function ensureStaffProfile(int $idPengguna, string $name, string $job): void
    {
        $profile = DB::table('staf')->where('id_pengguna', $idPengguna)->first();
        $attributes = [
            'nama_staf' => $name,
            'jabatan' => $job,
            'is_aktif' => true,
        ];

        if ($profile) {
            DB::table('staf')->where('id_staf', $profile->id_staf)->update($attributes);

            return;
        }

        DB::table('staf')->insert(['id_pengguna' => $idPengguna, ...$attributes]);
    }

    private function ensureTeacherProfile(int $idPengguna, string $name, string $username): void
    {
        $attributes = [
            'nip' => 'DEMO-GURU-'.$idPengguna,
            'nama_guru' => $name,
            'is_aktif' => true,
        ];

        if (Schema::hasColumn('guru', 'id_rumpun')) {
            $rumpun = self::TEACHER_RUMPUN[$username] ?? null;
            $idRumpun = $rumpun === null
                ? null
                : DB::table('rumpun_mapel')->where('nama', $rumpun)->value('id_rumpun');

            if ($idRumpun === null) {
                throw new RuntimeException("Rumpun demo untuk {$username} belum tersedia.");
            }

            $attributes['id_rumpun'] = $idRumpun;
        }

        $profile = DB::table('guru')->where('id_pengguna', $idPengguna)->first();

        if ($profile) {
            DB::table('guru')->where('id_guru', $profile->id_guru)->update($attributes);

            return;
        }

        DB::table('guru')->insert(['id_pengguna' => $idPengguna, ...$attributes]);
    }

    private function ensureStudentProfile(int $idPengguna, array $user, string $username): void
    {
        $statusSiswaId = DB::table('status_siswa')
            ->where('kode_status', 'aktif')
            ->value('id_status_siswa');

        if (! is_numeric($statusSiswaId)) {
            throw new RuntimeException('Status siswa aktif belum tersedia untuk akun demo.');
        }

        $studentByNis = DB::table('siswa')->where('nis', $user['nis'])->first();
        $studentByNisn = DB::table('siswa')->where('nisn', $user['nisn'])->first();

        if (
            $studentByNis !== null
            && $studentByNisn !== null
            && (int) $studentByNis->id_siswa !== (int) $studentByNisn->id_siswa
        ) {
            throw new RuntimeException("Identitas siswa {$username} sudah dipakai oleh dua data siswa berbeda.");
        }

        $student = $studentByNis ?? $studentByNisn;

        if (
            $student !== null
            && $student->id_pengguna !== null
            && (int) $student->id_pengguna !== $idPengguna
        ) {
            throw new RuntimeException("Identitas siswa {$username} sudah terhubung ke akun lain.");
        }

        $attributes = [
            'id_pengguna' => $idPengguna,
            'id_status_siswa' => (int) $statusSiswaId,
            'nis' => $user['nis'],
            'nisn' => $user['nisn'],
            'nama_lengkap' => $user['name'],
            'jenis_kelamin' => 'L',
            'diubah_pada' => now(),
        ];

        if ($student === null) {
            $attributes['dibuat_pada'] = now();
            DB::table('siswa')->insert($attributes);

            return;
        }

        DB::table('siswa')->where('id_siswa', $student->id_siswa)->update($attributes);
    }

    private function ensurePostgreSqlWriteAccess(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $permissions = DB::selectOne(<<<'SQL'
            SELECT has_table_privilege(current_user, 'public.pengguna', 'INSERT') AS insert_pengguna,
                   has_table_privilege(current_user, 'public.pengguna', 'UPDATE') AS update_pengguna,
                   has_table_privilege(current_user, 'public.siswa', 'INSERT') AS insert_siswa,
                   has_table_privilege(current_user, 'public.siswa', 'UPDATE') AS update_siswa,
                   has_sequence_privilege(current_user, 'public.pengguna_id_pengguna_seq', 'USAGE') AS sequence_pengguna,
                   has_sequence_privilege(current_user, 'public.siswa_id_siswa_seq', 'USAGE') AS sequence_siswa
            SQL);

        if (
            ! $permissions->insert_pengguna
            || ! $permissions->update_pengguna
            || ! $permissions->insert_siswa
            || ! $permissions->update_siswa
            || ! $permissions->sequence_pengguna
            || ! $permissions->sequence_siswa
        ) {
            throw new RuntimeException(
                'Koneksi PostgreSQL tidak berwenang menulis akun demo. Gunakan koneksi pemeliharaan yang berwenang; jangan memperluas hak tulis app_login.'
            );
        }
    }
}
