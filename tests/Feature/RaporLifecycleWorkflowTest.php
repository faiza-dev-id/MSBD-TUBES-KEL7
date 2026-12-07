<?php

use App\Models\Pengguna;
use App\Services\RaporLifecycleService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    foreach (['rapor', 'keanggotaan_kelas', 'periode_penilaian', 'semester', 'kelas', 'tahun_ajaran', 'role_hak_akses', 'hak_akses', 'pengguna_role', 'pengguna', 'role'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('role', function (Blueprint $table): void {
        $table->id('id_role');
        $table->string('nama_role')->unique();
        $table->text('deskripsi')->nullable();
    });

    Schema::create('pengguna', function (Blueprint $table): void {
        $table->id('id_pengguna');
        $table->unsignedBigInteger('id_role');
        $table->string('username')->unique();
        $table->string('password_hash');
        $table->boolean('is_aktif')->default(true);
    });

    Schema::create('pengguna_role', function (Blueprint $table): void {
        $table->unsignedBigInteger('id_pengguna');
        $table->unsignedBigInteger('id_role');
        $table->string('sumber');
        $table->timestamp('dibuat_pada')->nullable();
        $table->primary(['id_pengguna', 'id_role']);
    });

    Schema::create('hak_akses', function (Blueprint $table): void {
        $table->id('id_hak_akses');
        $table->string('kode')->unique();
        $table->string('nama');
        $table->string('modul');
    });

    Schema::create('role_hak_akses', function (Blueprint $table): void {
        $table->unsignedBigInteger('id_role');
        $table->unsignedBigInteger('id_hak_akses');
        $table->primary(['id_role', 'id_hak_akses']);
    });

    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
});

function createRaporLifecycleUser(string $roleCode, string $username, ?string $password = null): Pengguna
{
    $roleId = (int) DB::table('role')->where('nama_role', $roleCode)->value('id_role');
    $userId = (int) DB::table('pengguna')->insertGetId([
        'id_role' => $roleId,
        'username' => $username,
        'password_hash' => Hash::make($password ?? 'Sandi-Uji-123'),
        'is_aktif' => true,
    ]);

    DB::table('pengguna_role')->insert([
        'id_pengguna' => $userId,
        'id_role' => $roleId,
        'sumber' => 'manual',
    ]);

    return Pengguna::with(['role', 'roles'])->findOrFail($userId);
}

function raporWorkflowSession(Pengguna $user, string $roleCode, array $extra = []): array
{
    return $extra + [
        'id_pengguna' => $user->id_pengguna,
        'username' => $user->username,
        'role' => $roleCode,
        'role_aktif' => $roleCode,
    ];
}

it('lets only TU submit and release final reports while a homeroom teacher stays blocked', function (): void {
    $tu = createRaporLifecycleUser('tu', 'tu-alur-rapor');
    $wali = createRaporLifecycleUser('wali_kelas', 'wali-alur-rapor');
    $kepsek = createRaporLifecycleUser('kepsek', 'kepsek-alur-rapor');

    $service = $this->mock(RaporLifecycleService::class);
    $service->shouldReceive('submit')->once()->with(5, 7, (int) $tu->id_pengguna);
    $service->shouldReceive('release')->once()->with(5, 7, (int) $tu->id_pengguna);

    $this->withSession(raporWorkflowSession($tu, 'tu'))
        ->post(route('tu.rapor.ajukan'), ['id_kelas' => 5, 'id_periode' => 7])
        ->assertRedirect(route('tu.rapor.alur', ['id_kelas' => 5, 'id_periode' => 7]))
        ->assertSessionHas('success', 'Rapor final berhasil diajukan ke Kepala Sekolah.');

    $this->withSession(raporWorkflowSession($tu, 'tu'))
        ->post(route('tu.rapor.rilis'), ['id_kelas' => 5, 'id_periode' => 7])
        ->assertRedirect(route('tu.rapor.alur', ['id_kelas' => 5, 'id_periode' => 7]))
        ->assertSessionHas('success', 'Rapor yang disahkan berhasil dirilis kepada siswa.');

    $this->withSession(raporWorkflowSession($wali, 'wali_kelas'))
        ->post(route('tu.rapor.ajukan'), ['id_kelas' => 5, 'id_periode' => 7])
        ->assertNotFound();

    $this->withSession(raporWorkflowSession($wali, 'wali_kelas'))
        ->post(route('tu.rapor.rilis'), ['id_kelas' => 5, 'id_periode' => 7])
        ->assertNotFound();

    $this->withSession(raporWorkflowSession($wali, 'wali_kelas'))
        ->post(route('kepsek.rapor.sahkan'), ['id_periode' => 7, 'id_kelas' => [5]])
        ->assertNotFound();

    $this->withSession(raporWorkflowSession($wali, 'wali_kelas'))
        ->get(route('tu.rapor.pdf', ['id' => 1]))
        ->assertNotFound();

    $this->withSession(raporWorkflowSession($kepsek, 'kepsek'))
        ->get(route('tu.rapor.pdf', ['id' => 1]))
        ->assertNotFound();
});

it('blocks finalization when the homeroom teacher has no active signature', function (): void {
    $wali = createRaporLifecycleUser('wali_kelas', 'wali-tanpa-ttd');

    $service = $this->mock(RaporLifecycleService::class);
    $service->shouldReceive('finalize')
        ->once()
        ->andThrow(new RuntimeException('Tanda tangan aktif belum tersedia.'));

    $this->from(route('wali.rapor.alur'))
        ->withSession(raporWorkflowSession($wali, 'wali_kelas'))
        ->post(route('wali.rapor.finalisasi'), ['id_kelas' => 5, 'id_periode' => 7])
        ->assertRedirect(route('wali.rapor.alur'))
        ->assertSessionHasErrors(['rapor' => 'Tanda tangan aktif belum tersedia.']);
});

it('delegates the legacy homeroom finalization route to the report lifecycle service', function (): void {
    Schema::create('rapor', function (Blueprint $table): void {
        $table->id('id_rapor');
        $table->unsignedBigInteger('id_periode_penilaian');
    });

    $wali = createRaporLifecycleUser('wali_kelas', 'wali-finalisasi-via-service');
    $service = $this->mock(RaporLifecycleService::class);
    $service->shouldReceive('finalize')
        ->once()
        ->with(5, 7, (int) $wali->id_pengguna)
        ->andReturn(3);

    $this->withSession(raporWorkflowSession($wali, 'wali_kelas'))
        ->post(route('guru.rapor.finalisasi'), ['id_kelas' => 5, 'id_periode' => 7])
        ->assertRedirect(route('wali.rapor.alur', ['id_kelas' => 5, 'id_periode' => 7]))
        ->assertSessionHas('success', '3 rapor berhasil difinalisasi.');
});

it('shows detailed completeness errors when lifecycle finalization is rejected', function (): void {
    $wali = createRaporLifecycleUser('wali_kelas', 'wali-finalisasi-tidak-lengkap');
    $message = 'Rapor belum lengkap: Siswa Fiktif: Nilai Matematika belum lengkap; Kepribadian belum lengkap';

    $service = $this->mock(RaporLifecycleService::class);
    $service->shouldReceive('finalize')
        ->once()
        ->with(5, 7, (int) $wali->id_pengguna)
        ->andThrow(new RuntimeException($message));

    $this->from(route('wali.rapor.alur'))
        ->withSession(raporWorkflowSession($wali, 'wali_kelas'))
        ->post(route('wali.rapor.finalisasi'), ['id_kelas' => 5, 'id_periode' => 7])
        ->assertRedirect(route('wali.rapor.alur'))
        ->assertSessionHasErrors(['rapor' => $message]);
});

it('allows the principal to approve selected classes without password confirmation', function (): void {
    $kepsek = createRaporLifecycleUser('kepsek', 'kepsek-alur-rapor', 'Sandi-Benar-123');

    $service = $this->mock(RaporLifecycleService::class);
    $service->shouldReceive('approveBatch')
        ->once()
        ->with([5, 6], 7, (int) $kepsek->id_pengguna)
        ->andReturn([
            ['class_id' => 5, 'success' => true, 'count' => 1, 'exception' => null],
            ['class_id' => 6, 'success' => true, 'count' => 1, 'exception' => null],
        ]);

    $response = $this->from(route('kepsek.rapor.alur'))
        ->withSession(raporWorkflowSession($kepsek, 'kepsek'))
        ->post(route('kepsek.rapor.sahkan'), [
            'id_periode' => 7,
            'id_kelas' => [5, 6],
        ]);

    $response->assertRedirect(route('kepsek.rapor.alur', ['id_periode' => 7]));

    $results = session('approval_results');
    expect($results)->toHaveCount(2)
        ->and($results[0]['success'])->toBeTrue()
        ->and($results[1]['success'])->toBeTrue();
});

it('preserves independent success and failure results for a mixed approval batch', function (): void {
    $kepsek = createRaporLifecycleUser('kepsek', 'kepsek-batch-campuran', 'Sandi-Benar-123');
    $failure = new RuntimeException('Tanda tangan kelas belum lengkap.');

    $service = $this->mock(RaporLifecycleService::class);
    $service->shouldReceive('approveBatch')
        ->once()
        ->with([5, 6], 7, (int) $kepsek->id_pengguna)
        ->andReturn([
            ['class_id' => 5, 'success' => true, 'count' => 2, 'exception' => null],
            ['class_id' => 6, 'success' => false, 'count' => 0, 'exception' => $failure],
        ]);

    $this->from(route('kepsek.rapor.alur'))
        ->withSession(raporWorkflowSession($kepsek, 'kepsek'))
        ->post(route('kepsek.rapor.sahkan'), [
            'id_periode' => 7,
            'id_kelas' => [5, 6],
        ])
        ->assertRedirect(route('kepsek.rapor.alur', ['id_periode' => 7]));

    $results = session('approval_results');
    expect($results)->toHaveCount(2)
        ->and($results[0]['success'])->toBeTrue()
        ->and($results[0]['message'])->toBe('2 rapor disahkan.')
        ->and($results[1]['success'])->toBeFalse()
        ->and($results[1]['message'])->toBe('Tanda tangan kelas belum lengkap.');
});

it('lets the principal approve all classes awaiting approval without password confirmation', function (): void {
    Schema::create('keanggotaan_kelas', function (Blueprint $table): void {
        $table->id('id_keanggotaan');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
        $table->string('status');
    });
    Schema::create('rapor', function (Blueprint $table): void {
        $table->id('id_rapor');
        $table->unsignedBigInteger('id_keanggotaan');
        $table->unsignedBigInteger('id_periode_penilaian');
        $table->string('status');
    });
    Schema::create('periode_penilaian', function (Blueprint $table): void {
        $table->id('id_periode_penilaian');
        $table->unsignedBigInteger('id_semester');
    });
    Schema::create('semester', function (Blueprint $table): void {
        $table->id('id_semester');
        $table->unsignedBigInteger('id_tahun_ajaran');
    });
    Schema::create('kelas', function (Blueprint $table): void {
        $table->id('id_kelas');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->string('nama_kelas');
    });
    Schema::create('tahun_ajaran', function (Blueprint $table): void {
        $table->id('id_tahun_ajaran');
        $table->string('nama_tahun_ajaran');
    });

    DB::table('keanggotaan_kelas')->insert([
        ['id_keanggotaan' => 101, 'id_kelas' => 5, 'id_semester' => 3, 'status' => 'aktif'],
        ['id_keanggotaan' => 102, 'id_kelas' => 6, 'id_semester' => 3, 'status' => 'aktif'],
        ['id_keanggotaan' => 103, 'id_kelas' => 7, 'id_semester' => 3, 'status' => 'aktif'],
    ]);
    DB::table('rapor')->insert([
        ['id_rapor' => 201, 'id_keanggotaan' => 101, 'id_periode_penilaian' => 7, 'status' => 'diajukan'],
        ['id_rapor' => 202, 'id_keanggotaan' => 102, 'id_periode_penilaian' => 7, 'status' => 'diajukan'],
        ['id_rapor' => 203, 'id_keanggotaan' => 103, 'id_periode_penilaian' => 7, 'status' => 'final'],
    ]);
    DB::table('periode_penilaian')->insert(['id_periode_penilaian' => 7, 'id_semester' => 3]);
    DB::table('semester')->insert(['id_semester' => 3, 'id_tahun_ajaran' => 1]);
    DB::table('kelas')->insert([
        ['id_kelas' => 5, 'id_tahun_ajaran' => 1, 'nama_kelas' => 'X IPA 1'],
        ['id_kelas' => 6, 'id_tahun_ajaran' => 1, 'nama_kelas' => 'X IPA 2'],
        ['id_kelas' => 7, 'id_tahun_ajaran' => 1, 'nama_kelas' => 'X IPA 3'],
    ]);
    DB::table('tahun_ajaran')->insert(['id_tahun_ajaran' => 1, 'nama_tahun_ajaran' => '2026/2027']);

    $kepsek = createRaporLifecycleUser('kepsek', 'kepsek-sahkan-semua', 'Sandi-Benar-123');
    $service = $this->mock(RaporLifecycleService::class);
    $service->shouldReceive('approveBatch')
        ->once()
        ->with([5, 6], 7, (int) $kepsek->id_pengguna)
        ->andReturn([
            ['class_id' => 5, 'success' => true, 'count' => 1, 'exception' => null],
            ['class_id' => 6, 'success' => true, 'count' => 1, 'exception' => null],
        ]);

    $response = $this->from(route('kepsek.rapor.alur'))
        ->withSession(raporWorkflowSession($kepsek, 'kepsek'))
        ->post(route('kepsek.rapor.sahkan'), [
            'id_periode' => 7,
            'sahkan_semua' => 1,
        ]);

    $response->assertRedirect(route('kepsek.rapor.alur', ['id_periode' => 7]));
    expect(session('approval_results'))->toHaveCount(2);
});

it('keeps students out of the lifecycle actions and out of the principal workflow page', function (): void {
    $siswa = createRaporLifecycleUser('siswa', 'siswa-alur-rapor');

    $this->withSession(raporWorkflowSession($siswa, 'siswa'))
        ->get(route('kepsek.rapor.alur'))
        ->assertNotFound();

    $this->withSession(raporWorkflowSession($siswa, 'siswa'))
        ->post(route('kepsek.rapor.sahkan'), [
            'id_periode' => 7,
            'id_kelas' => [5],
            'password' => 'apa-saja',
        ])
        ->assertNotFound();
});
