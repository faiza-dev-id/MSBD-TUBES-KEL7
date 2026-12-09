# Runbook penerapan dan verifikasi pascapenerapan hardening EXECUTE

## Perbaikan login dashboard role (2026-12-08)

Perbaikan ini merupakan penerapan terpisah yang disetujui pengguna setelah runbook hardening
di bawah dibuat. Log aplikasi utama menunjukkan `SQLSTATE[42501]` saat dashboard membaca
`vw_sesi_belum_diabsen`, karena role database tidak dapat mengeksekusi
`public.fn_hari_efektif(date)`. Pemeriksaan read-only sebelum penerapan menunjukkan hak
EXECUTE `role_pks_kurikulum`, `role_wali_kelas`, dan `role_guru_mapel` semuanya `false`.

- Preflight: `DB_DATABASE=msbd_tubes_kel7`; `pgsql_owner` terhubung sebagai `app_owner` dan
  `pgsql_maintenance` sebagai `postgres`; keduanya melaporkan database yang sama.
- Backup baru: `../backup/preapply/msbd_msbd_tubes_kel7_20261208_181853.dump`,
  1.059.950 byte; dibuat dengan `pg_dump -Fc` dan divalidasi dengan `pg_restore --list`.
- Perintah yang disetujui dan dijalankan:

  ```powershell
  php artisan migrate --database=pgsql_owner `
      --path=database/migrations/2026_12_29_000001_grant_effective_day_to_attendance_readers.php `
      --force
  ```

- Hasil: migration selesai, Batch 68. Sesudahnya `has_function_privilege` bernilai `true`
  untuk PKS Kurikulum, Wali Kelas, Guru Mapel, PKS Kesiswaan, dan Kepala Sekolah.
  `php artisan db:cek-role` pada database utama: **12/12 PASS**.
- Tidak ada migration lain yang dijalankan pada penerapan login tersebut. Lima migration lama
  tetap Pending; `2026_12_29_000002_align_assessment_periods_and_report_phases` kemudian diterapkan
  terpisah setelah preflight, backup, dan persetujuan pengguna.
  `.env`, password, dan data akun tidak diubah. Login interaktif tidak disubmit ke database
  utama agar tidak menambah log login atau memperbarui `terakhir_login`.
- Dashboard role diuji pada scratch yang memiliki grant ini:
  `PostgresP8DashboardTest` **10/10 lulus, 497 assertions, exit 0**. Rincian:
  [`bukti/e2e/login-role-fix-20261208.txt`](./bukti/e2e/login-role-fix-20261208.txt).

## Status dan ruang lingkup

Bagian berikut mencatat penerapan migration `2026_12_28_000002_harden_routine_execute_privileges.php`
(Batch 67) dan verifikasinya. Fix login `2026_12_29_000001` dan penyelarasan periode/fase
`2026_12_29_000002` adalah penerapan terpisah yang disetujui. Database utama saat ini memiliki
lima migration Pending yang lebih lama dan tetap di luar lingkup; jangan jalankan migration
Pending tersebut.

> **PERINGATAN KERAS: Jangan jalankan `php artisan migrate` tanpa `--path`.**
> Database utama memiliki lima migration Pending. Jangan jalankan `php artisan migrate` tanpa
> `--path`, dan jangan jalankan migration Pending tanpa persetujuan terpisah.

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

Status historis migration 18–28 Desember berikut bersumber dari pemeriksaan read-only yang
tersimpan di `bukti/primary_migration_status.txt`. Status dua migration 29 Desember berasal dari
bukti perbaikan login di bagian sebelumnya. Pemeriksaan status tidak mengubah data utama.

| Migration | Status utama | Keputusan untuk runbook ini |
|---|---|---|
| `2026_12_18_000002_grant_teacher_grade_timestamp_insert` | Pending | Jangan jalankan; grant ini tidak diperlukan oleh hardening. |
| `2026_12_19_000001_normalize_academic_year_semester_dates` | Pending | Jangan jalankan; perubahan tanggal akademik di luar lingkup. |
| `2026_12_20_000001_guard_academic_semester_dates` | Pending | Jangan jalankan; guard semester di luar lingkup. |
| `2026_12_22_000004_cleanup_future_academic_year_seed_data` | Pending | Jangan jalankan; berisiko menghapus 120 kelas kosong 2027/2028 dan tahun ajaran 2028/2029. |
| `2026_12_24_000001_harden_public_routine_execution` | Pending | Tidak diperlukan oleh target hardening; tetap Pending. Versi repo telah ditulis ulang dan diuji di scratch. |
| `2026_12_28_000002_harden_routine_execute_privileges` | Ran (Batch 67) | Diterapkan 2026-12-08; tidak dijalankan ulang. |
| `2026_12_29_000001_grant_effective_day_to_attendance_readers` | Ran (Batch 68) | Fix login dashboard; diterapkan terpisah setelah backup baru dan persetujuan pengguna. |
| `2026_12_29_000002_align_assessment_periods_and_report_phases` | Ran (Batch 69) | Diterapkan terpisah setelah backup baru, uji upgrade scratch, dan persetujuan pengguna. |

## Penerapan periode penilaian dan fase rapor (2026-12-08)

- Preflight status pada `msbd_tubes_kel7` sebelum penerapan menunjukkan enam Pending; hanya
  `2026_12_29_000002_align_assessment_periods_and_report_phases` yang disetujui dan dipilih.
  Lima Pending lama tetap di luar cakupan.
- Backup baru dibuat dan divalidasi sebelum perubahan:
  `../backup/preapply/msbd_msbd_tubes_kel7_20261208_183807.dump` (1.060.772 byte,
  SHA-256 `F079C2CAE1064D0B7848BBEE9330F08834E6745696C22D58118706F28BBF4105`).
- Clone `msbd_scratch_security_review_upgrade_20261208` dibuat dari backup dengan TOC restore
  mengecualikan hanya EXTENSION/COMMENT `btree_gist` dan 212 ACL fungsi anggota extension.
  Restore selesai exit 0; baseline migration clone cocok dengan database utama.
- Migration target dijalankan dengan `--path` pada clone dan selesai `DONE` (Batch 69). Sesudahnya
  hanya target yang Ran; lima migration lama tetap Pending. `db:cek-role` pada clone 12/12 PASS;
  `PostgresRoutineExecutionHardeningTest` 2/2 lulus (247 assertions); tes finalisasi rapor
  1/1 lulus (49 assertions).
- P6 pada clone utama mencatat satu kegagalan fixture: tanggal rapor demo aktual `2026-12-07`
  berbeda dari tanggal seed tetap yang diharapkan tes (`2026-10-30`). Migration tidak mengubah
  kolom `tanggal_rapor`; tes tidak dilonggarkan. Pada scratch kanonis ber-storage clone,
  P6 terpilih lulus 2/2 (267 assertions).
- Setelah preflight koneksi `pgsql_owner` memastikan `msbd_tubes_kel7`, migration yang sama
  diterapkan hanya dengan `--path`; hasil `DONE` (Batch 69). Pemeriksaan sesudahnya menunjukkan
  target Ran, lima Pending lama tetap Pending, dan `db:cek-role` 12/12 PASS.
- Query baca-saja mencatat dua semester; masing-masing memiliki tepat satu Sumatif 1, Sumatif 2,
  dan UAS; tidak ada jenis aktif `harian`/`uts`; kedua label UAS cocok dengan jenis semester.
  Seluruh hasil dan query ada di `bukti/assessment_periods_postapply_20261208.*`.
- `down()` migration sengaja menolak rollback otomatis. Tidak menjalankan rollback atau migration
  lain; pemulihan hanya dapat dilakukan dari backup setelah rencana dan dampak data ditinjau.
- Audit baca-saja extension pada database utama masih menemukan `btree_gist` 1.8 milik `postgres`.
  Dependensi yang terdeteksi terbatas pada katalog opfamily/operator GiST; tidak ada objek tabel,
  constraint, atau trigger aplikasi yang muncul sebagai dependensi langsung. Extension tidak
  diubah atau dihapus; tindakan itu memerlukan persetujuan terpisah.

## Urutan validasi dan penerapan

1. **Backup database utama.** Setelah preflight `pgsql_maintenance` mengonfirmasi database utama,
   buat dump baru dengan nama dan lokasi keluaran yang dicatat:

   ```powershell
   .\scripts\backup.ps1 -Database msbd_tubes_kel7 -Connection pgsql_maintenance `
       -OutputDirectory .\backup\preapply -RetainCount 1000
   ```

   Pastikan skrip menyatakan backup tervalidasi dan `pg_restore --list` berhasil. Jangan menghapus
   backup lama.

   **Hasil penerapan 2026-12-08:** dump `../backup/preapply/msbd_msbd_tubes_kel7_20261208_122426.dump`
   dibuat untuk `msbd_tubes_kel7` melalui `pgsql_maintenance`; ukuran 994674 byte dan
   `pg_restore --list` lulus (1721 baris). Perintah dan keluaran dicatat di
   [`bukti/penerapan_20261208.txt`](./bukti/penerapan_20261208.txt).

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

5. **Penerapan ke database utama (tercatat selesai 2026-12-08).** Status read-only menunjukkan
   hanya target ini yang berubah menjadi Ran (Batch 67); lima migration lain tetap Pending.
   Perintah target yang dibatasi adalah:

   ```powershell
   php artisan migrate --database=pgsql_owner `
       --path=database/migrations/2026_12_28_000002_harden_routine_execute_privileges.php `
       --force
   ```

   Jangan memakai `php artisan migrate` tanpa `--path`. Verifikasi pascapenerapan tercatat di
   `bukti/penerapan_20261208.txt`. `db:cek-role` lulus 12/12. Catatan: pemeriksaan literal
   EXECUTE menemukan grant Kepsek pada dua prosedur laporan; lihat bagian pascapenerapan di bawah.

### Verifikasi pascapenerapan 2026-12-08

- Dump pra-penerapan yang tersedia/dipakai: `../backup/preapply/msbd_msbd_tubes_kel7_20261208_122426.dump`
  (994674 byte; `pg_restore --list` PASS).
- Snapshot ACL sesudah: `bukti/acl_utama_sesudah.txt`; PUBLIC EXECUTE tepat pada 15 routine
  yang diizinkan, default EXECUTE PUBLIC untuk fungsi baru `app_owner` tidak ada, dan dua routine
  target yang harus dihapus tidak ada. Trigger sinkronisasi tetap terpasang dan menunjuk fungsi valid.
- `migrate:status`: target Ran (Batch 67); lima Pending tetap `2026_12_18_000002`,
  `2026_12_19_000001`, `2026_12_20_000001`, `2026_12_22_000004`, `2026_12_24_000001`.
- Pemeriksaan menemukan EXECUTE `role_kepsek` pada `sp_sahkan_rapor(bigint,bigint,bigint)` dan
  `sp_simpan_hash_rapor(bigint,text,bigint)`. Keduanya grant langsung yang memang tercantum di
  DCL untuk alur rapor; karena itu syarat literal “tanpa grant Kepsek untuk semua `sp_*`” tidak
  terpenuhi. Tidak ada ACL yang diubah sebagai bagian dari verifikasi ini.
- Tindak lanjut review: kedua grant tersebut adalah pengecualian minimum yang dibutuhkan hak
  `rapor.sahkan`; implementasi `SECURITY DEFINER` memvalidasi identitas dan role aktif. Klaim
  “semua `sp_*` tanpa grant Kepsek” merupakan kriteria yang terlalu luas dan bertentangan dengan
  alur bisnis. DCL dan `docs/KEAMANAN.md` kini menjelaskan pengecualian; tes scratch menegaskan
  hanya dua procedure tersebut yang boleh dieksekusi Kepsek. Jangan mencabutnya secara massal.
- Perintah rollback persis di bagian Rollback di bawah; belum dijalankan.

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

Jika perlu melakukan rollback, perintah persis yang telah disiapkan adalah berikut
(belum dijalankan pada database utama):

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
- `bukti/primary_migration_status.txt`: status pra-penerapan historis yang menunjukkan enam
  Pending sebelum penyelarasan periode/fase diterapkan.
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
- `bukti/acl_utama_sebelum.txt` dan `bukti/acl_utama_sesudah.txt`: snapshot utama sebelum/sesudah.
- `bukti/penerapan_20261208.txt`: backup, status pascapenerapan, hasil ACL/role check, dan catatan
  grant prosedur Kepsek.
- `bukti/e2e/login-role-fix-20261208.txt`: akar masalah login/dashboard tiga role, backup baru,
  hasil penerapan migration Batch 68, verifikasi EXECUTE, role check, dan tes dashboard scratch.
- `bukti/migration_24_1_rewrite_diff.txt`: diff ACL/default privilege kosong untuk kedua urutan
  migration 24_1 dan hardening, beserta verifikasi down.
- `bukti/migration_24_1_acl_diff.txt`: bukti historis perilaku migration 24_1 sebelum rewrite.
- `bukti/validasi_final_pra_penerapan.txt`: hasil nyata tes penuh, integrasi PostgreSQL,
  `db:cek-role`, migration pada scratch, serta konfigurasi DB yang dipakai.
- `bukti/31-routine-execution-matrix-post-hardening.txt` dan `bukti/tcl_aplikasi.txt`:
  matriks EXECUTE dan bukti transaksi/savepoint dari integrasi scratch.
- `bukti/btree_gist_dependency_audit_20261208.sql` dan `.txt`: pemeriksaan katalog extension
  utama dalam transaksi read-only.
- `bukti/assessment_periods_postapply_20261208.sql` dan `.txt`: verifikasi periode/fase pasca-
  penerapan dalam transaksi read-only.
- `bukti/security_review_upgrade_preflight_20261208.txt`: backup, uji clone upgrade, hasil tes,
  penerapan target Batch 69, verifikasi utama, serta batas audit `btree_gist`.
