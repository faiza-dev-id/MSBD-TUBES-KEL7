# Keamanan PostgreSQL

## Koneksi dan prinsip hak minimum

- Koneksi aplikasi menggunakan role database terpisah; `app_owner` menjalankan perubahan skema, role login aplikasi memiliki privilege minimum, dan koneksi maintenance dibatasi pada operasi administratif.
- Role aplikasi database tidak boleh memiliki `SUPERUSER` atau `BYPASSRLS`. Jalankan `php artisan db:cek-role` pada scratch untuk memverifikasi koneksi dan atribut role.
- Jangan menaruh password PostgreSQL, `APP_KEY`, atau nilai rahasia lain dalam dokumentasi, command line, log, maupun commit. Isi `.env` tetap lokal.
- Semua uji penulisan P9 dijalankan pada database dengan nama `msbd_scratch_*`.

## SET ROLE dan row-level security

Middleware memilih role aplikasi yang aktif dan menetapkan konteks transaksi `app.user_id`, `app.username`, dan `app.role`. Prosedur PostgreSQL memeriksa konteks tersebut sebelum menjalankan perubahan. Policy RLS membatasi baris absensi dan rapor sesuai pengguna/kelas; jangan melewati middleware atau mengandalkan parameter ID dari browser sebagai otorisasi.

Halaman rapor siswa hanya membaca snapshot rapor berstatus `dirilis` milik siswa tersebut melalui `fn_konten_kanonik_rapor`. Endpoint PDF rapor menolak role siswa. Role siswa tidak mendapat `SELECT` atas `tanda_tangan_dokumen`, akses `fn_path_dokumen`, atau hak mencatat cetak rapor; policy `cetak_dokumen` hanya mengizinkan pencatatan kartu pelajar milik sendiri.

Verifikasi:

```powershell
php artisan db:cek-role
php artisan test
```

Tes PostgreSQL opt-in berada pada `tests/Integration`. Jalankan hanya setelah `DB_DATABASE` dan semua koneksi role menunjuk ke scratch.

## GRANT per tabel/kolom

Hak akses PostgreSQL dikelola oleh migration dan `database/sql/dcl/02_privileges.sql`. Jalankan DCL dengan `ON_ERROR_STOP=1`, lalu audit `information_schema.role_table_grants`, `role_column_grants`, `role_routine_grants`, dan `pg_policies`. Jangan memberikan DML luas ke `PUBLIC` atau role login.

## Audit append-only

Trigger audit mencatat perubahan pada tabel bisnis dengan konteks pengguna. Trigger audit tidak boleh dinonaktifkan saat seeding atau validasi. Log audit mengandung data sensitif dan harus dibatasi untuk peran yang memang memiliki hak audit. Backup harus dienkripsi/disimpan dengan ACL file yang sesuai.

## Tanda tangan dan berkas

Berkas tanda tangan disimpan pada disk privat, bukan direktori publik. Layanan menyalin tanda tangan ke dokumen, menyimpan hash konten dan snapshot identitas, serta mencatat perubahan/pencabutan. Jangan menyajikan path storage mentah kepada pengguna dan jangan menghapus salinan dokumen yang menjadi bukti audit.

## Backup dan pemulihan

Gunakan `scripts/backup.ps1` untuk format PostgreSQL custom (`pg_dump -Fc`) dan `scripts/restore.ps1` untuk restore ke database baru `msbd_scratch_*`. Skrip restore menolak target yang sudah ada dan tidak melakukan overwrite.
