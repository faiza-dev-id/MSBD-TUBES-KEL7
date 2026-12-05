# MSBD-TUBES-KEL7

Sistem akademik SMA Swasta Methodist-2 Medan untuk tugas besar Manajemen Sistem Basis Data. Aplikasi menggunakan Laravel, PHP, PostgreSQL, Blade, Tailwind CSS, dan Vite.

## Persyaratan

- PHP dan Composer sesuai versi pada `composer.json`
- PostgreSQL 18 (tersedia `psql`, `pg_dump`, `pg_restore`, dan `createdb`)
- Node.js dan npm
- Role database yang disiapkan sesuai `database/sql/dcl/02_privileges.sql`

## Instalasi lokal

1. Instal dependensi:

   ```powershell
   composer install
   npm install
   ```

2. Salin `.env.example` menjadi `.env`, lalu isi konfigurasi lokal. Jangan membagikan `.env`, password PostgreSQL, `APP_KEY`, atau backup berisi data pribadi.

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

   Koneksi role terpisah memakai variabel `DB_HOST_*`, `DB_PORT_*`, `DB_DATABASE_*`, `DB_USERNAME_*`, dan `DB_PASSWORD_*` yang digunakan oleh `config/database.php`. Akun demo hanya tersedia bila `DEMO_ROLE_PASSWORD` diisi secara lokal.

3. Buat database kosong dengan role pemilik yang sudah disiapkan. Untuk instalasi baru saja, muat snapshot PostgreSQL Laravel lalu jalankan migration dan seeder:

   ```powershell
   php artisan migrate:fresh --database=pgsql_owner --schema-path=database/schema/pgsql-schema.sql --seed
   php artisan db:cek-role
   ```

   Perintah `migrate:fresh` menghapus semua tabel pada database target. Jalankan hanya pada database kosong/scratch, bukan database utama. Repository mendukung bootstrap melalui schema snapshot (migration 1–28 sudah tercatat di dalam dump), bukan menjalankan migration lama satu per satu.

4. Build aset dan jalankan aplikasi:

   ```powershell
   npm run build
   php artisan serve
   ```

   Masuk memakai username demo dari `docs/MATRIKS_HAK_AKSES.md`/`DemoRoleAccountsSeeder`; siswa dapat memakai NISN atau username sesuai alur login. Password efektif berasal dari nilai lokal `DEMO_ROLE_PASSWORD` saat akun dibuat.

## Data demo dan performa

Seeder akademik/rapor biasa hanya untuk data fiktif lokal:

```powershell
php artisan db:seed --database=pgsql_owner
```

Seeder utama membuat akun, referensi, demo akademik, dan rapor. Username demo: `demo_admin`, `demo_kepsek`, `demo_pks_kurikulum`, `demo_pks_kesiswaan`, `demo_pks_sarpras`, `demo_tu`, `demo_wali_kelas`, `demo_wali_kelas_2`, `demo_guru_mapel`, `demo_guru_fisika`, `demo_guru_inggris`, `demo_guru_mandarin`, `demo_guru_informatika`, `demo_guru_agama`, `demo_guru_pancasila`, `demo_siswa`, dan `demo_siswa_rapor`. Password efektif semua akun diambil dari `DEMO_ROLE_PASSWORD` saat seeding.

Dataset performa besar (2.000 siswa, 60 kelas, 80 guru, 180 hari efektif dan sekitar 2,88 juta detail absensi) hanya boleh dijalankan pada database scratch lokal. Trigger audit tetap aktif:

```powershell
$env:DB_CONNECTION = 'pgsql_maintenance'
$env:DB_DATABASE_MAINTENANCE = 'msbd_scratch_perf'
php artisan demo:seed-besar --confirm
Remove-Item Env:\DB_CONNECTION,Env:\DB_DATABASE_MAINTENANCE
```

Perintah menolak environment selain `local`, target yang bukan `msbd_scratch_*`, dan eksekusi tanpa `--confirm`.

## Pengujian dan dokumentasi skema

```powershell
php artisan test
vendor/bin/pint --test
npm run build
php artisan route:list
```

Tes PostgreSQL opt-in di `tests/Integration` harus diarahkan ke database scratch sebelum diaktifkan. Untuk membuat matriks hak akses, ERD, dan kamus data dari metadata PostgreSQL:

```powershell
php artisan db:generate-docs --connection=pgsql_maintenance
```

Command tersebut menolak database yang namanya bukan `msbd_scratch_*`.

## Backup dan pemulihan

```powershell
.\scripts\backup.ps1 -Database msbd_scratch_test -RetainCount 7
.\scripts\restore.ps1 -BackupFile .\backup\<nama-backup>.dump -TargetDatabase msbd_scratch_restore
```

Backup menggunakan format custom PostgreSQL dan divalidasi dengan `pg_restore --list`. Restore hanya membuat database scratch baru; target yang sudah ada tidak ditimpa. Lihat `docs/BACKUP_RECOVERY.md` dan `docs/TCL_DAN_KONKURENSI.md` untuk prosedur rinci.

## Dokumentasi

- Status fase dan bukti validasi: `docs/PROGRESS.md`
- Asumsi yang perlu dikonfirmasi: `docs/ASUMSI_DAN_KONFIRMASI.md`
- ERD, kamus data, dan matriks hak akses: dibuat dari metadata DB scratch dengan `db:generate-docs`
- Optimasi, keamanan, transaksi, backup/pemulihan, dan teknologi lanjutan: dokumen terkait di `docs/`
