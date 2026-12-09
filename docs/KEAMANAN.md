# Keamanan PostgreSQL

## Koneksi dan prinsip hak minimum

- Koneksi aplikasi menggunakan role database terpisah; `app_owner` menjalankan perubahan skema, role login aplikasi memiliki privilege minimum, dan koneksi maintenance dibatasi pada operasi administratif.
- Role aplikasi database tidak boleh memiliki `SUPERUSER` atau `BYPASSRLS`. Jalankan `php artisan db:cek-role` pada scratch untuk memverifikasi koneksi dan atribut role.
- `role_siswa`, `role_tu`, `role_kepsek`, dan `role_wali_kelas` memang dikonfigurasi sebagai koneksi login langsung dan dipakai oleh tes lintas-role; `db:cek-role` mengonfirmasi status LOGIN. Role fungsional lain tetap NOLOGIN dan dipakai melalui `app_login` serta `SET ROLE`. Bukti pemeriksaan 12/12 koneksi ada di `docs/bukti/34-db-cek-role-scratch.txt`.
- Jangan menaruh password PostgreSQL, `APP_KEY`, atau nilai rahasia lain dalam dokumentasi, command line, log, maupun commit. Isi `.env` tetap lokal.
- Semua uji penulisan P9 dijalankan pada database dengan nama `msbd_scratch_*`.

## SET ROLE dan row-level security

Middleware memilih role aplikasi yang aktif dan menetapkan konteks transaksi `app.user_id`, `app.username`, dan `app.role`. Policy RLS dan routine membaca konteks tersebut untuk membatasi baris sesuai pengguna/kelas; jangan melewati middleware atau mengandalkan parameter ID dari browser sebagai otorisasi. RLS bergantung pada konteks sesi `app.user_id` yang diisi aplikasi tepercaya: custom setting PostgreSQL bukan bukti identitas dengan sendirinya. Karena itu kredensial database tidak boleh diberikan langsung kepada pengguna akhir, dan setiap koneksi aplikasi harus mengisi konteks dari sesi autentikasi yang sudah diverifikasi.

Halaman rapor siswa hanya membaca snapshot rapor berstatus `dirilis` milik siswa tersebut melalui `fn_konten_kanonik_rapor`. Endpoint PDF rapor menolak role siswa. Role siswa tidak mendapat `SELECT` atas `tanda_tangan_dokumen`, akses `fn_path_dokumen`, atau hak mencatat cetak rapor; policy `cetak_dokumen` hanya mengizinkan pencatatan kartu pelajar milik sendiri.

Verifikasi:

```powershell
php artisan db:cek-role
php artisan test
```

Tes PostgreSQL opt-in berada pada `tests/Integration`. Jalankan hanya setelah `DB_DATABASE` dan semua koneksi role menunjuk ke scratch.

## Hak EXECUTE routine dan batas kepercayaan

Migration hardening dan `database/sql/dcl/02_privileges.sql` mencabut `EXECUTE` dari `PUBLIC` secara umum lalu memberi grant eksplisit sesuai kebutuhan. Pengecualian `PUBLIC` yang tersisa disengaja: 12 helper RLS diperlukan saat policy mengevaluasi kepemilikan/relasi sesi; tiga fungsi verifikasi dokumen, kartu, dan rapor diperlukan untuk pemeriksaan QR publik tanpa login dan mengembalikan hasil verifikasi terbatas. Routine lain hanya dapat dipanggil role yang memiliki grant eksplisit. Matriks role-routine dan uji penolakan disimpan di `docs/bukti/31-routine-execution-matrix-post-hardening.txt`.

`role_kepsek` memiliki pengecualian EXECUTE yang dibatasi pada `sp_sahkan_rapor` dan `sp_simpan_hash_rapor`, sesuai hak `rapor.sahkan` dan alur tanda tangan. Keduanya `SECURITY DEFINER` dan memvalidasi identitas pengguna serta role aktif dari konteks aplikasi; routine hash juga memvalidasi format hash. Tes integrasi menetapkan allowlist ini secara eksplisit dan menolak hak EXECUTE Kepsek pada procedure lain. Karena itu, larangan umum atas semua grant `role_kepsek` ke `sp_*` bertentangan dengan alur bisnis dan tidak boleh diterapkan sebagai REVOKE massal.

`app_owner` adalah principal tepercaya untuk migrasi dan pemeliharaan; tabel ber-RLS tidak memakai `FORCE ROW LEVEL SECURITY` agar pemeliharaan terkontrol dan routine `SECURITY DEFINER` dapat bekerja tanpa tersaring oleh policy pemanggil. Akun ini tidak untuk trafik pengguna dan harus dijaga lebih ketat daripada role aplikasi. Grant internal `EXECUTE` diberikan hanya pada dependency yang memang diperlukan, termasuk fungsi yang dipakai untuk me-refresh materialized view rekap kehadiran.

## GRANT per tabel/kolom

Hak akses PostgreSQL dikelola oleh migration dan `database/sql/dcl/02_privileges.sql`. Jalankan DCL dengan `ON_ERROR_STOP=1`, lalu audit `information_schema.role_table_grants`, `role_column_grants`, `role_routine_grants`, dan `pg_policies`. Jangan memberikan DML luas ke `PUBLIC` atau role login.

## Audit append-only

Trigger audit mencatat perubahan pada tabel bisnis dengan konteks pengguna. Trigger audit tidak boleh dinonaktifkan saat seeding atau validasi. Log audit mengandung data sensitif dan harus dibatasi untuk peran yang memang memiliki hak audit. Backup harus dienkripsi/disimpan dengan ACL file yang sesuai.

## Tanda tangan dan berkas

Berkas tanda tangan disimpan pada disk privat, bukan direktori publik. Layanan menyalin tanda tangan ke dokumen, menyimpan hash konten dan snapshot identitas, serta mencatat perubahan/pencabutan. Jangan menyajikan path storage mentah kepada pengguna dan jangan menghapus salinan dokumen yang menjadi bukti audit.

## Backup dan pemulihan

Gunakan `scripts/backup.ps1` untuk format PostgreSQL custom (`pg_dump -Fc`) dan `scripts/restore.ps1` untuk restore ke database baru `msbd_scratch_*`. Skrip restore menolak target yang sudah ada dan tidak melakukan overwrite.
