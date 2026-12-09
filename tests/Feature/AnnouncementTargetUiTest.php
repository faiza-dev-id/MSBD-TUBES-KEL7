<?php

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

it('marks all announcement audiences for synchronized selection', function () {
    $this->withoutVite();

    $html = view('pengumuman.index', [
        'announcements' => new Collection(),
        'manager' => true,
        'arsip' => false,
        'editing' => null,
        'selectedRoleIds' => [],
        'selectedClassIds' => [],
        'roles' => collect([
            (object) ['id_role' => 1, 'nama_role' => 'admin'],
            (object) ['id_role' => 2, 'nama_role' => 'guru_mapel'],
        ]),
        'classes' => collect([
            (object) ['id_kelas' => 1, 'nama_kelas' => 'X MIA 1'],
        ]),
    ])->render();

    expect($html)
        ->toContain('data-announcement-target-form')
        ->toContain('data-announcement-role-target')
        ->toContain('data-announcement-class-target')
        ->toContain('data-announcement-all-targets');
});

it('renders the existing announcement edit form and protects its routes with the management permission', function () {
    $this->withoutVite();

    $announcement = (object) [
        'id_pengumuman' => 7,
        'judul' => 'Pengumuman lama',
        'isi' => 'Isi pengumuman lama',
        'status' => 'tayang',
        'target_semua' => false,
        'mulai_tayang' => '2026-12-01 10:00:00',
        'akhir_tayang' => null,
    ];

    $html = view('pengumuman.index', [
        'announcements' => new Collection([$announcement]),
        'manager' => true,
        'arsip' => false,
        'editing' => $announcement,
        'selectedRoleIds' => ['2'],
        'selectedClassIds' => [],
        'roles' => collect([
            (object) ['id_role' => 2, 'nama_role' => 'guru_mapel'],
        ]),
        'classes' => collect(),
    ])->render();

    $editRoute = Route::getRoutes()->getByName('pengumuman.edit');
    $updateRoute = Route::getRoutes()->getByName('pengumuman.update');

    expect($html)
        ->toContain('Ubah pengumuman')
        ->toContain('name="_method" value="PUT"')
        ->toContain('Pengumuman lama')
        ->toContain('value="2" data-announcement-role-target checked')
        ->toContain(route('pengumuman.edit', ['id' => 7, 'arsip' => 0]))
        ->and($editRoute->gatherMiddleware())->toContain('permission:pengumuman.kelola')
        ->and($updateRoute->gatherMiddleware())->toContain('permission:pengumuman.kelola');
});
