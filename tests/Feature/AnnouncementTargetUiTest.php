<?php

use Illuminate\Support\Collection;

it('marks all announcement audiences for synchronized selection', function () {
    $this->withoutVite();

    $html = view('pengumuman.index', [
        'announcements' => new Collection(),
        'manager' => true,
        'arsip' => false,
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
