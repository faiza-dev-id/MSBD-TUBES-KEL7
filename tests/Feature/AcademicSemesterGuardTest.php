<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureRole;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Services\DashboardService;
use App\Services\MasterAkademikService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    foreach (['log_audit', 'vw_sesi_belum_diabsen', 'rapor', 'vw_progres_nilai', 'periode_penilaian', 'semester', 'tahun_ajaran'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('log_audit', function (Blueprint $table): void {
        $table->id('id_log');
        $table->string('nama_tabel');
        $table->string('operasi');
        $table->string('id_data')->nullable();
        $table->json('nilai_lama')->nullable();
        $table->json('nilai_baru')->nullable();
        $table->unsignedBigInteger('id_pengguna_pengubah')->nullable();
        $table->string('username_pengubah')->nullable();
        $table->timestamp('waktu')->nullable();
    });

    Schema::create('tahun_ajaran', function (Blueprint $table): void {
        $table->id('id_tahun_ajaran');
        $table->string('nama_tahun_ajaran');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('is_aktif')->default(false);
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
        $table->string('status');
        $table->unsignedSmallInteger('urutan');
        $table->string('label');
        $table->date('tanggal_akhir_input')->nullable();
    });

    Schema::create('vw_progres_nilai', function (Blueprint $table): void {
        $table->unsignedBigInteger('id_periode_penilaian');
        $table->string('nama_kelas');
        $table->string('nama_mapel');
        $table->string('nama_guru');
        $table->unsignedInteger('terisi');
        $table->unsignedInteger('jumlah_siswa');
        $table->decimal('persen', 5, 2);
    });

    Schema::create('rapor', function (Blueprint $table): void {
        $table->string('status');
    });

    Schema::create('vw_sesi_belum_diabsen', function (Blueprint $table): void {
        $table->date('tanggal');
    });

    DB::table('tahun_ajaran')->insert([
        'id_tahun_ajaran' => 1,
        'nama_tahun_ajaran' => '2026/2027',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2027-06-30',
        'is_aktif' => true,
    ]);

    DB::table('semester')->insert([
        ['id_semester' => 1, 'id_tahun_ajaran' => 1, 'nama_semester' => 'Ganjil', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-31', 'is_aktif' => true],
        ['id_semester' => 2, 'id_tahun_ajaran' => 1, 'nama_semester' => 'Genap', 'tanggal_mulai' => '2027-01-01', 'tanggal_selesai' => '2027-06-30', 'is_aktif' => false],
    ]);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

it('rejects activating a semester before its start date', function (): void {
    Carbon::setTestNow('2026-12-31');

    $year = TahunAjaran::findOrFail(1);
    $semester = Semester::findOrFail(2);

    expect(fn () => app(MasterAkademikService::class)->simpanSemester($year, ['is_aktif' => true], $semester))
        ->toThrow(ValidationException::class, 'Semester belum dimulai.');
});

it('rejects activating a semester after its end date', function (): void {
    Carbon::setTestNow('2027-01-01');

    $year = TahunAjaran::findOrFail(1);
    $semester = Semester::findOrFail(1);

    expect(fn () => app(MasterAkademikService::class)->simpanSemester($year, ['is_aktif' => true], $semester))
        ->toThrow(ValidationException::class, 'Masa semester telah berakhir.');
});

it('activates the semester covering today and deactivates the previous one', function (): void {
    Carbon::setTestNow('2027-01-01');

    $year = TahunAjaran::findOrFail(1);
    $semester = Semester::findOrFail(2);

    app(MasterAkademikService::class)->simpanSemester($year, ['is_aktif' => true], $semester);

    expect((bool) DB::table('semester')->where('id_semester', 1)->value('is_aktif'))->toBeFalse()
        ->and((bool) DB::table('semester')->where('id_semester', 2)->value('is_aktif'))->toBeTrue();
});

it('activates the in-date semester through the PKS Kurikulum dashboard action', function (): void {
    Carbon::setTestNow('2027-01-01');

    $this->withoutMiddleware([EnsureRole::class, CheckPermission::class])
        ->post(route('akademik.semester.aktifkan', 2))
        ->assertRedirect(route('role.dashboard'));

    expect((bool) DB::table('semester')->where('id_semester', 1)->value('is_aktif'))->toBeFalse()
        ->and((bool) DB::table('semester')->where('id_semester', 2)->value('is_aktif'))->toBeTrue();
});

it('shows an activation warning and the in-date next semester on the curriculum dashboard', function (): void {
    Carbon::setTestNow('2027-01-01');

    $dashboard = app(DashboardService::class)->untukRole('pks_kurikulum', 1);

    expect($dashboard['peringatan_semester']['id_semester'])->toBe(2)
        ->and($dashboard['peringatan_semester']['label'])->toBe('Genap 2026/2027');

    view()->share('errors', new ViewErrorBag);
    $this->withoutVite();
    $html = view('role-dashboard', ['dashboard' => $dashboard])->render();

    expect($html)
        ->toContain('Hari ini berada di luar semester aktif')
        ->toContain('Aktifkan semester berikutnya')
        ->toContain(route('akademik.semester.aktifkan', 2));
});
