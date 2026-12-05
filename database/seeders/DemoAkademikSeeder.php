<?php

namespace Database\Seeders;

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
            $semester = DB::table('semester as s')
                ->join('tahun_ajaran as t', 't.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
                ->where('t.nama_tahun_ajaran', '2026/2027')
                ->where('s.nama_semester', 'Ganjil')
                ->value('s.id_semester');

            if ($tahun === null || $semester === null) {
                throw new RuntimeException('Tahun ajaran dan semester demo harus dibuat sebelum data akademik.');
            }

            $kelas = [
                'XII.3' => $this->ensureClass('XII.3', 'XII', (int) $tahun),
                'XII.7' => $this->ensureClass('XII.7', 'XII', (int) $tahun),
                'X.1' => $this->ensureClass('X.1', 'X', (int) $tahun),
            ];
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
        });
    }

    private function ensureClass(string $nama, string $tingkat, int $idTahunAjaran): int
    {
        $idTingkat = DB::table('tingkat')->where('nama_tingkat', $tingkat)->value('id_tingkat');

        if ($idTingkat === null) {
            throw new RuntimeException("Tingkat {$tingkat} belum tersedia.");
        }

        DB::table('kelas')->updateOrInsert(
            ['nama_kelas' => $nama, 'id_tahun_ajaran' => $idTahunAjaran],
            [
                'id_tingkat' => $idTingkat,
                'nama_kelas' => $nama,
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
