# Runbook pra-penerapan hardening EXECUTE

## Status dan ruang lingkup

Runbook ini hanya untuk migration `2026_12_28_000002_harden_routine_execute_privileges.php`.
Saat ini migration belum diterapkan ke database utama. Jangan menjalankan `php artisan migrate`
tanpa `--path`, jangan menjalankan migration Pending lain, dan jangan lanjut ke langkah penerapan
sebelum ada persetujuan eksplisit.

Database utama yang terverifikasi adalah `msbd_tubes_kel7`. Sebelum setiap perintah yang
mengakses database, cetak `DB_DATABASE` dan `current_database()` lewat koneksi yang akan dipakai.
Hentikan proses bila nilainya berbeda dari target yang direncanakan atau target bukan scratch
untuk langkah validasi.

Contoh preflight PowerShell (atur `$target` ke nama target yang memang akan dipakai):

```powershell
$target = 'msbd_scratch_preapply'
$connection = 'pgsql_owner'
$env:DB_DATABASE = $target
$env:DB_URL = ''
foreach ($suffix in @('OWNER','MAINTENANCE','ADMIN','PKS_KURIKULUM','PKS_KESISWAAN',
    'PKS_SARPRAS','GURU_MAPEL','SISWA','TU','KEPSEK','WALI_KELAS','LOGIN')) {
    Set-Item "Env:\DB_DATABASE_$suffix" $target
}
$env:VERIFY_DB_TARGET = $target
$env:VERIFY_DB_CONNECTION = $connection
$check = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
$expected = getenv('VERIFY_DB_TARGET');
$connection = getenv('VERIFY_DB_CONNECTION');
echo 'DB_DATABASE='.getenv('DB_DATABASE').PHP_EOL;
$config = config('database.connections.'.$connection.'.database');
$actual = Illuminate\Support\Facades\DB::connection($connection)
    ->selectOne('SELECT current_database() AS name')->name;
echo 'current_database='.$actual.PHP_EOL;
if (getenv('DB_DATABASE') !== $expected || $config !== $expected
    || $actual !== $expected || ! str_starts_with($actual, 'msbd_scratch_')) {
    throw new RuntimeException('Target harus merupakan database scratch yang sudah diverifikasi.');
}
'@
$check | php
if ($LASTEXITCODE -ne 0) { throw 'Preflight database gagal.' }
```

Jalankan kembali preflight tepat sebelum tiap perintah database. Snippet tersebut khusus scratch.
Untuk langkah penerapan yang kelak disetujui, gunakan preflight terpisah yang menuntut
`DB_DATABASE=msbd_tubes_kel7` dan `current_database=msbd_tubes_kel7` secara persis; jangan
meniadakan pemeriksaan prefix scratch pada langkah validasi dan jangan pernah mengubah `.env`
untuk mengalihkan target.

## Urutan validasi dan penerapan

1. **Backup database utama.** Setelah preflight `pgsql_maintenance` mengonfirmasi database utama,
   buat dump baru dengan nama dan lokasi keluaran yang dicatat:

   ```powershell
   .\scripts\backup.ps1 -Database msbd_tubes_kel7 -Connection pgsql_maintenance `
       -OutputDirectory .\backup\preapply -RetainCount 1000
   ```

   Pastikan skrip menyatakan backup tervalidasi dan `pg_restore --list` berhasil. Jangan menghapus
   backup lama.

2. **Siapkan clone scratch.** Pulihkan dump ke nama baru berawalan `msbd_scratch_`; jangan
   menimpa database yang sudah ada. Restore terdahulu mengalami blokir Windows terhadap
   `btree_gist.dll`; bila terulang, gunakan prosedur restore terverifikasi yang mengecualikan hanya
   entri extension/comment `btree_gist`, tanpa memasang extension contrib. Samakan hitungan tabel
   kunci dan status migration dengan database utama sebelum melanjutkan.

3. **Pretend hanya pada scratch.** Jalankan preflight ke clone scratch, lalu:

   ```powershell
   php artisan migrate --database=pgsql_owner `
       --path=database/migrations/2026_12_28_000002_harden_routine_execute_privileges.php `
       --pretend
   ```

   Pastikan keluaran SQL tercatat, migration tetap Pending, dan tabel snapshot belum tercipta.
   Contoh keluaran nyata dari clone yang telah diperiksa ada di `bukti/hardening_pretend.sql`.

4. **Jalankan uji pasca-migration hanya di scratch.** Terapkan migration target di clone dengan
   `--path` yang sama (tanpa `--pretend`), lalu jalankan `php artisan db:cek-role` setelah
   preflight. Uji semua role/routine yang dicakup hardening dan tidak adanya `EXECUTE` yang
   dilarang. Jalankan uji 17 akun demo dengan:

   ```powershell
   $env:LIVE_PGSQL_DATABASE = 'msbd_scratch_preapply'
   $env:RUN_LIVE_PGSQL_P8_TEST = '1'
   php artisan test tests\Integration\PostgresP8DashboardTest.php --compact
   ```

   Tes ini mensyaratkan `LIVE_PGSQL_DATABASE` berawalan `msbd_scratch_` dan memeriksa 17 akun
   demo beserta halaman inti role. Jangan arahkan tes ini ke database utama; fixture tes
   melakukan penulisan yang di-rollback.

5. **Penerapan ke database utama hanya setelah persetujuan.** Ulangi backup baru dan preflight
   untuk setiap perintah. Terapkan hanya file target:

   ```powershell
   php artisan migrate --database=pgsql_owner `
       --path=database/migrations/2026_12_28_000002_harden_routine_execute_privileges.php `
       --force
   ```

   Jangan memakai `php artisan migrate` tanpa `--path`. Setelah itu periksa status migration,
   jalankan `php artisan db:cek-role`, dan lakukan smoke test login/dashboard secara terencana.
   Jangan menyimpan kata sandi demo atau nilai rahasia di bukti/log.

## Kesesuaian versi kode dan migration

Rilis kode aplikasi dan migration perlu dideploy sebagai satu perubahan agar pemanggil aplikasi
sesuai dengan ACL setelah hardening. Namun, inspeksi sumber saat ini **tidak menemukan rename**
`sp_sinkron_role_pengguna`: migration target hanya mencabut EXECUTE dari routine bernama
`sp_sinkron_role_pengguna` dan `sp_sinkron_role_penugasan`; migration dasar dan DCL juga masih
memakai nama tersebut. Jika rename memang direncanakan, kontrak source/migration itu harus
diselaraskan sebelum penerapan. Jangan menganggap rename sudah dilakukan.

Migration `2026_12_24_000001_harden_public_routine_execution` masih Pending pada database utama.
Migration itu membuat kembali procedure batch rapor lama dan mengubah ACL routine publik. Jangan
menjalankannya setelah hardening tanpa revisi dan validasi ulang; hal itu dapat menghidupkan
kembali procedure usang atau mengubah allowlist hasil hardening. Jangan menjalankan rangkaian
migration Pending sebagai bagian dari runbook ini.

## Rollback dan pemulihan

**Rollback otomatis saat ini diblokir.** Pada baseline utama yang diperiksa, procedure
`sp_validasi_dan_sahkan_batch_rapor(bigint[], bigint, bigint)` tidak ada. `up()` memakai
`DROP PROCEDURE IF EXISTS`, tetapi `down()` migration target membuat procedure tersebut secara
unconditional dengan isi yang memakai `COMMIT`/`ROLLBACK`. Karena itu perintah berikut belum aman
dan tidak boleh dijalankan sampai `down()` diperbaiki serta diuji untuk keadaan procedure ada dan
tidak ada:

```powershell
php artisan migrate:rollback --database=pgsql_owner `
    --path=database/migrations/2026_12_28_000002_harden_routine_execute_privileges.php `
    --step=1 --force
```

Setelah rollback aman dibuktikan di scratch, prosedurnya adalah menghentikan trafik aplikasi,
memeriksa target/ledger, menjalankan rollback satu langkah dengan `--path`, lalu mengembalikan
versi kode yang serasi dan memverifikasi role, routine, serta alur aplikasi. Jika ACL rusak dan
rollback tidak dapat dipercaya, hentikan penulisan dan pulihkan dump pra-penerapan. Restore penuh
menimpa perubahan setelah waktu dump; pastikan target, downtime, dan kehilangan/perolehan data
ditinjau terlebih dahulu. Jangan melakukan pemulihan destruktif ke database utama tanpa persetujuan.

## Bukti yang tersedia

- `bukti/restore_check.txt`: restore ke `msbd_scratch_restore`; hitungan 11 tabel kunci cocok.
- `bukti/primary_migration_status.txt`: status migration utama yang menunjukkan enam Pending.
- `bukti/hardening_dependency_check.txt`: schema/role/routine prasyarat ditemukan di scratch;
  procedure batch tidak ada dan target migration masih Pending.
- `bukti/hardening_pretend.sql`: SQL hasil `--pretend` pada scratch; snapshot tidak dibuat dan
  migration tidak tercatat diterapkan.
- `bukti/hardening_pretend_first_failure.txt`: keluaran percobaan awal yang gagal sebelum
  perbaikan dukungan Laravel pretend.
- `bukti/hardening_pretend_check.txt`: preflight DB_DATABASE/current_database, exit code, dan
  pemeriksaan pasca-pretend.
- `bukti/p7-regression-check.txt`: `P7ServicesTest` lulus pada commit sebelum hardening dan pada
  commit hardening; kegagalan worktree sekarang berasal dari perubahan lokal view kartu PDF.
