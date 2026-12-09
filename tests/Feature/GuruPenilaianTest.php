<?php

namespace Tests\Feature;

use App\Services\AssessmentImportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class GuruPenilaianTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->createSchema();
    }

    public function test_teacher_can_view_assigned_grade_grid_and_period_progress(): void
    {
        [$session, $assignmentId, $periodId] = $this->createTeacherFixture();

        $this->withSession($session)
            ->get(route('guru.nilai', [
                'id_penugasan_mengajar' => $assignmentId,
                'id_periode_penilaian' => $periodId,
            ]))
            ->assertOk()
            ->assertSee('Siswa Penilaian')
            ->assertSee('Biologi')
            ->assertSee('Progres Input Periode Ini')
            ->assertSee('60,00%');
    }

    public function test_teacher_grade_page_handles_missing_period_without_import_controls(): void
    {
        [$session, $assignmentId, $periodId] = $this->createTeacherFixture();
        DB::table('periode_penilaian')
            ->where('id_periode_penilaian', $periodId)
            ->delete();

        $this->withSession($session)
            ->get(route('guru.nilai', ['id_penugasan_mengajar' => $assignmentId]))
            ->assertOk()
            ->assertSee('Periode penilaian belum tersedia untuk semester aktif.')
            ->assertDontSee('Impor Nilai');
    }

    public function test_teacher_grade_page_handles_missing_assignment_without_import_controls(): void
    {
        [$session] = $this->createTeacherFixture();
        DB::table('penugasan_mengajar')->delete();

        $this->withSession($session)
            ->get(route('guru.nilai'))
            ->assertOk()
            ->assertSee('Belum ada penugasan mengajar pada semester aktif.')
            ->assertDontSee('Impor Nilai');
    }

    public function test_teacher_can_save_and_update_scores_but_out_of_range_scores_are_rejected(): void
    {
        [$session, $assignmentId, $periodId, $membershipId] = $this->createTeacherFixture();

        $this->withSession($session)
            ->post(route('guru.nilai.simpan'), [
                'id_penugasan_mengajar' => $assignmentId,
                'id_periode_penilaian' => $periodId,
                'nilai' => [
                    $membershipId => [
                        'nilai_pengetahuan' => 101,
                        'nilai_tugas' => 80,
                    ],
                ],
            ])
            ->assertSessionHasErrors("nilai.{$membershipId}.nilai_pengetahuan");

        $this->withSession($session)
            ->post(route('guru.nilai.simpan'), [
                'id_penugasan_mengajar' => $assignmentId,
                'id_periode_penilaian' => $periodId,
                'nilai' => [
                    $membershipId => [
                        'nilai_pengetahuan' => -0.01,
                        'nilai_tugas' => 80,
                    ],
                ],
            ])
            ->assertSessionHasErrors("nilai.{$membershipId}.nilai_pengetahuan");

        $this->assertDatabaseCount('penilaian_mapel', 0);

        $scores = [
            'id_penugasan_mengajar' => $assignmentId,
            'id_periode_penilaian' => $periodId,
            'nilai' => [
                $membershipId => [
                    'nilai_pengetahuan' => 88.5,
                    'nilai_tugas' => 80,
                ],
            ],
        ];

        $scores['nilai'][$membershipId]['nilai_pengetahuan'] = 0;
        $scores['nilai'][$membershipId]['nilai_tugas'] = 100;
        $this->withSession($session)
            ->post(route('guru.nilai.simpan'), $scores)
            ->assertRedirect();

        $scores['nilai'][$membershipId]['nilai_pengetahuan'] = 88.5;
        $scores['nilai'][$membershipId]['nilai_tugas'] = 80;
        $this->withSession($session)
            ->post(route('guru.nilai.simpan'), $scores)
            ->assertRedirect(route('guru.nilai', [
                'id_penugasan_mengajar' => $assignmentId,
                'id_periode_penilaian' => $periodId,
            ]));

        $scores['nilai'][$membershipId]['nilai_pengetahuan'] = 90;

        $this->withSession($session)
            ->post(route('guru.nilai.simpan'), $scores)
            ->assertRedirect();

        $this->assertDatabaseCount('penilaian_mapel', 1);
        $this->assertDatabaseHas('penilaian_mapel', [
            'id_keanggotaan' => $membershipId,
            'nilai_pengetahuan' => 90,
            'nilai_tugas' => 80,
        ]);
    }

    public function test_teacher_can_submit_correction_for_a_closed_period(): void
    {
        [$session, $assignmentId, $periodId, $membershipId] = $this->createTeacherFixture();
        DB::table('periode_penilaian')
            ->where('id_periode_penilaian', $periodId)
            ->update(['status' => 'ditutup']);
        $gradeId = (int) DB::table('penilaian_mapel')->insertGetId([
            'id_keanggotaan' => $membershipId,
            'id_penugasan_mengajar' => $assignmentId,
            'id_periode_penilaian' => $periodId,
            'nilai_pengetahuan' => 84,
            'nilai_tugas' => 76,
            'id_penginput' => $session['id_pengguna'],
        ], 'id_penilaian');

        $this->withSession($session)
            ->post(route('guru.nilai.koreksi'), [
                'id_penilaian' => $gradeId,
                'nilai_pengetahuan' => 101,
                'nilai_tugas' => 80,
                'nilai_praktikum' => '',
                'alasan' => 'Nilai di atas batas untuk pengujian.',
            ])
            ->assertSessionHasErrors('nilai_pengetahuan');
        $this->assertDatabaseCount('koreksi_nilai', 0);

        $this->withSession($session)
            ->post(route('guru.nilai.koreksi'), [
                'id_penilaian' => $gradeId,
                'nilai_pengetahuan' => 90,
                'nilai_tugas' => 80,
                'nilai_praktikum' => '',
                'alasan' => 'Perbaikan setelah pemeriksaan ulang',
            ])
            ->assertRedirect(route('guru.nilai', [
                'id_penugasan_mengajar' => $assignmentId,
                'id_periode_penilaian' => $periodId,
            ]));

        $this->assertDatabaseHas('koreksi_nilai', [
            'id_penilaian' => $gradeId,
            'status' => 'menunggu',
            'id_pengaju' => $session['id_pengguna'],
        ]);
        $this->assertSame(
            ['nilai_pengetahuan' => 90, 'nilai_tugas' => 80, 'nilai_praktikum' => null],
            json_decode((string) DB::table('koreksi_nilai')->value('nilai_baru'), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function test_teacher_cannot_submit_correction_while_period_is_open(): void
    {
        [$session, $assignmentId, $periodId, $membershipId] = $this->createTeacherFixture();
        $gradeId = (int) DB::table('penilaian_mapel')->insertGetId([
            'id_keanggotaan' => $membershipId,
            'id_penugasan_mengajar' => $assignmentId,
            'id_periode_penilaian' => $periodId,
            'nilai_pengetahuan' => 84,
            'nilai_tugas' => 76,
            'id_penginput' => $session['id_pengguna'],
        ], 'id_penilaian');

        $this->withSession($session)
            ->post(route('guru.nilai.koreksi'), [
                'id_penilaian' => $gradeId,
                'nilai_pengetahuan' => 90,
                'nilai_tugas' => 80,
                'nilai_praktikum' => '',
                'alasan' => 'Perbaikan setelah pemeriksaan ulang',
            ])
            ->assertSessionHasErrors('id_penilaian');

        $this->assertDatabaseCount('koreksi_nilai', 0);
    }

    public function test_grade_import_stages_valid_and_invalid_rows_without_applying_them(): void
    {
        [$session, $assignmentId, $periodId] = $this->createTeacherFixture();
        $file = UploadedFile::fake()->createWithContent('nilai.csv', implode("\n", [
            'NISN,NIS,Nama,Pengetahuan,Tugas,Praktikum',
            '9999999998,1001,Siswa Penilaian,100,87,',
            '9999999999,9999,Siswa Tidak Terdaftar,80,80,',
            '0000000001,1001,=HYPERLINK("https://example.invalid"),95,95,',
            '9999999998,1001,Siswa Penilaian,101,87,',
            '',
        ]));

        $this->withSession($session)
            ->post(route('guru.nilai.impor.upload'), [
                'id_penugasan_mengajar' => $assignmentId,
                'id_periode_penilaian' => $periodId,
                'file' => $file,
            ])
            ->assertRedirect();

        $batch = DB::table('impor_batch')->first();
        $this->assertSame('pratinjau', $batch->status);
        $this->assertSame(1, (int) $batch->baris_valid);
        $this->assertSame(3, (int) $batch->baris_gagal);
        $this->assertDatabaseCount('penilaian_mapel', 0);
        $this->assertSame(
            3,
            DB::table('impor_baris')->where('status', 'gagal')->count(),
        );
        $this->assertStringContainsString(
            'Pengetahuan harus berupa angka 0–100.',
            (string) DB::table('impor_baris')->where('nomor_baris', 5)->value('pesan'),
        );
    }

    public function test_personality_import_stages_complete_and_invalid_rows(): void
    {
        [$session, $classId, $periodId] = $this->createHomeroomFixture();
        $file = UploadedFile::fake()->createWithContent('kepribadian.csv', implode("\n", [
            'NISN,NIS,Nama,Perilaku,Kerajinan,Kerapian,Kebersihan',
            '0000000001,1001,Siswa Penilaian,A,B,C,D',
            '0000000001,1001,Siswa Penilaian,A,X,C,D',
        ]));

        $batchId = app(AssessmentImportService::class)->previewPersonality(
            $file,
            $classId,
            $periodId,
            $session['id_pengguna'],
            'wali_kelas',
        );

        $this->assertDatabaseHas('impor_batch', [
            'id_impor_batch' => $batchId,
            'jenis' => 'kepribadian',
            'total_baris' => 2,
            'baris_valid' => 1,
            'baris_gagal' => 1,
        ]);
        $this->assertDatabaseCount('penilaian_kepribadian', 0);
    }

    public function test_homeroom_extra_import_skips_students_outside_assigned_class(): void
    {
        [$session, $classId, $periodId] = $this->createHomeroomFixture();
        $semesterId = (int) DB::table('periode_penilaian')
            ->where('id_periode_penilaian', $periodId)
            ->value('id_semester');
        $activityId = (int) DB::table('ekstrakurikuler')->insertGetId([
            'nama' => 'Klub Fiktif',
            'is_aktif' => true,
        ], 'id_ekskul');
        $otherClassId = (int) DB::table('kelas')->insertGetId(['nama_kelas' => 'XII MIA 7'], 'id_kelas');
        $otherStudentId = (int) DB::table('siswa')->insertGetId([
            'nama_lengkap' => 'Siswa Luar Kelas',
            'nis' => '1002',
            'nisn' => '0000000002',
        ], 'id_siswa');
        DB::table('keanggotaan_kelas')->insert([
            'id_kelas' => $otherClassId,
            'id_semester' => $semesterId,
            'id_siswa' => $otherStudentId,
            'status' => 'aktif',
        ]);
        $file = UploadedFile::fake()->createWithContent('ekskul.csv', implode("\n", [
            'NISN,NIS,Nama,Ekstrakurikuler,Nilai,Keterangan',
            '0000000001,1001,Siswa Penilaian,Klub Fiktif,A,Anggota demo',
            '0000000002,1002,Siswa Luar Kelas,Klub Fiktif,B,Baris lintas kelas',
        ]));

        $batchId = app(AssessmentImportService::class)->previewExtracurricular(
            $file,
            $semesterId,
            $classId,
            $session['id_pengguna'],
            'wali_kelas',
        );

        $this->assertDatabaseHas('impor_batch', [
            'id_impor_batch' => $batchId,
            'jenis' => 'nilai_ekskul',
            'baris_valid' => 1,
            'baris_gagal' => 0,
            'total_baris' => 2,
        ]);
        $this->assertDatabaseHas('impor_baris', [
            'id_impor_batch' => $batchId,
            'nomor_baris' => 3,
            'status' => 'dilewati',
        ]);
        $this->assertDatabaseCount('nilai_ekskul', 0);
    }

    public function test_admin_master_import_stages_new_teacher_without_creating_login_accounts(): void
    {
        $groupId = (int) DB::table('rumpun_mapel')->insertGetId([
            'nama' => 'Rumpun Fiktif',
        ], 'id_rumpun');
        $file = UploadedFile::fake()->createWithContent('guru.csv', implode("\n", [
            'NIP,Nama,Email,Telepon,Rumpun',
            'NIP-DEMO-1,Guru Fiktif,guru@example.test,081200000001,Rumpun Fiktif',
            'NIP-DEMO-2,Guru Tidak Cocok,,081200000002,Rumpun Tidak Ada',
        ]));

        $batchId = app(AssessmentImportService::class)->previewMasterData(
            $file,
            'data_guru',
            1,
            'admin',
        );

        $this->assertDatabaseHas('impor_batch', [
            'id_impor_batch' => $batchId,
            'jenis' => 'data_guru',
            'baris_valid' => 1,
            'baris_gagal' => 1,
        ]);
        $context = json_decode(
            (string) DB::table('impor_batch')->where('id_impor_batch', $batchId)->value('konteks'),
            flags: JSON_THROW_ON_ERROR,
        );
        $this->assertIsObject($context);
        $this->assertSame([], get_object_vars($context));
        $this->assertDatabaseCount('guru', 0);
        $this->assertDatabaseCount('pengguna', 0);
        $this->assertSame(
            $groupId,
            (int) DB::table('rumpun_mapel')->where('nama', 'Rumpun Fiktif')->value('id_rumpun'),
        );
    }

    public function test_admin_student_import_resolves_existing_references_and_stages_only(): void
    {
        $religionId = (int) DB::table('agama')->insertGetId([
            'nama_agama' => 'Agama Fiktif',
            'is_aktif' => true,
        ], 'id_agama');
        $statusId = (int) DB::table('status_siswa')->insertGetId([
            'kode_status' => 'AKTIF',
            'nama_status' => 'Aktif',
        ], 'id_status_siswa');
        $file = UploadedFile::fake()->createWithContent('siswa.csv', implode("\n", [
            'NIS,NISN,NIK,Nama,Jenis Kelamin,Tempat Lahir,Tanggal Lahir,Email,Telepon,Tanggal Masuk,Agama,Status',
            '2001,1234567890,0000000000000001,Siswa Fiktif,P,Medan,2008-01-02,siswa@example.test,081200000003,2026-07-01,Agama Fiktif,AKTIF',
        ]));

        $batchId = app(AssessmentImportService::class)->previewMasterData(
            $file,
            'data_siswa',
            1,
            'admin',
        );
        $stagedData = json_decode(
            (string) DB::table('impor_baris')->where('id_impor_batch', $batchId)->value('data'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertDatabaseHas('impor_batch', [
            'id_impor_batch' => $batchId,
            'jenis' => 'data_siswa',
            'baris_valid' => 1,
            'baris_gagal' => 0,
        ]);
        $this->assertSame($religionId, $stagedData['id_agama']);
        $this->assertSame($statusId, $stagedData['id_status_siswa']);
        $this->assertDatabaseCount('siswa', 0);
    }

    public function test_admin_student_import_normalizes_excel_date_serials(): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[
            'NIS', 'NISN', 'NIK', 'Nama', 'Jenis Kelamin', 'Tempat Lahir',
            'Tanggal Lahir', 'Email', 'Telepon', 'Tanggal Masuk', 'Agama', 'Status',
        ]]);
        $sheet->fromArray([[
            '2002',
            '1234567890',
            '',
            'Siswa Fiktif Excel',
            'P',
            'Medan',
            ExcelDate::PHPToExcel(new \DateTimeImmutable('2008-05-01')),
            '',
            '',
            '',
            '',
            '',
        ]], null, 'A2');

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $contents = ob_get_clean();
        $spreadsheet->disconnectWorksheets();
        $this->assertIsString($contents);

        $file = UploadedFile::fake()->createWithContent('siswa.xlsx', $contents);
        $batchId = app(AssessmentImportService::class)->previewMasterData(
            $file,
            'data_siswa',
            1,
            'admin',
        );
        $stagedData = json_decode(
            (string) DB::table('impor_baris')->where('id_impor_batch', $batchId)->value('data'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertDatabaseHas('impor_batch', [
            'id_impor_batch' => $batchId,
            'baris_valid' => 1,
            'baris_gagal' => 0,
        ]);
        $this->assertSame('2008-05-01', $stagedData['tanggal_lahir']);
    }

    public function test_admin_can_open_master_import_page_and_download_student_template(): void
    {
        $session = $this->createPermissionSession('admin', 'impor.data_master');

        $this->withSession($session)
            ->get(route('admin.impor-data-master'))
            ->assertOk()
            ->assertSee('Impor Data Master')
            ->assertSee('Akun login dan penempatan kelas tidak dibuat atau diubah.');

        $this->withSession($session)
            ->get(route('admin.impor-data-master.template', 'data_siswa'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertSee('"Jenis Kelamin"', escape: false);
    }

    public function test_admin_master_import_displays_invalid_header_feedback(): void
    {
        $session = $this->createPermissionSession('admin', 'impor.data_master');
        $file = UploadedFile::fake()->createWithContent('guru.csv', implode("\n", [
            'Kode,Nama,Email,Telepon,Rumpun',
            'NIP-FAKE-1,Guru Fiktif,guru@example.test,081200000001,Rumpun Fiktif',
        ]));

        $this->followingRedirects()
            ->withSession($session)
            ->post(route('admin.impor-data-master.upload', 'data_guru'), ['file' => $file])
            ->assertOk()
            ->assertSee('Susunan kolom tidak sesuai dengan templat impor yang dipilih.');
    }

    public function test_kesiswaan_can_manage_extracurricular_master(): void
    {
        $session = $this->createPermissionSession('pks_kesiswaan', 'ekskul.master.kelola');

        $this->withSession($session)
            ->get(route('kesiswaan.ekstrakurikuler'))
            ->assertOk()
            ->assertSee('Master Ekstrakurikuler')
            ->assertSee('Impor Nilai Sekolah');

        $this->withSession($session)
            ->post(route('kesiswaan.ekstrakurikuler.simpan'), ['nama' => 'Klub Fiktif'])
            ->assertRedirect(route('kesiswaan.ekstrakurikuler'));

        $this->assertDatabaseHas('ekstrakurikuler', [
            'nama' => 'Klub Fiktif',
            'is_aktif' => true,
        ]);
    }

    public function test_kesiswaan_can_manage_student_achievements_for_the_active_semester(): void
    {
        [, , , $membershipId] = $this->createHomeroomFixture();
        $studentId = (int) DB::table('keanggotaan_kelas')
            ->where('id_keanggotaan', $membershipId)
            ->value('id_siswa');
        $session = $this->createPermissionSession('pks_kesiswaan', 'prestasi.kelola');

        $this->withSession($session)
            ->get(route('kesiswaan.prestasi'))
            ->assertOk()
            ->assertSee('Prestasi Siswa')
            ->assertSee('Siswa Penilaian');

        $this->withSession($session)
            ->post(route('kesiswaan.prestasi.simpan'), [
                'id_siswa' => $studentId,
                'jenis_kegiatan' => 'Lomba Fiktif',
                'keterangan' => 'Contoh prestasi untuk pengujian.',
            ])
            ->assertRedirect(route('kesiswaan.prestasi'));

        $achievementId = (int) DB::table('prestasi_siswa')->value('id_prestasi');
        $this->assertDatabaseHas('prestasi_siswa', [
            'id_prestasi' => $achievementId,
            'id_siswa' => $studentId,
            'jenis_kegiatan' => 'Lomba Fiktif',
            'id_pencatat' => $session['id_pengguna'],
        ]);

        $this->withSession($session)
            ->put(route('kesiswaan.prestasi.ubah', $achievementId), [
                'jenis_kegiatan' => 'Lomba Fiktif Diperbarui',
                'keterangan' => 'Catatan hasil pengujian.',
            ])
            ->assertRedirect(route('kesiswaan.prestasi'));

        $this->assertDatabaseHas('prestasi_siswa', [
            'id_prestasi' => $achievementId,
            'jenis_kegiatan' => 'Lomba Fiktif Diperbarui',
        ]);

        $this->withSession($session)
            ->delete(route('kesiswaan.prestasi.hapus', $achievementId))
            ->assertRedirect(route('kesiswaan.prestasi'));

        $this->assertDatabaseMissing('prestasi_siswa', ['id_prestasi' => $achievementId]);
    }

    public function test_homeroom_teacher_can_save_personality_grades_for_their_active_class(): void
    {
        [$session, $classId, $periodId, $membershipId] = $this->createHomeroomFixture();

        $response = $this->withSession($session)
            ->get(route('wali.penilaian-kepribadian', [
                'id_kelas' => $classId,
                'id_periode_penilaian' => $periodId,
            ]))
            ->assertOk()
            ->assertSee('Siswa Penilaian')
            ->assertSee('Kebersihan');
        $this->assertSame(4, substr_count($response->getContent(), 'value="A" selected'));

        $this->withSession($session)
            ->post(route('wali.penilaian-kepribadian.simpan'), [
                'id_kelas' => $classId,
                'id_periode_penilaian' => $periodId,
                'nilai' => [
                    $membershipId => [
                        'perilaku' => 'A',
                        'kerajinan' => 'B',
                        'kerapian' => 'B',
                        'kebersihan' => 'A',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('penilaian_kepribadian', [
            'id_keanggotaan' => $membershipId,
            'id_periode_penilaian' => $periodId,
            'perilaku' => 'A',
            'kerajinan' => 'B',
            'id_penginput' => $session['id_pengguna'],
        ]);
    }

    public function test_homeroom_teacher_can_save_attitude_details_only_for_complete_template_periods(): void
    {
        [$session, $classId, $periodId, $membershipId] = $this->createHomeroomFixture();
        DB::table('periode_penilaian')->where('id_periode_penilaian', $periodId)->update([
            'jenis' => 'uas',
            'label' => 'UAS',
            'templat' => 'lengkap',
        ]);

        $this->withSession($session)
            ->get(route('wali.penilaian-kepribadian', [
                'id_kelas' => $classId,
                'id_periode_penilaian' => $periodId,
            ]))
            ->assertOk()
            ->assertSee('Predikat Sikap Spiritual')
            ->assertSee('Deskripsi Sikap Sosial');

        $this->withSession($session)
            ->post(route('wali.penilaian-kepribadian.simpan'), [
                'id_kelas' => $classId,
                'id_periode_penilaian' => $periodId,
                'nilai' => [
                    $membershipId => [
                        'perilaku' => 'A',
                        'kerajinan' => 'A',
                        'kerapian' => 'A',
                        'kebersihan' => 'A',
                        'predikat_sikap_spiritual' => 'A',
                        'deskripsi_sikap_spiritual' => 'Menunjukkan sikap spiritual yang baik.',
                        'predikat_sikap_sosial' => 'B',
                        'deskripsi_sikap_sosial' => 'Bertanggung jawab dan peduli.',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('penilaian_kepribadian', [
            'id_keanggotaan' => $membershipId,
            'id_periode_penilaian' => $periodId,
            'predikat_sikap_spiritual' => 'A',
            'deskripsi_sikap_spiritual' => 'Menunjukkan sikap spiritual yang baik.',
            'predikat_sikap_sosial' => 'B',
            'deskripsi_sikap_sosial' => 'Bertanggung jawab dan peduli.',
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('role', function (Blueprint $table): void {
            $table->id('id_role');
            $table->string('nama_role');
            $table->string('kode_role');
        });

        Schema::create('pengguna', function (Blueprint $table): void {
            $table->id('id_pengguna');
            $table->unsignedBigInteger('id_role');
            $table->string('username');
            $table->string('password_hash');
            $table->boolean('is_aktif')->default(true);
        });

        Schema::create('semester', function (Blueprint $table): void {
            $table->id('id_semester');
            $table->string('nama_semester')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(true);
        });

        Schema::create('rumpun_mapel', function (Blueprint $table): void {
            $table->id('id_rumpun');
            $table->string('nama')->unique();
        });

        Schema::create('agama', function (Blueprint $table): void {
            $table->id('id_agama');
            $table->string('nama_agama');
            $table->boolean('is_aktif')->default(true);
        });

        Schema::create('status_siswa', function (Blueprint $table): void {
            $table->id('id_status_siswa');
            $table->string('kode_status');
            $table->string('nama_status');
        });

        Schema::create('guru', function (Blueprint $table): void {
            $table->id('id_guru');
            $table->unsignedBigInteger('id_pengguna');
            $table->boolean('is_aktif')->default(true);
            $table->string('nip')->nullable();
            $table->string('nama_guru')->nullable();
            $table->string('email')->nullable();
            $table->string('no_telepon')->nullable();
            $table->unsignedBigInteger('id_rumpun')->nullable();
        });

        Schema::create('kelas', function (Blueprint $table): void {
            $table->id('id_kelas');
            $table->string('nama_kelas');
        });

        Schema::create('mata_pelajaran', function (Blueprint $table): void {
            $table->id('id_mata_pelajaran');
            $table->string('nama_mapel');
            $table->boolean('punya_praktikum');
            $table->decimal('kktp', 5, 2);
        });

        Schema::create('penugasan_mengajar', function (Blueprint $table): void {
            $table->id('id_penugasan_mengajar');
            $table->unsignedBigInteger('id_guru');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_semester');
            $table->unsignedBigInteger('id_mata_pelajaran');
        });

        Schema::create('penugasan_wali_kelas', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_guru');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_semester');
        });

        Schema::create('periode_penilaian', function (Blueprint $table): void {
            $table->id('id_periode_penilaian');
            $table->unsignedBigInteger('id_semester');
            $table->unsignedSmallInteger('urutan');
            $table->string('jenis');
            $table->string('label');
            $table->string('judul_rapor');
            $table->string('templat')->default('ringkas');
            $table->string('status');
            $table->date('tanggal_mulai_input')->nullable();
            $table->date('tanggal_akhir_input')->nullable();
        });

        Schema::create('keanggotaan_kelas', function (Blueprint $table): void {
            $table->id('id_keanggotaan');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_semester');
            $table->unsignedBigInteger('id_siswa');
            $table->string('status');
        });

        Schema::create('siswa', function (Blueprint $table): void {
            $table->id('id_siswa');
            $table->string('nama_lengkap');
            $table->string('nis')->nullable();
            $table->string('nisn')->nullable();
            $table->string('nik')->nullable();
            $table->string('jenis_kelamin', 1)->nullable();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('email')->nullable();
            $table->string('no_telepon')->nullable();
            $table->date('tanggal_masuk')->nullable();
            $table->unsignedBigInteger('id_agama')->nullable();
            $table->unsignedBigInteger('id_status_siswa')->nullable();
        });

        Schema::create('ekstrakurikuler', function (Blueprint $table): void {
            $table->id('id_ekskul');
            $table->string('nama')->unique();
            $table->boolean('is_aktif')->default(true);
        });

        Schema::create('nilai_ekskul', function (Blueprint $table): void {
            $table->id('id_nilai_ekskul');
            $table->unsignedBigInteger('id_siswa');
            $table->unsignedBigInteger('id_ekskul');
            $table->unsignedBigInteger('id_semester');
        });

        Schema::create('prestasi_siswa', function (Blueprint $table): void {
            $table->id('id_prestasi');
            $table->unsignedBigInteger('id_siswa');
            $table->unsignedBigInteger('id_semester');
            $table->string('jenis_kegiatan');
            $table->text('keterangan');
            $table->unsignedBigInteger('id_pencatat');
        });

        Schema::create('penilaian_mapel', function (Blueprint $table): void {
            $table->id('id_penilaian');
            $table->unsignedBigInteger('id_keanggotaan');
            $table->unsignedBigInteger('id_penugasan_mengajar');
            $table->unsignedBigInteger('id_periode_penilaian');
            $table->decimal('nilai_pengetahuan', 5, 2)->nullable();
            $table->decimal('nilai_tugas', 5, 2)->nullable();
            $table->decimal('nilai_praktikum', 5, 2)->nullable();
            $table->unsignedBigInteger('id_penginput');
            $table->timestamp('diperbarui_pada')->nullable();
            $table->unique(['id_keanggotaan', 'id_penugasan_mengajar', 'id_periode_penilaian']);
        });

        Schema::create('rapor', function (Blueprint $table): void {
            $table->id('id_rapor');
            $table->unsignedBigInteger('id_anggota');
            $table->unsignedBigInteger('id_semester');
            $table->string('status_rapor');
        });

        Schema::create('koreksi_nilai', function (Blueprint $table): void {
            $table->id('id_koreksi');
            $table->unsignedBigInteger('id_penilaian');
            $table->text('nilai_lama');
            $table->text('nilai_baru');
            $table->text('alasan');
            $table->unsignedBigInteger('id_pengaju');
            $table->string('status')->default('menunggu');
        });

        Schema::create('penilaian_kepribadian', function (Blueprint $table): void {
            $table->id('id_penilaian_kepribadian');
            $table->unsignedBigInteger('id_keanggotaan');
            $table->unsignedBigInteger('id_periode_penilaian');
            $table->string('perilaku')->nullable();
            $table->string('kerajinan')->nullable();
            $table->string('kerapian')->nullable();
            $table->string('kebersihan')->nullable();
            $table->string('predikat_sikap_spiritual', 1)->nullable();
            $table->text('deskripsi_sikap_spiritual')->nullable();
            $table->string('predikat_sikap_sosial', 1)->nullable();
            $table->text('deskripsi_sikap_sosial')->nullable();
            $table->unsignedBigInteger('id_penginput');
            $table->unique(['id_keanggotaan', 'id_periode_penilaian']);
        });

        Schema::create('impor_batch', function (Blueprint $table): void {
            $table->id('id_impor_batch');
            $table->string('jenis');
            $table->unsignedBigInteger('id_pengunggah');
            $table->string('role_saat_unggah');
            $table->string('nama_file');
            $table->string('sha256');
            $table->integer('total_baris');
            $table->integer('baris_valid');
            $table->integer('baris_gagal');
            $table->string('status');
            $table->text('konteks');
        });

        Schema::create('impor_baris', function (Blueprint $table): void {
            $table->id('id_impor_baris');
            $table->unsignedBigInteger('id_impor_batch');
            $table->integer('nomor_baris');
            $table->text('data');
            $table->string('status');
            $table->text('pesan')->nullable();
        });

        DB::statement(<<<'SQL'
            CREATE VIEW vw_progres_nilai AS
            SELECT 1 AS id_guru, 'XII MIA 3' AS nama_kelas, 'Biologi' AS nama_mapel,
                   1 AS id_periode_penilaian, 'Laporan Sumatif 1' AS label,
                   5 AS jumlah_siswa, 3 AS terisi, 60.00 AS persen
            SQL);
    }

    private function createTeacherFixture(): array
    {
        $roleId = (int) DB::table('role')->insertGetId([
            'nama_role' => 'guru_mapel',
            'kode_role' => 'guru_mapel',
        ], 'id_role');
        $userId = (int) DB::table('pengguna')->insertGetId([
            'id_role' => $roleId,
            'username' => 'guru-penilaian',
            'password_hash' => 'unused',
            'is_aktif' => true,
        ], 'id_pengguna');
        DB::table('pengguna_role')->insert([
            'id_pengguna' => $userId,
            'id_role' => $roleId,
            'sumber' => 'test',
        ]);
        $permissionId = (int) DB::table('hak_akses')->insertGetId([
            'kode' => 'nilai.input_sendiri',
            'nama' => 'Input nilai',
            'modul' => 'nilai',
        ], 'id_hak_akses');
        DB::table('role_hak_akses')->insert([
            'id_role' => $roleId,
            'id_hak_akses' => $permissionId,
        ]);
        $guruId = (int) DB::table('guru')->insertGetId([
            'id_pengguna' => $userId,
            'is_aktif' => true,
        ], 'id_guru');
        $semesterId = (int) DB::table('semester')->insertGetId([
            'tanggal_mulai' => today()->subDay()->toDateString(),
            'tanggal_selesai' => today()->addDay()->toDateString(),
            'is_aktif' => true,
        ], 'id_semester');
        $classId = (int) DB::table('kelas')->insertGetId(['nama_kelas' => 'XII MIA 3'], 'id_kelas');
        $subjectId = (int) DB::table('mata_pelajaran')->insertGetId([
            'nama_mapel' => 'Biologi',
            'punya_praktikum' => false,
            'kktp' => 75,
        ], 'id_mata_pelajaran');
        $assignmentId = (int) DB::table('penugasan_mengajar')->insertGetId([
            'id_guru' => $guruId,
            'id_kelas' => $classId,
            'id_semester' => $semesterId,
            'id_mata_pelajaran' => $subjectId,
        ], 'id_penugasan_mengajar');
        $periodId = (int) DB::table('periode_penilaian')->insertGetId([
            'id_semester' => $semesterId,
            'urutan' => 1,
            'jenis' => 'sumatif_1',
            'label' => 'Laporan Sumatif 1',
            'judul_rapor' => 'Penilaian Sumatif 1',
            'status' => 'dibuka',
            'tanggal_mulai_input' => today()->subDay()->toDateString(),
            'tanggal_akhir_input' => today()->addDay()->toDateString(),
        ], 'id_periode_penilaian');
        $studentId = (int) DB::table('siswa')->insertGetId([
            'nama_lengkap' => 'Siswa Penilaian',
            'nis' => '1001',
            'nisn' => '0000000001',
        ], 'id_siswa');
        $membershipId = (int) DB::table('keanggotaan_kelas')->insertGetId([
            'id_kelas' => $classId,
            'id_semester' => $semesterId,
            'id_siswa' => $studentId,
            'status' => 'aktif',
        ], 'id_keanggotaan');

        return [
            [
                'id_pengguna' => $userId,
                'username' => 'guru-penilaian',
                'role' => 'guru_mapel',
            ],
            $assignmentId,
            $periodId,
            $membershipId,
        ];
    }

    private function createPermissionSession(string $roleName, string $permissionCode): array
    {
        $roleId = (int) DB::table('role')->insertGetId([
            'nama_role' => $roleName,
            'kode_role' => $roleName,
        ], 'id_role');
        $userId = (int) DB::table('pengguna')->insertGetId([
            'id_role' => $roleId,
            'username' => $roleName.'-import',
            'password_hash' => 'unused',
            'is_aktif' => true,
        ], 'id_pengguna');
        DB::table('pengguna_role')->insert([
            'id_pengguna' => $userId,
            'id_role' => $roleId,
            'sumber' => 'test',
        ]);
        $permissionId = (int) DB::table('hak_akses')->insertGetId([
            'kode' => $permissionCode,
            'nama' => $permissionCode,
            'modul' => 'penilaian',
        ], 'id_hak_akses');
        DB::table('role_hak_akses')->insert([
            'id_role' => $roleId,
            'id_hak_akses' => $permissionId,
        ]);

        return [
            'id_pengguna' => $userId,
            'username' => $roleName.'-import',
            'role' => $roleName,
        ];
    }

    private function createHomeroomFixture(): array
    {
        $roleId = (int) DB::table('role')->insertGetId([
            'nama_role' => 'wali_kelas',
            'kode_role' => 'wali_kelas',
        ], 'id_role');
        $userId = (int) DB::table('pengguna')->insertGetId([
            'id_role' => $roleId,
            'username' => 'wali-penilaian',
            'password_hash' => 'unused',
            'is_aktif' => true,
        ], 'id_pengguna');
        DB::table('pengguna_role')->insert([
            'id_pengguna' => $userId,
            'id_role' => $roleId,
            'sumber' => 'test',
        ]);
        $permissionId = (int) DB::table('hak_akses')->insertGetId([
            'kode' => 'kepribadian.input',
            'nama' => 'Input kepribadian',
            'modul' => 'nilai',
        ], 'id_hak_akses');
        DB::table('role_hak_akses')->insert([
            'id_role' => $roleId,
            'id_hak_akses' => $permissionId,
        ]);
        $guruId = (int) DB::table('guru')->insertGetId([
            'id_pengguna' => $userId,
            'is_aktif' => true,
        ], 'id_guru');
        $semesterId = (int) DB::table('semester')->insertGetId([
            'tanggal_mulai' => today()->subDay()->toDateString(),
            'tanggal_selesai' => today()->addDay()->toDateString(),
            'is_aktif' => true,
        ], 'id_semester');
        $classId = (int) DB::table('kelas')->insertGetId(['nama_kelas' => 'XII MIA 3'], 'id_kelas');
        DB::table('penugasan_wali_kelas')->insert([
            'id_guru' => $guruId,
            'id_kelas' => $classId,
            'id_semester' => $semesterId,
        ]);
        $periodId = (int) DB::table('periode_penilaian')->insertGetId([
            'id_semester' => $semesterId,
            'urutan' => 1,
            'jenis' => 'sumatif_1',
            'label' => 'Laporan Sumatif 1',
            'judul_rapor' => 'Penilaian Sumatif 1',
            'status' => 'dibuka',
            'tanggal_mulai_input' => today()->subDay()->toDateString(),
            'tanggal_akhir_input' => today()->addDay()->toDateString(),
        ], 'id_periode_penilaian');
        $studentId = (int) DB::table('siswa')->insertGetId([
            'nama_lengkap' => 'Siswa Penilaian',
            'nis' => '1001',
            'nisn' => '0000000001',
        ], 'id_siswa');
        $membershipId = (int) DB::table('keanggotaan_kelas')->insertGetId([
            'id_kelas' => $classId,
            'id_semester' => $semesterId,
            'id_siswa' => $studentId,
            'status' => 'aktif',
        ], 'id_keanggotaan');

        return [
            [
                'id_pengguna' => $userId,
                'username' => 'wali-penilaian',
                'role' => 'wali_kelas',
            ],
            $classId,
            $periodId,
            $membershipId,
        ];
    }
}
