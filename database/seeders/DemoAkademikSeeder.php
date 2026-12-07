<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoAkademikSeeder extends Seeder
{
    private const GURU_PER_RUMPUN = [
        'Matematika' => 'demo_pks_kurikulum',
        'Bahasa Indonesia' => 'demo_guru_mapel',
        'Bahasa Inggris' => 'demo_guru_inggris',
        'Biologi' => 'demo_wali_kelas',
        'Kimia' => 'demo_wali_kelas_2',
        'Fisika' => 'demo_guru_fisika',
        'Informatika' => 'demo_guru_informatika',
        'Pendidikan Pancasila' => 'demo_guru_pancasila',
        'Pendidikan Agama' => 'demo_guru_agama',
        'Sejarah' => 'demo_kepsek',
        'Seni Budaya' => 'demo_pks_sarpras',
        'PJOK' => 'demo_pks_kesiswaan',
        'Bahasa Mandarin' => 'demo_guru_mandarin',
    ];

    private const RAPOR_MAPEL = [
        'Pend. Agama & Budi Pekerti',
        'Pendidikan Pancasila',
        'Bahasa Indonesia',
        'Matematika',
        'Bahasa Inggris',
        'PJOK',
        'Sejarah',
        'Seni Musik',
        'Biologi',
        'Kimia',
        'Fisika',
        'Informatika',
        'Matematika Tingkat Lanjut',
        'Bahasa Inggris Tingkat Lanjut',
        'Bahasa Mandarin',
    ];

    private const JADWAL_XII_3 = [
        1 => ['UPACARA', 'BIO', 'BIO', 'WRI', 'MAT-P', 'MAT-P', 'B-ING', 'B-ING'],
        2 => ['PPKN', 'KEBAKTIAN', 'B-ING', 'MAT-P', 'B-IND', 'B-IND', 'FIS', 'FIS'],
        3 => ['TINKOM', 'TINKOM', 'AGAMA', 'B-MAN', 'PPKN', 'SEJ', 'MAT-W', 'MAT-W'],
        4 => ['MAT-W', 'MAT-W', 'KIM', 'KIM', 'FIS', 'FIS', 'B-ING', 'B-ING'],
        5 => ['BIO', 'BIO', 'B-IND', 'B-IND', 'B-MAN', 'S-BUD', 'KIM', 'KIM'],
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Data akademik demo hanya boleh dibuat pada environment local.');
        }

        DB::transaction(function (): void {
            $tahun = DB::table('tahun_ajaran')
                ->where('nama_tahun_ajaran', '2026/2027')
                ->value('id_tahun_ajaran');
            $semesterRow = DB::table('semester as s')
                ->join('tahun_ajaran as t', 't.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
                ->where('t.nama_tahun_ajaran', '2026/2027')
                ->where('s.nama_semester', 'Ganjil')
                ->first(['s.id_semester', 's.tanggal_mulai', 's.tanggal_selesai']);

            if ($tahun === null || $semesterRow === null) {
                throw new RuntimeException('Tahun ajaran dan semester demo harus dibuat sebelum data akademik.');
            }

            $semester = (int) $semesterRow->id_semester;
            $kelas = [
                'XII.3' => $this->ensureClass('XII MIA 3', 'XII', (int) $tahun, 'XII.3'),
                'XII.7' => $this->ensureClass('XII MIA 7', 'XII', (int) $tahun, 'XII.7'),
                'X.1' => $this->ensureClass('X.1', 'X', (int) $tahun),
            ];
            $demoStudents = $this->ensureDemoMemberships(
                $kelas['XII.3'],
                $kelas['XII.7'],
                $semester,
                $semesterRow->tanggal_mulai,
            );
            $mapel = DB::table('mata_pelajaran')->pluck('id_mata_pelajaran', 'kode_mapel');
            $guru = $this->demoTeacherIds();
            $jamPerMapel = [];

            foreach (self::JADWAL_XII_3 as $hari => $mapelHari) {
                foreach ($mapelHari as $jamKe => $kodeMapel) {
                    if (in_array($kodeMapel, ['UPACARA', 'KEBAKTIAN'], true)) {
                        continue;
                    }

                    $jamPerMapel[$kodeMapel] = ($jamPerMapel[$kodeMapel] ?? 0) + 1;
                }
            }

            $mapelXii3 = array_keys($jamPerMapel);
            $mapelXii7 = array_map(
                fn (string $nama): string => (string) DB::table('mata_pelajaran')->where('nama_mapel', $nama)->value('kode_mapel'),
                self::RAPOR_MAPEL,
            );
            $mapelX1 = ['B-IND', 'MAT-W', 'PPKN'];

            foreach ([
                'XII.3' => $mapelXii3,
                'XII.7' => $mapelXii7,
                'X.1' => $mapelX1,
            ] as $namaKelas => $kodeMapelKelas) {
                foreach ($kodeMapelKelas as $kodeMapel) {
                    if (! isset($mapel[$kodeMapel])) {
                        throw new RuntimeException("Mapel demo {$kodeMapel} belum tersedia.");
                    }
                    DB::table('kelas_mapel')->insertOrIgnore([
                        'id_kelas' => $kelas[$namaKelas],
                        'id_mata_pelajaran' => $mapel[$kodeMapel],
                    ]);
                }
            }

            foreach ([
                'XII.3' => $mapelXii3,
                'XII.7' => $mapelXii7,
                'X.1' => $mapelX1,
            ] as $namaKelas => $kodeMapelKelas) {
                foreach ($kodeMapelKelas as $kodeMapel) {
                    $subject = DB::table('mata_pelajaran')
                        ->where('kode_mapel', $kodeMapel)
                        ->first(['id_mata_pelajaran', 'id_rumpun']);
                    $rumpun = DB::table('rumpun_mapel')->where('id_rumpun', $subject->id_rumpun)->value('nama');
                    $username = self::GURU_PER_RUMPUN[$rumpun] ?? null;
                    $idGuru = $username === null ? null : ($guru[$username] ?? null);

                    if ($idGuru === null) {
                        throw new RuntimeException("Guru demo untuk rumpun {$rumpun} belum tersedia.");
                    }

                    DB::table('penugasan_mengajar')->updateOrInsert(
                        [
                            'id_kelas' => $kelas[$namaKelas],
                            'id_mata_pelajaran' => $subject->id_mata_pelajaran,
                            'id_semester' => $semester,
                        ],
                        [
                            'id_guru' => $idGuru,
                            'id_rumpun' => $subject->id_rumpun,
                            'jam_per_minggu' => $namaKelas === 'XII.3'
                                ? ($jamPerMapel[$kodeMapel] ?? 1)
                                : 1,
                        ],
                    );
                }
            }

            $this->ensureHomeroom($kelas['XII.3'], (int) $semester, $guru['demo_wali_kelas']);
            $this->ensureHomeroom($kelas['XII.7'], (int) $semester, $guru['demo_wali_kelas_2']);
            $this->seedTimetable($kelas['XII.3'], (int) $semester, $mapel);
            $this->seedAttendanceWeek(
                $kelas['XII.3'],
                $semester,
                $demoStudents['demo_siswa'],
                $semesterRow->tanggal_mulai,
                $semesterRow->tanggal_selesai,
            );
        });
    }

    public function seedRaporTargetOnly(): void
    {
        if (! app()->environment('local') || DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Penempatan rapor demo hanya boleh dibuat pada PostgreSQL environment local.');
        }

        $identity = DB::selectOne('SELECT current_user AS username');
        if (! in_array($identity->username, ['app_owner', 'postgres'], true)) {
            throw new RuntimeException('Penempatan rapor demo memerlukan koneksi pemilik yang berwenang.');
        }

        DB::transaction(function (): void {
            $semester = DB::table('semester as sm')
                ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'sm.id_tahun_ajaran')
                ->where('ta.nama_tahun_ajaran', '2026/2027')
                ->where('sm.nama_semester', 'Ganjil')
                ->first(['sm.id_semester', 'sm.tanggal_mulai']);
            $classId = DB::table('kelas as k')
                ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
                ->where('k.nama_kelas', 'XII MIA 7')
                ->where('ta.nama_tahun_ajaran', '2026/2027')
                ->value('k.id_kelas');
            $studentId = DB::table('siswa as s')
                ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
                ->where('p.username', 'demo_siswa_rapor')
                ->value('s.id_siswa');
            $users = DB::table('pengguna')
                ->whereIn('username', ['demo_tu', 'demo_pks_kurikulum', 'demo_wali_kelas_2'])
                ->pluck('id_pengguna', 'username');

            if (! $semester || ! $classId || ! $studentId || $users->count() !== 3) {
                throw new RuntimeException('Kelas, semester, siswa, atau akun pendukung rapor demo belum tersedia.');
            }

            $waliAssigned = DB::table('penugasan_wali_kelas as pw')
                ->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
                ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
                ->where('pw.id_kelas', $classId)
                ->where('pw.id_semester', $semester->id_semester)
                ->where('p.username', 'demo_wali_kelas_2')
                ->exists();

            if (! $waliAssigned) {
                throw new RuntimeException('Wali kelas demo yang ditetapkan tidak cocok dengan XII MIA 7.');
            }

            $memberships = DB::table('keanggotaan_kelas')
                ->where('id_siswa', $studentId)
                ->where('id_semester', $semester->id_semester)
                ->where('status', 'aktif')
                ->get(['id_keanggotaan']);

            if ($memberships->count() > 1) {
                throw new RuntimeException('Siswa demo memiliki lebih dari satu keanggotaan aktif pada semester target.');
            }

            $this->setAuditContext((int) $users['demo_tu'], 'demo_tu', 'tu');
            $membership = $memberships->first();

            if ($membership) {
                DB::table('keanggotaan_kelas')
                    ->where('id_keanggotaan', $membership->id_keanggotaan)
                    ->update([
                        'id_kelas' => $classId,
                        'tanggal_mulai' => $semester->tanggal_mulai,
                        'tanggal_selesai' => null,
                    ]);
            } else {
                DB::table('keanggotaan_kelas')->insert([
                    'id_siswa' => $studentId,
                    'id_kelas' => $classId,
                    'id_semester' => $semester->id_semester,
                    'status' => 'aktif',
                    'tanggal_mulai' => $semester->tanggal_mulai,
                    'tanggal_selesai' => null,
                ]);
            }

            $subjects = DB::table('mata_pelajaran')
                ->whereIn('nama_mapel', self::RAPOR_MAPEL)
                ->get(['id_mata_pelajaran', 'nama_mapel', 'id_rumpun'])
                ->keyBy('nama_mapel');

            if ($subjects->count() !== count(self::RAPOR_MAPEL)) {
                throw new RuntimeException('Master mapel rapor demo belum lengkap.');
            }

            $teacherIds = $this->demoTeacherIds();
            $teacherRumpun = DB::table('guru as g')
                ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
                ->whereIn('p.username', array_values(self::GURU_PER_RUMPUN))
                ->pluck('g.id_rumpun', 'p.username');
            $this->setAuditContext((int) $users['demo_pks_kurikulum'], 'demo_pks_kurikulum', 'pks_kurikulum');

            foreach (self::RAPOR_MAPEL as $namaMapel) {
                $subject = $subjects->get($namaMapel);
                $rumpun = DB::table('rumpun_mapel')
                    ->where('id_rumpun', $subject->id_rumpun)
                    ->value('nama');
                $usernameGuru = self::GURU_PER_RUMPUN[$rumpun] ?? null;
                $idGuru = $usernameGuru === null ? null : ($teacherIds[$usernameGuru] ?? null);

                if ($idGuru === null || (int) ($teacherRumpun[$usernameGuru] ?? 0) !== (int) $subject->id_rumpun) {
                    throw new RuntimeException("Guru demo untuk rumpun {$rumpun} belum tersedia atau tidak cocok.");
                }

                DB::table('kelas_mapel')->insertOrIgnore([
                    'id_kelas' => $classId,
                    'id_mata_pelajaran' => $subject->id_mata_pelajaran,
                ]);

                $assignment = DB::table('penugasan_mengajar')
                    ->where('id_kelas', $classId)
                    ->where('id_mata_pelajaran', $subject->id_mata_pelajaran)
                    ->where('id_semester', $semester->id_semester)
                    ->first(['id_guru', 'id_rumpun']);

                if ($assignment) {
                    if ((int) $assignment->id_guru !== $idGuru || (int) $assignment->id_rumpun !== (int) $subject->id_rumpun) {
                        throw new RuntimeException("Penugasan {$namaMapel} sudah dimiliki guru lain; tidak ditimpa.");
                    }

                    continue;
                }

                DB::table('penugasan_mengajar')->insert([
                    'id_kelas' => $classId,
                    'id_mata_pelajaran' => $subject->id_mata_pelajaran,
                    'id_semester' => $semester->id_semester,
                    'id_guru' => $idGuru,
                    'id_rumpun' => $subject->id_rumpun,
                    'jam_per_minggu' => 1,
                ]);
            }
        });
    }

    private function ensureDemoMemberships(
        int $idKelasXii3,
        int $idKelasRapor,
        int $idSemester,
        string $tanggalMulai,
    ): array {
        $studentIds = DB::table('siswa as s')
            ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
            ->whereIn('p.username', ['demo_siswa', 'demo_siswa_rapor'])
            ->pluck('s.id_siswa', 'p.username')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (count($studentIds) !== 2) {
            throw new RuntimeException('Akun siswa demo harus tersedia sebelum membuat keanggotaan kelas.');
        }

        foreach ([
            'demo_siswa' => $idKelasXii3,
            'demo_siswa_rapor' => $idKelasRapor,
        ] as $username => $idKelas) {
            DB::table('keanggotaan_kelas')->updateOrInsert(
                [
                    'id_siswa' => $studentIds[$username],
                    'id_semester' => $idSemester,
                    'status' => 'aktif',
                ],
                [
                    'id_kelas' => $idKelas,
                    'tanggal_mulai' => $tanggalMulai,
                    'tanggal_selesai' => null,
                ],
            );
        }

        return $studentIds;
    }

    private function seedAttendanceWeek(
        int $idKelas,
        int $idSemester,
        int $idSiswa,
        string $semesterMulai,
        ?string $semesterSelesai,
    ): void {
        $today = CarbonImmutable::parse(DB::selectOne('SELECT CURRENT_DATE AS today')->today);
        $weekStart = $today->startOfWeek()->subWeek();
        $weekDates = [];

        for ($offset = 0; $offset < 5; $offset++) {
            $date = $weekStart->addDays($offset)->toDateString();

            if ($date < $semesterMulai || ($semesterSelesai !== null && $date > $semesterSelesai)) {
                continue;
            }

            $effective = DB::selectOne(
                'SELECT CASE WHEN public.fn_hari_efektif(?) THEN 1 ELSE 0 END AS effective',
                [$date],
            );

            if ((int) $effective->effective === 1) {
                $weekDates[] = $date;
            }
        }

        $attendanceDays = [];

        foreach ($weekDates as $date) {
            $schedule = DB::table('jadwal_pelajaran as j')
                ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
                ->where('j.id_kelas', $idKelas)
                ->where('j.id_semester', $idSemester)
                ->where('j.hari', CarbonImmutable::parse($date)->dayOfWeekIso)
                ->where('m.jenis', 'akademik')
                ->orderBy('j.jam_ke')
                ->get(['j.id_jadwal', 'j.id_guru', 'j.jam_ke', 'j.jam_mulai']);

            if (count($schedule) >= 2 && count($attendanceDays) === 0) {
                $attendanceDays[] = ['date' => $date, 'schedule' => $schedule->take(2)];
            } elseif (count($schedule) >= 2 && count($attendanceDays) === 1) {
                $attendanceDays[] = ['date' => $date, 'schedule' => $schedule->take(2)];
            }
        }

        if (count($attendanceDays) !== 2) {
            throw new RuntimeException('Jadwal demo harus menyediakan dua hari efektif untuk contoh absensi.');
        }

        $statusIds = DB::table('status_kehadiran')->pluck('id_status_hadir', 'kode');
        foreach (['H', 'S', 'T'] as $kode) {
            if (! isset($statusIds[$kode])) {
                throw new RuntimeException("Status absensi demo {$kode} belum tersedia.");
            }
        }

        $statuses = [
            ['T', 'Terlambat pada sesi akademik pertama'],
            ['S', 'Contoh anomali absensi pada sesi berikutnya'],
            ['H', null],
            ['H', null],
        ];
        $detailIndex = 0;

        foreach ($attendanceDays as $day) {
            foreach ($day['schedule'] as $slot) {
                $idSesi = $this->ensureAttendanceSession(
                    $slot,
                    $day['date'],
                    $idKelas,
                    $idSemester,
                );
                [$kode, $keterangan] = $statuses[$detailIndex];
                $waktuTiba = $kode === 'T'
                    ? CarbonImmutable::parse($slot->jam_mulai)->addMinutes(10)->format('H:i:s')
                    : null;

                DB::table('detail_absensi')->updateOrInsert(
                    ['id_sesi' => $idSesi, 'id_siswa' => $idSiswa],
                    [
                        'id_status_hadir' => $statusIds[$kode],
                        'waktu_tiba' => $waktuTiba,
                        'keterangan' => $keterangan,
                        'waktu_dicatat' => now(),
                    ],
                );

                $detailIndex++;
            }
        }
    }

    private function ensureAttendanceSession(object $slot, string $tanggal, int $idKelas, int $idSemester): int
    {
        DB::table('sesi_absensi')->updateOrInsert(
            ['id_jadwal' => $slot->id_jadwal, 'tanggal' => $tanggal],
            [
                'id_guru_pencatat' => $slot->id_guru,
                'id_kelas' => $idKelas,
                'id_semester' => $idSemester,
                'status_sesi' => 'selesai',
            ],
        );

        return (int) DB::table('sesi_absensi')
            ->where('id_jadwal', $slot->id_jadwal)
            ->where('tanggal', $tanggal)
            ->value('id_sesi');
    }

    private function ensureClass(
        string $nama,
        string $tingkat,
        int $idTahunAjaran,
        ?string $namaCetak = null
    ): int {
        $idTingkat = DB::table('tingkat')->where('nama_tingkat', $tingkat)->value('id_tingkat');

        if ($idTingkat === null) {
            throw new RuntimeException("Tingkat {$tingkat} belum tersedia.");
        }

        $bagian = [];
        preg_match('/^(XII|XI|X) (MIA|IIS) ([1-9][0-9]*)$/', $nama, $bagian);
        $idJurusan = isset($bagian[2])
            ? DB::table('jurusan')->where('kode_jurusan', $bagian[2])->value('id_jurusan')
            : null;

        DB::table('kelas')->updateOrInsert(
            ['nama_kelas' => $nama, 'id_tahun_ajaran' => $idTahunAjaran],
            [
                'id_tingkat' => $idTingkat,
                'id_jurusan' => $idJurusan,
                'nomor_paralel' => isset($bagian[3]) ? (int) $bagian[3] : null,
                'nama_kelas' => $nama,
                'nama_cetak' => $namaCetak ?? $nama,
                'id_tahun_ajaran' => $idTahunAjaran,
                'kapasitas' => 32,
                'is_aktif' => true,
            ],
        );

        return (int) DB::table('kelas')
            ->where('nama_kelas', $nama)
            ->where('id_tahun_ajaran', $idTahunAjaran)
            ->value('id_kelas');
    }

    private function demoTeacherIds(): array
    {
        $ids = DB::table('guru as g')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
            ->whereIn('p.username', array_values(self::GURU_PER_RUMPUN))
            ->pluck('g.id_guru', 'p.username')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (count($ids) !== count(self::GURU_PER_RUMPUN)) {
            throw new RuntimeException('Seluruh guru demo yang ditentukan Bagian 10.1 harus tersedia.');
        }

        return $ids;
    }

    private function ensureHomeroom(int $idKelas, int $idSemester, int $idGuru): void
    {
        DB::table('penugasan_wali_kelas')->where('id_guru', $idGuru)
            ->where('id_semester', $idSemester)
            ->where('id_kelas', '<>', $idKelas)
            ->delete();

        DB::table('penugasan_wali_kelas')->updateOrInsert(
            ['id_kelas' => $idKelas, 'id_semester' => $idSemester],
            ['id_guru' => $idGuru, 'ditugaskan_pada' => now()],
        );
    }

    private function setAuditContext(int $idPengguna, string $username, string $role): void
    {
        DB::select(
            "SELECT set_config('app.user_id', ?, true), set_config('app.username', ?, true), set_config('app.role', ?, true)",
            [(string) $idPengguna, $username, $role]
        );
    }

    private function seedTimetable(int $idKelas, int $idSemester, $mapel): void
    {
        $assignments = DB::table('penugasan_mengajar')
            ->where('id_kelas', $idKelas)
            ->where('id_semester', $idSemester)
            ->pluck('id_penugasan_mengajar', 'id_mata_pelajaran');
        $idTahunAjaran = DB::table('kelas')->where('id_kelas', $idKelas)->value('id_tahun_ajaran');
        $idKelasLegacy = DB::table('kelas')
            ->where('nama_kelas', 'X MIA 1')
            ->where('id_tahun_ajaran', $idTahunAjaran)
            ->value('id_kelas');

        foreach (self::JADWAL_XII_3 as $hari => $mapelHari) {
            foreach ($mapelHari as $index => $kodeMapel) {
                $jamKe = $index + 1;
                $idMapel = $mapel[$kodeMapel] ?? null;
                if ($idMapel === null) {
                    throw new RuntimeException("Mapel jadwal demo {$kodeMapel} belum tersedia.");
                }

                $idPenugasan = in_array($kodeMapel, ['UPACARA', 'KEBAKTIAN'], true)
                    ? null
                    : ($assignments[$idMapel] ?? null);
                $slot = DB::table('slot_waktu')->where('jam_ke', $jamKe)->first(['mulai', 'selesai']);

                if ($slot === null || (! in_array($kodeMapel, ['UPACARA', 'KEBAKTIAN'], true) && $idPenugasan === null)) {
                    throw new RuntimeException("Slot atau penugasan jam {$jamKe} jadwal demo tidak tersedia.");
                }

                $attributes = [
                    'id_mata_pelajaran' => $idMapel,
                    'id_guru' => null,
                    'id_penugasan_mengajar' => $idPenugasan,
                    'jam_ke' => $jamKe,
                    'hari' => $hari,
                    'jam_mulai' => $slot->mulai,
                    'jam_selesai' => $slot->selesai,
                    'id_ruang' => null,
                    'ruang' => null,
                ];
                $existing = DB::table('jadwal_pelajaran')
                    ->where('id_kelas', $idKelas)
                    ->where('id_semester', $idSemester)
                    ->where('hari', $hari)
                    ->where('jam_ke', $jamKe)
                    ->value('id_jadwal');

                if ($existing === null && $idKelasLegacy !== null) {
                    $existing = DB::table('jadwal_pelajaran')
                        ->where('id_kelas', $idKelasLegacy)
                        ->where('id_semester', $idSemester)
                        ->where('hari', $hari)
                        ->where('jam_ke', $jamKe)
                        ->value('id_jadwal');
                }

                if ($existing === null) {
                    DB::table('jadwal_pelajaran')->insert([
                        'id_kelas' => $idKelas,
                        'id_semester' => $idSemester,
                        ...$attributes,
                    ]);
                } else {
                    DB::table('jadwal_pelajaran')->where('id_jadwal', $existing)->update([
                        'id_kelas' => $idKelas,
                        ...$attributes,
                    ]);
                }
            }
        }
    }
}
