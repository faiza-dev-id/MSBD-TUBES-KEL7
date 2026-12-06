<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CompleteDemoGrades extends Command
{
    protected $signature = 'demo:lengkapi-nilai {--kelas= : Nama kelas persis pada semester aktif} {--periode= : Urutan periode 1 sampai 6}';

    protected $description = 'Lengkapi nilai dan kepribadian fiktif untuk satu kelas pada database scratch lokal';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Perintah hanya boleh dijalankan pada APP_ENV=local.');

            return self::FAILURE;
        }

        $className = trim((string) $this->option('kelas'));
        $periodOrder = filter_var($this->option('periode'), FILTER_VALIDATE_INT);
        if ($className === '' || $periodOrder === false || $periodOrder < 1 || $periodOrder > 6) {
            $this->error('Gunakan --kelas=<nama kelas> dan --periode=1..6.');

            return self::FAILURE;
        }

        DB::setDefaultConnection('pgsql_maintenance');
        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDriverName() !== 'pgsql') {
            $this->error('Perintah membutuhkan koneksi PostgreSQL maintenance.');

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
            $this->error('Perintah hanya boleh menulis ke database scratch msbd_scratch_* melalui koneksi owner/maintenance.');

            return self::FAILURE;
        }

        try {
            $summary = $connection->transaction(function () use ($connection, $className, $periodOrder): array {
                $classes = $connection->table('kelas as k')
                    ->join('semester as sm', function ($join): void {
                        $join->on('sm.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
                            ->where('sm.is_aktif', true);
                    })
                    ->where('k.nama_kelas', $className)
                    ->where('k.is_aktif', true)
                    ->get(['k.id_kelas', 'sm.id_semester']);

                if ($classes->count() !== 1) {
                    throw new RuntimeException('Kelas harus cocok dengan tepat satu semester aktif dan berstatus aktif.');
                }

                $class = $classes->first();
                $period = $connection->table('periode_penilaian')
                    ->where('id_semester', $class->id_semester)
                    ->where('urutan', $periodOrder)
                    ->lockForUpdate()
                    ->first();

                if (! $period) {
                    throw new RuntimeException('Periode tersebut belum tersedia pada semester aktif kelas.');
                }

                $protectedReports = $connection->table('rapor as r')
                    ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                    ->where('kk.id_kelas', $class->id_kelas)
                    ->where('kk.id_semester', $class->id_semester)
                    ->where('r.id_periode_penilaian', $period->id_periode_penilaian)
                    ->whereIn('r.status', ['final', 'diajukan', 'disahkan', 'dirilis'])
                    ->count();

                if ($protectedReports > 0) {
                    throw new RuntimeException('Periode kelas sudah memiliki rapor final/diajukan/disahkan/dirilis; tidak ada nilai yang diubah.');
                }

                $today = (string) $connection->selectOne('SELECT CURRENT_DATE::text AS today')->today;
                if (
                    $period->status !== 'dibuka'
                    || ($period->tanggal_mulai_input && $period->tanggal_mulai_input > $today)
                    || ($period->tanggal_akhir_input && $period->tanggal_akhir_input < $today)
                ) {
                    throw new RuntimeException('Periode harus berstatus dibuka dan berada dalam rentang tanggal input hari ini.');
                }

                $memberships = $connection->table('keanggotaan_kelas')
                    ->where('id_kelas', $class->id_kelas)
                    ->where('id_semester', $class->id_semester)
                    ->where('status', 'aktif')
                    ->count();
                if ($memberships === 0) {
                    throw new RuntimeException('Kelas tidak memiliki siswa aktif untuk diisi.');
                }

                $subjects = $connection->table('kelas_mapel')
                    ->where('id_kelas', $class->id_kelas)
                    ->orderBy('id_mata_pelajaran')
                    ->pluck('id_mata_pelajaran')
                    ->map(static fn ($id): int => (int) $id)
                    ->all();
                $assignments = $connection->table('penugasan_mengajar as pm')
                    ->join('guru as g', function ($join): void {
                        $join->on('g.id_guru', '=', 'pm.id_guru')->where('g.is_aktif', true);
                    })
                    ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
                    ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
                    ->where('pm.id_kelas', $class->id_kelas)
                    ->where('pm.id_semester', $class->id_semester)
                    ->orderBy('pm.id_penugasan_mengajar')
                    ->get([
                        'pm.id_penugasan_mengajar',
                        'pm.id_mata_pelajaran',
                        'g.id_pengguna',
                        'p.username',
                        'm.punya_praktikum',
                    ]);
                $assignedSubjects = $assignments
                    ->pluck('id_mata_pelajaran')
                    ->map(static fn ($id): int => (int) $id)
                    ->sort()
                    ->values()
                    ->all();
                sort($subjects);

                if ($subjects === [] || $assignedSubjects !== $subjects) {
                    throw new RuntimeException('Setiap mata pelajaran kelas harus memiliki tepat satu guru aktif sebelum nilai demo dibuat.');
                }

                $homeroomTeachers = $connection->table('penugasan_wali_kelas as pw')
                    ->join('guru as g', function ($join): void {
                        $join->on('g.id_guru', '=', 'pw.id_guru')->where('g.is_aktif', true);
                    })
                    ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
                    ->where('pw.id_kelas', $class->id_kelas)
                    ->where('pw.id_semester', $class->id_semester)
                    ->get(['p.id_pengguna', 'p.username']);

                if ($homeroomTeachers->count() !== 1) {
                    throw new RuntimeException('Kelas harus memiliki tepat satu wali kelas aktif untuk mengisi kepribadian.');
                }

                $connection->selectOne(
                    "SELECT set_config('app.bypass_periode', 'off', true)"
                );

                foreach ($assignments as $assignment) {
                    $connection->selectOne(
                        "SELECT set_config('app.user_id', ?, true),
                                set_config('app.username', ?, true),
                                set_config('app.role', 'guru_mapel', true)",
                        [(string) $assignment->id_pengguna, (string) $assignment->username]
                    );

                    $connection->statement(
                        <<<'SQL'
                        INSERT INTO public.penilaian_mapel (
                            id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian,
                            nilai_pengetahuan, nilai_tugas, nilai_praktikum, id_penginput, diperbarui_pada
                        )
                        SELECT kk.id_keanggotaan,
                               pm.id_penugasan_mengajar,
                               ?,
                               70 + ((kk.id_keanggotaan * 7 + pm.id_mata_pelajaran * 11) % 31),
                               70 + ((kk.id_keanggotaan * 5 + pm.id_mata_pelajaran * 13 + 3) % 31),
                               CASE WHEN m.punya_praktikum
                                    THEN 70 + ((kk.id_keanggotaan * 3 + pm.id_mata_pelajaran * 17 + 5) % 31)
                                    ELSE NULL
                               END,
                               public.app_user_id(),
                               CURRENT_TIMESTAMP
                        FROM public.keanggotaan_kelas AS kk
                        JOIN public.penugasan_mengajar AS pm
                          ON pm.id_kelas = kk.id_kelas
                         AND pm.id_semester = kk.id_semester
                        JOIN public.mata_pelajaran AS m
                          ON m.id_mata_pelajaran = pm.id_mata_pelajaran
                        WHERE kk.id_kelas = ?
                          AND kk.id_semester = ?
                          AND kk.status = 'aktif'
                          AND pm.id_penugasan_mengajar = ?
                        ON CONFLICT (id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian)
                        DO UPDATE SET
                            nilai_pengetahuan = COALESCE(public.penilaian_mapel.nilai_pengetahuan, EXCLUDED.nilai_pengetahuan),
                            nilai_tugas = COALESCE(public.penilaian_mapel.nilai_tugas, EXCLUDED.nilai_tugas),
                            nilai_praktikum = COALESCE(public.penilaian_mapel.nilai_praktikum, EXCLUDED.nilai_praktikum),
                            id_penginput = EXCLUDED.id_penginput,
                            diperbarui_pada = CURRENT_TIMESTAMP
                        WHERE public.penilaian_mapel.nilai_pengetahuan IS NULL
                           OR public.penilaian_mapel.nilai_tugas IS NULL
                           OR (EXCLUDED.nilai_praktikum IS NOT NULL AND public.penilaian_mapel.nilai_praktikum IS NULL)
                        SQL,
                        [
                            $period->id_periode_penilaian,
                            $class->id_kelas,
                            $class->id_semester,
                            $assignment->id_penugasan_mengajar,
                        ]
                    );
                }

                $homeroomTeacher = $homeroomTeachers->first();
                $connection->selectOne(
                    "SELECT set_config('app.user_id', ?, true),
                            set_config('app.username', ?, true),
                            set_config('app.role', 'wali_kelas', true)",
                    [(string) $homeroomTeacher->id_pengguna, (string) $homeroomTeacher->username]
                );
                $connection->statement(
                    <<<'SQL'
                    INSERT INTO public.penilaian_kepribadian (
                        id_keanggotaan, id_periode_penilaian,
                        perilaku, kerajinan, kerapian, kebersihan, id_penginput
                    )
                    SELECT kk.id_keanggotaan, ?, 'A', 'A', 'A', 'A', public.app_user_id()
                    FROM public.keanggotaan_kelas AS kk
                    WHERE kk.id_kelas = ?
                      AND kk.id_semester = ?
                      AND kk.status = 'aktif'
                    ON CONFLICT (id_keanggotaan, id_periode_penilaian)
                    DO UPDATE SET
                        perilaku = COALESCE(public.penilaian_kepribadian.perilaku, EXCLUDED.perilaku),
                        kerajinan = COALESCE(public.penilaian_kepribadian.kerajinan, EXCLUDED.kerajinan),
                        kerapian = COALESCE(public.penilaian_kepribadian.kerapian, EXCLUDED.kerapian),
                        kebersihan = COALESCE(public.penilaian_kepribadian.kebersihan, EXCLUDED.kebersihan),
                        id_penginput = EXCLUDED.id_penginput
                    WHERE public.penilaian_kepribadian.perilaku IS NULL
                       OR public.penilaian_kepribadian.kerajinan IS NULL
                       OR public.penilaian_kepribadian.kerapian IS NULL
                       OR public.penilaian_kepribadian.kebersihan IS NULL
                    SQL,
                    [$period->id_periode_penilaian, $class->id_kelas, $class->id_semester]
                );

                $incompleteGrades = $connection->selectOne(
                    "SELECT COUNT(*)::int AS jumlah
                     FROM public.keanggotaan_kelas AS kk
                     JOIN public.penugasan_mengajar AS pm
                       ON pm.id_kelas = kk.id_kelas AND pm.id_semester = kk.id_semester
                     JOIN public.mata_pelajaran AS m ON m.id_mata_pelajaran = pm.id_mata_pelajaran
                     LEFT JOIN public.penilaian_mapel AS n
                       ON n.id_keanggotaan = kk.id_keanggotaan
                      AND n.id_penugasan_mengajar = pm.id_penugasan_mengajar
                      AND n.id_periode_penilaian = ?
                     WHERE kk.id_kelas = ?
                       AND kk.id_semester = ?
                       AND kk.status = 'aktif'
                       AND (n.id_penilaian IS NULL OR n.nilai_pengetahuan IS NULL OR n.nilai_tugas IS NULL
                            OR (m.punya_praktikum AND n.nilai_praktikum IS NULL))",
                    [$period->id_periode_penilaian, $class->id_kelas, $class->id_semester]
                )->jumlah;
                $incompletePersonality = $connection->selectOne(
                    "SELECT COUNT(*)::int AS jumlah
                     FROM public.keanggotaan_kelas AS kk
                     LEFT JOIN public.penilaian_kepribadian AS pk
                       ON pk.id_keanggotaan = kk.id_keanggotaan
                      AND pk.id_periode_penilaian = ?
                     WHERE kk.id_kelas = ?
                       AND kk.id_semester = ?
                       AND kk.status = 'aktif'
                       AND (pk.id_penilaian_kepribadian IS NULL OR pk.perilaku IS NULL OR pk.kerajinan IS NULL
                            OR pk.kerapian IS NULL OR pk.kebersihan IS NULL)",
                    [$period->id_periode_penilaian, $class->id_kelas, $class->id_semester]
                )->jumlah;

                if ((int) $incompleteGrades !== 0 || (int) $incompletePersonality !== 0) {
                    throw new RuntimeException('Masih ada nilai mapel atau kepribadian yang belum lengkap; seluruh perubahan dibatalkan.');
                }

                return [
                    'siswa' => $memberships,
                    'mapel' => count($subjects),
                    'periode' => $periodOrder,
                ];
            });
        } catch (QueryException|RuntimeException $exception) {
            $this->error('Gagal melengkapi data demo: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Nilai fiktif lengkap untuk %d siswa × %d mapel dan kepribadian A pada periode %d kelas %s. Nilai yang sudah terisi dipertahankan.',
            $summary['siswa'],
            $summary['mapel'],
            $summary['periode'],
            $className
        ));
        $this->line('Catatan: draf rapor yang ada perlu dibuat/perbarui melalui alur Rapor dan Finalisasi.');

        return self::SUCCESS;
    }
}
