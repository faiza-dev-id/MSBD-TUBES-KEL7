<?php

namespace Database\Seeders;

use App\Services\RaporLifecycleService;
use App\Services\TandaTanganService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoRaporSeeder extends Seeder
{
    private const NILAI_EMAS = [
        'Pend. Agama & Budi Pekerti' => [100, 100, null],
        'Pendidikan Pancasila' => [100, 100, null],
        'Bahasa Indonesia' => [100, 100, null],
        'Matematika' => [80, 85, null],
        'Bahasa Inggris' => [100, 100, null],
        'PJOK' => [95, 98, null],
        'Sejarah' => [100, 100, null],
        'Seni Musik' => [90, 90, null],
        'Biologi' => [100, 100, 100],
        'Kimia' => [100, 100, 92],
        'Fisika' => [100, 100, 98],
        'Informatika' => [100, 100, null],
        'Matematika Tingkat Lanjut' => [86, 95, null],
        'Bahasa Inggris Tingkat Lanjut' => [92, 92, null],
        'Bahasa Mandarin' => [100, 100, null],
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Data rapor demo hanya boleh dibuat pada environment local.');
        }

        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Data rapor demo membutuhkan PostgreSQL.');
        }

        $identity = DB::selectOne('SELECT current_user AS username');
        if (! in_array($identity->username, ['app_owner', 'postgres'], true)) {
            throw new RuntimeException('Seeder rapor demo harus dijalankan melalui koneksi pemilik yang berwenang.');
        }

        $connection = DB::connection();
        try {
            $target = $this->resolveTarget();
            $this->seedPeriods($target);
            $alreadyFinalized = DB::table('rapor')
                ->where('id_keanggotaan', $target['id_keanggotaan'])
                ->where('id_periode_penilaian', $target['id_periode'])
                ->whereIn('status', ['final', 'diajukan', 'disahkan', 'dirilis'])
                ->exists();

            if (! $alreadyFinalized) {
                $this->seedGoldenGrades($target);
                $this->seedPartialGrades($target);
                $this->seedSickDay($target);
            }

            $this->closeDemoPeriod($target);
            $this->ensureDemoSignatures($target);

            $reportId = DB::table('rapor')
                ->where('id_keanggotaan', $target['id_keanggotaan'])
                ->where('id_periode_penilaian', $target['id_periode'])
                ->value('id_rapor');

            if ($reportId === null) {
                $this->setContext($target['id_pks'], 'pks_kurikulum');
                app(RaporLifecycleService::class)->generate(
                    $target['id_kelas'],
                    $target['id_periode'],
                    $target['id_pks']
                );
                $reportId = DB::table('rapor')
                    ->where('id_keanggotaan', $target['id_keanggotaan'])
                    ->where('id_periode_penilaian', $target['id_periode'])
                    ->value('id_rapor');
            }

            if (! $reportId) {
                throw new RuntimeException('Rapor demo tidak berhasil dibuat.');
            }

            $status = DB::table('rapor')->where('id_rapor', $reportId)->value('status');
            $lifecycle = app(RaporLifecycleService::class);

            if ($status === 'draf') {
                $this->setContext($target['id_wali'], 'wali_kelas');
                $lifecycle->finalize($target['id_kelas'], $target['id_periode'], $target['id_wali']);
                $status = 'final';
            }

            if ($status === 'final') {
                $this->setContext($target['id_tu'], 'tu');
                $lifecycle->submit($target['id_kelas'], $target['id_periode'], $target['id_tu']);
                $status = 'diajukan';
            }

            if ($status === 'diajukan') {
                $this->setContext($target['id_kepsek'], 'kepsek');
                $lifecycle->approve($target['id_kelas'], $target['id_periode'], $target['id_kepsek']);
                $status = 'disahkan';
            }

            if ($status === 'disahkan') {
                $this->setContext($target['id_tu'], 'tu');
                $lifecycle->release($target['id_kelas'], $target['id_periode'], $target['id_tu']);
                $status = 'dirilis';
            }

            if ($status !== 'dirilis') {
                throw new RuntimeException("Status rapor demo tidak dapat diselesaikan: {$status}.");
            }

            if ($target['periode_asli'] !== null) {
                DB::table('periode_penilaian')
                    ->where('id_periode_penilaian', $target['id_periode'])
                    ->update($target['periode_asli']);
            }
        } finally {
            $connection->select(
                "SELECT set_config('app.user_id', '', false), set_config('app.username', '', false), set_config('app.role', '', false), set_config('app.bypass_periode', 'off', false)"
            );
        }
    }

    private function resolveTarget(): array
    {
        $semester = DB::table('semester as sm')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'sm.id_tahun_ajaran')
            ->where('ta.nama_tahun_ajaran', '2026/2027')
            ->where('sm.nama_semester', 'Ganjil')
            ->first(['sm.id_semester', 'sm.tanggal_mulai', 'sm.tanggal_selesai']);

        if (! $semester) {
            throw new RuntimeException('Semester Ganjil 2026/2027 belum tersedia untuk rapor demo.');
        }

        $classId = DB::table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->where('k.nama_kelas', 'XII MIA 7')
            ->where('ta.nama_tahun_ajaran', '2026/2027')
            ->value('k.id_kelas');
        $student = DB::table('siswa as s')
            ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
            ->join('keanggotaan_kelas as kk', 'kk.id_siswa', '=', 's.id_siswa')
            ->where('p.username', 'demo_siswa_rapor')
            ->where('kk.id_kelas', $classId)
            ->where('kk.id_semester', $semester->id_semester)
            ->where('kk.status', 'aktif')
            ->first(['s.id_siswa', 'kk.id_keanggotaan']);
        $users = DB::table('pengguna')
            ->whereIn('username', ['demo_wali_kelas_2', 'demo_kepsek', 'demo_tu', 'demo_pks_kurikulum'])
            ->pluck('id_pengguna', 'username');

        if (
            ! $classId
            || ! $student
            || $users->count() !== 4
        ) {
            throw new RuntimeException('Kelas, keanggotaan, atau akun demo P6 belum tersedia.');
        }

        $period = DB::table('periode_penilaian')
            ->where('id_semester', $semester->id_semester)
            ->where('urutan', 1)
            ->first([
                'id_periode_penilaian',
                'tanggal_mulai_input',
                'tanggal_akhir_input',
                'tanggal_cutoff',
                'tanggal_rapor',
                'status',
            ]);
        $periodIsConfigured = $period && (
            $period->tanggal_mulai_input !== null
            || $period->tanggal_akhir_input !== null
            || $period->tanggal_cutoff !== null
            || $period->tanggal_rapor !== null
            || $period->status !== 'belum_dibuka'
        );
        $originalPeriod = $periodIsConfigured ? [
            'tanggal_mulai_input' => $period->tanggal_mulai_input,
            'tanggal_akhir_input' => $period->tanggal_akhir_input,
            'tanggal_cutoff' => $period->tanggal_cutoff,
            'tanggal_rapor' => $period->tanggal_rapor,
            'status' => $period->status,
        ] : null;

        if (! $period) {
            $this->setContext((int) $users['demo_pks_kurikulum'], 'pks_kurikulum');
            DB::statement('CALL public.sp_buat_periode_standar(?)', [$semester->id_semester]);
            $period = DB::table('periode_penilaian')
                ->where('id_semester', $semester->id_semester)
                ->where('urutan', 1)
                ->first(['id_periode_penilaian']);
        }

        return [
            'id_semester' => (int) $semester->id_semester,
            'semester_mulai' => (string) $semester->tanggal_mulai,
            'semester_selesai' => (string) $semester->tanggal_selesai,
            'id_kelas' => (int) $classId,
            'id_siswa' => (int) $student->id_siswa,
            'id_keanggotaan' => (int) $student->id_keanggotaan,
            'id_periode' => (int) $period->id_periode_penilaian,
            'periode_asli' => $originalPeriod,
            'id_wali' => (int) $users['demo_wali_kelas_2'],
            'id_kepsek' => (int) $users['demo_kepsek'],
            'id_tu' => (int) $users['demo_tu'],
            'id_pks' => (int) $users['demo_pks_kurikulum'],
        ];
    }

    private function seedPeriods(array $target): void
    {
        $this->setContext($target['id_pks'], 'pks_kurikulum');
        DB::statement('CALL public.sp_buat_periode_standar(?)', [$target['id_semester']]);
        $cutoff = '2026-10-30';
        $today = (string) DB::selectOne('SELECT CURRENT_DATE AS today')->today;

        if ($target['semester_mulai'] > $cutoff) {
            throw new RuntimeException('Tanggal rapor emas berada sebelum semester demo dimulai.');
        }

        if ($today < $target['semester_mulai']) {
            throw new RuntimeException('Tanggal saat ini masih sebelum semester demo dimulai.');
        }

        DB::table('periode_penilaian')
            ->where('id_semester', $target['id_semester'])
            ->where('urutan', 1)
            ->update([
                'tanggal_mulai_input' => $target['semester_mulai'],
                'tanggal_akhir_input' => $today,
                'tanggal_cutoff' => $cutoff,
                'tanggal_rapor' => $cutoff,
                'status' => 'dibuka',
            ]);
    }

    private function closeDemoPeriod(array $target): void
    {
        $cutoff = '2026-10-30';

        DB::table('periode_penilaian')
            ->where('id_semester', $target['id_semester'])
            ->where('urutan', 1)
            ->update([
                'tanggal_akhir_input' => $cutoff,
                'tanggal_cutoff' => $cutoff,
                'tanggal_rapor' => $cutoff,
                'status' => 'ditutup',
            ]);
    }

    private function seedGoldenGrades(array $target): void
    {
        $this->setContext($target['id_pks'], 'pks_kurikulum');
        DB::select("SELECT set_config('app.bypass_periode', 'on', false)");

        foreach (self::NILAI_EMAS as $namaMapel => [$pengetahuan, $tugas, $praktikum]) {
            $assignment = DB::table('penugasan_mengajar as pm')
                ->join('mata_pelajaran as mp', 'mp.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
                ->where('pm.id_kelas', $target['id_kelas'])
                ->where('pm.id_semester', $target['id_semester'])
                ->where('mp.nama_mapel', $namaMapel)
                ->first(['pm.id_penugasan_mengajar', 'pm.id_guru']);

            if (! $assignment) {
                throw new RuntimeException("Penugasan demo untuk {$namaMapel} belum tersedia.");
            }

            DB::table('penilaian_mapel')->updateOrInsert(
                [
                    'id_keanggotaan' => $target['id_keanggotaan'],
                    'id_penugasan_mengajar' => $assignment->id_penugasan_mengajar,
                    'id_periode_penilaian' => $target['id_periode'],
                ],
                [
                    'nilai_pengetahuan' => $pengetahuan,
                    'nilai_tugas' => $tugas,
                    'nilai_praktikum' => $praktikum,
                    'id_penginput' => DB::table('guru')->where('id_guru', $assignment->id_guru)->value('id_pengguna'),
                    'diperbarui_pada' => now(),
                ]
            );
        }

        $this->setContext($target['id_wali'], 'wali_kelas');
        DB::select("SELECT set_config('app.bypass_periode', 'off', false)");
        DB::table('penilaian_kepribadian')->updateOrInsert(
            [
                'id_keanggotaan' => $target['id_keanggotaan'],
                'id_periode_penilaian' => $target['id_periode'],
            ],
            [
                'perilaku' => 'A',
                'kerajinan' => 'A',
                'kerapian' => 'A',
                'kebersihan' => 'A',
                'id_penginput' => $target['id_wali'],
            ]
        );
    }

    private function seedPartialGrades(array $target): void
    {
        $this->setContext($target['id_pks'], 'pks_kurikulum');
        DB::select("SELECT set_config('app.bypass_periode', 'on', false)");
        $periodId = (int) DB::table('periode_penilaian')
            ->where('id_semester', $target['id_semester'])
            ->where('urutan', 2)
            ->value('id_periode_penilaian');
        $assignment = DB::table('penugasan_mengajar as pm')
            ->join('mata_pelajaran as mp', 'mp.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
            ->where('pm.id_kelas', $target['id_kelas'])
            ->where('pm.id_semester', $target['id_semester'])
            ->where('mp.nama_mapel', 'Pendidikan Pancasila')
            ->first(['pm.id_penugasan_mengajar', 'pm.id_guru']);

        DB::table('penilaian_mapel')->updateOrInsert(
            [
                'id_keanggotaan' => $target['id_keanggotaan'],
                'id_penugasan_mengajar' => $assignment->id_penugasan_mengajar,
                'id_periode_penilaian' => $periodId,
            ],
            [
                'nilai_pengetahuan' => 88,
                'nilai_tugas' => null,
                'nilai_praktikum' => null,
                'id_penginput' => DB::table('guru')->where('id_guru', $assignment->id_guru)->value('id_pengguna'),
                'diperbarui_pada' => now(),
            ]
        );
    }

    private function seedSickDay(array $target): void
    {
        $statusSakit = DB::table('status_kehadiran')->where('kode', 'S')->value('id_status_hadir');
        if (! $statusSakit) {
            throw new RuntimeException('Status sakit belum tersedia untuk rapor demo.');
        }

        $date = CarbonImmutable::parse($target['semester_mulai']);
        $cutoff = CarbonImmutable::parse('2026-10-30');

        while ($date <= $cutoff) {
            $effective = DB::selectOne(
                'SELECT public.fn_hari_efektif(?) AS effective',
                [$date->toDateString()]
            );
            if ($effective->effective) {
                break;
            }
            $date = $date->addDay();
        }

        if ($date > $cutoff) {
            throw new RuntimeException('Tidak ada hari efektif sebelum cutoff untuk absensi demo.');
        }

        $schedules = DB::table('jadwal_pelajaran as j')
            ->join('mata_pelajaran as mp', 'mp.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
            ->where('j.id_kelas', $target['id_kelas'])
            ->where('j.id_semester', $target['id_semester'])
            ->where('j.hari', $date->dayOfWeekIso)
            ->where('mp.jenis', 'akademik')
            ->orderBy('j.jam_ke')
            ->get(['j.id_jadwal', 'j.id_guru']);

        if ($schedules->isEmpty()) {
            $assignment = DB::table('penugasan_mengajar as pm')
                ->join('kelas_mapel as cm', function ($join) use ($target): void {
                    $join->on('cm.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
                        ->where('cm.id_kelas', '=', $target['id_kelas']);
                })
                ->where('pm.id_kelas', $target['id_kelas'])
                ->where('pm.id_semester', $target['id_semester'])
                ->orderBy('pm.id_penugasan_mengajar')
                ->first(['pm.id_penugasan_mengajar', 'pm.id_mata_pelajaran', 'pm.id_guru']);
            $slot = DB::table('slot_waktu')->where('jam_ke', 1)->first(['mulai', 'selesai']);

            if (! $assignment || ! $slot) {
                throw new RuntimeException('Jadwal akademik demo belum dapat dibuat untuk hari sakit.');
            }

            $idJadwal = DB::table('jadwal_pelajaran')->insertGetId([
                'id_kelas' => $target['id_kelas'],
                'id_semester' => $target['id_semester'],
                'id_mata_pelajaran' => $assignment->id_mata_pelajaran,
                'id_guru' => $assignment->id_guru,
                'id_penugasan_mengajar' => $assignment->id_penugasan_mengajar,
                'jam_ke' => 1,
                'hari' => $date->dayOfWeekIso,
                'jam_mulai' => $slot->mulai,
                'jam_selesai' => $slot->selesai,
                'ruang' => null,
            ], 'id_jadwal');
            $schedules = collect([(object) ['id_jadwal' => $idJadwal, 'id_guru' => $assignment->id_guru]]);
        }

        $this->setContext($target['id_wali'], 'wali_kelas');
        foreach ($schedules as $schedule) {
            DB::table('sesi_absensi')->updateOrInsert(
                ['id_jadwal' => $schedule->id_jadwal, 'tanggal' => $date->toDateString()],
                [
                    'id_guru_pencatat' => $schedule->id_guru,
                    'topik_materi' => 'Data absensi demo fiktif.',
                    'status_sesi' => 'selesai',
                    'id_kelas' => $target['id_kelas'],
                    'id_semester' => $target['id_semester'],
                ]
            );

            $idSesi = DB::table('sesi_absensi')
                ->where('id_jadwal', $schedule->id_jadwal)
                ->where('tanggal', $date->toDateString())
                ->value('id_sesi');
            DB::table('detail_absensi')->updateOrInsert(
                ['id_sesi' => $idSesi, 'id_siswa' => $target['id_siswa']],
                [
                    'id_status_hadir' => $statusSakit,
                    'keterangan' => 'Data absensi demo fiktif.',
                    'waktu_dicatat' => now(),
                    'tanggal' => $date->toDateString(),
                    'waktu_tiba' => null,
                ]
            );
        }
    }

    private function ensureDemoSignatures(array $target): void
    {
        $service = app(TandaTanganService::class);
        foreach ([
            [$target['id_wali'], 'FIKTIF WALI', 'wali_kelas'],
            [$target['id_kepsek'], 'FIKTIF KEPSEK', 'kepsek'],
        ] as [$idPengguna, $label, $role]) {
            $this->setContext($idPengguna, $role);
            $active = DB::table('tanda_tangan_pengguna')
                ->where('id_pengguna', $idPengguna)
                ->where('is_aktif', true)
                ->first();

            if ($active && Storage::disk('private')->exists($active->path_berkas)) {
                continue;
            }

            if ($active) {
                $service->cabutAktif($idPengguna);
            }
            $service->simpan($idPengguna, 'gambar', $this->demoImage($label, false));
        }

        $configuredSeal = DB::table('pengaturan_sistem')
            ->where('kunci', 'stempel_path')
            ->value('nilai');
        if (! is_string($configuredSeal) || trim($configuredSeal) === '') {
            $databaseName = DB::connection()
                ->selectOne('SELECT current_database() AS database_name')
                ->database_name;

            if (! str_starts_with((string) $databaseName, 'msbd_scratch_')) {
                return;
            }

            $sealPath = 'demo/stempel-fiktif.png';
            if (! Storage::disk('private')->exists($sealPath)) {
                Storage::disk('private')->put($sealPath, $this->demoImage('FIKTIF', true));
            }

            $maintenance = DB::connection('pgsql_maintenance');
            $maintenanceDatabase = $maintenance->selectOne('SELECT current_database() AS database_name')->database_name;

            if ($maintenanceDatabase !== $databaseName) {
                throw new RuntimeException('Koneksi maintenance harus menunjuk ke database demo yang sama.');
            }

            $maintenance->table('pengaturan_sistem')->updateOrInsert(
                ['kunci' => 'stempel_path'],
                ['nilai' => $sealPath, 'deskripsi' => 'Stempel fiktif untuk dokumen demo lokal.']
            );
        }
    }

    private function demoImage(string $label, bool $stamp): string
    {
        $image = imagecreatetruecolor($stamp ? 280 : 600, $stamp ? 180 : 200);
        $white = imagecolorallocate($image, 255, 255, 255);
        $ink = imagecolorallocate($image, $stamp ? 150 : 23, $stamp ? 40 : 32, $stamp ? 40 : 51);
        imagefill($image, 0, 0, $white);

        if ($stamp) {
            imageellipse($image, 140, 90, 190, 130, $ink);
            imagestring($image, 5, 90, 82, $label, $ink);
        } else {
            imagestring($image, 5, 35, 92, $label, $ink);
        }

        ob_start();
        $success = imagepng($image);
        $bytes = ob_get_clean();
        imagedestroy($image);

        if (! $success || ! is_string($bytes) || $bytes === '') {
            throw new RuntimeException('Berkas gambar demo fiktif gagal dibuat.');
        }

        return $bytes;
    }

    private function setContext(int $idPengguna, string $role): void
    {
        DB::select(
            "SELECT set_config('app.user_id', ?, false), set_config('app.username', ?, false), set_config('app.role', ?, false)",
            [(string) $idPengguna, 'demo-rapor-seeder', $role]
        );
    }
}
