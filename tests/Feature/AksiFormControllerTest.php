<?php

namespace Tests\Feature;

use App\Http\Controllers\PageController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AksiFormControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createJadwalSchema();
        $this->seedJadwalData();
    }

    public function test_mata_pelajaran_bawaan_tersedia_dan_migrasi_aman_dijalankan_ulang(): void
    {
        $migration = require database_path('migrations/2026_11_15_112800_seed_default_mata_pelajaran.php');
        $migration->up();
        $migration->up();

        $daftarMapel = [
            'UPACARA',
            'Biologi',
            'Writing',
            'Mate (P)',
            'Mate (W)',
            'B.Inggris',
            'PPKn',
            'Kebaktian',
            'B. Indonesia',
            'Fisika',
            'Tinkom',
            'Agama',
            'B. Mandarin',
            'Sejarah',
            'Kimia',
            'S. Budaya',
        ];
        $mapelTersimpan = DB::table('mata_pelajaran')->pluck('nama_mapel')->all();

        $this->assertDatabaseCount('mata_pelajaran', 16);
        foreach ($daftarMapel as $namaMapel) {
            $this->assertContains($namaMapel, $mapelTersimpan);
        }
        $this->assertDatabaseHas('mata_pelajaran', [
            'kode_mapel' => 'MAT-P',
            'nama_mapel' => 'Mate (P)',
            'is_aktif' => true,
        ]);
    }

    public function test_pks_kurikulum_dapat_melihat_mapel_dan_penugasan_tanpa_master_ruang(): void
    {
        $this->withSession($this->sesiPksKurikulum())
            ->get(route('akademik.jadwal'))
            ->assertOk()
            ->assertSee('Biologi')
            ->assertSee('Mate (P)')
            ->assertSee('B. Mandarin')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Ruang Kelas 1')
            ->assertDontSee('Ruang:');
    }

    public function test_pks_kurikulum_menyimpan_jadwal_dengan_penugasan_tanpa_ruang_per_slot(): void
    {
        $idMapel = DB::table('mata_pelajaran')->where('nama_mapel', 'Biologi')->value('id_mata_pelajaran');
        $idPenugasan = DB::table('penugasan_mengajar')->where('id_mata_pelajaran', $idMapel)->value('id_penugasan_mengajar');

        $this->withSession($this->sesiPksKurikulum())
            ->post(route('akademik.jadwal.simpan'), [
                'id_semester' => 1,
                'id_kelas' => 1,
                'matriks' => [
                    1 => [
                        1 => [
                            'id_mata_pelajaran' => $idMapel,
                            'id_penugasan_mengajar' => $idPenugasan,
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('akademik.jadwal', ['semester' => 1, 'kelas' => 1]))
            ->assertSessionHas('success', 'Jadwal pelajaran berhasil disimpan.');

        $this->assertDatabaseHas('jadwal_pelajaran', [
            'id_kelas' => 1,
            'id_semester' => 1,
            'id_mata_pelajaran' => $idMapel,
            'id_penugasan_mengajar' => $idPenugasan,
            'id_guru' => 1,
            'ruang' => null,
            'hari' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
        ]);
    }

    public function test_mapel_akademik_tanpa_penugasan_ditolak_dan_tidak_mengisi_jadwal(): void
    {
        $idMapel = DB::table('mata_pelajaran')->where('nama_mapel', 'Biologi')->value('id_mata_pelajaran');

        $this->from(route('akademik.jadwal'))
            ->withSession($this->sesiPksKurikulum())
            ->post(route('akademik.jadwal.simpan'), [
                'id_semester' => 1,
                'id_kelas' => 1,
                'matriks' => [
                    1 => [
                        1 => [
                            'id_mata_pelajaran' => $idMapel,
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('akademik.jadwal'))
            ->assertSessionHasErrors([
                'jadwal.0.id_penugasan_mengajar' => 'Mapel akademik wajib memiliki penugasan guru.',
            ]);

        $this->assertDatabaseCount('jadwal_pelajaran', 0);
    }

    public function test_pks_kurikulum_dapat_menyimpan_beberapa_slot_dalam_matriks(): void
    {
        $idBio = DB::table('mata_pelajaran')->where('nama_mapel', 'Biologi')->value('id_mata_pelajaran');
        $idMate = DB::table('mata_pelajaran')->where('nama_mapel', 'Mate (P)')->value('id_mata_pelajaran');
        $assignments = DB::table('penugasan_mengajar')->pluck('id_penugasan_mengajar', 'id_mata_pelajaran');

        $this->withSession($this->sesiPksKurikulum())
            ->post(route('akademik.jadwal.simpan'), [
                'id_semester' => 1,
                'id_kelas' => 1,
                'matriks' => [
                    1 => [
                        1 => [
                            'id_mata_pelajaran' => $idBio,
                            'id_penugasan_mengajar' => $assignments[$idBio],
                        ],
                        2 => [
                            'id_mata_pelajaran' => $idMate,
                            'id_penugasan_mengajar' => $assignments[$idMate],
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('akademik.jadwal', ['semester' => 1, 'kelas' => 1]))
            ->assertSessionHas('success', 'Jadwal pelajaran berhasil disimpan.');

        $this->assertDatabaseHas('jadwal_pelajaran', [
            'id_kelas' => 1,
            'id_semester' => 1,
            'id_mata_pelajaran' => $idBio,
            'id_penugasan_mengajar' => $assignments[$idBio],
            'hari' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
        ]);

        $this->assertDatabaseHas('jadwal_pelajaran', [
            'id_kelas' => 1,
            'id_semester' => 1,
            'id_mata_pelajaran' => $idMate,
            'id_penugasan_mengajar' => $assignments[$idMate],
            'hari' => 1,
            'jam_mulai' => '07:40',
            'jam_selesai' => '08:20',
        ]);
    }

    public function test_matriks_jadwal_kegiatan_non_akademik_tidak_memakai_guru(): void
    {
        $idUpacara = DB::table('mata_pelajaran')->where('nama_mapel', 'UPACARA')->value('id_mata_pelajaran');

        $this->withSession($this->sesiPksKurikulum())
            ->post(route('akademik.jadwal.simpan'), [
                'id_semester' => 1,
                'id_kelas' => 1,
                'matriks' => [
                    1 => [
                        1 => [
                            'id_mata_pelajaran' => $idUpacara,
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('akademik.jadwal', ['semester' => 1, 'kelas' => 1]))
            ->assertSessionHas('success', 'Jadwal pelajaran berhasil disimpan.');

        $this->assertDatabaseHas('jadwal_pelajaran', [
            'id_kelas' => 1,
            'id_semester' => 1,
            'id_mata_pelajaran' => $idUpacara,
            'id_guru' => null,
            'id_penugasan_mengajar' => null,
            'hari' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
        ]);
    }

    public function test_matriks_kebaktian_menolak_guru_yang_dikirim_manual(): void
    {
        $idKebaktian = DB::table('mata_pelajaran')->where('nama_mapel', 'Kebaktian')->value('id_mata_pelajaran');

        $idBio = DB::table('mata_pelajaran')->where('kode_mapel', 'BIO')->value('id_mata_pelajaran');
        $idPenugasan = DB::table('penugasan_mengajar')
            ->where('id_mata_pelajaran', $idBio)
            ->value('id_penugasan_mengajar');
        $this->from(route('akademik.jadwal'))
            ->withSession($this->sesiPksKurikulum())
            ->post(route('akademik.jadwal.simpan'), [
                'id_semester' => 1,
                'id_kelas' => 1,
                'matriks' => [
                    1 => [
                        1 => [
                            'id_mata_pelajaran' => $idKebaktian,
                            'id_penugasan_mengajar' => $idPenugasan,
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('akademik.jadwal'))
            ->assertSessionHasErrors('jadwal.0.id_penugasan_mengajar');
        $this->assertDatabaseCount('jadwal_pelajaran', 0);
    }

    public function test_mapel_akademik_tidak_menggunakan_wali_kelas_sebagai_fallback_guru(): void
    {
        $idBiologi = DB::table('mata_pelajaran')->where('nama_mapel', 'Biologi')->value('id_mata_pelajaran');

        DB::table('penugasan_wali_kelas')->insert([
            'id_penugasan_wali_kelas' => 1,
            'id_kelas' => 1,
            'id_guru' => 1,
            'id_semester' => 1,
        ]);

        $this->from(route('akademik.jadwal'))
            ->withSession($this->sesiPksKurikulum())
            ->post(route('akademik.jadwal.simpan'), [
                'id_semester' => 1,
                'id_kelas' => 1,
                'matriks' => [
                    1 => [
                        1 => [
                            'id_mata_pelajaran' => $idBiologi,
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors('jadwal.0.id_penugasan_mengajar');
        $this->assertDatabaseCount('jadwal_pelajaran', 0);
    }

    public function test_penugasan_mapel_yang_tidak_cocok_dengan_mapel_jadwal_ditolak(): void
    {
        $idBiologi = DB::table('mata_pelajaran')->where('kode_mapel', 'BIO')->value('id_mata_pelajaran');
        $idPenugasanMatematika = DB::table('penugasan_mengajar')
            ->where('id_mata_pelajaran', DB::table('mata_pelajaran')->where('kode_mapel', 'MAT-P')->value('id_mata_pelajaran'))
            ->value('id_penugasan_mengajar');

        $this->from(route('akademik.jadwal'))
            ->withSession($this->sesiPksKurikulum())
            ->post(route('akademik.jadwal.simpan'), [
                'id_semester' => 1,
                'id_kelas' => 1,
                'matriks' => [
                    1 => [
                        1 => [
                            'id_mata_pelajaran' => $idBiologi,
                            'id_penugasan_mengajar' => $idPenugasanMatematika,
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors('jadwal.0.id_penugasan_mengajar');

        $this->assertDatabaseCount('jadwal_pelajaran', 0);
    }

    public function test_guru_yang_sama_tidak_dapat_mengajar_dua_kelas_di_slot_yang_sama(): void
    {
        $idBiologi = DB::table('mata_pelajaran')->where('kode_mapel', 'BIO')->value('id_mata_pelajaran');
        $idPenugasanKelasSatu = DB::table('penugasan_mengajar')
            ->where('id_mata_pelajaran', $idBiologi)
            ->value('id_penugasan_mengajar');
        $idPenugasanKelasDua = $this->createSecondClassAssignment($idBiologi, 1);
        DB::table('jadwal_pelajaran')->insert([
            'id_kelas' => 2,
            'id_semester' => 1,
            'id_mata_pelajaran' => $idBiologi,
            'id_penugasan_mengajar' => $idPenugasanKelasDua,
            'id_guru' => 1,
            'hari' => 1,
            'jam_ke' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
        ]);

        $this->from(route('akademik.jadwal'))
            ->withSession($this->sesiPksKurikulum())
            ->post(route('akademik.jadwal.simpan'), [
                'id_semester' => 1,
                'id_kelas' => 1,
                'matriks' => [
                    1 => [
                        1 => [
                            'id_mata_pelajaran' => $idBiologi,
                            'id_penugasan_mengajar' => $idPenugasanKelasSatu,
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors('jadwal.0.id_penugasan_mengajar');

        $this->assertDatabaseCount('jadwal_pelajaran', 1);
    }

    public function test_grid_jadwal_tidak_menampilkan_pemilihan_ruang_per_slot(): void
    {
        $this->withSession($this->sesiPksKurikulum())
            ->get(route('akademik.jadwal'))
            ->assertOk()
            ->assertDontSee('Ruang:')
            ->assertDontSee('Tanpa ruang')
            ->assertDontSee('matriks[1][1][id_ruang]');
    }

    public function test_input_ruang_tamper_di_payload_jadwal_diabaikan(): void
    {
        $idUpacara = DB::table('mata_pelajaran')->where('kode_mapel', 'UPACARA')->value('id_mata_pelajaran');

        $this->withSession($this->sesiPksKurikulum())
            ->post(route('akademik.jadwal.simpan'), [
                'id_semester' => 1,
                'id_kelas' => 1,
                'matriks' => [
                    1 => [
                        1 => [
                            'id_mata_pelajaran' => $idUpacara,
                            'id_ruang' => 1,
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('akademik.jadwal', ['semester' => 1, 'kelas' => 1]));

        $this->assertDatabaseHas('jadwal_pelajaran', [
            'id_kelas' => 1,
            'id_semester' => 1,
            'id_mata_pelajaran' => $idUpacara,
            'ruang' => null,
        ]);
    }

    public function test_jadwal_dengan_sesi_absensi_tidak_dapat_dihapus_dari_editor(): void
    {
        $idMapel = DB::table('mata_pelajaran')->where('kode_mapel', 'BIO')->value('id_mata_pelajaran');
        $idPenugasan = DB::table('penugasan_mengajar')
            ->where('id_mata_pelajaran', $idMapel)
            ->value('id_penugasan_mengajar');
        $idJadwal = DB::table('jadwal_pelajaran')->insertGetId([
            'id_kelas' => 1,
            'id_semester' => 1,
            'id_mata_pelajaran' => $idMapel,
            'id_penugasan_mengajar' => $idPenugasan,
            'id_guru' => 1,
            'hari' => 1,
            'jam_ke' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
        ]);
        DB::table('sesi_absensi')->insert(['id_sesi' => 1, 'id_jadwal' => $idJadwal]);

        $this->from(route('akademik.jadwal'))
            ->withSession($this->sesiPksKurikulum())
            ->post(route('akademik.jadwal.simpan'), [
                'id_semester' => 1,
                'id_kelas' => 1,
                'matriks' => [],
            ])
            ->assertSessionHasErrors([
                'umum' => 'Jadwal yang sudah memiliki sesi absensi tidak dapat dihapus.',
            ]);

        $this->assertDatabaseHas('jadwal_pelajaran', ['id_jadwal' => $idJadwal]);
    }

    public function test_form_jadwal_pks_menyembunyikan_penugasan_untuk_kegiatan_non_akademik(): void
    {
        $idUpacara = DB::table('mata_pelajaran')->where('nama_mapel', 'UPACARA')->value('id_mata_pelajaran');

        DB::table('jadwal_pelajaran')->insert([
            'id_kelas' => 1,
            'id_semester' => 1,
            'id_mata_pelajaran' => $idUpacara,
            'id_guru' => null,
            'id_penugasan_mengajar' => null,
            'jam_ke' => 1,
            'hari' => 1,
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '07:40:00',
        ]);

        $response = $this->withSession($this->sesiPksKurikulum())
            ->get(route('akademik.jadwal', ['semester' => 1, 'kelas' => 1]))
            ->assertOk();

        $this->assertCount(1, $response->viewData('jadwalTersimpan'));
        $this->assertNotNull($response->viewData('matriks')[1][1]);
        $this->assertTrue($response->viewData('matriks')[1][1]['kegiatan_non_akademik']);
        $response->assertSee('Tanpa guru (kegiatan non-akademik)');
    }

    public function test_pks_kurikulum_dapat_mengunduh_pdf_jadwal(): void
    {
        $response = $this->withSession($this->sesiPksKurikulum())
            ->get(route('akademik.jadwal.pdf', ['semester' => 1, 'kelas' => 1]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_jadwal_dan_pdf_tetap_memuat_slot_saat_migrasi_penempatan_ruang_belum_diterapkan(): void
    {
        Schema::table('kelas', function (Blueprint $table): void {
            $table->dropColumn('id_ruang');
        });

        $pdfHtml = view('akademik.pdf.jadwal-kelas', [
            'kelas' => 'X Uji 1',
            'wali' => 'Guru Uji',
            'semester' => 'Ganjil',
            'tahunAjaran' => '2026/2027',
            'logo' => null,
            'hari' => PageController::daftarHariJadwal(),
            'slot' => PageController::daftarSlotJadwal(),
            'matriks' => [],
            'draft' => true,
        ])->render();
        $this->assertStringNotContainsString('Cap sekolah', $pdfHtml);
        $this->assertStringNotContainsString('Kepala Sekolah', $pdfHtml);

        $pdfKosong = $this->withSession($this->sesiPksKurikulum())
            ->get(route('akademik.jadwal.pdf', ['semester' => 1, 'kelas' => 1]))
            ->assertOk()
            ->getContent();

        $idMapel = DB::table('mata_pelajaran')->where('nama_mapel', 'Biologi')->value('id_mata_pelajaran');
        $idPenugasan = DB::table('penugasan_mengajar')
            ->where('id_mata_pelajaran', $idMapel)
            ->value('id_penugasan_mengajar');
        DB::table('jadwal_pelajaran')->insert([
            'id_kelas' => 1,
            'id_semester' => 1,
            'id_mata_pelajaran' => $idMapel,
            'id_penugasan_mengajar' => $idPenugasan,
            'id_guru' => 1,
            'hari' => 1,
            'jam_ke' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
        ]);

        $halaman = $this->withSession($this->sesiPksKurikulum())
            ->get(route('akademik.jadwal', ['semester' => 1, 'kelas' => 1]))
            ->assertOk();
        $this->assertSame('Biologi', $halaman->viewData('jadwalTersimpan')[0]['nama_mapel']);

        $pdfBerisiJadwal = $this->withSession($this->sesiPksKurikulum())
            ->get(route('akademik.jadwal.pdf', ['semester' => 1, 'kelas' => 1]))
            ->assertOk()
            ->getContent();
        $this->assertGreaterThan(strlen($pdfKosong), strlen($pdfBerisiJadwal));
    }

    public function test_list_kelas_diurutkan_secara_natural_1_sampai_20(): void
    {
        DB::table('kelas')->insert([
            ['id_kelas' => 2, 'id_tingkat' => 1, 'id_tahun_ajaran' => 1, 'nama_kelas' => 'Kelas 10', 'kapasitas' => 30, 'is_aktif' => true],
            ['id_kelas' => 3, 'id_tingkat' => 1, 'id_tahun_ajaran' => 1, 'nama_kelas' => 'Kelas 2', 'kapasitas' => 30, 'is_aktif' => true],
            ['id_kelas' => 4, 'id_tingkat' => 1, 'id_tahun_ajaran' => 1, 'nama_kelas' => 'Kelas 1', 'kapasitas' => 30, 'is_aktif' => true],
            ['id_kelas' => 5, 'id_tingkat' => 1, 'id_tahun_ajaran' => 1, 'nama_kelas' => 'Kelas 20', 'kapasitas' => 30, 'is_aktif' => true],
        ]);
        $idMapel = DB::table('mata_pelajaran')->where('kode_mapel', 'BIO')->value('id_mata_pelajaran');
        foreach ([2, 3, 4, 5] as $idKelas) {
            DB::table('kelas_mapel')->insert([
                'id_kelas' => $idKelas,
                'id_mata_pelajaran' => $idMapel,
            ]);
        }

        $response = $this->withSession($this->sesiPksKurikulum())
            ->get(route('akademik.jadwal'));

        $response->assertOk();
        $kelasView = $response->viewData('kelas');
        $namaKelasUrut = collect($kelasView)->pluck('nama')->all();

        $posKelas1 = array_search('Kelas 1', $namaKelasUrut);
        $posKelas2 = array_search('Kelas 2', $namaKelasUrut);
        $posKelas10 = array_search('Kelas 10', $namaKelasUrut);
        $posKelas20 = array_search('Kelas 20', $namaKelasUrut);

        $this->assertTrue($posKelas1 < $posKelas2);
        $this->assertTrue($posKelas2 < $posKelas10);
        $this->assertTrue($posKelas10 < $posKelas20);
    }

    public function test_nilai_rapor_menerima_batas_nol_dan_seratus(): void
    {
        $this->createSiswaValidationSchema();
        $this->withoutMiddleware(EnsureRole::class);

        $this->from(route('guru.rapor'))
            ->post(route('guru.rapor.simpan'), [
                'id_kelas' => 1,
                'id_siswa' => 9001,
                'nilai' => [
                    1 => 0,
                    2 => 100,
                ],
            ])
            ->assertRedirect(route('guru.rapor'))
            ->assertSessionHasErrors()
            ->assertSessionDoesntHaveErrors(['nilai.1', 'nilai.2']);

        $this->from(route('guru.rapor'))
            ->post(route('guru.rapor.simpan'), [
                'id_kelas' => 1,
                'id_mapel' => 1,
                'nilai_mentah' => [
                    9001 => [
                        'tugas' => 0,
                        'keterampilan' => 100,
                        'ujian' => 0,
                    ],
                ],
            ])
            ->assertRedirect(route('guru.rapor'))
            ->assertSessionHasErrors()
            ->assertSessionDoesntHaveErrors([
                'nilai_mentah.9001.tugas',
                'nilai_mentah.9001.keterampilan',
                'nilai_mentah.9001.ujian',
            ]);
    }

    public function test_nilai_rapor_tunggal_menolak_nilai_di_luar_rentang(): void
    {
        $this->createSiswaValidationSchema();
        $this->withoutMiddleware(EnsureRole::class);

        $this->from(route('guru.rapor'))
            ->post(route('guru.rapor.simpan'), [
                'id_kelas' => 1,
                'id_siswa' => 9001,
                'nilai' => [
                    1 => -0.01,
                    2 => 100.01,
                ],
            ])
            ->assertRedirect(route('guru.rapor'))
            ->assertSessionHasErrors(['nilai.1', 'nilai.2']);
    }

    public function test_nilai_rapor_massal_menolak_nilai_di_luar_rentang(): void
    {
        $this->withoutMiddleware(EnsureRole::class);

        $nilai = [
            9001 => [
                'tugas' => -0.01,
                'keterampilan' => 100.01,
                'ujian' => 101,
            ],
        ];

        $this->from(route('guru.rapor'))
            ->post(route('guru.rapor.simpan'), [
                'id_kelas' => 1,
                'id_mapel' => 1,
                'nilai' => $nilai,
            ])
            ->assertRedirect(route('guru.rapor'))
            ->assertSessionHasErrors([
                'nilai.9001.tugas',
                'nilai.9001.keterampilan',
                'nilai.9001.ujian',
            ]);

        $this->from(route('guru.rapor'))
            ->post(route('guru.rapor.simpan'), [
                'id_kelas' => 1,
                'id_mapel' => 1,
                'nilai_mentah' => $nilai,
            ])
            ->assertRedirect(route('guru.rapor'))
            ->assertSessionHasErrors([
                'nilai_mentah.9001.tugas',
                'nilai_mentah.9001.keterampilan',
                'nilai_mentah.9001.ujian',
            ]);
    }

    private function createSiswaValidationSchema(): void
    {
        Schema::create('siswa', function (Blueprint $table) {
            $table->id('id_siswa');
        });

        DB::table('siswa')->insert(['id_siswa' => 9001]);
    }

    private function createJadwalSchema(): void
    {
        Schema::create('role', function (Blueprint $table) {
            $table->id('id_role');
            $table->string('nama_role');
            $table->string('kode_role');
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id('id_pengguna');
            $table->unsignedBigInteger('id_role');
            $table->string('username')->unique();
            $table->string('password_hash')->nullable();
            $table->boolean('is_aktif')->default(true);
        });

        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id('id_tahun_ajaran');
            $table->string('nama_tahun_ajaran');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(true);
        });

        Schema::create('semester', function (Blueprint $table) {
            $table->id('id_semester');
            $table->unsignedBigInteger('id_tahun_ajaran');
            $table->string('nama_semester');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(true);
        });

        Schema::create('tingkat', function (Blueprint $table) {
            $table->id('id_tingkat');
            $table->string('nama_tingkat');
            $table->unsignedSmallInteger('urutan');
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id('id_kelas');
            $table->unsignedBigInteger('id_tingkat')->nullable();
            $table->unsignedBigInteger('id_tahun_ajaran')->nullable();
            $table->string('nama_kelas');
            $table->unsignedSmallInteger('nomor_paralel')->nullable();
            $table->unsignedInteger('kapasitas')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->unsignedBigInteger('id_jurusan')->nullable();
            $table->unsignedBigInteger('id_ruang')->nullable();
        });

        Schema::create('guru', function (Blueprint $table) {
            $table->id('id_guru');
            $table->unsignedBigInteger('id_pengguna')->nullable();
            $table->string('nama_guru');
            $table->unsignedBigInteger('id_rumpun')->nullable();
            $table->boolean('is_aktif')->default(true);
        });

        Schema::create('rumpun_mapel', function (Blueprint $table) {
            $table->id('id_rumpun');
            $table->string('nama');
        });

        Schema::create('penugasan_wali_kelas', function (Blueprint $table) {
            $table->id('id_penugasan_wali_kelas');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_guru');
            $table->unsignedBigInteger('id_semester');
        });

        Schema::create('mata_pelajaran', function (Blueprint $table) {
            $table->id('id_mata_pelajaran');
            $table->string('kode_mapel', 30)->nullable()->unique();
            $table->string('nama_mapel', 150)->unique();
            $table->unsignedBigInteger('id_rumpun')->nullable();
            $table->string('jenis', 12)->default('akademik');
            $table->string('kelompok', 20)->nullable();
            $table->smallInteger('urutan_tampil')->nullable();
            $table->smallInteger('kktp')->default(75);
            $table->boolean('punya_praktikum')->default(false);
            $table->string('nama_singkat', 30)->nullable();
            $table->boolean('is_aktif')->default(true);
        });

        Schema::create('jadwal_pelajaran', function (Blueprint $table) {
            $table->id('id_jadwal');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_semester');
            $table->unsignedBigInteger('id_mata_pelajaran');
            $table->unsignedBigInteger('id_penugasan_mengajar')->nullable();
            $table->unsignedBigInteger('id_guru')->nullable();
            $table->unsignedSmallInteger('hari');
            $table->unsignedSmallInteger('jam_ke')->nullable();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('ruang', 50)->nullable();
        });

        Schema::create('kelas_mapel', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_mata_pelajaran');
        });

        Schema::create('penugasan_mengajar', function (Blueprint $table) {
            $table->id('id_penugasan_mengajar');
            $table->unsignedBigInteger('id_guru');
            $table->unsignedBigInteger('id_rumpun');
            $table->unsignedBigInteger('id_mata_pelajaran');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_semester');
            $table->unsignedSmallInteger('jam_per_minggu');
        });

        Schema::create('slot_waktu', function (Blueprint $table) {
            $table->id('id_slot_waktu');
            $table->unsignedSmallInteger('urutan')->unique();
            $table->string('jenis', 20);
            $table->unsignedSmallInteger('jam_ke')->unique();
            $table->time('mulai');
            $table->time('selesai');
            $table->string('label', 40);
        });

        Schema::create('ruang', function (Blueprint $table) {
            $table->id('id_ruang');
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('jenis');
            $table->unsignedInteger('kapasitas')->nullable();
            $table->string('kondisi')->default('baik');
            $table->text('keterangan_kondisi')->nullable();
            $table->boolean('is_aktif')->default(true);
        });

        Schema::create('sesi_absensi', function (Blueprint $table) {
            $table->id('id_sesi');
            $table->unsignedBigInteger('id_jadwal');
        });
    }

    private function seedJadwalData(): void
    {
        DB::table('role')->insert([
            'id_role' => 1,
            'nama_role' => 'pks_kurikulum',
            'kode_role' => 'pks_kurikulum',
        ]);
        DB::table('pengguna')->insert([
            'id_pengguna' => 1,
            'id_role' => 1,
            'username' => 'pks01',
            'is_aktif' => true,
        ]);
        DB::table('tahun_ajaran')->insert([
            'id_tahun_ajaran' => 1,
            'nama_tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
            'is_aktif' => true,
        ]);
        DB::table('semester')->insert([
            'id_semester' => 1,
            'id_tahun_ajaran' => 1,
            'nama_semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_aktif' => true,
        ]);
        DB::table('tingkat')->insert([
            'id_tingkat' => 1,
            'nama_tingkat' => 'X',
            'urutan' => 10,
        ]);
        DB::table('kelas')->insert([
            'id_kelas' => 1,
            'id_tingkat' => 1,
            'id_tahun_ajaran' => 1,
            'nama_kelas' => 'X MIA 1',
            'kapasitas' => 30,
            'is_aktif' => true,
        ]);
        DB::table('rumpun_mapel')->insert([
            ['id_rumpun' => 1, 'nama' => 'Biologi'],
            ['id_rumpun' => 2, 'nama' => 'Matematika'],
        ]);
        DB::table('guru')->insert([
            'id_guru' => 1,
            'id_pengguna' => null,
            'nama_guru' => 'Budi Santoso',
            'id_rumpun' => 1,
            'is_aktif' => true,
        ]);
        DB::table('guru')->insert([
            'id_guru' => 2,
            'id_pengguna' => null,
            'nama_guru' => 'Guru Matematika',
            'id_rumpun' => 2,
            'is_aktif' => true,
        ]);

        $migration = require database_path('migrations/2026_11_15_112800_seed_default_mata_pelajaran.php');
        $migration->up();

        foreach (DB::table('mata_pelajaran')->get(['id_mata_pelajaran', 'kode_mapel']) as $subject) {
            $rumpun = match ($subject->kode_mapel) {
                'BIO' => 1,
                'MAT-P', 'MAT-W' => 2,
                default => null,
            };
            $isActivity = in_array($subject->kode_mapel, ['UPACARA', 'KEBAKTIAN'], true);

            DB::table('mata_pelajaran')->where('id_mata_pelajaran', $subject->id_mata_pelajaran)->update([
                'id_rumpun' => $rumpun,
                'jenis' => $isActivity ? 'kegiatan' : 'akademik',
                'kelompok' => $isActivity ? null : 'wajib',
            ]);
        }

        foreach (['BIO' => 1, 'MAT-P' => 2] as $kode => $idGuru) {
            $idMapel = DB::table('mata_pelajaran')->where('kode_mapel', $kode)->value('id_mata_pelajaran');
            DB::table('kelas_mapel')->insert([
                'id_kelas' => 1,
                'id_mata_pelajaran' => $idMapel,
            ]);
            DB::table('penugasan_mengajar')->insert([
                'id_guru' => $idGuru,
                'id_rumpun' => $idGuru,
                'id_mata_pelajaran' => $idMapel,
                'id_kelas' => 1,
                'id_semester' => 1,
                'jam_per_minggu' => 1,
            ]);
        }

        DB::table('ruang')->insert([
            'id_ruang' => 1,
            'kode' => 'R-01',
            'nama' => 'Ruang Kelas 1',
            'jenis' => 'kelas',
            'is_aktif' => true,
        ]);
        DB::table('kelas')->where('id_kelas', 1)->update(['id_ruang' => 1]);
    }

    private function sesiPksKurikulum(): array
    {
        return [
            'id_pengguna' => 1,
            'username' => 'pks01',
            'role' => 'pks_kurikulum',
        ];
    }

    private function createSecondClassAssignment(int $idMapel, int $idGuru): int
    {
        $idRumpun = DB::table('guru')->where('id_guru', $idGuru)->value('id_rumpun');
        $this->assertNotNull($idRumpun);
        DB::table('kelas')->insert([
            'id_kelas' => 2,
            'id_tingkat' => 1,
            'id_tahun_ajaran' => 1,
            'nama_kelas' => 'X MIA 2',
            'kapasitas' => 30,
            'is_aktif' => true,
        ]);

        DB::table('kelas_mapel')->insert([
            'id_kelas' => 2,
            'id_mata_pelajaran' => $idMapel,
        ]);

        return (int) DB::table('penugasan_mengajar')->insertGetId([
            'id_guru' => $idGuru,
            'id_rumpun' => $idRumpun,
            'id_mata_pelajaran' => $idMapel,
            'id_kelas' => 2,
            'id_semester' => 1,
            'jam_per_minggu' => 1,
        ]);
    }
}
