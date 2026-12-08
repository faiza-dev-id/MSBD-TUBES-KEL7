# Temuan E2E V2

| ID | Area | Gejala/bukti | Status |
|---|---|---|---|
| E2E-001 | Rapor siswa | Tes lifecycle mengharapkan Fase F sesuai SPEC dan pilihan pengguna terbaru, tetapi rapor final historis pada clone berisi Fase E. | Terbuka; data final tidak ditulis ulang. |
| E2E-002 | Seeder nilai demo | Pada clone bersih, kelas XII MIA 3 tidak memiliki anggota aktif sehingga command demo tidak dapat mengisi nilai. Pada clone lama, proses mengenai rapor terkunci. | Terbuka; diagnosis read-only menemukan 0 anggota aktif pada kelas target. |
| E2E-003 | Fixture P6 dan rapor demo | Snapshot rapor final `demo_siswa_rapor` berstatus `dirilis` dengan fase E, sementara SPEC dan pilihan pengguna menetapkan XII MIA 7/Fase F. Snapshot resmi tidak diubah. | Terbuka; butuh konfirmasi jika ingin membuat ulang artefak demo hanya pada clone. |
| E2E-004 | ACL routine | Assertion lama mengharuskan procedure batch tidak ada, padahal migration 24_1 mempertahankannya tanpa TCL/GRANT Kepsek. Tes sekarang memeriksa body bebas COMMIT/ROLLBACK, tidak ada PUBLIC di allowlist, dan role Kepsek tanpa EXECUTE. | Ditutup sebagai mismatch ekspektasi tes; 1/1, 245 assertion, exit 0 pada scratch. |
| E2E-005 | Isolasi tes | Metode kedua pada tes hardening awalnya memakai koneksi default, bukan scratch. Koneksi kini diarahkan ke `msbd_scratch_e2e`; tes negatif terarah lulus 1/1, 13 assertion. | Diperbaiki pada tes; suite penuh pascaperbaikan tetap gagal pada temuan lain. |
| E2E-006 | Storage utama | Tes artisan tanpa `LARAVEL_STORAGE_PATH` menghasilkan 41 path primary-only di `ppdb/1`/`ppdb/2`, semuanya 47 byte dan satu hash isi. | Ditutup terbatas: setelah persetujuan pengguna, hanya 41 path persis yang dihapus; count/ukuran kembali ke E0. |
| E2E-007 | Cakupan role | Route inventory berisi 245 route, tetapi matriks ekspektasi × 9 role dan seluruh alur R0–R9 belum dieksekusi. | Belum lengkap. |
| E2E-008 | Fixture batch TCL | Klon utama yang dipakai berulang kehabisan guru aktif bebas; klon bersih tidak memiliki tepat satu guru aktif untuk tiap mapel target. | Terbuka; fixture perlu isolasi data yang benar. |
| E2E-009 | Browser login | Playwright headless menolak login tidak valid dan membuka dashboard yang diharapkan untuk 17/17 akun demo (0 gagal, exit 0). Pemeriksaan halaman selain login/dashboard belum dilakukan. | Lulus terbatas; interaksi per role masih terbuka. |
| E2E-010 | Migration tahun ajaran | `2026_12_19_000001` gagal hanya pada `msbd_scratch_e2e_clean` saat memanggil `sp_buat_periode_standar(49)`: SQLSTATE P0001, prosedur mensyaratkan role PKS Kurikulum. Migration tetap Pending; transaksi mengembalikan state. | Blocker; tidak mengubah migration lama tanpa keputusan. |
| E2E-011 | Migration cleanup kelas | `2026_12_22_000004` tidak dijalankan pada klon bersih untuk mempertahankan fixture baseline; tes cleanup mendapati 120 kelas yang diharapkan belum dibersihkan. | Terbuka; migration tersebut tetap Pending dan tidak diterapkan ke database utama. |
| E2E-012 | Integrasi clone bersih | Setelah restore filtered exit 0 dan migration scratch terpilih, 30 tes: 22 lulus, 8 gagal, 0 error, 0 skipped, exit 1. Detail ada di `restore-clean-check.txt`. | Gagal; suite belum dapat dinyatakan selesai. |
| E2E-013 | Rekap absensi pratinjau | Baseline `fn_rekap_kehadiran` dihitung setelah fixture menyisipkan detail sakit, lalu ekspektasi menambahkan `1` lagi. Baseline read-only sebelum fixture: `sakit=0`. | Ditutup sebagai kesalahan urutan fixture; baseline dipindah sebelum insert. Tes terarah 1/1 lulus, 12 assertion, exit 0. Bukti: `attendance-preview.md`. |
| E2E-014 | Data anggota/guru demo | Pada clone bersih, XII MIA 3 dan XII MIA 7 masing-masing memiliki 0 anggota aktif; terdapat 13 guru aktif tetapi hanya 2 tanpa penugasan wali. | Terbuka; menyebabkan kegagalan fixture demo nilai dan batch TCL. |
| E2E-015 | Migration 19_1 scratch | Percobaan awal dengan maintenance (`current_user=postgres`) gagal karena prosedur periode mensyaratkan `app_owner`; retry eksplisit dengan `DB_CONNECTION=pgsql_owner` sukses. | Ditutup pada clone; tidak ada migration di database utama. |
| E2E-016 | R4 simpan prestasi | POST awal gagal HTTP 500 / SQLSTATE `42501` karena `exists()` menghasilkan `SELECT *` pada `keanggotaan_kelas`. Perubahan memakai `value('id_keanggotaan')`; tes PostgreSQL scratch lulus 1/1, 15 assertion, exit 0, termasuk GET read-back di test harness. Browser POST menyimpan record tetapi daftar browser tidak menampilkannya setelah redirect/GET ulang; exit 1. Tidak ada grant baru. | Sebagian diperbaiki; browser read-after-write masih terbuka. Uji fiktif yang tertinggal dibersihkan dari scratch. |
| E2E-017 | Isolasi koneksi runtime R4 | Satu probe `e2e-runtime-check.php` memakai `pgsql_maintenance` ke `msbd_tubes_kel7` karena hanya `DB_DATABASE` dioverride, bukan `DB_DATABASE_MAINTENANCE`. | Insiden read-only: hanya `SELECT current_database()`, tanpa write/DDL. Server dihentikan; konfigurasi koneksi kemudian dioverride ke `msbd_scratch_e2e_rerun_20261208_1510` dan probe memverifikasi database/storage klon. |

## Perintah validasi utama

- SQLite: 347 lulus, 4.045 assertion, 0 gagal, 0 skipped; exit 0 setelah menggunakan maintenance bypass hanya melalui environment proses.
- PostgreSQL `msbd_scratch_e2e`: 30 tes, 25 lulus, 5 gagal, 0 error, 0 skipped; exit 1.
- PostgreSQL `msbd_scratch_e2e_clean` (run terakhir): 30 tes, 25 lulus, 5 gagal, 0 error, 0 skipped; exit 1.
- `npm run build`: exit 0, dengan warning opsional `fontaine`.
