<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    foreach (['kelas', 'ruang'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('ruang', function (Blueprint $table): void {
        $table->id('id_ruang');
        $table->string('kode', 40)->unique();
        $table->string('nama', 120);
        $table->string('jenis', 20)->default('kelas');
        $table->unsignedInteger('kapasitas')->nullable();
        $table->string('kondisi', 20)->default('baik');
        $table->text('keterangan_kondisi')->nullable();
        $table->boolean('is_aktif')->default(true);
    });

    Schema::create('kelas', function (Blueprint $table): void {
        $table->id('id_kelas');
        $table->string('nama_kelas');
        $table->unsignedBigInteger('id_tahun_ajaran')->nullable();
        $table->unsignedBigInteger('id_ruang')->nullable();
        $table->boolean('is_aktif')->default(true);
    });

    $this->withoutMiddleware([EnsureRole::class, CheckPermission::class]);
});

it('allows Sarpras to create a room and record its condition', function (): void {
    $this->post(route('sarpras.ruang.store'), [
        'kode' => 'LAB-01',
        'nama' => 'Laboratorium Uji',
        'jenis' => 'lab',
        'kapasitas' => 28,
    ])->assertRedirect(route('sarpras.dashboard'));

    $roomId = DB::table('ruang')->value('id_ruang');

    $this->assertDatabaseHas('ruang', [
        'id_ruang' => $roomId,
        'kondisi' => 'baik',
        'is_aktif' => true,
    ]);

    $this->put(route('sarpras.ruang.update', $roomId), [
        'kondisi' => 'perlu_perhatian',
        'keterangan_kondisi' => 'Lampu perlu diperiksa.',
        'is_aktif' => '1',
    ])->assertRedirect(route('sarpras.dashboard'));

    $this->assertDatabaseHas('ruang', [
        'id_ruang' => $roomId,
        'kondisi' => 'perlu_perhatian',
        'keterangan_kondisi' => 'Lampu perlu diperiksa.',
        'is_aktif' => true,
    ]);
});

it('prevents assigning one room to two active classes in the same year', function (): void {
    DB::table('ruang')->insert([
        'id_ruang' => 1,
        'kode' => 'R-01',
        'nama' => 'Ruang Uji',
        'jenis' => 'kelas',
        'is_aktif' => true,
    ]);
    DB::table('kelas')->insert([
        ['id_kelas' => 1, 'nama_kelas' => 'X Uji 1', 'id_tahun_ajaran' => 2027, 'is_aktif' => true],
        ['id_kelas' => 2, 'nama_kelas' => 'X Uji 2', 'id_tahun_ajaran' => 2027, 'is_aktif' => true],
    ]);

    $this->put(route('sarpras.kelas.ruang.update', 1), ['id_ruang' => 1])
        ->assertRedirect(route('sarpras.dashboard'));
    $this->from(route('sarpras.dashboard'))
        ->put(route('sarpras.kelas.ruang.update', 2), ['id_ruang' => 1])
        ->assertRedirect(route('sarpras.dashboard'))
        ->assertSessionHasErrors('id_ruang');

    $this->assertDatabaseHas('kelas', ['id_kelas' => 1, 'id_ruang' => 1]);
    $this->assertDatabaseHas('kelas', ['id_kelas' => 2, 'id_ruang' => null]);
});
