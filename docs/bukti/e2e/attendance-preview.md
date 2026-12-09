# Bukti Perbaikan Fixture Pratinjau Absensi

Tanggal: 2026-12-08

Database: `msbd_scratch_e2e_clean`  
Koneksi: `pgsql_owner` (`current_user=app_owner`)  
Storage: klon pada `LARAVEL_STORAGE_PATH`

## Reproduksi dan akar masalah

Run terarah sebelum perubahan gagal: 1 tes, 0 lulus, 1 gagal, 8 assertion, exit 1. Nilai sakit aktual `1`; nilai yang diharapkan `2`.

Fixture tes menghitung baseline `fn_rekap_kehadiran` setelah memasukkan sesi dan detail sakit sintetis, lalu tetap menambahkan `1` pada ekspektasi. Query read-only sebelum fixture menghasilkan baseline `sakit=0`. Karena itu baseline dipindahkan ke sebelum insert; perilaku aplikasi tidak diubah dan tidak ada asersi yang dihapus.

## Verifikasi

- `php artisan test --compact tests/Integration/PostgresDraftReportPreviewTest.php`: 1/1 lulus, 12 assertion, exit 0.
- `php artisan test --compact`: 347/347 lulus, 4.045 assertion, 0 skipped, exit 0 (SQLite `:memory:`; tes PostgreSQL dijalankan terpisah).
- `vendor/bin/pint --test tests/Integration/PostgresDraftReportPreviewTest.php`: lulus.
- `php -l tests/Integration/PostgresDraftReportPreviewTest.php`: tidak ada kesalahan sintaks.

Run integrasi PostgreSQL penuh setelah perbaikan tetap menghasilkan 25/30 lulus, 5 gagal, 0 error/skipped, exit 1. Kegagalan yang tersisa dicatat di `STATUS.md`; tes ini bukan lagi salah satunya.
