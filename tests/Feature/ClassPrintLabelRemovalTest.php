<?php

namespace Tests\Feature;

use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ClassPrintLabelRemovalTest extends TestCase
{
    public function test_print_label_route_and_permission_are_removed(): void
    {
        $this->assertFalse(Route::has('tu.kelas-nama-cetak'));
        $this->assertFalse(Route::has('tu.kelas-nama-cetak.simpan'));
        $this->assertArrayNotHasKey('kelas.nama_cetak.kelola', PermissionSeeder::matrix());
    }
}
