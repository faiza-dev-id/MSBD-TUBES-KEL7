<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('db:cek-role', function () {
    if (! app()->environment('local')) {
        $this->error('Perintah db:cek-role hanya tersedia di lingkungan local.');

        return 1;
    }

    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->error('Driver default database bukan PostgreSQL. Perintah db:cek-role memerlukan pgsql.');

        return 1;
    }

    $roleConnections = [
        'pgsql_siswa' => 'role_siswa',
        'pgsql_tu' => 'role_tu',
        'pgsql_kepsek' => 'role_kepsek',
        'pgsql_wali_kelas' => 'role_wali_kelas',
        'pgsql_admin' => 'role_admin',
        'pgsql_pks_kurikulum' => 'role_pks_kurikulum',
        'pgsql_pks_kesiswaan' => 'role_pks_kesiswaan',
        'pgsql_pks_sarpras' => 'role_pks_sarpras',
        'pgsql_guru_mapel' => 'role_guru_mapel',
    ];
    $requiredConnections = ['pgsql', 'pgsql_login', 'pgsql_owner', ...array_keys($roleConnections)];
    $missing = [];

    foreach ($requiredConnections as $connectionName) {
        if (config("database.connections.{$connectionName}.driver") !== 'pgsql') {
            $missing[] = $connectionName;
        }
    }

    if ($missing !== []) {
        $this->error('Koneksi PostgreSQL belum terdefinisi dengan driver pgsql: '.implode(', ', $missing));

        return 1;
    }

    $probes = [
        'pgsql' => ['allowed' => 'public.pengguna', 'denied' => 'public.log_audit'],
        'pgsql_login' => ['allowed' => 'public.pengguna', 'denied' => 'public.log_audit'],
        'pgsql_owner' => ['allowed' => 'public.pengguna', 'denied' => null],
        'pgsql_siswa' => ['allowed' => 'public.siswa', 'denied' => 'public.log_audit'],
        'pgsql_tu' => ['allowed' => 'public.siswa', 'denied' => 'public.detail_pengajuan'],
        'pgsql_kepsek' => ['allowed' => 'public.log_audit', 'denied' => 'public.alamat_siswa'],
        'pgsql_wali_kelas' => ['allowed' => 'public.pengajuan_perubahan', 'denied' => 'public.alamat_siswa'],
        'pgsql_admin' => ['allowed' => 'public.pengguna', 'denied' => 'public.alamat_siswa'],
        'pgsql_pks_kurikulum' => ['allowed' => 'public.semester', 'denied' => 'public.log_audit'],
        'pgsql_pks_kesiswaan' => ['allowed' => 'public.sesi_absensi', 'denied' => 'public.rapor'],
        'pgsql_pks_sarpras' => ['allowed' => 'public.jadwal_pelajaran', 'denied' => 'public.rapor'],
        'pgsql_guru_mapel' => ['allowed' => 'public.sesi_absensi', 'denied' => 'public.log_audit'],
    ];

    $rows = [];
    $allPassed = true;

    foreach ($requiredConnections as $connectionName) {
        $connection = DB::connection($connectionName);
        $expectedDatabase = (string) config("database.connections.{$connectionName}.database");
        $targetRole = $roleConnections[$connectionName] ?? null;
        $roleSet = false;

        try {
            if ($targetRole !== null) {
                $connection->statement("SET ROLE {$targetRole}");
                $roleSet = true;
            }

            $roleState = $connection->selectOne(
                'SELECT current_user AS current_user, current_database() AS current_database,
                        r.rolsuper, r.rolcanlogin, r.rolbypassrls
                 FROM pg_roles AS r WHERE r.rolname = current_user'
            );
            $probe = $probes[$connectionName];
            $allowed = $connection->selectOne(
                'SELECT has_any_column_privilege(current_user, ?, \'SELECT\') AS allowed',
                [$probe['allowed']]
            );
            $denied = $probe['denied'] === null
                ? (object) ['denied' => false]
                : $connection->selectOne(
                    'SELECT has_any_column_privilege(current_user, ?, \'SELECT\') AS denied',
                    [$probe['denied']]
                );

            $databaseMatches = $roleState->current_database === $expectedDatabase;
            $roleMatches = $targetRole === null || $roleState->current_user === $targetRole;
            $leastPrivilege = ! $roleState->rolsuper && ! $roleState->rolbypassrls;
            $loginModeMatches = ! in_array($connectionName, [
                'pgsql_admin',
                'pgsql_pks_kurikulum',
                'pgsql_pks_kesiswaan',
                'pgsql_pks_sarpras',
                'pgsql_guru_mapel',
            ], true) || ! $roleState->rolcanlogin;
            $probePassed = (bool) $allowed->allowed && ! (bool) $denied->denied;
            $passed = $databaseMatches && $roleMatches && $leastPrivilege && $loginModeMatches && $probePassed;
            $allPassed = $allPassed && $passed;

            $rows[] = [
                'koneksi' => $connectionName,
                'current_user' => $roleState->current_user,
                'database' => $roleState->current_database,
                'rolsuper' => $roleState->rolsuper ? 'true' : 'false',
                'rolcanlogin' => $roleState->rolcanlogin ? 'true' : 'false',
                'bypassrls' => $roleState->rolbypassrls ? 'true' : 'false',
                'probe_izinkan' => $allowed->allowed ? 'YA' : 'TIDAK',
                'probe_tolak' => $denied->denied ? 'TIDAK' : 'YA',
                'status' => $passed ? 'PASS' : 'FAIL',
            ];
        } catch (Throwable $exception) {
            $this->error('Koneksi '.$connectionName.' gagal: '.$exception->getMessage());
            $allPassed = false;
            $rows[] = [
                'koneksi' => $connectionName,
                'current_user' => '-',
                'database' => '-',
                'rolsuper' => '-',
                'rolcanlogin' => '-',
                'bypassrls' => '-',
                'probe_izinkan' => '-',
                'probe_tolak' => '-',
                'status' => 'FAIL',
            ];
        } finally {
            if ($roleSet) {
                $connection->statement('RESET ROLE');
            }
        }
    }

    $this->table(
        ['koneksi', 'current_user', 'database', 'rolsuper', 'rolcanlogin', 'bypassrls', 'probe_izinkan', 'probe_tolak', 'status'],
        $rows
    );

    if ($allPassed) {
        $this->info('Semua koneksi role lolos pemeriksaan role PostgreSQL dan hak akses baca-saja.');

        return 0;
    }

    $this->error('Terdapat koneksi role yang gagal verifikasi.');

    return 1;
})->purpose('Verify PostgreSQL role connections and least-privilege access in local development');

Schedule::command('absensi:refresh-rekap')->hourly();
