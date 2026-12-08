# Status E2E V2

Status: **PARTIAL — belum selesai; R1 blocked, R2/R3/R4 partial**

## Isolasi dan baseline

- Database uji: `msbd_scratch_e2e`; database utama: `msbd_tubes_kel7`.
- Clone diagnostik yang sedang dipakai untuk HTTP: `msbd_scratch_e2e_rerun_20261208_1510`, dipulihkan dari dump tersimpan. Inventaris pascarestore: 89 tabel, 77 routine publik, 81 policy RLS, hanya extension `plpgsql`. Migration 18_2, 19_1, 20_1, 22_4, 24_1, 28_2, dan 29_1 berstatus Ran pada clone tersebut.
- `2026_12_20_000001` pertama gagal saat koneksi `pgsql_owner` karena objek `semester` dimiliki `postgres`; retry `--path` menggunakan `pgsql_maintenance` berhasil. Tidak ada migration dijalankan pada database utama.
- Server HTTP saat ini diarahkan dengan `DB_DATABASE=msbd_scratch_e2e_rerun_20261208_1510`, koneksi aplikasi `pgsql`, serta cloned storage. `e2e-runtime-check.php` mengonfirmasi database dan storage path yang benar.
- Satu probe runtime awal keliru memakai koneksi `pgsql_maintenance` ke `msbd_tubes_kel7` karena `DB_DATABASE_MAINTENANCE` tidak dioverride. Hanya `SELECT current_database()` berjalan; tidak ada write/DDL. Server dihentikan dan probe berikutnya mengonfirmasi koneksi scratch secara eksplisit.
- Server HTTP E2E dan validasi SQLite/PostgreSQL terbaru memakai cloned storage. Pemanggilan artisan sebelumnya tanpa `LARAVEL_STORAGE_PATH` menghasilkan 41 file primary-only; hanya path yang tercantum di `storage-candidates.txt` yang dihapus setelah persetujuan pengguna.
- Restore clone E0 selesai; struktur yang dicatat: 89 tabel, 19 view, 1 materialized view, 77 routine aplikasi, 72 trigger, 81 policy RLS, dan 9 role.
- `php artisan route:list --json`: 245 route; daftar mentah ada di `routes.json`.
- GET `/masuk` pada server E2E: HTTP 200.
- Snapshot akhir database utama dilakukan via `pgsql_maintenance` dalam transaksi read-only. Jumlah baris tabel sama dengan E0 dan migration terakhir tetap sama.
- Storage private sempat bertambah 41 file primary-only di `ppdb/1` dan `ppdb/2`; semuanya 47 byte, satu hash isi, ditulis pada 15:03:56–15:03:57 dan tidak ada pada klon E0. Setelah persetujuan pengguna, hanya 41 path pada `storage-candidates.txt` yang dihapus. Count, ukuran, dan SHA-256 manifest E0 kini cocok persis untuk `app/private` dan `app/public`; bukti ada di `main-unchanged-check.txt`.

## Hasil validasi

| Lapisan | Hasil |
|---|---|
| SQLite | Run terbaru: 347 lulus, 4.045 assertion, 0 gagal, exit 0. Menggunakan `:memory:`, cloned storage, dan maintenance bypass hanya melalui environment proses. |
| PostgreSQL `msbd_scratch_e2e` | Run terbaru: 30 tes, 25 lulus, 5 gagal, 0 error, 0 skipped, exit 1. |
| PostgreSQL `msbd_scratch_e2e_clean` | Suite penuh terakhir setelah koreksi fixture pratinjau: 30 tes, 25 lulus, 5 gagal, 0 error, 0 skipped, exit 1. Kegagalan: nilai demo terkunci, fase rapor final E vs F, signature aktif tidak ditemukan oleh satu tes, siklus demo berhenti di `diajukan` pada clone yang telah termutasi, dan fixture batch kekurangan guru wali bebas. |
| PostgreSQL `msbd_scratch_e2e_rerun_20261208_1510` | Restore dan migration terpilih selesai; belum menjalankan suite PostgreSQL penuh pada clone baru. |
| Build frontend | `npm run build` exit 0; warning opsional paket `fontaine` tidak terpasang. |
| Lint | PHP lint dan `vendor/bin/pint --test` pada tes terkait lulus; `node --check` untuk login smoke lulus. |
| Browser | Run terdahulu: login tidak valid ditolak dan 17/17 akun menuju dashboard, 0 gagal, exit 0. Run clone baru: `/`, `/ppdb`, `/ppdb/status`, dan lookup status fiktif HTTP 200; kode verifikasi fiktif HTTP 404; validasi form PPDB kosong menampilkan 18 pesan. Screenshot form diperiksa. |

## Penghambat

1. `PostgresDemoCompleteGradesTest`: pengisian nilai demo mengenai rapor semester yang terkunci.
2. `PostgresP6ReportLifecycleTest`: snapshot final `demo_siswa_rapor` berisi Fase E, sedangkan SPEC menetapkan Fase F. Snapshot berstatus dirilis dan tidak ditulis ulang.
3. `PostgresP6ReportLifecycleTest`: satu tes finalisasi menemukan signature aktif null; akar masalah belum dipastikan.
4. `PostgresZDemoReportLifecycleTest`: clone diagnostik yang telah dipakai tes sebelumnya menyimpan status `diajukan`; perlu run pada clone baru sebelum simpulan produk.
5. `PostgresZzzRaporBatchTclTest`: fixture perlu tiga guru wali bebas, sedangkan yang tersedia hanya dua.
6. Route × role (245 route), alur R0–R9, dan interaksi visual selain halaman publik/login/dashboard belum lengkap. Tes pratinjau absensi yang sempat gagal kini lulus; rinciannya ada di `attendance-preview.md`.

Tes allowlist hardening tidak lagi menganggap procedure batch harus tidak ada. Kini menguji procedure tetap ada tanpa COMMIT/ROLLBACK, PUBLIC EXECUTE, atau EXECUTE untuk Kepsek; tes terarah lulus 1/1 dengan 245 assertion. Tidak ada commit E2E karena pemeriksaan role belum selesai.

Tidak ada perubahan pada `.env`, password role, atau database utama. Rincian temuan ada di `TEMUAN.md`; checklist visual yang belum dilakukan ada di `CHECKLIST_MANUAL.md`.

## R1 — Admin (2026-12-08)

- Browser login: kredensial invalid ditolak; 17/17 akun demo berhasil membuka dashboard (exit 0). Sebelas halaman Admin yang diuji mengembalikan HTTP 200.
- Suite terarah: 32/32 tes lulus, 3.013 assertions, 0 skipped. Detail dan output diringkas dalam `admin.md`.
- Buat/baca kembali akun `uji_` dan nonaktifkan akun lulus. Reset sandi gagal HTTP 404 karena form Admin mengirim ke route TU. Hapus akun gagal HTTP 500 dengan SQLSTATE `42501` ketika role aplikasi membaca `mutasi_siswa`.
- Akun uji id 166 masih ada di clone, berstatus nonaktif, token count 0. Penghapusan langsung gagal dan transaksi di-rollback; tidak ada perubahan privilege atau data akun demo.
- R1 **BLOCKED/FAIL**, bukan lulus. Belum diuji penuh: impor unggah, semua pencarian/filter, seluruh pengaturan dan CRUD pengumuman melalui browser, route negatif Admin untuk rapor/nilai/cap/tanda tangan, serta matriks route × role. Belum ada perubahan produksi; perlu keputusan apakah memperbaiki blocker atau melanjutkan role berikutnya sambil mempertahankan status R1.

## R2 — Kepala Sekolah (2026-12-08)

- Browser pada scratch clone: login gagal ditolak dan dicatat; login valid berhasil; 9 halaman Kepsek/menu HTTP 200. Filter periode aktif berfungsi (12 pilihan), tanda tangan aktif tampil, gambar kanvas/Urung dan pratinjau unggah lokal lulus tanpa mengirim perubahan.
- Tidak ada kelas menunggu pengesahan pada periode berjalan dan tidak ada periode arsip di clone. Karena itu pencarian/select-all/cancel dan persetujuan batch tidak dijalankan. Legger tidak memiliki opsi kelas/periode. Tidak ditemukan tautan maupun route PDF pratinjau pada grup Kepsek.
- Suite SQLite `RaporLifecycleWorkflowTest`: 8/8 lulus, 47 assertions, 0 skipped. Bukti Tcl `docs/bukti/tcl_aplikasi.txt` adalah hasil run lama di `msbd_scratch_e2e`, bukan run clone R2.
- R2 **PARTIAL / FAIL**. Run utama pada clone yang benar exit 0, tetapi percobaan tambahan pada `msbd_scratch_e2e` berakhir exit 1 karena storage clone tidak berpasangan dan pratinjau tanda tangan timeout. Mutasi setuju/tolak, perubahan sandi, unggah tanda tangan persisten, pemunculan tanda tangan pada PDF, pratinjau PDF, dan pengesahan nyata belum diverifikasi. Detail: `kepsek.md`; skrip: `kepsek-browser-smoke.cjs`.

## R3 — PKS Kurikulum (2026-12-08)

- Runtime check exit 0: `DB_DATABASE` dan `current_database` sama-sama `msbd_scratch_e2e_rerun_20261208_1510`; storage path menunjuk klon. Server `/masuk` HTTP 200.
- Satu browser smoke lengkap exit **0**: login invalid ditolak, akun `demo_pks_kurikulum` berhasil, 13 halaman inti HTTP 200, filter GET kenaikan kelas PASS (2 tahun), pemilih mapel kegiatan non-akademik PASS, PDF jadwal valid (`application/pdf`, `%PDF`, 979.879 byte), dan form buka kembali rapor menampilkan minlength 10. Tiga pengulangan berikutnya gagal menunggu redirect login valid (`page.waitForURL` timeout); penyebab tidak dipastikan, jadi hasil belum stabil. Transkrip run sukses: `pks-kurikulum-browser-pass.txt`; kegagalan terakhir: `pks-kurikulum-browser-result.txt`.
- Percobaan awal gagal hanya karena probe tambahan `/akun/sandi` di luar checklist R3 memberi 404; probe itu dikeluarkan. Ini bukan temuan produk R3.
- R3 **PARTIAL**, bukan selesai: CRUD, penyimpanan jadwal dan deteksi bentrok, eksekusi kenaikan, perubahan konfigurasi/periode/nilai/PPDB, buka kembali rapor, ekspor Legger, dan CRUD pengumuman belum diuji. Screenshot dan rendering visual belum diverifikasi. Detail: `pks_kurikulum.md`.

## R4 — PKS Kesiswaan (2026-12-08)

- Runtime check mengonfirmasi `DB_DATABASE=current_database=msbd_scratch_e2e_rerun_20261208_1510` dan cloned storage. File maintenance hanya pada clone sempat memberi HTTP 503; kedua flag clone dihapus dan `/masuk` kembali HTTP 200.
- Browser route smoke exit 0: login redirect 302, dashboard, koreksi absensi, ekstrakurikuler, prestasi, mutasi, kartu, dan pengumuman HTTP 200; templat impor CSV HTTP 200. Form koreksi ada 1, siswa aktif 33, antrean mutasi dan cetak ulang masing-masing 0.
- Query pemeriksaan anggota diperbaiki dari `exists()` (`SELECT *`) menjadi pembacaan kolom `id_keanggotaan`; tidak ada grant baru. Tes PostgreSQL terarah di scratch lulus 1/1, 15 assertions, exit 0, termasuk POST dan GET read-back dengan role yang benar.
- Browser route smoke lulus, tetapi browser pascaperbaikan mencatat row create di scratch tanpa menampilkannya di daftar setelah redirect/GET ulang; browser run terakhir exit 1. Record uji scratch dibersihkan. R4 tetap **PARTIAL / FAIL**; koreksi absensi, CRUD kegiatan/impor, update/delete prestasi, keputusan mutasi/cetak ulang, dan CRUD pengumuman belum selesai. Visual belum diverifikasi. Bukti: `pks-kesiswaan-browser-pass.txt`, `pks-kesiswaan-browser-result.txt`, `pks-kesiswaan-membership-privilege.txt`, `pks-kesiswaan-browser-final3.txt`.
- Tidak ada write/DDL ke database utama dan tidak ada perubahan `.env`/password. Satu probe read-only yang keliru menuju DB utama tercatat pada `pks_kesiswaan.md`.
