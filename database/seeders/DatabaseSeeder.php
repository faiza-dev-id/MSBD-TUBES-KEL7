<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            ReferensiDataSeeder::class,
            WilayahSeeder::class,
            MasterPenilaianSeeder::class,
            DemoDataSeeder::class,
            DemoRoleAccountsSeeder::class,
            DemoAkademikSeeder::class,
            DemoRaporSeeder::class,
        ]);
    }
}
