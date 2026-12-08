# Runbook pra-penerapan hardening EXECUTE

## Status dan ruang lingkup

Runbook ini hanya untuk migration `2026_12_28_000002_harden_routine_execute_privileges.php`.
Saat ini migration belum diterapkan ke database utama. Jangan menjalankan `php artisan migrate`
tanpa `--path`, jangan menjalankan migration Pending lain, dan jangan lanjut ke langkah penerapan
sebelum ada persetujuan eksplisit.

> **PERINGATAN KERAS: Jangan jalankan `php artisan migrate` tanpa `--path`.**
> Database utama memiliki enam migration Pending; hanya `2026_12_28_000002` yang termasuk
> lingkup persetujuan ini. Lima Pending lainnya tidak boleh ikut berjalan.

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

Status utama berikut bersumber dari pemeriksaan read-only yang tersimpan di
`bukti/primary_migration_status.txt`. Tidak ada status yang diperiksa ulang dengan menulis ke
database utama.

| Migration | Status utama | Keputusan untuk runbook ini |
|---|---|---|
| `2026_12_18_000002_grant_teacher_grade_timestamp_insert` | Pending | Jangan jalankan; grant ini tidak diperlukan oleh hardening. |
| `2026_12_19_000001_normalize_academic_year_semester_dates` | Pending | Jangan jalankan; perubahan tanggal akademik di luar lingkup. |
| `2026_12_20_000001_guard_academic_semester_dates` | Pending | Jangan jalankan; guard semester di luar lingkup. |
| `2026_12_22_000004_cleanup_future_academic_year_seed_data` | Pending | Jangan jalankan; berisiko menghapus 120 kelas kosong 2027/2028 dan tahun ajaran 2028/2029. |
| `2026_12_24_000001_harden_public_routine_execution` | Pending | Tidak diperlukan oleh target hardening; tetap Pending. Versi repo telah ditulis ulang dan diuji di scratch. |
| `2026_12_28_000002_harden_routine_execute_privileges` | Pending | Satu-satunya migration yang boleh diterapkan oleh runbook ini, setelah persetujuan eksplisit. |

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

Deploy kode yang kompatibel bersama migration hardening:

- `23d69db` berisi implementasi TCL aplikasi `RaporLifecycleService::approveBatch` yang
  menggunakan transaksi dan savepoint Laravel.
- `c62c26fe0c0b33b2b783a61cf37dce3ce7199c8a` berisi migration hardening dan rollback baseline-safe.
  Migration target tidak mengganti nama `sp_sinkron_role_pengguna` atau
  `sp_sinkron_role_penugasan`; nama yang dipakai kode dan DCL tetap sama.
- `ef6802f` adalah commit layout PDF kartu yang terpisah dan bukan prasyarat ACL hardening.

Migration `2026_12_24_000001_harden_public_routine_execution` masih Pending pada database utama
dan sengaja tidak termasuk langkah penerapan. Versi di repo telah ditulis ulang: procedure tidak
memakai `COMMIT`/`ROLLBACK`, tidak memberi EXECUTE kepada `role_kepsek`, dan hanya mengubah ACL
procedure itu sendiri. Uji di scratch untuk urutan hardening → 24_1 serta 24_1 → hardening
menghasilkan diff ACL/default privilege kosong; `down()` menghapus procedure yang sebelumnya
tidak ada. Bukti otoritatif: `bukti/migration_24_1_rewrite_diff.txt`. Catatan
`bukti/migration_24_1_acl_diff.txt` merekam perilaku versi lama sebelum rewrite, bukan perilaku
migration saat ini.

Migration 24_1 tidak menjadi dependensi hardening: pada baseline utama procedure batch tidak ada
dan migration 28_2 menangani keberadaan routine secara kondisional. Walaupun versi baru telah
diuji, jangan menjalankan migration Pending tersebut dalam penerapan ini. Jangan menjalankan
rangkaian migration Pending sebagai bagian dari runbook ini.

## Rollback dan pemulihan

**Rollback otomatis terverifikasi di scratch saja.** Clone `msbd_scratch_rollback_v2` dari
baseline memuat 212 baris ACL routine dan default EXECUTE. Siklus `up` → `down` memulihkan
snapshot ACL/default privilege serta definisi, owner, grantor, dan opsi grant routine dengan diff
kosong; `up` kembali sukses. Procedure batch yang memang tidak ada di baseline tetap tidak ada.
Uji migration 24_1 dalam kedua urutan juga menghasilkan diff ACL/default privilege kosong.
Bukti lengkap ada di `bukti/rollback_acl_diff.txt` dan
`bukti/migration_24_1_rewrite_diff.txt`. Ini bukan persetujuan untuk menerapkan atau me-rollback
migration di database utama.

Jika migration telah disetujui dan diterapkan ke database utama, perintah rollback satu langkah
yang direncanakan adalah:

```powershell
php artisan migrate:rollback --database=pgsql_owner `
    --path=database/migrations/2026_12_28_000002_harden_routine_execute_privileges.php `
    --step=1 --force
```

Sebelum rollback utama kelak, prosedurnya adalah menghentikan trafik aplikasi, memeriksa
target/ledger, menjalankan rollback satu langkah dengan `--path`, lalu mengembalikan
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
- `bukti/p7-regression-check.txt`: mencatat riwayat diagnosis sebelum perubahan layout dan hasil
  terkini `P7ServicesTest` setelah commit `ef6802f` (5/5 lulus, 71 assertions, 0 skipped).
- `bukti/rollback_acl_diff.txt`: snapshot ACL routine/default sebelum up dan setelah down; diff 0.
- `bukti/migration_24_1_rewrite_diff.txt`: diff ACL/default privilege kosong untuk kedua urutan
  migration 24_1 dan hardening, beserta verifikasi down.
- `bukti/migration_24_1_acl_diff.txt`: bukti historis perilaku migration 24_1 sebelum rewrite.
- `bukti/validasi_final_pra_penerapan.txt`: hasil nyata tes penuh, integrasi PostgreSQL,
  `db:cek-role`, migration pada scratch, serta konfigurasi DB yang dipakai.
- `bukti/31-routine-execution-matrix-post-hardening.txt` dan `bukti/tcl_aplikasi.txt`:
  matriks EXECUTE dan bukti transaksi/savepoint dari integrasi scratch.
