<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connectionName = config('database.default');
        $connectionConfig = config("database.connections.{$connectionName}");

        if (
            ! is_array($connectionConfig)
            || ($connectionConfig['driver'] ?? null) !== 'sqlite'
            || ($connectionConfig['database'] ?? null) !== ':memory:'
        ) {
            throw new RuntimeException('Tests may only use SQLite :memory:.');
        }

        $connection = DB::connection();

        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Tests may only use SQLite :memory:.');
        }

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
    }
}
