<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SeedLargeDemoDataset extends Command
{
    private const CLASS_COUNT = 60;

    private const STUDENT_COUNT = 2000;

    private const TEACHER_COUNT = 80;

    private const DAYS = 180;

    protected $signature = 'demo:seed-besar {--confirm : Confirm creation of the large synthetic dataset}';

    protected $description = 'Create a large, fictional performance dataset on a local scratch database';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Dataset performa hanya boleh dibuat pada environment local.');

            return self::FAILURE;
        }

        if (! $this->option('confirm')) {
            $this->error('Tambahkan --confirm untuk membuat dataset sintetis berukuran besar.');

            return self::FAILURE;
        }

        DB::setDefaultConnection('pgsql_maintenance');
        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDriverName() !== 'pgsql') {
            $this->error('Dataset performa membutuhkan koneksi pemilik PostgreSQL.');

            return self::FAILURE;
        }

        $identity = $connection->selectOne(
            'SELECT current_user AS username, session_user AS session_username, current_database() AS database_name'
        );
        if (
            ! in_array($identity->username, ['app_owner', 'postgres'], true)
            || ! in_array($identity->session_username, ['app_owner', 'postgres'], true)
            || ! str_starts_with($identity->database_name, 'msbd_scratch_')
        ) {
            $this->error('Perintah hanya boleh dijalankan dengan koneksi owner/maintenance pada database msbd_scratch_*. Tidak ada data yang ditulis.');

            return self::FAILURE;
        }

        $startTime = microtime(true);
        try {
            $days = $this->effectiveDays($connection);
            $fixture = $this->prepareFixture($connection, $days[0]);

            $this->info(sprintf(
                'Database %s; %d kelas, %d siswa, %d guru; %d hari efektif.',
                $identity->database_name,
                self::CLASS_COUNT,
                self::STUDENT_COUNT,
                self::TEACHER_COUNT,
                count($days),
            ));

            $this->seedAttendance($connection, $fixture, $days);
            $this->seedAssessments($connection, $fixture);

            foreach (['detail_absensi', 'sesi_absensi', 'penilaian_mapel', 'rapor'] as $table) {
                $connection->statement('ANALYZE public.'.$table);
            }

            $this->newLine();
            $this->info('Dataset performa sintetis siap.');
            $this->line('detail_absensi: '.$connection->table('detail_absensi')
                ->where('keterangan', 'Data performa sintetis P9.')
                ->count().' baris sintetis');
            $this->line('sesi_absensi: '.$connection->table('sesi_absensi')
                ->where('topik_materi', 'Data performa sintetis P9.')
                ->count().' sesi sintetis');
            $this->line('penilaian_mapel: '.$connection->table('penilaian_mapel as n')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'n.id_keanggotaan')
                ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
                ->where('k.nama_kelas', 'like', 'P9.%')
                ->count().' baris sintetis');
            $this->line('rapor: '.$connection->table('rapor as r')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
                ->where('k.nama_kelas', 'like', 'P9.%')
                ->count().' draf sintetis');
            $this->line('Ukuran database: '.$connection->selectOne(
                'SELECT pg_size_pretty(pg_database_size(current_database())) AS size'
            )->size);
            $this->line(sprintf('Durasi: %.1f detik.', microtime(true) - $startTime));

            return self::SUCCESS;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function prepareFixture($connection, string $firstAttendanceDate): array
    {
        $semester = $connection->table('semester')
            ->where('is_aktif', true)
            ->first(['id_semester', 'id_tahun_ajaran']);
        $subject = $connection->table('mata_pelajaran')
            ->where('kode_mapel', 'B-IND')
            ->where('jenis', 'akademik')
            ->first(['id_mata_pelajaran', 'id_rumpun']);
        $periods = $connection->table('periode_penilaian')
            ->where('id_semester', $semester?->id_semester)
            ->whereIn('urutan', [1, 2, 3])
            ->orderBy('urutan')
            ->get(['id_periode_penilaian']);
        $actors = $connection->table('pengguna')
            ->whereIn('username', ['demo_pks_kesiswaan', 'demo_pks_kurikulum'])
            ->pluck('id_pengguna', 'username');
        $gradeStatus = $connection->table('status_kehadiran')
            ->where('kode', 'H')
            ->value('id_status_hadir');
        $activeStudentStatus = $connection->table('status_siswa')
            ->where('kode_status', 'aktif')
            ->value('id_status_siswa');

        if (! $semester || ! $subject || $periods->count() !== 3 || $actors->count() !== 2 || ! $gradeStatus || ! $activeStudentStatus) {
            throw new RuntimeException('Data referensi demo akademik, periode, atau akun demo belum lengkap pada scratch.');
        }

        $classNames = array_map(
            static fn (int $number): string => sprintf('P9.%02d', $number),
            range(1, self::CLASS_COUNT),
        );
        $this->ensureClassNamesAvailable($connection, $classNames);

        $connection->transaction(function () use ($connection, $semester, $subject, $classNames, $activeStudentStatus, $firstAttendanceDate): void {
            $level = $connection->table('tingkat')
                ->where('nama_tingkat', 'XII')
                ->value('id_tingkat');
            if (! $level) {
                throw new RuntimeException('Tingkat XII tidak tersedia.');
            }

            $classes = [];
            foreach ($classNames as $className) {
                $classes[] = [
                    'nama_kelas' => $className,
                    'id_tingkat' => $level,
                    'kapasitas' => 40,
                    'is_aktif' => true,
                    'id_tahun_ajaran' => $semester->id_tahun_ajaran,
                ];
            }
            $connection->table('kelas')->insertOrIgnore($classes);
            $classIds = $connection->table('kelas')
                ->whereIn('nama_kelas', $classNames)
                ->orderBy('nama_kelas')
                ->pluck('id_kelas')
                ->map(static fn ($id): int => (int) $id)
                ->all();
            if (count($classIds) !== self::CLASS_COUNT) {
                throw new RuntimeException('Tidak dapat menyiapkan tepat 60 kelas sintetis.');
            }

            $students = [];
            for ($number = 1; $number <= self::STUDENT_COUNT; $number++) {
                $students[] = [
                    'nis' => sprintf('P9S%06d', $number),
                    'nisn' => sprintf('P9N%06d', $number),
                    'nama_lengkap' => sprintf('Siswa Fiktif P9 %04d', $number),
                    'jenis_kelamin' => $number % 2 === 0 ? 'P' : 'L',
                    'id_status_siswa' => $activeStudentStatus,
                ];
            }
            foreach (array_chunk($students, 500) as $chunk) {
                $connection->table('siswa')->insertOrIgnore($chunk);
            }

            $studentRows = $connection->table('siswa')
                ->where('nis', 'like', 'P9S%')
                ->orderBy('nis')
                ->get(['id_siswa']);
            if ($studentRows->count() !== self::STUDENT_COUNT) {
                throw new RuntimeException('Tidak dapat menyiapkan tepat 2.000 siswa sintetis.');
            }
            $connection->table('siswa')
                ->where('nis', 'like', 'P9S%')
                ->whereNull('id_status_siswa')
                ->update(['id_status_siswa' => $activeStudentStatus]);

            $teachers = [];
            for ($number = 1; $number <= self::TEACHER_COUNT; $number++) {
                $teachers[] = [
                    'nip' => sprintf('P9G%06d', $number),
                    'nama_guru' => sprintf('Guru Fiktif P9 %03d', $number),
                    'is_aktif' => true,
                    'id_rumpun' => $subject->id_rumpun,
                ];
            }
            $connection->table('guru')->insertOrIgnore($teachers);
            $teacherIds = $connection->table('guru')
                ->where('nip', 'like', 'P9G%')
                ->orderBy('nip')
                ->pluck('id_guru')
                ->map(static fn ($id): int => (int) $id)
                ->all();
            if (count($teacherIds) !== self::TEACHER_COUNT) {
                throw new RuntimeException('Tidak dapat menyiapkan tepat 80 guru sintetis.');
            }

            $memberships = [];
            foreach ($studentRows as $index => $student) {
                $memberships[] = [
                    'id_siswa' => $student->id_siswa,
                    'id_kelas' => $classIds[$index % self::CLASS_COUNT],
                    'id_semester' => $semester->id_semester,
                    'tanggal_mulai' => $firstAttendanceDate,
                    'status' => 'aktif',
                ];
            }
            foreach (array_chunk($memberships, 500) as $chunk) {
                $connection->table('keanggotaan_kelas')->insertOrIgnore($chunk);
            }

            $classMapel = [];
            $schedules = [];
            $slots = $connection->table('slot_waktu')
                ->whereBetween('jam_ke', [1, 8])
                ->orderBy('jam_ke')
                ->get(['jam_ke', 'mulai', 'selesai']);
            if ($slots->count() !== 8) {
                throw new RuntimeException('Delapan slot pelajaran belum tersedia.');
            }

            foreach ($classIds as $classId) {
                $classMapel[] = [
                    'id_kelas' => $classId,
                    'id_mata_pelajaran' => $subject->id_mata_pelajaran,
                ];
            }
            $connection->table('kelas_mapel')->insertOrIgnore($classMapel);

            foreach ($classIds as $classIndex => $classId) {
                $teacherId = $teacherIds[$classIndex];
                $assignmentId = $connection->table('penugasan_mengajar')
                    ->where('id_kelas', $classId)
                    ->where('id_mata_pelajaran', $subject->id_mata_pelajaran)
                    ->where('id_semester', $semester->id_semester)
                    ->value('id_penugasan_mengajar');
                if (! $assignmentId) {
                    $assignmentId = $connection->table('penugasan_mengajar')->insertGetId([
                        'id_guru' => $teacherId,
                        'id_rumpun' => $subject->id_rumpun,
                        'id_mata_pelajaran' => $subject->id_mata_pelajaran,
                        'id_kelas' => $classId,
                        'id_semester' => $semester->id_semester,
                        'jam_per_minggu' => 40,
                    ], 'id_penugasan_mengajar');
                }
                foreach ($slots as $slot) {
                    for ($weekday = 1; $weekday <= 5; $weekday++) {
                        $schedules[] = [
                            'id_kelas' => $classId,
                            'id_semester' => $semester->id_semester,
                            'id_mata_pelajaran' => $subject->id_mata_pelajaran,
                            'id_guru' => $teacherId,
                            'id_penugasan_mengajar' => $assignmentId,
                            'jam_ke' => $slot->jam_ke,
                            'hari' => $weekday,
                            'jam_mulai' => $slot->mulai,
                            'jam_selesai' => $slot->selesai,
                        ];
                    }
                }
            }
            foreach (array_chunk($schedules, 500) as $chunk) {
                $connection->table('jadwal_pelajaran')->insertOrIgnore($chunk);
            }

        });

        return [
            'semester_id' => (int) $semester->id_semester,
            'class_ids' => $connection->table('kelas')->whereIn('nama_kelas', $classNames)
                ->orderBy('nama_kelas')->pluck('id_kelas')->map(static fn ($id): int => (int) $id)->all(),
            'student_ids' => $connection->table('siswa')->where('nis', 'like', 'P9S%')
                ->orderBy('nis')->pluck('id_siswa')->map(static fn ($id): int => (int) $id)->all(),
            'teacher_ids' => $connection->table('guru')->where('nip', 'like', 'P9G%')
                ->orderBy('nip')->pluck('id_guru')->map(static fn ($id): int => (int) $id)->all(),
            'subject_id' => (int) $subject->id_mata_pelajaran,
            'period_ids' => $periods->pluck('id_periode_penilaian')->map(static fn ($id): int => (int) $id)->all(),
            'attendance_status_id' => (int) $gradeStatus,
            'attendance_actor_id' => (int) $actors['demo_pks_kesiswaan'],
        ];
    }

    private function ensureClassNamesAvailable($connection, array $classNames): void
    {
        $existing = $connection->table('kelas')
            ->whereIn('nama_kelas', $classNames)
            ->count();
        if ($existing !== 0 && $existing !== self::CLASS_COUNT) {
            throw new RuntimeException('Fixture kelas P9 parsial terdeteksi; gunakan database scratch baru untuk menghindari data campuran.');
        }
    }

    private function effectiveDays($connection): array
    {
        $days = $connection->select(
            <<<'SQL'
            SELECT kandidat.tanggal::date::text AS tanggal
            FROM generate_series(
                CURRENT_DATE - INTERVAL '3 years',
                CURRENT_DATE,
                INTERVAL '1 day'
            ) AS kandidat(tanggal)
            WHERE public.fn_hari_efektif(kandidat.tanggal::date)
            ORDER BY kandidat.tanggal DESC
            LIMIT ?
            SQL,
            [self::DAYS],
        );

        if (count($days) !== self::DAYS) {
            throw new RuntimeException('Tiga tahun kalender terakhir tidak memiliki 180 hari efektif untuk fixture absensi.');
        }

        return array_reverse(array_map(
            static fn (object $day): string => $day->tanggal,
            $days,
        ));
    }

    private function seedAttendance($connection, array $fixture, array $days): void
    {
        $classIds = implode(',', array_map(static fn (int $id): string => (string) $id, $fixture['class_ids']));
        $connection->select(
            "SELECT set_config('app.user_id', ?, false), set_config('app.username', ?, false), set_config('app.role', ?, false)",
            [(string) $fixture['attendance_actor_id'], 'demo_pks_kesiswaan', 'pks_kesiswaan'],
        );

        foreach ($days as $index => $date) {
            $existingSessions = $connection->table('sesi_absensi')
                ->where('id_semester', $fixture['semester_id'])
                ->where('tanggal', $date)
                ->whereIn('id_kelas', $fixture['class_ids'])
                ->where('topik_materi', 'Data performa sintetis P9.')
                ->count();

            if ($existingSessions === 480) {
                $existingDetails = $connection->table('sesi_absensi as sa')
                    ->join('detail_absensi as da', 'da.id_sesi', '=', 'sa.id_sesi')
                    ->where('sa.id_semester', $fixture['semester_id'])
                    ->where('sa.tanggal', $date)
                    ->whereIn('sa.id_kelas', $fixture['class_ids'])
                    ->where('sa.topik_materi', 'Data performa sintetis P9.')
                    ->where('da.keterangan', 'Data performa sintetis P9.')
                    ->count();

                if ($existingDetails !== 16000) {
                    throw new RuntimeException("Dataset absensi P9 pada {$date} tidak lengkap; tidak akan menimpa data.");
                }

                continue;
            }

            if ($existingSessions !== 0) {
                throw new RuntimeException("Sesi absensi P9 pada {$date} berjumlah parsial; tidak akan menambah data campuran.");
            }

            $connection->transaction(function () use ($connection, $classIds, $date, $fixture): void {
                $weekday = CarbonImmutable::parse($date)->dayOfWeekIso;
                $connection->statement(
                    <<<SQL
                    INSERT INTO public.sesi_absensi (
                        id_jadwal, id_guru_pencatat, tanggal, topik_materi,
                        status_sesi, id_kelas, id_semester
                    )
                    SELECT j.id_jadwal, j.id_guru, ?::date, 'Data performa sintetis P9.',
                           'selesai', j.id_kelas, j.id_semester
                    FROM public.jadwal_pelajaran AS j
                    WHERE j.id_semester = ?
                      AND j.hari = ?
                      AND j.id_kelas IN ({$classIds})
                    ON CONFLICT (id_jadwal, tanggal) DO NOTHING
                    SQL,
                    [$date, $fixture['semester_id'], $weekday],
                );
                $connection->statement(
                    <<<SQL
                    INSERT INTO public.detail_absensi (
                        id_sesi, id_siswa, id_status_hadir, keterangan, waktu_tiba, tanggal
                    )
                    SELECT sa.id_sesi, kk.id_siswa, ?, 'Data performa sintetis P9.', NULL, sa.tanggal
                    FROM public.sesi_absensi AS sa
                    JOIN public.keanggotaan_kelas AS kk
                      ON kk.id_kelas = sa.id_kelas
                     AND kk.id_semester = sa.id_semester
                     AND kk.status = 'aktif'
                    WHERE sa.id_semester = ?
                      AND sa.tanggal = ?::date
                      AND sa.id_kelas IN ({$classIds})
                    ON CONFLICT (id_sesi, id_siswa) DO NOTHING
                    SQL,
                    [$fixture['attendance_status_id'], $fixture['semester_id'], $date],
                );
            });

            if (($index + 1) % 20 === 0 || $index + 1 === count($days)) {
                $this->line(sprintf('Absensi sintetis: %d/%d hari selesai.', $index + 1, count($days)));
            }
        }
    }

    private function seedAssessments($connection, array $fixture): void
    {
        $this->line('Menyiapkan nilai dan draf rapor sintetis...');
        $connection->select(
            "SELECT set_config('app.user_id', '', false), set_config('app.username', '', false), set_config('app.role', '', false), set_config('app.bypass_periode', 'off', false)",
        );
        $connection->select(
            "SELECT set_config('app.user_id', ?, false), set_config('app.username', ?, false), set_config('app.role', ?, false), set_config('app.bypass_periode', 'on', false)",
            [(string) $connection->table('pengguna')->where('username', 'demo_pks_kurikulum')->value('id_pengguna'), 'demo_pks_kurikulum', 'pks_kurikulum'],
        );

        $actorId = (int) $connection->table('pengguna')
            ->where('username', 'demo_pks_kurikulum')
            ->value('id_pengguna');

        foreach ($fixture['period_ids'] as $periodId) {
            $connection->statement(
                <<<'SQL'
                INSERT INTO public.penilaian_mapel (
                    id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian,
                    nilai_pengetahuan, nilai_tugas, id_penginput
                )
                SELECT kk.id_keanggotaan, pm.id_penugasan_mengajar, ?,
                       70 + (kk.id_keanggotaan % 26), 72, public.app_user_id()
                FROM public.keanggotaan_kelas AS kk
                JOIN public.penugasan_mengajar AS pm
                  ON pm.id_kelas = kk.id_kelas
                 AND pm.id_semester = kk.id_semester
                WHERE kk.id_semester = ?
                  AND kk.status = 'aktif'
                  AND pm.id_mata_pelajaran = ?
                  AND kk.id_kelas = ANY (?::bigint[])
                ON CONFLICT DO NOTHING
                SQL,
                [
                    $periodId,
                    $fixture['semester_id'],
                    $fixture['subject_id'],
                    '{'.implode(',', $fixture['class_ids']).'}',
                ],
            );
            foreach ($fixture['class_ids'] as $classId) {
                $connection->statement('CALL public.sp_generate_rapor(?, ?)', [$classId, $periodId]);
                $connection->statement(
                    'CALL public.sp_tandai_draf_rapor_diperbarui(?, ?, ?)',
                    [$classId, $periodId, $actorId]
                );
            }
        }
    }
}
