<?php

use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $connection = DB::connection('pgsql_maintenance');
        $applicationDatabase = DB::connection()->getDatabaseName();

        if ($applicationDatabase !== $connection->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $matrix = PermissionSeeder::matrix();
        $requiredRoles = collect($matrix)
            ->flatMap(fn (array $permission): array => $permission['roles'])
            ->unique();

        $connection->transaction(function () use ($connection, $matrix, $requiredRoles): void {
            foreach (RoleSeeder::definitions() as $name => $description) {
                if ($requiredRoles->contains($name)) {
                    $connection->table('role')->insertOrIgnore([
                        'nama_role' => $name,
                        'deskripsi' => $description,
                    ]);
                }
            }

            $roles = $connection->table('role')->pluck('id_role', 'nama_role');
            $missingRoles = $requiredRoles->diff($roles->keys());

            if ($missingRoles->isNotEmpty()) {
                throw new RuntimeException(
                    'Role berikut tidak tersedia untuk matriks hak akses: '.$missingRoles->implode(', ')
                );
            }

            foreach ($matrix as $code => $permission) {
                $connection->table('hak_akses')->updateOrInsert(
                    ['kode' => $code],
                    [
                        'nama' => $permission['nama'],
                        'modul' => explode('.', $code, 2)[0],
                    ]
                );

                $permissionId = $connection->table('hak_akses')
                    ->where('kode', $code)
                    ->value('id_hak_akses');

                foreach ($permission['roles'] as $role) {
                    $connection->table('role_hak_akses')->insertOrIgnore([
                        'id_role' => $roles[$role],
                        'id_hak_akses' => $permissionId,
                    ]);
                }
            }
        });

        $roles = $connection->table('role')->pluck('id_role', 'nama_role');

        foreach ($roles as $roleId) {
            Cache::forget('pengguna.role_permissions.'.$roleId);
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migrasi matriks hak akses tidak dapat dibalik otomatis karena assignment dapat disesuaikan.'
        );
    }
};
