# Progress Rombak V3

## P0 — Baseline dan pengamanan

**Status: P0 selesai; refaktor P1 selesai dan tervalidasi.** Kesetaraan struktur dan ACL terverifikasi pada ketiga scratch, dengan dua perbedaan `pg_dump` yang dicatat di bawah (komentar kosong schema dan urutan fisik kolom; bukan perbedaan himpunan kolom atau perilaku).

- Branch aktif `rombak-v3`. `docs/SPEC_ROMBAK_V3.md` dibaca penuh dan tidak diubah. Perubahan yang sudah ada sebelum pekerjaan ini pada `database/sql/dcl/02_privileges.sql` dan spesifikasi dipertahankan dan tidak dimasukkan ke commit P0.
- Inspeksi mencakup schema PostgreSQL, 48 migration, DCL, `config/database.php`, middleware, routes, dan tests. `tests/TestCase.php` mengharuskan koneksi default SQLite `:memory:`.
- Inventaris `.env` dilakukan tanpa menampilkan nilai; tidak ada perubahan `.env` atau `.env.example`. Semua variabel yang terdaftar terisi kecuali `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, dan `AWS_BUCKET`, yang kosong.
- Runtime terverifikasi: PHP CLI 8.4.12; PostgreSQL/`psql` 18.6.
- Baseline awal saat layanan DB belum siap: 234 tes, 232 lulus dan 2 error. Setelah DB pulih, baseline final `php artisan test`: **234/234 lulus, 1.389 assertion, exit 0**. Pengujian dijalankan dengan default SQLite `:memory:` dan koneksi PostgreSQL aplikasi diarahkan ke `msbd_scratch_test`; tidak ada suite integrasi PostgreSQL khusus di konfigurasi PHPUnit saat ini.
- Backup penuh dibuat dan divalidasi dengan `pg_restore --list`: `backup/pra-rombak-v3_20261205.dump` (497.943 byte; diabaikan `.gitignore`). Tidak ada operasi tulis oleh agent pada database utama.
- Diagnosis read-only di scratch: `SELECT extname FROM pg_extension` hanya mengembalikan `plpgsql`; `DO $$ BEGIN PERFORM 1; END $$;` berhasil. Tidak ada extension contrib lain yang dibuat. Dua constraint EXCLUDE `daterange`/`numrange` tetap ada dan tervalidasi tanpa `btree_gist`.
- Sesuai pengecualian eksplisit pengguna, baris pembuatan extension dari migration lama dan blok extension/comment dari `database/schema/pgsql-schema.sql` dihapus. File DCL tidak diubah.
- Schema dump adalah checkpoint Laravel dengan migration 1–28 tercatat. Jalur yang didukung untuk fresh adalah `php artisan migrate:fresh --seed --database=pgsql_owner --schema-path=database/schema/pgsql-schema.sql`; schema dump dimuat lebih dulu, lalu 20 migration berikutnya berjalan dan seeder selesai. Restore backup ke `msbd_scratch_upgrade` dilakukan setelah dua entri btree_gist dikeluarkan dari TOC; `php artisan migrate` menghasilkan `Nothing to migrate`.
- `msbd_scratch_fresh`, `msbd_scratch_upgrade`, dan `msbd_scratch_test`: masing-masing **61 tabel, 485 kolom, 458 constraint, 16 routine, 13 view, 28 trigger non-internal**. Ketiganya mencatat 48 migration; `migrate:status` melalui `app_login` melaporkan **48 Ran, 0 Pending**. ACL catalog dan ownership objek sama di ketiganya. Probe hak akses enam role aplikasi pada `msbd_scratch_test` lulus.
- Diff `pg_dump --schema-only --no-acl` setelah menormalkan token `\restrict` acak: fresh dan test identik. Upgrade berbeda dari fresh hanya pada (1) `COMMENT ON SCHEMA public IS ''` di upgrade, dan (2) posisi fisik kolom `dokumen_siswa.is_aktif` sebelum/sesudah kolom `status_verifikasi`. Nama, definisi kolom, constraint, routine, view, trigger, dan hitungan objek sama. Perbedaan ini tidak disembunyikan atau diubah.
- `database/sql/dcl/02_privileges.sql` diaplikasikan apa adanya ke scratch. `psql` menampilkan tiga error tetapi tetap exit 0: sequence `public.failed_jobs_id_seq` dan `public.jobs_id_seq` tidak ada; baris 172 memiliki sintaks `ALTER FUNCTION ... OWNER TO` yang tidak valid. File DCL tidak diubah; rincian perlu ditinjau sebelum memperbaiki DCL.
- Keterbatasan bootstrap: jalur fresh mengandalkan schema dump checkpoint (migration 1–28), bukan menjalankan migration dari nomor 1. Berkas `database/sql/ddl/01_restore_constraints.sql` dan `02_constraint_tambahan.sql` yang dirujuk migration checkpoint tidak diperlukan pada jalur ini karena migration terkait sudah tercatat di dump. Jalur “migrate dari migration pertama” tidak didukung oleh repository saat ini; jangan membuat bootstrap pengganti tanpa spesifikasi.
- Tidak ada kebijakan/izin Windows yang diubah, tidak ada `DROP EXTENSION`, dan tidak ada data sekolah yang ditebak. Commit P0 hanya mencakup perubahan migration/schema dan dokumentasi P0; perubahan DCL serta spesifikasi tidak diikutkan.

## P1 — Refaktor struktur

**Status: selesai secara struktural; tidak ada perubahan skema atau perilaku yang disengaja.**

- `PageController` (54 action) dan `AksiFormController` (23 action) kini dipisah ke controller per modul/role yang relevan (`Publik`, `Siswa`, `Wali`, `Tu`, `Kepsek`, `Kesiswaan`, `Kurikulum`). Seluruh 138 route terdaftar; action route diperbarui tanpa mengubah URL, metode HTTP, nama route, atau middleware.
- Controller lama tetap menjadi adapter kompatibilitas untuk pemanggil lama. Adapter action juga membungkus `Illuminate\Http\Request` menjadi Form Request yang sesuai agar pemanggilan langsung yang sudah ada tetap bekerja.
- 13 validasi form dipindahkan ke Form Request per fitur. Validasi transfer siswa dan upload dokumen Tata Usaha tetap inline karena bergantung pada urutan pemeriksaan sesi dan pemeriksaan skema kolom; alur rapor massal mempertahankan percabangan legacy dan menggunakan Form Request hanya untuk jalur satu siswa.
- Utilitas `ActiveSiakadDataPreparation` dipindahkan byte-identik ke `dev-tools/`; SHA-256 sumber dan tujuan sama (`bacfa5ca2a97897eee46c6a72f4bf39804f04a505f028fb7157e56dd95000b6f`). Import dan registrasi perintah `siakad:prepare-active-data` dilepas. Tes baru memastikan class tidak lagi autoload dan command tidak tersedia.
- Service domain yang sudah ada tetap digunakan (antara lain `PengajuanPerubahanService`, `RaporService`, `PpdbService`, `KenaikanKelasService`, `PengaturanService`, dan `BerkasPreviewService`). Query/persistensi legacy yang masih berada di action atau support trait belum dipindah massal ke service baru agar fase ini tetap berisiko rendah; pemisahan lebih lanjut dilakukan bersama perubahan domain di fase akademik terkait.
- Validasi P1: `php -l` untuk semua controller/request/route yang berubah lulus; Laravel Pint `--test` lulus; `php artisan route:list --json` mencatat **138 route**. Tes terarah: **71/71 lulus, 330 assertion**. Tes penuh final: **235/235 lulus, 1.391 assertion, exit 0** dengan SQLite `:memory:`.
- Satu eksekusi penuh sebelumnya mengalami kegagalan timing pada pesan throttling (899 detik dibanding ekspektasi 900); tes tersebut lulus saat dijalankan sendiri dan eksekusi penuh berikutnya lulus. Tidak ada perubahan pada logika throttling.
- Satu tes penghapusan command/class baru ditambahkan; baseline P0 tetap tercakup. Tidak ada perubahan `.env`, database, migration, atau isi DCL untuk P1.

Fase berikutnya belum dimulai. Jangan mulai P2 sebelum konfirmasi pengguna.
