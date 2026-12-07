<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoSiswaRaporSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Persiapan siswa rapor demo hanya boleh dijalankan pada PostgreSQL environment local.');
        }

        $identity = DB::selectOne('SELECT current_user AS username');
        if (! in_array($identity->username, ['app_owner', 'postgres'], true)) {
            throw new RuntimeException('Persiapan siswa rapor demo memerlukan koneksi pemilik yang berwenang.');
        }

        DB::transaction(function (): void {
            app(DemoAkademikSeeder::class)->seedRaporTargetOnly();
            app(DemoRoleAccountsSeeder::class)->seedDemoRaporPpdbProfile();
            app(DemoRaporSeeder::class)->run();
        });
    }
}
