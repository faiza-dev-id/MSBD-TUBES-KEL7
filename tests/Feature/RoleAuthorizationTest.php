<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureRole;
use App\Models\Pengguna;
use App\Services\DashboardService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(function (): void {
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

    if (! Schema::hasTable('pengguna_role')) {
        Schema::create('pengguna_role', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_pengguna');
            $table->unsignedBigInteger('id_role');
            $table->string('sumber');
            $table->timestamp('dibuat_pada')->nullable();
            $table->primary(['id_pengguna', 'id_role']);
        });
    }

    if (! Schema::hasTable('hak_akses')) {
        Schema::create('hak_akses', function (Blueprint $table): void {
            $table->id('id_hak_akses');
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('modul');
        });
    }

    if (! Schema::hasTable('role_hak_akses')) {
        Schema::create('role_hak_akses', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_role');
            $table->unsignedBigInteger('id_hak_akses');
            $table->primary(['id_role', 'id_hak_akses']);
        });
    }

    if (! Schema::hasTable('pengaturan_sistem')) {
        Schema::create('pengaturan_sistem', function (Blueprint $table): void {
            $table->id('id_pengaturan');
            $table->string('kunci')->unique();
            $table->text('nilai')->nullable();
            $table->text('deskripsi')->nullable();
            $table->unsignedBigInteger('id_pengguna_pengubah')->nullable();
            $table->timestamp('tgl_diubah')->nullable();
        });
    }

    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
});

function createRoleAuthorizationUser(array $roleCodes, string $username): Pengguna
{
    $roleIds = DB::table('role')->whereIn('nama_role', $roleCodes)->pluck('id_role', 'nama_role');
    $primaryRole = $roleCodes[0];
    $userId = DB::table('pengguna')->insertGetId([
        'id_role' => $roleIds[$primaryRole],
        'username' => $username,
        'password_hash' => 'unused',
        'is_aktif' => true,
    ]);

    foreach ($roleCodes as $roleCode) {
        DB::table('pengguna_role')->insert([
            'id_pengguna' => $userId,
            'id_role' => $roleIds[$roleCode],
            'sumber' => 'manual',
        ]);
    }

    return Pengguna::with(['role', 'roles'])->findOrFail($userId);
}

it('seeds exactly the role-permission matrix from one authoritative map', function (): void {
    $matrix = PermissionSeeder::matrix();
    $actual = DB::table('role_hak_akses as rha')
        ->join('role as r', 'r.id_role', '=', 'rha.id_role')
        ->join('hak_akses as ha', 'ha.id_hak_akses', '=', 'rha.id_hak_akses')
        ->orderBy('ha.kode')
        ->orderBy('r.nama_role')
        ->get(['ha.kode', 'r.nama_role'])
        ->map(fn (object $row): string => $row->kode.'='.$row->nama_role)
        ->all();
    $expected = [];

    foreach ($matrix as $code => $permission) {
        foreach ($permission['roles'] as $role) {
            $expected[] = $code.'='.$role;
        }
    }

    sort($expected);

    expect($actual)->toBe($expected)
        ->and(DB::table('hak_akses')->count())->toBe(count($matrix));
});

it('uses only permission codes defined by the authoritative matrix in route middleware', function (): void {
    $definedCodes = array_keys(PermissionSeeder::matrix());
    $routeCodes = collect(Route::getRoutes())
        ->flatMap(fn ($route) => collect($route->middleware())
            ->filter(fn (string $middleware): bool => str_starts_with($middleware, 'permission:'))
            ->map(fn (string $middleware): string => substr($middleware, 11)))
        ->unique()
        ->values();

    expect($routeCodes->diff($definedCodes)->all())->toBeEmpty();
});

it('checks permissions for the active role instead of the legacy primary role', function (): void {
    $user = createRoleAuthorizationUser(['kepsek', 'guru_mapel'], 'multi-role-permission-test');

    session(['role_aktif' => 'kepsek']);
    expect($user->hasPermission('audit.lihat'))->toBeTrue()
        ->and($user->hasPermission('absensi.isi_sesi'))->toBeFalse();

    session(['role_aktif' => 'guru_mapel']);
    expect($user->hasPermission('absensi.isi_sesi'))->toBeTrue()
        ->and($user->hasPermission('audit.lihat'))->toBeFalse();
});

it('does not restore a legacy primary role that is absent from role assignments', function (): void {
    $user = createRoleAuthorizationUser(['kepsek', 'tu'], 'removed-primary-role-test');
    DB::table('pengguna_role')
        ->where('id_pengguna', $user->id_pengguna)
        ->where('id_role', $user->id_role)
        ->delete();
    $user->unsetRelation('roles');

    session(['role_aktif' => 'kepsek']);
    expect($user->roleCodes())->toBe(['tu'])
        ->and($user->hasRole('kepsek'))->toBeFalse()
        ->and($user->hasPermission('audit.lihat'))->toBeFalse()
        ->and($user->hasPermissionForRole('audit.lihat', 'kepsek'))->toBeFalse();
});

it('automatically selects an assigned role allowed by the requested page', function (): void {
    $user = createRoleAuthorizationUser(['kepsek', 'tu'], 'multi-role-route-test');
    expect($user->roleCodes())->toBe(['kepsek', 'tu']);
    Route::get('/__p2_role_auto_select', fn (Request $request) => response($request->session()->get('role_aktif')))
        ->middleware(['web', 'role:tu']);

    $response = $this->withSession([
        'id_pengguna' => $user->id_pengguna,
        'username' => $user->username,
        'role' => 'kepsek',
        'role_aktif' => 'kepsek',
    ])->get('/__p2_role_auto_select');

    $response->assertOk()->assertSeeText('tu');
});

it('rejects a page role the user does not hold and switches only to assigned roles', function (): void {
    $user = createRoleAuthorizationUser(['siswa'], 'single-role-route-test');
    Route::get('/__p2_role_denied', fn () => response()->noContent())->middleware(['web', 'role:tu']);

    $this->withSession([
        'id_pengguna' => $user->id_pengguna,
        'username' => $user->username,
        'role' => 'siswa',
        'role_aktif' => 'siswa',
    ])->get('/__p2_role_denied')->assertNotFound();

    $multiRoleUser = createRoleAuthorizationUser(['kepsek', 'guru_mapel'], 'multi-role-switch-test');
    $this->withSession([
        'id_pengguna' => $multiRoleUser->id_pengguna,
        'username' => $multiRoleUser->username,
        'role' => 'kepsek',
        'role_aktif' => 'kepsek',
    ])->post(route('role.switch'), ['role_aktif' => 'guru_mapel'])
        ->assertRedirect(route('guru.dashboard'))
        ->assertSessionHas('role_aktif', 'guru_mapel');

    $this->withSession([
        'id_pengguna' => $multiRoleUser->id_pengguna,
        'username' => $multiRoleUser->username,
        'role' => 'kepsek',
        'role_aktif' => 'kepsek',
    ])->post(route('role.switch'), ['role_aktif' => 'admin'])->assertNotFound();
});

it('invalidates the session and prevents protected access after logout', function (): void {
    $user = createRoleAuthorizationUser(['kepsek'], 'logout-session-test');

    $response = $this->withSession([
        'id_pengguna' => $user->id_pengguna,
        'username' => $user->username,
        'role' => 'kepsek',
        'role_aktif' => 'kepsek',
    ])->post(route('logout'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Kamu berhasil keluar.')
        ->assertSessionMissing('id_pengguna')
        ->assertHeader('Pragma', 'no-cache')
        ->assertHeader('Expires', '0');

    $cacheControl = (string) $response->headers->get('Cache-Control');
    $this->assertStringContainsString('no-store', $cacheControl);
    $this->assertStringContainsString('no-cache', $cacheControl);
    $this->assertStringContainsString('must-revalidate', $cacheControl);
    $this->assertStringContainsString('max-age=0', $cacheControl);

    $this->get(route('kepsek.dashboard'))->assertNotFound();
});

it('renders a dedicated responsive dashboard for each operational role', function (): void {
    $routes = [
        'admin' => 'admin.dashboard',
        'pks_kurikulum' => 'kurikulum.dashboard',
        'pks_kesiswaan' => 'kesiswaan.dashboard',
        'pks_sarpras' => 'sarpras.dashboard',
        'wali_kelas' => 'wali.dashboard',
        'guru_mapel' => 'guru.dashboard',
    ];

    foreach ($routes as $role => $routeName) {
        $user = createRoleAuthorizationUser([$role], 'dashboard-'.$role);
        $payload = [
            'judul' => 'Dashboard '.str_replace('_', ' ', $role),
            'keterangan' => 'Ringkasan uji dashboard.',
            'statistik' => [[
                'label' => 'Metrik',
                'nilai' => 1,
                'keterangan' => 'Uji tampilan',
                'ikon' => 'home',
                'warna' => 'blue',
            ]],
            'bagian' => [[
                'judul' => 'Progres nilai',
                'baris' => [
                    [
                        'judul' => 'X MIA 2 · PJOK',
                        'keterangan' => '1/1 nilai · Guru: Guru Contoh',
                        'badge' => '100.0%',
                        'url' => '/legger',
                    ],
                    [
                        'judul' => 'X MIA 2 · Seni Musik',
                        'keterangan' => '1/1 nilai · Guru: Guru Contoh',
                        'badge' => '100.0%',
                        'url' => '/legger',
                    ],
                ],
            ]],
            'tautan' => [
                [
                    'judul' => 'Buka dashboard utama',
                    'keterangan' => 'Aksi utama yang tersedia.',
                    'rute' => 'role.dashboard',
                    'ikon' => 'arrow',
                ],
                [
                    'judul' => 'Aksi rute tidak tersedia',
                    'keterangan' => 'Rute uji tidak terdaftar.',
                    'rute' => 'dashboard.rute.tidak.ada',
                    'ikon' => 'arrow',
                ],
            ],
            'pengumuman' => collect(),
        ];

        $this->mock(DashboardService::class)
            ->shouldReceive('untukRole')
            ->once()
            ->with($role, (int) $user->id_pengguna)
            ->andReturn($payload);

        $this->withSession([
            'id_pengguna' => $user->id_pengguna,
            'username' => $user->username,
            'role' => $role,
            'role_aktif' => $role,
        ])->get(route($routeName))
            ->assertOk()
            ->assertSeeText($payload['judul'])
            ->assertSeeText('Ringkasan uji dashboard.')
            ->assertSeeText('Buka dashboard utama')
            ->assertSee(route('role.dashboard'))
            ->assertDontSeeText('Aksi rute tidak tersedia')
            ->assertSee('data-latar-foto', false)
            ->assertSee('images/sekolah.jpeg', false)
            ->assertSee('grid-cols-1', false)
            ->assertSee('grid-cols-[minmax(0,1fr)_5.5rem_max-content]', false)
            ->assertSee('col-start-2 justify-self-center', false)
            ->assertSee('col-start-3 justify-self-end', false);
    }
});

it('keeps reference and academic class menus with their owning roles', function (): void {
    Route::view('/__role_navigation_test', 'layouts.app')->middleware('web');

    $tu = $this->withoutVite()
        ->withSession(['role_aktif' => 'tu', 'role' => 'tu'])
        ->get('/__role_navigation_test')
        ->assertOk()
        ->assertSeeText('Data Induk Siswa')
        ->assertDontSeeText('Data Referensi')
        ->assertDontSeeText('Daftar Kelas & Wali')
        ->assertDontSeeText('Konfigurasi Akademik')
        ->assertDontSeeText('Kenaikan Kelas');

    $this->withSession(['role_aktif' => 'admin', 'role' => 'admin'])
        ->get('/__role_navigation_test')
        ->assertOk()
        ->assertSeeText('Data Referensi');

    $this->withSession(['role_aktif' => 'pks_kurikulum', 'role' => 'pks_kurikulum'])
        ->get('/__role_navigation_test')
        ->assertOk()
        ->assertSeeText('Daftar Kelas & Wali')
        ->assertSeeText('Kenaikan Kelas');

    $tu->assertDontSee(route('admin.referensi'), false);
});

it('denies TU direct access to reference and academic management routes', function (): void {
    $user = createRoleAuthorizationUser(['tu'], 'tu-out-of-scope-routes');
    $session = [
        'id_pengguna' => $user->id_pengguna,
        'username' => $user->username,
        'role' => 'tu',
        'role_aktif' => 'tu',
    ];

    $this->withSession($session)
        ->get(route('admin.referensi'))
        ->assertNotFound();
    $this->withSession($session)
        ->get(route('akademik.kelas'))
        ->assertNotFound();
});

it('allows only TU to open document identity settings while Admin keeps technical settings', function (): void {
    foreach (array_keys(config('sekolah.role_database')) as $roleCode) {
        $user = createRoleAuthorizationUser([$roleCode], 'identitas-'.$roleCode);
        $session = [
            'id_pengguna' => $user->id_pengguna,
            'username' => $user->username,
            'role' => $roleCode,
            'role_aktif' => $roleCode,
        ];

        $response = $this->withSession($session)->get(route('tu.identitas-dokumen'));
        if ($roleCode === 'tu') {
            $response->assertOk()->assertSeeText('Pratinjau penempatan pada rapor');
        } else {
            $response->assertNotFound();
        }
    }

    $admin = createRoleAuthorizationUser(['admin'], 'admin-technical-settings');
    $this->withSession([
        'id_pengguna' => $admin->id_pengguna,
        'username' => $admin->username,
        'role' => 'admin',
        'role_aktif' => 'admin',
    ])->get(route('admin.pengaturan'))
        ->assertOk()
        ->assertDontSee('Cap sekolah')
        ->assertDontSee('Nama sekolah pada dokumen');

    $tu = createRoleAuthorizationUser(['tu'], 'tu-invalid-cap-upload');
    $this->withSession([
        'id_pengguna' => $tu->id_pengguna,
        'username' => $tu->username,
        'role' => 'tu',
        'role_aktif' => 'tu',
    ])->put(route('tu.identitas-dokumen.simpan'), [
        'sekolah_nama' => 'Nama Fiktif',
        'sekolah_alamat' => 'Alamat Fiktif',
        'sekolah_kota_ttd' => 'Medan',
        'cap' => UploadedFile::fake()->createWithContent('cap.png', 'bukan PNG'),
    ])->assertSessionHasErrors('cap');
});

it('evaluates every route role and permission middleware against all nine roles', function (): void {
    $roleCodes = array_keys(config('sekolah.role_database'));
    $users = [];

    foreach ($roleCodes as $roleCode) {
        $users[$roleCode] = createRoleAuthorizationUser([$roleCode], 'matrix-'.$roleCode);
    }

    $routeCases = collect(Route::getRoutes())->map(function ($route): array {
        $roleChecks = [];
        $permissionChecks = [];

        foreach ($route->middleware() as $middleware) {
            if (str_starts_with($middleware, 'role:')) {
                $roleChecks[] = explode(',', substr($middleware, 5));
            } elseif (str_starts_with($middleware, 'permission:')) {
                $permissionChecks[] = substr($middleware, 11);
            }
        }

        return [$route, $roleChecks, $permissionChecks];
    })->filter(fn (array $case): bool => $case[1] !== [] || $case[2] !== []);

    expect($routeCases)->not->toBeEmpty();

    $permissions = PermissionSeeder::matrix();

    foreach ($routeCases as [$route, $roleChecks, $permissionChecks]) {
        foreach ($roleCodes as $roleCode) {
            $expected = collect($roleChecks)->every(
                fn (array $allowed): bool => in_array($roleCode, $allowed, true)
            );
            foreach ($permissionChecks as $permissionCode) {
                $expected = $expected
                    && isset($permissions[$permissionCode])
                    && in_array($roleCode, $permissions[$permissionCode]['roles'], true);
            }

            $user = $users[$roleCode];
            $request = Request::create('/'.ltrim($route->uri(), '/'), 'GET');
            $request->setLaravelSession(app('session')->driver());
            $request->session()->replace([
                'id_pengguna' => $user->id_pengguna,
                'username' => $user->username,
                'role' => $roleCode,
                'role_aktif' => $roleCode,
            ]);
            $request->setUserResolver(static fn () => $user);
            $response = null;
            $deniedStatus = null;

            try {
                foreach ($roleChecks as $allowedRoles) {
                    $response = app(EnsureRole::class)->handle(
                        $request,
                        static fn () => response('', 204),
                        ...$allowedRoles
                    );
                }

                foreach ($permissionChecks as $permissionCode) {
                    $response = app(CheckPermission::class)->handle(
                        $request,
                        static fn () => response('', 204),
                        $permissionCode
                    );
                }
            } catch (NotFoundHttpException) {
                $deniedStatus = 404;
            }

            $actualStatus = $deniedStatus ?? $response?->getStatusCode() ?? 500;

            expect($expected
                ? $actualStatus === 204
                : in_array($actualStatus, [403, 404], true)
            )->toBeTrue("Unexpected authorization result for {$route->uri()} with {$roleCode}: {$actualStatus}");
        }
    }
});

it('renders admin dashboard service status, quick navigation icons, and backup metadata cleanly', function (): void {
    if (! Schema::hasTable('log_login')) {
        Schema::create('log_login', function (Blueprint $table): void {
            $table->id('id_log_login');
            $table->unsignedBigInteger('id_pengguna')->nullable();
            $table->string('username_dicoba')->nullable();
            $table->boolean('berhasil')->default(false);
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('waktu')->nullable();
        });
    }

    if (! Schema::hasTable('migrations')) {
        Schema::create('migrations', function (Blueprint $table): void {
            $table->id();
            $table->string('migration');
            $table->integer('batch');
        });
    }

    DB::table('migrations')->insert([
        'migration' => '2026_12_29_000014_map_revoked_cards_to_cancelled_verification',
        'batch' => 1,
    ]);

    $admin = createRoleAuthorizationUser(['admin'], 'admin-ui-check');
    $session = [
        'id_pengguna' => $admin->id_pengguna,
        'username' => $admin->username,
        'role' => 'admin',
        'role_aktif' => 'admin',
    ];

    Storage::fake('private');

    $this->withSession($session)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSeeText('Siap (scripts/backup.ps1)')
        ->assertSeeText('Dikelola langsung oleh Admin: pengaturan ulang sandi pengguna dilakukan langsung melalui menu Kelola Pengguna dan Reset Sandi Akun dengan pencatatan ke jejak audit.')
        ->assertSeeText('Aktif (Rate Limiting): pembatasan percobaan login gagal diterapkan otomatis berbasis cache untuk mencegah serangan brute-force.')
        ->assertDontSeeText('Belum tersedia:')
        ->assertDontSee('<circle cx="12" cy="12" r="3"/></svg>', false)
        ->assertSee('<polyline points="9 14 11 16 15 12"/></svg>', false);

    Storage::disk('private')->put('backups/latest.json', json_encode([
        'status' => 'sukses',
        'completed_at' => '2026-12-09T22:17:35+07:00',
        'size_bytes' => 1073106,
        'database' => 'msbd_tubes_kel7',
        'file' => 'msbd_msbd_tubes_kel7_20261209_221735.dump',
    ], JSON_THROW_ON_ERROR));

    $this->withSession($session)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSeeText('SUKSES · 09 Des 2026 22:17 · 1.0 MB')
        ->assertSeeText('Metadata dari skrip backup');
});
