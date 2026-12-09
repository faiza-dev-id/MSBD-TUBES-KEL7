<?php

namespace Tests\Feature;

use App\Services\TahunAjaranWizardService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahunAjaranWizardServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());

        foreach (['log_audit', 'kelas', 'jurusan', 'tingkat', 'periode_penilaian', 'semester', 'tahun_ajaran'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tahun_ajaran', function (Blueprint $table): void {
            $table->id('id_tahun_ajaran');
            $table->string('nama_tahun_ajaran');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(false);
            $table->boolean('dibuat_via_wizard')->default(false);
        });
        Schema::create('semester', function (Blueprint $table): void {
            $table->id('id_semester');
            $table->unsignedBigInteger('id_tahun_ajaran');
            $table->string('nama_semester');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(false);
        });
        Schema::create('periode_penilaian', function (Blueprint $table): void {
            $table->id('id_periode_penilaian');
            $table->unsignedBigInteger('id_semester');
            $table->smallInteger('urutan');
            $table->string('jenis');
            $table->smallInteger('paruh');
            $table->string('label');
            $table->string('judul_rapor');
            $table->string('templat');
            $table->string('status')->default('belum_dibuka');
        });
        Schema::create('tingkat', function (Blueprint $table): void {
            $table->id('id_tingkat');
            $table->string('nama_tingkat');
        });
        Schema::create('jurusan', function (Blueprint $table): void {
            $table->id('id_jurusan');
            $table->string('kode_jurusan');
        });
        Schema::create('kelas', function (Blueprint $table): void {
            $table->id('id_kelas');
            $table->unsignedBigInteger('id_tahun_ajaran');
            $table->unsignedBigInteger('id_tingkat');
            $table->unsignedBigInteger('id_jurusan');
            $table->string('nama_kelas');
            $table->string('tingkat');
            $table->string('jurusan');
            $table->integer('nomor_paralel');
            $table->integer('kapasitas')->default(32);
            $table->boolean('is_aktif')->default(true);
        });
        Schema::create('log_audit', function (Blueprint $table): void {
            $table->id('id_log_audit');
            $table->string('nama_tabel');
            $table->string('operasi');
            $table->string('id_data')->nullable();
            $table->json('nilai_lama')->nullable();
            $table->json('nilai_baru')->nullable();
            $table->unsignedBigInteger('id_pengguna_pengubah')->nullable();
            $table->string('username_pengubah')->nullable();
            $table->timestamp('waktu');
        });

        DB::table('tingkat')->insert([
            ['id_tingkat' => 1, 'nama_tingkat' => 'X'],
            ['id_tingkat' => 2, 'nama_tingkat' => 'XI'],
            ['id_tingkat' => 3, 'nama_tingkat' => 'XII'],
        ]);
        DB::table('jurusan')->insert([
            ['id_jurusan' => 1, 'kode_jurusan' => 'MIA'],
            ['id_jurusan' => 2, 'kode_jurusan' => 'IIS'],
        ]);
    }

    public function test_wizard_membuat_dua_semester_tiga_periode_dan_kelas(): void
    {
        $hasil = app(TahunAjaranWizardService::class)->buat($this->data());

        $this->assertSame(6, $hasil['dibuat_kelas']);
        $this->assertSame(2, DB::table('semester')->where('id_tahun_ajaran', $hasil['id_tahun_ajaran'])->count());
        $this->assertSame(6, DB::table('periode_penilaian')->count());
        $this->assertSame(
            ['sumatif_1', 'sumatif_2', 'uas'],
            DB::table('periode_penilaian')->where('id_semester', 1)->orderBy('urutan')->pluck('jenis')->all()
        );
        $this->assertSame(
            ['sumatif_1', 'sumatif_2', 'uas'],
            DB::table('periode_penilaian')->where('id_semester', 2)->orderBy('urutan')->pluck('jenis')->all()
        );
        $this->assertSame(6, DB::table('kelas')->where('id_tahun_ajaran', $hasil['id_tahun_ajaran'])->count());
        $this->assertTrue((bool) DB::table('tahun_ajaran')->where('id_tahun_ajaran', $hasil['id_tahun_ajaran'])->value('dibuat_via_wizard'));
    }

    public function test_wizard_menolak_tanggal_berubah_tumpang_tindih(): void
    {
        $this->expectException(ValidationException::class);
        app(TahunAjaranWizardService::class)->buat([
            ...$this->data(),
            'ganjil_mulai' => '2028-06-30',
            'ganjil_selesai' => '2028-12-31',
        ]);
    }

    private function data(): array
    {
        return [
            'nama_tahun_ajaran' => '2027/2028',
            'ganjil_mulai' => '2027-07-01',
            'ganjil_selesai' => '2027-12-31',
            'genap_mulai' => '2028-01-01',
            'genap_selesai' => '2028-06-30',
            'tingkat_x_mia' => 1,
            'tingkat_x_iis' => 1,
            'tingkat_xi_mia' => 1,
            'tingkat_xi_iis' => 1,
            'tingkat_xii_mia' => 1,
            'tingkat_xii_iis' => 1,
        ];
    }
}
