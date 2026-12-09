# Skrip Demo Proyek (12–15 Menit)

> **Status verifikasi terbaru (2026-12-08):** harness scratch baru lulus dengan SQLite **300/300** dan PostgreSQL **18/18**, masing-masing **0 skipped**, exit **0**. Rangkaian rapor periode 2 juga sudah diuji pada kelas XII MIA 3. Baca langkah lengkap pada [`PANDUAN_COBA_RAPOR.md`](./PANDUAN_COBA_RAPOR.md); angka historis di bukti lama tetap diberi tanggal/scope.

## Persiapan aman

- Siapkan browser lokal, dua jendela PowerShell/`psql`, dan akun demo lokal yang sudah diseed. Jangan tampilkan nilai password, `.env`, `APP_KEY`, data pribadi, atau backup.
- Untuk semua operasi database, gunakan hanya database dengan prefix `msbd_scratch_`. Jangan gunakan `migrate:fresh`, `DROP`, atau script demo pada database utama.
- Seeder performa sudah disesuaikan agar memilih hari efektif dari PostgreSQL dan tidak melewati `CURRENT_DATE`. Pada scratch uji, seeder membuat 2.880.000 detail absensi, 86.400 sesi, 6.000 nilai, dan 6.000 draf dalam 180 hari efektif; bukti seed dan validasi tanggal ada di [`bukti/40-seed-large-database-clock.txt`](./bukti/40-seed-large-database-clock.txt) dan [`bukti/41-seed-large-date-validation.txt`](./bukti/41-seed-large-date-validation.txt). Dataset sudah dibersihkan bersama scratch setelah benchmark.
- Hasil audit saat ini dan bukti lengkap ada di [`AUDIT_RUBRIK.md`](./AUDIT_RUBRIK.md) dan [`bukti/`](./bukti/).

## Alur presentasi

Untuk demo implementasi TCL subbab 4.2.4 di DBeaver, jalankan [`04_tcl_transaksi.sql`](../database/sql/demo/04_tcl_transaksi.sql) pada database scratch; rincian tahapan dan hasil yang diharapkan ada di [`TCL_DAN_KONKURENSI.md`](./TCL_DAN_KONKURENSI.md).

| Menit | Rubrik | Demo dan perintah | Hasil yang diharapkan |
|---|---|---|---|
| 0:00–1:00 | 1. Analisis masalah/kebutuhan | Buka `docs/SPEC_ROMBAK_V3.md` (masalah, sembilan role, tujuan) dan `docs/ASUMSI_DAN_KONFIRMASI.md`. Tunjukkan kebutuhan sekolah mana yang menjadi asumsi. | Dosen melihat trace kebutuhan dan asumsi; klaim di laporan lama `.docx` masih perlu dicocokkan. |
| 1:00–2:15 | 2. Perancangan basis data | Buka `docs/ERD_V3.md`, `docs/KAMUS_DATA.md`, lalu tampilkan inventaris [`bukti/01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt). Bila katalog sudah dibangun pada scratch yang disetujui: `psql -X -h 127.0.0.1 -p 5432 -U app_owner -d msbd_scratch_demo_20260612 -c "SELECT count(*) FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE';"` | Jumlah tabel terukur, lalu jelaskan ERD/kamus dan constraint. Target fresh yang diaudit memiliki 90 tabel; jangan jalankan query ke database utama saat demo. |
| 2:15–4:00 | 3. SQL/database programming | Tampilkan source view `vw_rekap_absensi_siswa`, CTE kehadiran di migration P4, dan `database/sql/demo/benchmark_p9.sql`. Tunjukkan function/procedure dan trigger dari tabel katalog di laporan. | Dosen melihat multi-JOIN, CTE, agregasi `FILTER`, window function, trigger dan pemrograman PL/pgSQL. |
| 4:00–5:30 | 4. Optimasi/transaksi/recovery | Tampilkan hasil benchmark tiga pengukuran sebelum/sesudah pada [`OPTIMASI.md`](./OPTIMASI.md) dan keluaran `EXPLAIN (ANALYZE, BUFFERS, VERBOSE)` di [`bukti/38-p9-explain-before-1.txt`](./bukti/38-p9-explain-before-1.txt) sampai [`bukti/39-p9-explain-after-3.txt`](./bukti/39-p9-explain-after-3.txt). Hanya progres nilai dan jumlah rapor yang menunjukkan perubahan node scan; waktu query lain berubah kecil. Untuk deadlock pada scratch tanpa data aplikasi, buka dua terminal dan ganti nama target dengan scratch unik yang sudah dipastikan ada: `psql -X -h 127.0.0.1 -p 5432 -U app_owner -d msbd_scratch_demo_20260612 -v session_a=true -f database/sql/demo/deadlock_demo.sql`, lalu jalankan lagi dengan `-v session_a=false` hampir bersamaan. | Salah satu sesi dibatalkan deadlock (exit 3); sesi lain commit (exit 0). Jika timing tidak sinkron, ulangi hanya pada scratch. Restore evidence: `bukti/05-backup-restore-scratch.txt`. |
| 5:30–7:00 | 5. Keamanan/kontrol | Buka `docs/MATRIKS_HAK_AKSES.md`, `docs/KEAMANAN.md`, serta policy/GRANT di inventaris. Tampilkan hasil penolakan UPDATE/DELETE pada `log_audit` di [`bukti/10-security-role-checks-scratch.txt`](./bukti/10-security-role-checks-scratch.txt), lalu uji HTTP filter dan path file privat sesuai bukti terkini. Jangan mencoba menulis ke database utama. | Tunjukkan 9 role, RLS, GRANT minimum dan audit append-only. Tiga input pencarian diuji terhadap payload SQLi; path tanda tangan/cap diuji untuk sembilan role dan ditolak. Browser E2E dan race bisnis belum diverifikasi. |
| 7:00–7:45 | 6. Teknologi lanjutan | Tampilkan hasil query extension/tipe di [`bukti/01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt) dan temuan beda environment di [`bukti/14-main-extension-residue.txt`](./bukti/14-main-extension-residue.txt). | Ada JSONB dan materialized view; tidak ada tsvector/partisi/replikasi. Bedakan scratch fresh dari database utama yang memiliki `btree_gist`. |
| 7:45–10:15 | 7. Aplikasi | Buka aplikasi lokal yang dipastikan memakai scratch. Ikuti [`PANDUAN_COBA_RAPOR.md`](./PANDUAN_COBA_RAPOR.md): lihat rapor periode 1 sebagai `demo_siswa_rapor`; cetak resmi sebagai TU; tunjukkan alur periode 2 XII MIA 3 dari tanda tangan/cap hingga rilis. Jangan memperlihatkan kata sandi atau path berkas privat. | Smoke HTTP dashboard mencakup 17 akun melalui session fixture, bukan login kata sandi nyata. Halaman inti untuk beberapa akun sekunder juga diuji; jangan mengklaim semua halaman bagi setiap akun atau browser E2E sudah lulus. |
| 10:15–11:45 | 8. Pengujian/evaluasi | Jalankan harness hanya pada scratch baru: `.\scripts\run-all-tests.ps1 -ScratchDatabase msbd_scratch_demo_<inisial>`. Harness membangun ulang scratch dan menjalankan SQLite serta integrasi PostgreSQL; harness ini juga menjalankan siklus rapor periode 2 dan meninggalkan rapor rilis di scratch. | Hasil aktual 2026-12-08: SQLite **300/300 lulus, 3.618 assertions, 0 skipped**; PostgreSQL **18/18 lulus, 1.153 assertions, 0 skipped**; exit **0**. Log: [`bukti/49-stage5-stage6-final-harness.txt`](./bukti/49-stage5-stage6-final-harness.txt). |
| 11:45–13:00 | 9. Dokumentasi/presentasi | Tampilkan `docs/PROGRESS.md`, changelog, audit, daftar pembaruan laporan dan skrip ini. Tunjukkan `docs/bukti/` sebagai keluaran perintah, bukan gambar hasil rekayasa. | Setiap klaim memiliki lokasi bukti dan temuan yang belum diverifikasi tetap dinyatakan terbuka. |
| 13:00–14:00 | 10. Kolaborasi/kepemimpinan | Tampilkan `git shortlog -sn` dan [`bukti/04-git-collaboration-stats.txt`](./bukti/04-git-collaboration-stats.txt). Setelah itu tunjukkan pembagian tugas, notulen, papan tugas, PR, dan kontribusi yang disiapkan anggota. | Statistik menunjukkan author commit, bukan kontribusi tim. Jangan menyimpulkan kontribusi anggota tanpa bukti kerja. |

## Perintah aman untuk persiapan tes

Harness menolak nama database non-scratch dan membangun ulang database scratch yang diberikan, termasuk menghapus database scratch bernama sama bila sudah ada. Gunakan nama baru yang unik dan pastikan belum berisi data scratch yang ingin dipertahankan; jangan menambahkan `-DropDatabase` kecuali memang ingin harness menghapus database scratch bernama sama.

```powershell
.\scripts\run-all-tests.ps1 -ScratchDatabase msbd_scratch_demo_20260612
```

Seeder performa menggunakan kalender PostgreSQL sampai `CURRENT_DATE`; bukti validasi pada scratch terakhir mencatat 180 hari dari `2026-03-31` sampai `2026-12-07`. Jangan lanjutkan benchmark bila seeder atau pemeriksaan jumlah baris gagal.

## Pertanyaan yang mungkin ditanyakan dosen

- **Apakah proyek terdistribusi/Big Data?** Belum dibuktikan. Bukti sekarang adalah fitur PostgreSQL JSONB/materialized view, bukan replikasi aktif atau sistem Big Data.
- **Apakah semua tes hijau?** Harness terakhir pada 2026-12-08 melaporkan 300 SQLite dan 18 PostgreSQL lulus, tanpa gagal/skipped. Cakupan session fixture dan keamanan bertambah; login browser nyata, visual E2E, serta race bisnis masih belum diverifikasi.
- **Apa hasil benchmark?** Database scratch berisi 180 hari efektif dan 2,88 juta detail absensi. Hasil median dan batas interpretasinya ada di `docs/OPTIMASI.md`; benchmark tidak mewakili SLA produksi.
- **Apakah database utama bebas extension contrib?** Tidak dapat diklaim; pemeriksaan katalog read-only melihat `btree_gist` pada database utama. Tidak ada extension yang diubah selama audit.
- **Apakah semua kontribusi tim terbukti lewat Git?** Tidak. Statistik commit perlu dilengkapi PR, papan tugas, notulen, dan artefak kontribusi per anggota.
