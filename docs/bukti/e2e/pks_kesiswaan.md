# R4 — PKS Kesiswaan

**Status: PARTIAL / FAIL.** Route smoke lulus, tetapi simpan prestasi menghasilkan HTTP 500 pada database klon.

## Lingkungan dan isolasi

- Database target: `msbd_scratch_e2e_rerun_20261208_1510`; `e2e-runtime-check.php` mengonfirmasi `current_database` sama dengan target dan `storage_path` mengarah ke cloned storage.
- Server PHP 8.4.12 berjalan pada `127.0.0.1:8081`; semua browser request menggunakan database dan storage klon.
- GET `/masuk` awalnya memberi HTTP 503 karena file maintenance tersalin pada cloned storage. Hanya `framework/maintenance.php` dan `framework/down` di cloned storage yang dihapus; setelah itu GET `/masuk` memberi HTTP 200. Storage utama tidak disentuh.
- Playwright 1.65.2 dijalankan dari direktori sementara session-state; tidak mengubah manifest proyek.

## Browser dan route smoke

Satu run baca-saja berakhir **exit 0**: login `demo_pks_kesiswaan` mendapat redirect 302 ke `/kesiswaan`; dashboard, koreksi absensi, ekstrakurikuler, prestasi, mutasi, kartu, dan pengumuman semuanya HTTP 200 dengan penanda konten yang sesuai. Templat impor nilai ekskul menghasilkan HTTP 200 `text/csv`.

- Koreksi absensi menampilkan 1 form data; tidak disimpan agar tidak menambah perubahan/audit tanpa perlu.
- Form prestasi memiliki 33 pilihan siswa aktif.
- Rekomendasi mutasi dan keputusan cetak ulang masing-masing memiliki 0 pengajuan menunggu, jadi alur keputusan tidak dapat diuji.
- Run route smoke: [`pks-kesiswaan-browser-pass.txt`](./pks-kesiswaan-browser-pass.txt).

## Kegagalan simpan prestasi

Satu submit data uji fiktif untuk membuat prestasi gagal: **exit 1, HTTP 500, SQLSTATE `42501`**, `permission denied for table keanggotaan_kelas`. Tidak ada prestasi yang dibuat karena kegagalan terjadi pada pemeriksaan keanggotaan sebelum insert. Bukti run dan pemeriksaan privilege: [`pks-kesiswaan-browser-result.txt`](./pks-kesiswaan-browser-result.txt), [`pks-kesiswaan-membership-privilege.txt`](./pks-kesiswaan-membership-privilege.txt).

Akar masalah terverifikasi: `role_pks_kesiswaan` hanya memiliki SELECT tingkat kolom untuk `id_keanggotaan`, `id_siswa`, `id_kelas`, `id_semester`, dan `status`; `has_table_privilege(..., 'SELECT')` bernilai false. GET daftar prestasi memilih kolom tertentu sehingga berhasil. `storeAchievement()` memakai Query Builder `exists()`, yang menghasilkan `SELECT *` pada subquery dan memerlukan SELECT tingkat tabel. Perbaikan minimal yang menjaga least privilege ialah membaca `id_keanggotaan` secara eksplisit dengan `first(['id_keanggotaan'])` atau `value('id_keanggotaan')`, lalu menambah tes regresi. Belum diterapkan; tidak ada grant baru atau perubahan kode produksi pada sesi ini.

## Belum terverifikasi

Belum diuji: simpan koreksi absensi; tambah/ubah/nonaktifkan kegiatan; impor nilai selain unduh templat; CRUD prestasi (terhenti pada create); keputusan rekomendasi mutasi dan cetak ulang (tidak ada antrean); serta CRUD pengumuman. Visual/screenshot tidak diverifikasi. Detail submit gagal disimpan agar akar masalah tidak tertutup oleh retry.
