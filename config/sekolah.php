<?php

// Identitas sekolah. Ganti di sini, semua halaman ikut berubah.
return [
    'nama' => 'SMA Methodist 2 Medan',
    'singkat' => 'SMA Methodist 2',
    'kota' => 'Medan',
    'nama_dokumen' => 'SMA SWASTA METHODIST - 2',
    'alamat_dokumen' => 'JALAN M. H. THAMRIN NO. 96 MEDAN',
    'sistem' => 'Data Siswa & PPDB',
    'logo' => 'images/logo.png', // PNG transparan, letakkan di public/images/logo.png
    'akreditasi' => 'A',
    'npsn' => '10210903',

    // Role yang boleh mengganti sandi sendiri; reset akun diatur lewat hak akses.
    'role_ganti_sandi_sendiri' => ['siswa', 'wali_kelas', 'tu', 'kepsek'],
    'role_ganti_sandi' => ['admin', 'tu'],

    'role_database' => [
        'admin' => 'role_admin',
        'kepsek' => 'role_kepsek',
        'pks_kurikulum' => 'role_pks_kurikulum',
        'pks_kesiswaan' => 'role_pks_kesiswaan',
        'pks_sarpras' => 'role_pks_sarpras',
        'tu' => 'role_tu',
        'wali_kelas' => 'role_wali_kelas',
        'guru_mapel' => 'role_guru_mapel',
        'siswa' => 'role_siswa',
    ],
];
