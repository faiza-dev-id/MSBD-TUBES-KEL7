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
        'demo_kepsek' => ['primary' => 'kepsek', 'roles' => ['kepsek', 'guru_mapel'], 'profile' => 'staff_teacher', 'name' => 'Drs. Kusno', 'job' => 'Kepala Sekolah'],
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

                    if ($username === 'demo_siswa_rapor') {
                        $this->ensureDemoPpdbProfile($idPengguna);
                    }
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

    public function seedDemoRaporPpdbProfile(): void
    {
        if (! app()->environment('local') || DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Profil PPDB rapor demo hanya boleh dibuat pada PostgreSQL environment local.');
        }

        $identity = DB::selectOne('SELECT current_user AS username');
        if (! in_array($identity->username, ['app_owner', 'postgres'], true)) {
            throw new RuntimeException('Profil PPDB rapor demo memerlukan koneksi pemilik yang berwenang.');
        }

        $idPengguna = DB::table('pengguna')
            ->where('username', 'demo_siswa_rapor')
            ->value('id_pengguna');
        $idTu = DB::table('pengguna')
            ->where('username', 'demo_tu')
            ->value('id_pengguna');

        if (! $idPengguna || ! $idTu) {
            throw new RuntimeException('Akun siswa atau Tata Usaha demo belum tersedia.');
        }

        DB::transaction(function () use ($idPengguna, $idTu): void {
            DB::select(
                "SELECT set_config('app.user_id', ?, true), set_config('app.username', 'demo_tu', true), set_config('app.role', 'tu', true)",
                [(string) $idTu]
            );
            $this->ensureDemoPpdbProfile((int) $idPengguna);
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

    private function ensureDemoPpdbProfile(int $idPengguna): void
    {
        $siswa = DB::table('siswa')
            ->where('id_pengguna', $idPengguna)
            ->first(['id_siswa', 'nis', 'nisn', 'nama_lengkap']);
        $idKelas = DB::table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->where('k.nama_kelas', 'XII MIA 7')
            ->where('ta.nama_tahun_ajaran', '2026/2027')
            ->value('k.id_kelas');
        $idAgama = DB::table('agama')->where('nama_agama', 'Kristen')->value('id_agama');
        $idPemeriksa = DB::table('pengguna')->where('username', 'demo_tu')->value('id_pengguna');

        if (! $siswa || ! $idKelas || ! $idAgama || ! $idPemeriksa) {
            throw new RuntimeException('Data siswa, kelas, agama, atau akun TU demo belum tersedia untuk PPDB.');
        }

        $nilai = [
            'nomor_pendaftaran' => 'DEMO-PPDB-RAPOR-2026',
            'nama_calon_siswa' => $siswa->nama_lengkap,
            'nisn' => $siswa->nisn,
            'tanggal_lahir' => '2010-03-15',
            'sekolah_asal' => 'SMP Contoh Mandiri (Fiktif)',
            'alamat' => 'Jalan Contoh Pendidikan No. 8, Medan',
            'no_telepon' => '080000000002',
            'status_pendaftaran' => 'diterima',
            'catatan_verifikasi' => 'Data demonstrasi fiktif.',
            'id_pengguna_pemeriksa' => $idPemeriksa,
            'diajukan_pada' => '2026-06-15 09:00:00+07',
            'diperiksa_pada' => '2026-06-16 10:00:00+07',
            'jenis_kelamin' => 'L',
            'nik' => '9999999999993002',
            'no_kk' => '9999999999993302',
            'tempat_lahir' => 'Medan',
            'email' => 'siswa.rapor.demo@example.test',
            'id_agama' => $idAgama,
            'jenjang_tujuan' => 'SMA',
            'kelas_tujuan' => 'XII MIA 7',
            'tahun_pelajaran' => '2026/2027',
            'nis' => $siswa->nis,
            'nama_ortu_wali' => 'Ayah Demo Rapor',
            'persetujuan_ortu' => true,
            'pernyataan' => true,
            'id_kelas_diterima' => $idKelas,
            'pendaftaran_untuk' => 'SMA',
            'no_seri_skhun' => 'DEMO-SKHUN-0002',
            'tahun_skhun' => '2025',
            'no_seri_ijazah' => 'DEMO-IJAZAH-0002',
            'tahun_ijazah' => '2025',
            'no_peserta_ujian' => 'DEMO-UJIAN-0002',
            'hobi' => 'Membaca',
            'cita_cita' => 'Guru',
            'anak_ke' => 1,
            'status_keluarga' => 'Anak kandung',
            'berkebutuhan_khusus' => '00',
            'tempat_tinggal' => '1',
            'moda_transportasi' => '02',
            'penerima_kps' => 'TIDAK',
            'no_kps' => null,
            'kewarganegaraan' => 'WNI',
            'negara' => null,
            'layak_pip' => 'TIDAK',
            'alasan_pip' => '1',
            'langkah_terakhir' => 3,
        ];
        $idPendaftaran = DB::table('pendaftaran_ppdb')
            ->where('nisn', $siswa->nisn)
            ->value('id_pendaftaran');

        if ($idPendaftaran === null) {
            $idPendaftaran = DB::table('pendaftaran_ppdb')
                ->insertGetId($nilai, 'id_pendaftaran');
        } else {
            DB::table('pendaftaran_ppdb')
                ->where('id_pendaftaran', $idPendaftaran)
                ->update($nilai);
        }

        DB::table('ppdb_alamat')->updateOrInsert(
            ['id_pendaftaran' => $idPendaftaran],
            [
                'jalan' => 'Jalan Contoh Pendidikan No. 8',
                'rt' => '001',
                'rw' => '002',
                'kelurahan' => 'Kelurahan Demo',
                'kecamatan' => 'Kecamatan Demo',
                'kota' => 'Medan',
                'provinsi' => 'Sumatera Utara',
                'dusun' => null,
                'kode_pos' => '20002',
                'telp' => '0610000002',
                'no_hp' => '080000000002',
            ]
        );

        DB::table('ppdb_periodik')->updateOrInsert(
            ['id_pendaftaran' => $idPendaftaran],
            [
                'tinggi_badan' => 160,
                'berat_badan' => 52,
                'gol_darah' => 'O',
                'jarak' => '1',
                'jarak_km' => 4.50,
                'waktu_tempuh_jam' => 0,
                'waktu_tempuh_menit' => 25,
                'jumlah_saudara' => 1,
            ]
        );

        foreach ([
            [
                'hubungan' => 'ayah',
                'nama_lengkap' => 'Ayah Demo Rapor',
                'nik' => '9999999999993102',
                'tempat_lahir' => 'Medan',
                'tanggal_lahir' => '1980-04-15',
                'pendidikan' => '06',
                'pekerjaan' => 'Karyawan Swasta',
                'penghasilan' => '4',
                'berkebutuhan_khusus' => '00',
                'no_telepon' => '080000000102',
                'alamat' => 'Jalan Contoh Pendidikan No. 8, Medan',
            ],
            [
                'hubungan' => 'ibu',
                'nama_lengkap' => 'Ibu Demo Rapor',
                'nik' => '9999999999993202',
                'tempat_lahir' => 'Medan',
                'tanggal_lahir' => '1983-07-20',
                'pendidikan' => '06',
                'pekerjaan' => 'Ibu Rumah Tangga',
                'penghasilan' => '1',
                'berkebutuhan_khusus' => '00',
                'no_telepon' => '080000000202',
                'alamat' => 'Jalan Contoh Pendidikan No. 8, Medan',
            ],
        ] as $orangTua) {
            $idPekerjaan = DB::table('pekerjaan')
                ->where('nama_pekerjaan', $orangTua['pekerjaan'])
                ->value('id_pekerjaan');
            DB::table('ppdb_orang_tua')->updateOrInsert(
                ['id_pendaftaran' => $idPendaftaran, 'hubungan' => $orangTua['hubungan']],
                [
                    'nama_lengkap' => $orangTua['nama_lengkap'],
                    'nik' => $orangTua['nik'],
                    'tempat_lahir' => $orangTua['tempat_lahir'],
                    'tanggal_lahir' => $orangTua['tanggal_lahir'],
                    'pendidikan' => $orangTua['pendidikan'],
                    'id_pekerjaan' => $idPekerjaan,
                    'penghasilan' => $orangTua['penghasilan'],
                    'berkebutuhan_khusus' => $orangTua['berkebutuhan_khusus'],
                    'no_telepon' => $orangTua['no_telepon'],
                    'alamat' => $orangTua['alamat'],
                ]
            );
        }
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
