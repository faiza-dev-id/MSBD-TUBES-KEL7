<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const RUMPUN = [
        'Matematika',
        'Bahasa Indonesia',
        'Bahasa Inggris',
        'Biologi',
        'Kimia',
        'Fisika',
        'Informatika',
        'Pendidikan Pancasila',
        'Pendidikan Agama',
        'Sejarah',
        'Seni Budaya',
        'PJOK',
        'Bahasa Mandarin',
    ];

    private const GURU_DEMO_PER_RUMPUN = [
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

    private const MAPEL = [
        ['UPACARA', ['UPACARA', 'Upacara'], 'Upacara', 'UPACARA', null, 'kegiatan', null, false],
        ['BIO', ['Biologi'], 'Biologi', 'Biologi', 'Biologi', 'akademik', 'wajib', true],
        ['WRI', ['Writing'], 'Bahasa Inggris Tingkat Lanjut', 'Writing', 'Bahasa Inggris', 'akademik', 'pilihan', false],
        ['MAT-P', ['Mate (P)'], 'Matematika Tingkat Lanjut', 'Mate (P)', 'Matematika', 'akademik', 'pilihan', false],
        ['MAT-W', ['Mate (W)'], 'Matematika', 'Mate (W)', 'Matematika', 'akademik', 'wajib', false],
        ['B-ING', ['B.Inggris', 'B. Inggris'], 'Bahasa Inggris', 'B. Inggris', 'Bahasa Inggris', 'akademik', 'wajib', false],
        ['PPKN', ['PPKn'], 'Pendidikan Pancasila', 'PPKn', 'Pendidikan Pancasila', 'akademik', 'wajib', false],
        ['KEBAKTIAN', ['Kebaktian'], 'Kebaktian', 'Kebaktian', null, 'kegiatan', null, false],
        ['B-IND', ['B. Indonesia'], 'Bahasa Indonesia', 'B. Indonesia', 'Bahasa Indonesia', 'akademik', 'wajib', false],
        ['FIS', ['Fisika'], 'Fisika', 'Fisika', 'Fisika', 'akademik', 'pilihan', true],
        ['TINKOM', ['Tinkom'], 'Informatika', 'Tinkom', 'Informatika', 'akademik', 'pilihan', false],
        ['AGAMA', ['Agama'], 'Pend. Agama & Budi Pekerti', 'Agama', 'Pendidikan Agama', 'akademik', 'wajib', false],
        ['B-MAN', ['B. Mandarin'], 'Bahasa Mandarin', 'B. Mandarin', 'Bahasa Mandarin', 'akademik', 'muatan_lokal', false],
        ['SEJ', ['Sejarah'], 'Sejarah', 'Sejarah', 'Sejarah', 'akademik', 'wajib', false],
        ['KIM', ['Kimia'], 'Kimia', 'Kimia', 'Kimia', 'akademik', 'pilihan', true],
        ['S-BUD', ['S. Budaya'], 'Seni Musik', 'S. Budaya', 'Seni Budaya', 'akademik', 'wajib', false],
        ['PJOK', ['PJOK'], 'PJOK', 'PJOK', 'PJOK', 'akademik', 'wajib', false],
    ];

    private const SLOTS = [
        [1, '07:00', '07:40'],
        [2, '07:40', '08:20'],
        [3, '08:20', '09:00'],
        [4, '09:20', '10:00'],
        [5, '10:00', '10:40'],
        [6, '10:40', '11:20'],
        [7, '11:30', '12:10'],
        [8, '12:10', '12:50'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Fase P3 akademik hanya dapat dijalankan pada PostgreSQL.');
        }

        $this->createReferenceTables();
        $this->grantMigrationAccess();
        $this->seedRumpunAndSlots();
        $this->addMasterColumns();
        $this->seedAndClassifyMapel();
        $this->addScheduleColumns();
        $this->grantAssignmentMigrationAccess();
        $this->backfillGuruAndSchedules();
        $this->createAssignments();
        $this->addConstraintsAndValidation();
        $this->grantApplicationAccess();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migrasi akademik P3 tidak dapat dibalik otomatis karena telah memetakan master dan jadwal lama.'
        );
    }

    private function createReferenceTables(): void
    {
        if (! Schema::hasTable('rumpun_mapel')) {
            Schema::create('rumpun_mapel', function (Blueprint $table): void {
                $table->bigIncrements('id_rumpun');
                $table->string('nama', 100)->unique();
            });
        }

        if (! Schema::hasTable('slot_waktu')) {
            Schema::create('slot_waktu', function (Blueprint $table): void {
                $table->bigIncrements('id_slot_waktu');
                $table->unsignedSmallInteger('urutan')->unique();
                $table->string('jenis', 20)->default('pelajaran');
                $table->unsignedSmallInteger('jam_ke')->unique();
                $table->time('mulai');
                $table->time('selesai');
                $table->string('label', 40);
            });
        }

        if (! Schema::hasTable('ruang')) {
            Schema::create('ruang', function (Blueprint $table): void {
                $table->bigIncrements('id_ruang');
                $table->string('kode', 40)->unique();
                $table->string('nama', 120);
                $table->string('jenis', 20)->default('kelas');
                $table->unsignedInteger('kapasitas')->nullable();
                $table->string('kondisi', 20)->default('baik');
                $table->boolean('is_aktif')->default(true);
            });
        }

        if (! Schema::hasTable('kalender_akademik')) {
            Schema::create('kalender_akademik', function (Blueprint $table): void {
                $table->date('tanggal')->primary();
                $table->string('jenis', 12);
                $table->string('keterangan', 255)->nullable();
            });
        }
    }

    private function grantMigrationAccess(): void
    {
        DB::unprepared(<<<'SQL'
            GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE
                public.mata_pelajaran, public.guru, public.jadwal_pelajaran, public.kelas,
                public.semester, public.tahun_ajaran, public.pengguna, public.penugasan_wali_kelas,
                public.catatan_wali_kelas, public.sesi_absensi
                TO app_owner;
            GRANT SELECT, UPDATE ON TABLE public.tingkat TO app_owner;
            GRANT REFERENCES ON TABLE
                public.mata_pelajaran, public.guru, public.jadwal_pelajaran, public.kelas,
                public.semester, public.tingkat, public.rumpun_mapel, public.ruang
                TO app_owner;
            GRANT TRIGGER ON TABLE public.jadwal_pelajaran TO app_owner;
            GRANT USAGE, SELECT ON SEQUENCE
                public.mata_pelajaran_id_mata_pelajaran_seq, public.guru_id_guru_seq,
                public.jadwal_pelajaran_id_jadwal_seq,
                public.kelas_id_kelas_seq,
                public.penugasan_wali_kelas_id_penugasan_wali_kelas_seq
                TO app_owner;
            GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE
                public.rumpun_mapel, public.slot_waktu, public.ruang, public.kalender_akademik
                TO app_owner;
            GRANT USAGE, SELECT ON SEQUENCE
                public.rumpun_mapel_id_rumpun_seq, public.slot_waktu_id_slot_waktu_seq,
                public.ruang_id_ruang_seq
                TO app_owner;
            SQL);
    }

    private function grantAssignmentMigrationAccess(): void
    {
        DB::unprepared(<<<'SQL'
            GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE
                public.kelas_mapel, public.penugasan_mengajar
                TO app_owner;
            GRANT REFERENCES ON TABLE
                public.kelas_mapel, public.penugasan_mengajar
                TO app_owner;
            GRANT USAGE, SELECT ON SEQUENCE
                public.penugasan_mengajar_id_penugasan_mengajar_seq
                TO app_owner;
            SQL);
    }

    private function seedRumpunAndSlots(): void
    {
        foreach (self::RUMPUN as $nama) {
            DB::table('rumpun_mapel')->insertOrIgnore(['nama' => $nama]);
        }

        foreach (self::SLOTS as [$jamKe, $mulai, $selesai]) {
            DB::table('slot_waktu')->insertOrIgnore([
                'urutan' => $jamKe,
                'jenis' => 'pelajaran',
                'jam_ke' => $jamKe,
                'mulai' => $mulai,
                'selesai' => $selesai,
                'label' => "Jam {$jamKe}",
            ]);
        }
    }

    private function addMasterColumns(): void
    {
        Schema::table('mata_pelajaran', function (Blueprint $table): void {
            if (! Schema::hasColumn('mata_pelajaran', 'id_rumpun')) {
                $table->unsignedBigInteger('id_rumpun')->nullable();
            }
            if (! Schema::hasColumn('mata_pelajaran', 'jenis')) {
                $table->string('jenis', 12)->default('akademik');
            }
            if (! Schema::hasColumn('mata_pelajaran', 'kelompok')) {
                $table->string('kelompok', 20)->nullable();
            }
            if (! Schema::hasColumn('mata_pelajaran', 'urutan_tampil')) {
                $table->smallInteger('urutan_tampil')->nullable();
            }
            if (! Schema::hasColumn('mata_pelajaran', 'kktp')) {
                $table->smallInteger('kktp')->default(75);
            }
            if (! Schema::hasColumn('mata_pelajaran', 'punya_praktikum')) {
                $table->boolean('punya_praktikum')->default(false);
            }
            if (! Schema::hasColumn('mata_pelajaran', 'nama_singkat')) {
                $table->string('nama_singkat', 30)->nullable();
            }
        });

        Schema::table('guru', function (Blueprint $table): void {
            if (! Schema::hasColumn('guru', 'id_rumpun')) {
                $table->unsignedBigInteger('id_rumpun')->nullable();
            }
            $table->foreign('id_rumpun', 'guru_id_rumpun_fk')
                ->references('id_rumpun')->on('rumpun_mapel')->restrictOnDelete();
            $table->unique(['id_guru', 'id_rumpun'], 'guru_id_id_rumpun_uq');
            $table->index('id_rumpun', 'guru_id_rumpun_idx');
        });
    }

    private function seedAndClassifyMapel(): void
    {
        foreach (self::MAPEL as $index => [$kode, $aliases, $nama, $singkat, $rumpun, $jenis, $kelompok, $praktikum]) {
            $mapel = DB::table('mata_pelajaran')->where('kode_mapel', $kode)->first();

            if ($mapel === null) {
                $mapel = DB::table('mata_pelajaran')
                    ->whereIn(DB::raw('LOWER(nama_mapel)'), array_map('mb_strtolower', $aliases))
                    ->first();
            }

            $attributes = [
                'kode_mapel' => $kode,
                'nama_mapel' => $nama,
                'id_rumpun' => $rumpun === null ? null : $this->rumpunId($rumpun),
                'jenis' => $jenis,
                'kelompok' => $kelompok,
                'urutan_tampil' => $index + 1,
                'kktp' => 75,
                'punya_praktikum' => $praktikum,
                'nama_singkat' => $singkat,
                'is_aktif' => true,
            ];

            if ($mapel === null) {
                DB::table('mata_pelajaran')->insert($attributes);
            } else {
                DB::table('mata_pelajaran')
                    ->where('id_mata_pelajaran', $mapel->id_mata_pelajaran)
                    ->update($attributes);
            }
        }

        $unknown = DB::table('mata_pelajaran')
            ->where(function ($query): void {
                $query->whereNull('kode_mapel')
                    ->orWhereNotIn('kode_mapel', array_column(self::MAPEL, 0));
            })
            ->pluck('nama_mapel')
            ->all();

        if ($unknown !== []) {
            throw new RuntimeException(
                'P3 menemukan mapel di luar Lampiran A yang belum memiliki pemetaan rumpun: '.implode(', ', $unknown)
            );
        }

        Schema::table('mata_pelajaran', function (Blueprint $table): void {
            $table->foreign('id_rumpun', 'mata_pelajaran_id_rumpun_fk')
                ->references('id_rumpun')->on('rumpun_mapel')->restrictOnDelete();
            $table->unique(['id_mata_pelajaran', 'id_rumpun'], 'mata_pelajaran_id_id_rumpun_uq');
            $table->index('id_rumpun', 'mata_pelajaran_id_rumpun_idx');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE public.mata_pelajaran
                ADD CONSTRAINT mata_pelajaran_jenis_ck
                    CHECK (jenis IN ('akademik', 'kegiatan')),
                ADD CONSTRAINT mata_pelajaran_kelompok_ck
                    CHECK (kelompok IS NULL OR kelompok IN ('wajib', 'pilihan', 'muatan_lokal')),
                ADD CONSTRAINT mata_pelajaran_rumpun_jenis_ck
                    CHECK (
                        (jenis = 'kegiatan' AND id_rumpun IS NULL AND kelompok IS NULL)
                        OR
                        (jenis = 'akademik' AND id_rumpun IS NOT NULL AND kelompok IS NOT NULL)
                    ),
                ADD CONSTRAINT mata_pelajaran_kktp_ck CHECK (kktp BETWEEN 0 AND 100)
            SQL);
    }

    private function addScheduleColumns(): void
    {
        if (! Schema::hasTable('kelas_mapel')) {
            Schema::create('kelas_mapel', function (Blueprint $table): void {
                $table->unsignedBigInteger('id_kelas');
                $table->unsignedBigInteger('id_mata_pelajaran');
                $table->primary(['id_kelas', 'id_mata_pelajaran']);
                $table->foreign('id_kelas')->references('id_kelas')->on('kelas')->restrictOnDelete();
                $table->foreign('id_mata_pelajaran')->references('id_mata_pelajaran')->on('mata_pelajaran')->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('penugasan_mengajar')) {
            Schema::create('penugasan_mengajar', function (Blueprint $table): void {
                $table->bigIncrements('id_penugasan_mengajar');
                $table->unsignedBigInteger('id_guru');
                $table->unsignedBigInteger('id_rumpun');
                $table->unsignedBigInteger('id_mata_pelajaran');
                $table->unsignedBigInteger('id_kelas');
                $table->unsignedBigInteger('id_semester');
                $table->unsignedSmallInteger('jam_per_minggu');
                $table->foreign(['id_guru', 'id_rumpun'], 'penugasan_mengajar_guru_rumpun_fk')
                    ->references(['id_guru', 'id_rumpun'])->on('guru')->restrictOnDelete();
                $table->foreign(['id_mata_pelajaran', 'id_rumpun'], 'penugasan_mengajar_mapel_rumpun_fk')
                    ->references(['id_mata_pelajaran', 'id_rumpun'])->on('mata_pelajaran')->restrictOnDelete();
                $table->foreign(['id_kelas', 'id_mata_pelajaran'], 'penugasan_mengajar_kelas_mapel_fk')
                    ->references(['id_kelas', 'id_mata_pelajaran'])->on('kelas_mapel')->restrictOnDelete();
                $table->foreign('id_semester')->references('id_semester')->on('semester')->restrictOnDelete();
                $table->unique(['id_kelas', 'id_mata_pelajaran', 'id_semester'], 'penugasan_mengajar_kelas_mapel_semester_uq');
                $table->index(['id_guru', 'id_semester'], 'penugasan_mengajar_guru_semester_idx');
                $table->index(['id_guru', 'id_rumpun'], 'penugasan_mengajar_guru_rumpun_idx');
                $table->index(['id_mata_pelajaran', 'id_rumpun'], 'penugasan_mengajar_mapel_rumpun_idx');
                $table->index('id_semester', 'penugasan_mengajar_semester_idx');
            });
        }

        Schema::table('jadwal_pelajaran', function (Blueprint $table): void {
            if (! Schema::hasColumn('jadwal_pelajaran', 'id_penugasan_mengajar')) {
                $table->unsignedBigInteger('id_penugasan_mengajar')->nullable();
            }
            if (! Schema::hasColumn('jadwal_pelajaran', 'jam_ke')) {
                $table->smallInteger('jam_ke')->nullable();
            }
            if (! Schema::hasColumn('jadwal_pelajaran', 'id_ruang')) {
                $table->unsignedBigInteger('id_ruang')->nullable();
            }
        });
    }

    private function backfillGuruAndSchedules(): void
    {
        $rumpunIds = DB::table('rumpun_mapel')->pluck('id_rumpun', 'nama');
        $demoGuruIds = [];

        foreach (self::GURU_DEMO_PER_RUMPUN as $rumpun => $username) {
            $idGuru = DB::table('guru as g')
                ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
                ->where('p.username', $username)
                ->value('g.id_guru');

            if ($idGuru !== null) {
                $demoGuruIds[$rumpun] = (int) $idGuru;
                DB::table('guru')->where('id_guru', $idGuru)->update(['id_rumpun' => $rumpunIds[$rumpun]]);
            }
        }

        $scheduleRows = DB::table('jadwal_pelajaran as j')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
            ->get([
                'j.id_jadwal',
                'j.id_kelas',
                'j.id_semester',
                'j.id_guru',
                'j.hari',
                'j.jam_mulai',
                'j.jam_selesai',
                'j.ruang',
                'm.id_mata_pelajaran',
                'm.id_rumpun',
                'm.jenis',
            ]);

        foreach ($scheduleRows as $row) {
            $update = [];

            if ($row->jenis === 'kegiatan') {
                $update['id_guru'] = null;
            } else {
                $rumpun = array_search((int) $row->id_rumpun, $rumpunIds->map(fn ($id) => (int) $id)->all(), true);
                $currentUsername = $row->id_guru === null ? null : DB::table('guru as g')
                    ->leftJoin('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
                    ->where('g.id_guru', $row->id_guru)
                    ->value('p.username');

                if ($currentUsername === 'wali_dummy_2026') {
                    if ($rumpun === false || ! isset($demoGuruIds[$rumpun])) {
                        throw new RuntimeException('Tidak ada akun demo guru untuk rumpun pada jadwal legacy.');
                    }
                    $update['id_guru'] = $demoGuruIds[$rumpun];
                } elseif ($row->id_guru !== null) {
                    $currentRumpun = DB::table('guru')->where('id_guru', $row->id_guru)->value('id_rumpun');
                    if ($currentRumpun !== null && (int) $currentRumpun !== (int) $row->id_rumpun) {
                        throw new RuntimeException(
                            "Guru {$row->id_guru} dijadwalkan pada lebih dari satu rumpun; pemetaan P3 dihentikan."
                        );
                    }
                    $update['id_rumpun'] = $row->id_rumpun;
                } else {
                    throw new RuntimeException("Jadwal akademik {$row->id_jadwal} belum memiliki guru.");
                }
            }

            $slot = DB::table('slot_waktu')
                ->where('mulai', $row->jam_mulai)
                ->where('selesai', $row->jam_selesai)
                ->value('jam_ke');

            if ($slot === null) {
                throw new RuntimeException("Rentang waktu jadwal {$row->id_jadwal} tidak cocok dengan slot P3.");
            }

            $update['jam_ke'] = (int) $slot;
            DB::table('jadwal_pelajaran')->where('id_jadwal', $row->id_jadwal)->update($update);
        }

        $this->remapLegacyPlaceholder();
        $this->inferAndValidateGuruRumpun($rumpunIds);
        $this->backfillRooms();

        $invalidSchedule = DB::table('jadwal_pelajaran')
            ->whereNull('jam_ke')
            ->orWhere(function ($query): void {
                $query->whereNull('id_guru')
                    ->whereExists(function ($subquery): void {
                        $subquery->selectRaw('1')
                            ->from('mata_pelajaran as m')
                            ->whereColumn('m.id_mata_pelajaran', 'jadwal_pelajaran.id_mata_pelajaran')
                            ->where('m.jenis', 'akademik');
                    });
            })
            ->exists();

        if ($invalidSchedule) {
            throw new RuntimeException('Ada jadwal akademik yang belum memiliki slot atau guru setelah backfill P3.');
        }
    }

    private function remapLegacyPlaceholder(): void
    {
        $legacyGuruId = DB::table('guru as g')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
            ->where('p.username', 'wali_dummy_2026')
            ->value('g.id_guru');

        if ($legacyGuruId === null) {
            return;
        }

        $idWaliDemo = DB::table('guru as g')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
            ->where('p.username', 'demo_wali_kelas')
            ->value('g.id_guru');

        if ($idWaliDemo === null) {
            throw new RuntimeException('Akun demo_wali_kelas diperlukan untuk memigrasikan wali fixture lama.');
        }

        DB::table('catatan_wali_kelas')->where('id_guru', $legacyGuruId)->update(['id_guru' => $idWaliDemo]);
        DB::table('penugasan_wali_kelas')->where('id_guru', $legacyGuruId)->delete();
        DB::statement(
            'UPDATE public.sesi_absensi AS s
             SET id_guru_pencatat = j.id_guru
             FROM public.jadwal_pelajaran AS j
             WHERE j.id_jadwal = s.id_jadwal
               AND s.id_guru_pencatat = ?
               AND j.id_guru IS NOT NULL',
            [$legacyGuruId],
        );
        DB::table('sesi_absensi')
            ->where('id_guru_pencatat', $legacyGuruId)
            ->update(['id_guru_pencatat' => $idWaliDemo]);
        DB::table('guru')->where('id_guru', $legacyGuruId)->delete();

        $orphan = DB::table('guru')
            ->whereNull('id_pengguna')
            ->where('nama_guru', '-')
            ->first(['id_guru']);

        if ($orphan !== null) {
            $hasReferences = DB::table('jadwal_pelajaran')->where('id_guru', $orphan->id_guru)->exists()
                || DB::table('penugasan_wali_kelas')->where('id_guru', $orphan->id_guru)->exists()
                || DB::table('catatan_wali_kelas')->where('id_guru', $orphan->id_guru)->exists()
                || DB::table('sesi_absensi')->where('id_guru_pencatat', $orphan->id_guru)->exists();

            if ($hasReferences) {
                throw new RuntimeException('Record guru fixture tanpa akun masih memiliki referensi; tidak dihapus.');
            }

            DB::table('guru')->where('id_guru', $orphan->id_guru)->delete();
        }
    }

    private function inferAndValidateGuruRumpun($rumpunIds): void
    {
        foreach (DB::table('guru')->whereNull('id_rumpun')->get(['id_guru', 'id_pengguna', 'is_aktif']) as $guru) {
            $rumpunIdsForTeacher = DB::table('jadwal_pelajaran as j')
                ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
                ->where('j.id_guru', $guru->id_guru)
                ->where('m.jenis', 'akademik')
                ->distinct()
                ->pluck('m.id_rumpun');

            if ($rumpunIdsForTeacher->count() === 1) {
                DB::table('guru')
                    ->where('id_guru', $guru->id_guru)
                    ->update(['id_rumpun' => (int) $rumpunIdsForTeacher->first()]);

                continue;
            }

            $username = $guru->id_pengguna === null ? null : DB::table('pengguna')
                ->where('id_pengguna', $guru->id_pengguna)
                ->value('username');
            $mappedRumpun = array_search($username, self::GURU_DEMO_PER_RUMPUN, true);

            if ($mappedRumpun !== false && isset($rumpunIds[$mappedRumpun])) {
                DB::table('guru')
                    ->where('id_guru', $guru->id_guru)
                    ->update(['id_rumpun' => $rumpunIds[$mappedRumpun]]);

                continue;
            }

            throw new RuntimeException(
                "Guru {$guru->id_guru} belum dapat dipetakan ke tepat satu rumpun; P3 dihentikan tanpa menebak."
            );
        }
    }

    private function backfillRooms(): void
    {
        foreach (DB::table('jadwal_pelajaran')
            ->whereNotNull('ruang')
            ->whereRaw("BTRIM(ruang) <> ''")
            ->distinct()
            ->pluck('ruang') as $namaRuang) {
            $kode = 'LEG-'.strtoupper(substr(hash('sha256', $namaRuang), 0, 12));
            DB::table('ruang')->insertOrIgnore([
                'kode' => $kode,
                'nama' => $namaRuang,
                'jenis' => 'kelas',
                'is_aktif' => true,
            ]);

            $idRuang = DB::table('ruang')->where('kode', $kode)->value('id_ruang');
            DB::table('jadwal_pelajaran')
                ->where('ruang', $namaRuang)
                ->update(['id_ruang' => $idRuang]);
        }
    }

    private function createAssignments(): void
    {
        $academicRows = DB::table('jadwal_pelajaran as j')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
            ->where('m.jenis', 'akademik')
            ->get([
                'j.id_jadwal',
                'j.id_kelas',
                'j.id_semester',
                'j.id_guru',
                'j.id_mata_pelajaran',
                'm.id_rumpun',
            ]);

        foreach ($academicRows->groupBy(fn (object $row): string => implode(':', [
            $row->id_kelas, $row->id_semester, $row->id_guru, $row->id_mata_pelajaran, $row->id_rumpun,
        ])) as $rows) {
            $first = $rows->first();

            DB::table('kelas_mapel')->insertOrIgnore([
                'id_kelas' => $first->id_kelas,
                'id_mata_pelajaran' => $first->id_mata_pelajaran,
            ]);

            DB::table('penugasan_mengajar')->insertOrIgnore([
                'id_guru' => $first->id_guru,
                'id_rumpun' => $first->id_rumpun,
                'id_mata_pelajaran' => $first->id_mata_pelajaran,
                'id_kelas' => $first->id_kelas,
                'id_semester' => $first->id_semester,
                'jam_per_minggu' => $rows->count(),
            ]);

            $idPenugasan = DB::table('penugasan_mengajar')
                ->where('id_kelas', $first->id_kelas)
                ->where('id_mata_pelajaran', $first->id_mata_pelajaran)
                ->where('id_semester', $first->id_semester)
                ->value('id_penugasan_mengajar');

            foreach ($rows as $row) {
                DB::table('jadwal_pelajaran')
                    ->where('id_jadwal', $row->id_jadwal)
                    ->update(['id_penugasan_mengajar' => $idPenugasan]);
            }
        }
    }

    private function addConstraintsAndValidation(): void
    {
        DB::statement('ALTER TABLE public.guru ALTER COLUMN id_rumpun SET NOT NULL');

        Schema::table('jadwal_pelajaran', function (Blueprint $table): void {
            $table->foreign('id_penugasan_mengajar', 'jadwal_penugasan_mengajar_fk')
                ->references('id_penugasan_mengajar')->on('penugasan_mengajar')->restrictOnDelete();
            $table->foreign('id_ruang', 'jadwal_id_ruang_fk')
                ->references('id_ruang')->on('ruang')->restrictOnDelete();
        });
        DB::statement('CREATE INDEX jadwal_penugasan_mengajar_p3_idx ON public.jadwal_pelajaran (id_penugasan_mengajar)');
        DB::statement('CREATE INDEX jadwal_id_ruang_p3_idx ON public.jadwal_pelajaran (id_ruang)');
        DB::statement('CREATE INDEX jadwal_kelas_p3_idx ON public.jadwal_pelajaran (id_kelas)');
        DB::statement('CREATE INDEX jadwal_mapel_p3_idx ON public.jadwal_pelajaran (id_mata_pelajaran)');
        DB::statement('CREATE INDEX jadwal_guru_p3_idx ON public.jadwal_pelajaran (id_guru)');

        DB::statement(<<<'SQL'
            ALTER TABLE public.jadwal_pelajaran
                ALTER COLUMN jam_ke SET NOT NULL,
                ADD CONSTRAINT jadwal_hari_p3_ck CHECK (hari BETWEEN 1 AND 5),
                ADD CONSTRAINT jadwal_jam_ke_p3_ck CHECK (jam_ke BETWEEN 1 AND 8)
            SQL);

        DB::statement('CREATE UNIQUE INDEX jadwal_kelas_slot_p3_uq ON public.jadwal_pelajaran (id_semester, id_kelas, hari, jam_ke)');
        DB::statement('CREATE UNIQUE INDEX jadwal_guru_slot_p3_uq ON public.jadwal_pelajaran (id_semester, id_guru, hari, jam_ke) WHERE id_guru IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX jadwal_ruang_slot_p3_uq ON public.jadwal_pelajaran (id_semester, id_ruang, hari, jam_ke) WHERE id_ruang IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX penugasan_wali_kelas_kelas_semester_p3_uq ON public.penugasan_wali_kelas (id_kelas, id_semester)');
        DB::statement('CREATE UNIQUE INDEX penugasan_wali_kelas_guru_semester_p3_uq ON public.penugasan_wali_kelas (id_guru, id_semester)');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_hari_efektif(p_tanggal date)
            RETURNS boolean
            LANGUAGE sql
            STABLE
            AS $function$
                SELECT EXTRACT(ISODOW FROM p_tanggal) BETWEEN 1 AND 5
                   AND NOT EXISTS (
                       SELECT 1
                       FROM public.kalender_akademik AS k
                       WHERE k.tanggal = p_tanggal
                         AND k.jenis = 'libur'
                   )
            $function$;

            ALTER TABLE public.kalender_akademik
                ADD CONSTRAINT kalender_akademik_jenis_ck
                CHECK (jenis IN ('efektif', 'libur', 'ujian'));

            ALTER TABLE public.ruang
                ADD CONSTRAINT ruang_jenis_ck CHECK (jenis IN ('kelas', 'lab', 'aula', 'lainnya')),
                ADD CONSTRAINT ruang_kondisi_ck CHECK (kondisi IN ('baik', 'rusak_ringan', 'rusak_berat'));

            CREATE OR REPLACE FUNCTION public.trg_jadwal_validasi()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $function$
            DECLARE
                v_jenis text;
                v_guru bigint;
                v_mulai time;
                v_selesai time;
            BEGIN
                IF NEW.hari NOT BETWEEN 1 AND 5 OR NEW.jam_ke NOT BETWEEN 1 AND 8 THEN
                    RAISE EXCEPTION 'Hari atau jam_ke jadwal berada di luar rentang yang diizinkan.';
                END IF;

                SELECT jenis INTO v_jenis
                FROM public.mata_pelajaran
                WHERE id_mata_pelajaran = NEW.id_mata_pelajaran;

                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Mata pelajaran jadwal tidak ditemukan.';
                END IF;

                SELECT mulai, selesai INTO v_mulai, v_selesai
                FROM public.slot_waktu
                WHERE jam_ke = NEW.jam_ke;

                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Slot waktu jadwal tidak ditemukan.';
                END IF;

                NEW.jam_mulai := v_mulai;
                NEW.jam_selesai := v_selesai;

                IF v_jenis = 'akademik' THEN
                    IF NEW.id_penugasan_mengajar IS NULL THEN
                        RAISE EXCEPTION 'Mapel akademik wajib memiliki penugasan mengajar.';
                    END IF;

                    SELECT id_guru INTO v_guru
                    FROM public.penugasan_mengajar
                    WHERE id_penugasan_mengajar = NEW.id_penugasan_mengajar
                      AND id_kelas = NEW.id_kelas
                      AND id_mata_pelajaran = NEW.id_mata_pelajaran
                      AND id_semester = NEW.id_semester;

                    IF NOT FOUND THEN
                        RAISE EXCEPTION 'Penugasan guru tidak cocok dengan kelas, mapel, atau semester jadwal.';
                    END IF;

                    NEW.id_guru := v_guru;
                ELSE
                    IF NEW.id_penugasan_mengajar IS NOT NULL OR NEW.id_guru IS NOT NULL THEN
                        RAISE EXCEPTION 'Kegiatan non-akademik tidak boleh memiliki guru atau penugasan mengajar.';
                    END IF;
                END IF;

                RETURN NEW;
            END
            $function$;

            CREATE TRIGGER trg_jadwal_validasi
                BEFORE INSERT OR UPDATE OF id_kelas, id_semester, id_mata_pelajaran, id_guru, id_penugasan_mengajar, hari, jam_ke
                ON public.jadwal_pelajaran
                FOR EACH ROW
                EXECUTE FUNCTION public.trg_jadwal_validasi();
            SQL);
    }

    private function grantApplicationAccess(): void
    {
        DB::unprepared(<<<'SQL'
            GRANT SELECT ON public.rumpun_mapel, public.kelas_mapel, public.penugasan_mengajar,
                public.slot_waktu, public.ruang, public.kalender_akademik TO app_login;
            GRANT SELECT ON public.rumpun_mapel TO role_pks_kurikulum;
            GRANT SELECT ON public.tingkat, public.jurusan TO role_pks_kurikulum;
            GRANT SELECT, INSERT, UPDATE, DELETE ON public.tahun_ajaran, public.semester,
                public.kelas, public.penugasan_wali_kelas TO role_pks_kurikulum;
            GRANT SELECT, INSERT, UPDATE, DELETE ON public.kelas_mapel, public.penugasan_mengajar,
                public.kalender_akademik TO role_pks_kurikulum;
            GRANT SELECT, INSERT, UPDATE, DELETE ON public.ruang TO role_pks_sarpras;
            GRANT SELECT, INSERT, UPDATE, DELETE ON public.jadwal_pelajaran TO role_pks_kurikulum;
            GRANT SELECT ON public.jadwal_pelajaran, public.kelas_mapel, public.penugasan_mengajar,
                public.slot_waktu, public.ruang, public.kalender_akademik TO role_kepsek, role_pks_kurikulum,
                role_pks_kesiswaan, role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
            GRANT USAGE, SELECT ON SEQUENCE public.rumpun_mapel_id_rumpun_seq,
                public.slot_waktu_id_slot_waktu_seq,
                public.penugasan_mengajar_id_penugasan_mengajar_seq
                TO role_pks_kurikulum;
            GRANT USAGE, SELECT ON SEQUENCE public.tahun_ajaran_id_tahun_ajaran_seq,
                public.semester_id_semester_seq, public.kelas_id_kelas_seq,
                public.penugasan_wali_kelas_id_penugasan_wali_kelas_seq
                TO role_pks_kurikulum;
            GRANT USAGE, SELECT ON SEQUENCE public.ruang_id_ruang_seq TO role_pks_sarpras;
            GRANT SELECT ON public.guru TO role_pks_kurikulum;
            GRANT UPDATE (id_rumpun) ON public.guru TO role_pks_kurikulum;
            GRANT SELECT, INSERT, UPDATE, DELETE ON public.mata_pelajaran, public.rumpun_mapel
                TO role_pks_kurikulum;
            GRANT USAGE, SELECT ON SEQUENCE public.mata_pelajaran_id_mata_pelajaran_seq
                TO role_pks_kurikulum;
            SQL);
    }

    private function rumpunId(string $nama): int
    {
        $id = DB::table('rumpun_mapel')->where('nama', $nama)->value('id_rumpun');

        if ($id === null) {
            throw new RuntimeException("Rumpun {$nama} tidak ditemukan.");
        }

        return (int) $id;
    }
};
