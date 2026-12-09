<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    foreach (['kelas', 'tahun_ajaran'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('tahun_ajaran', function (Blueprint $table): void {
        $table->id('id_tahun_ajaran');
        $table->string('nama_tahun_ajaran');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
    });

    Schema::create('kelas', function (Blueprint $table): void {
        $table->id('id_kelas');
        $table->string('nama_kelas');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->boolean('is_aktif')->default(true);
        $table->unsignedInteger('kapasitas')->nullable()->default(36);
        $table->string('kondisi_ruang', 30)->default('baik');
        $table->text('keterangan_kondisi')->nullable();
    });

    DB::table('tahun_ajaran')->insert([
        'id_tahun_ajaran' => 1,
        'nama_tahun_ajaran' => '2026/2027',
        'tanggal_mulai' => today()->subMonth()->toDateString(),
        'tanggal_selesai' => today()->addMonth()->toDateString(),
    ]);

    DB::table('kelas')->insert([
        'id_kelas' => 1,
        'nama_kelas' => 'X Uji 1',
        'id_tahun_ajaran' => 1,
        'is_aktif' => true,
        'kapasitas' => 36,
        'kondisi_ruang' => 'baik',
    ]);

    $this->withoutMiddleware([EnsureRole::class, CheckPermission::class]);
});

it('provides a searchable class filter on the dedicated facilities page', function (): void {
    DB::table('kelas')->insert([
        'id_kelas' => 2,
        'nama_kelas' => 'X Uji 2',
        'id_tahun_ajaran' => 1,
        'is_aktif' => true,
        'kapasitas' => 36,
        'kondisi_ruang' => 'baik',
    ]);

    $this->get(route('sarpras.kondisi-kelas'))
        ->assertOk()
        ->assertSee('data-searchable', false)
        ->assertSeeText('X Uji 1')
        ->assertSeeText('X Uji 2');

    $this->get(route('sarpras.kondisi-kelas', ['kelas' => 2]))
        ->assertOk()
        ->assertSee('aria-label="Kapasitas X Uji 2"', false)
        ->assertDontSee('aria-label="Kapasitas X Uji 1"', false);
});

it('allows Sarpras to save class capacity and facility condition', function (): void {
    $this->put(route('sarpras.kelas.kondisi.update', 1), [
        'kapasitas' => 40,
        'kondisi_ruang' => 'kerusakan',
        'keterangan_kondisi' => 'AC tidak menyala.',
    ])
        ->assertRedirect(route('sarpras.kondisi-kelas'))
        ->assertSessionHas('success', 'Kondisi dan kapasitas kelas berhasil disimpan.');

    $this->assertDatabaseHas('kelas', [
        'id_kelas' => 1,
        'kapasitas' => 40,
        'kondisi_ruang' => 'kerusakan',
        'keterangan_kondisi' => 'AC tidak menyala.',
    ]);
});

it('requires a condition note when the class needs attention', function (): void {
    $this->from(route('sarpras.kondisi-kelas'))
        ->put(route('sarpras.kelas.kondisi.update', 1), [
            'kapasitas' => 40,
            'kondisi_ruang' => 'perbaikan',
            'keterangan_kondisi' => '',
        ])
        ->assertRedirect(route('sarpras.kondisi-kelas'))
        ->assertSessionHasErrors('keterangan_kondisi');

    $this->assertDatabaseHas('kelas', [
        'id_kelas' => 1,
        'kapasitas' => 36,
        'kondisi_ruang' => 'baik',
        'keterangan_kondisi' => null,
    ]);
});

it('accepts an empty condition note for a class in good condition', function (): void {
    $this->put(route('sarpras.kelas.kondisi.update', 1), [
        'kapasitas' => 36,
        'kondisi_ruang' => 'baik',
        'keterangan_kondisi' => '',
    ])->assertRedirect(route('sarpras.kondisi-kelas'));

    $this->assertDatabaseHas('kelas', [
        'id_kelas' => 1,
        'kondisi_ruang' => 'baik',
        'keterangan_kondisi' => null,
    ]);
});

it('rejects invalid capacities and excludes classes outside the current academic year', function (): void {
    $this->from(route('sarpras.kondisi-kelas'))
        ->put(route('sarpras.kelas.kondisi.update', 1), [
            'kapasitas' => 101,
            'kondisi_ruang' => 'baik',
            'keterangan_kondisi' => '',
        ])
        ->assertRedirect(route('sarpras.kondisi-kelas'))
        ->assertSessionHasErrors('kapasitas');

    DB::table('tahun_ajaran')->where('id_tahun_ajaran', 1)->update([
        'tanggal_selesai' => today()->subDay()->toDateString(),
    ]);

    $this->put(route('sarpras.kelas.kondisi.update', 1), [
        'kapasitas' => 36,
        'kondisi_ruang' => 'baik',
        'keterangan_kondisi' => '',
    ])->assertNotFound();
});
