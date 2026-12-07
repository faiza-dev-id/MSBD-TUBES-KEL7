<?php

namespace Tests\Feature;

use App\Http\Controllers\Tu\NamaCetakKelasController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TuNamaCetakKelasControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-07 12:00:00');
        Schema::dropIfExists('kelas');
        Schema::dropIfExists('tahun_ajaran');
        Schema::create('tahun_ajaran', function (Blueprint $table): void {
            $table->id('id_tahun_ajaran');
            $table->string('nama_tahun_ajaran');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
        });
        Schema::create('kelas', function (Blueprint $table): void {
            $table->id('id_kelas');
            $table->unsignedBigInteger('id_tahun_ajaran');
            $table->string('nama_kelas');
            $table->string('nama_cetak');
        });
        Schema::create('keanggotaan_kelas', function (Blueprint $table): void {
            $table->id('id_keanggotaan');
            $table->unsignedBigInteger('id_kelas');
        });

        DB::table('tahun_ajaran')->insert([
            ['id_tahun_ajaran' => 1, 'nama_tahun_ajaran' => '2025/2026', 'tanggal_mulai' => '2025-07-01', 'tanggal_selesai' => '2026-06-30'],
            ['id_tahun_ajaran' => 2, 'nama_tahun_ajaran' => '2026/2027', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2027-06-30'],
            ['id_tahun_ajaran' => 3, 'nama_tahun_ajaran' => '2027/2028', 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2028-06-30'],
        ]);
        DB::table('kelas')->insert([
            ['id_kelas' => 1, 'id_tahun_ajaran' => 1, 'nama_kelas' => 'XII MIA 7', 'nama_cetak' => 'XII.7'],
            ['id_kelas' => 2, 'id_tahun_ajaran' => 2, 'nama_kelas' => 'XII MIA 7', 'nama_cetak' => 'XII.7'],
            ['id_kelas' => 3, 'id_tahun_ajaran' => 3, 'nama_kelas' => 'XII MIA 7', 'nama_cetak' => 'XII.7'],
        ]);
        DB::table('keanggotaan_kelas')->insert([
            ['id_kelas' => 1],
            ['id_kelas' => 2],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tu_can_update_print_name_without_changing_canonical_class_name(): void
    {
        $response = app(NamaCetakKelasController::class)->update(
            Request::create('/tu/kelas-nama-cetak/2', 'PUT', ['nama_cetak' => 'XII.7']),
            2,
        );

        $this->assertSame('XII MIA 7', DB::table('kelas')->where('id_kelas', 2)->value('nama_kelas'));
        $this->assertSame('XII.7', DB::table('kelas')->where('id_kelas', 2)->value('nama_cetak'));
        $this->assertSame(route('tu.kelas-nama-cetak', ['arsip' => 0]), $response->getTargetUrl());
    }

    public function test_tu_can_restore_default_print_name_and_cannot_edit_a_planned_year(): void
    {
        app(NamaCetakKelasController::class)->update(
            Request::create('/tu/kelas-nama-cetak/2', 'PUT', ['nama_cetak' => '']),
            2,
        );

        $this->assertSame('XII MIA 7', DB::table('kelas')->where('id_kelas', 2)->value('nama_cetak'));

        $this->expectException(ValidationException::class);
        app(NamaCetakKelasController::class)->update(
            Request::create('/tu/kelas-nama-cetak/3', 'PUT', ['nama_cetak' => 'XII.7']),
            3,
        );
    }

    public function test_class_name_list_defaults_to_current_year_and_filters_archives(): void
    {
        $controller = app(NamaCetakKelasController::class);
        $current = $controller->index(Request::create('/tu/kelas-nama-cetak'));
        $archive = $controller->index(Request::create('/tu/kelas-nama-cetak', 'GET', ['arsip' => 1]));

        $this->assertSame(
            ['2026/2027'],
            $current->getData()['kelas']->pluck('nama_tahun_ajaran')->unique()->values()->all(),
        );
        $this->assertSame(
            ['2025/2026'],
            $archive->getData()['kelas']->pluck('nama_tahun_ajaran')->unique()->values()->all(),
        );
    }
}
