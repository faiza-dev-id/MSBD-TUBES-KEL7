<?php

namespace Tests\Integration;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresNestedRoleAuthorizationTest extends TestCase
{
    public function test_nested_role_routes_deny_roles_without_membership(): void
    {
        if (getenv('RUN_LIVE_PGSQL_WORKFLOW_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_WORKFLOW_TEST=1 to opt in to the PostgreSQL nested-role test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $connections = array_filter(
            array_keys(config('database.connections')),
            static fn (string $name): bool => str_starts_with($name, 'pgsql')
        );
        foreach ($connections as $name) {
            config(['database.connections.'.$name.'.database' => $databaseName]);
            DB::purge($name);
        }
        config(['database.default' => 'pgsql']);
        DB::setDefaultConnection('pgsql');

        $owner = DB::connection('pgsql_owner');
        $identity = DB::connection('pgsql_login')->selectOne(
            'SELECT current_user AS role_name, current_database() AS database_name'
        );
        $this->assertSame('app_login', $identity->role_name);
        $this->assertSame($databaseName, $identity->database_name);

        $admin = $owner->table('pengguna')->where('username', 'demo_admin')->first(['id_pengguna', 'username']);
        $kepsek = $owner->table('pengguna')->where('username', 'demo_kepsek')->first(['id_pengguna', 'username']);
        $this->assertNotNull($admin);
        $this->assertNotNull($kepsek);

        $adminSession = [
            'id_pengguna' => (int) $admin->id_pengguna,
            'username' => $admin->username,
            'role' => 'admin',
            'role_aktif' => 'admin',
        ];
        $kepsekSession = [
            'id_pengguna' => (int) $kepsek->id_pengguna,
            'username' => $kepsek->username,
            'role' => 'kepsek',
            'role_aktif' => 'kepsek',
        ];

        $this->withSession($adminSession)->get('/kepsek')->assertNotFound();
        $this->withSession($adminSession)->get('/kepsek/mutasi')->assertNotFound();
        $this->withSession($adminSession)->get('/kepsek/tanda-tangan')->assertNotFound();
        $this->withSession($kepsekSession)->get('/kepsek/admin/impor-data-master')->assertNotFound();
        $this->withSession($adminSession)->get('/kepsek/audit')->assertOk();
    }
}
