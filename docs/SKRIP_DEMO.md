# Skrip Demo Proyek (12–15 Menit)

## Persiapan aman

- Siapkan browser lokal, dua jendela PowerShell/`psql`, dan akun demo lokal yang sudah diseed. Jangan tampilkan nilai password, `.env`, `APP_KEY`, data pribadi, atau backup.
- Untuk semua operasi database, gunakan hanya database dengan prefix `msbd_scratch_`. Jangan gunakan `migrate:fresh`, `DROP`, atau script demo pada database utama.
- Skrip besar `php artisan demo:seed-besar --confirm` saat audit berhenti karena fixture mencoba tanggal mendatang menurut `CURRENT_DATE` database. Jangan menjanjikan benchmark penuh sampai mismatch tanggal diperbaiki dan seeding diulang pada scratch.
- Hasil audit saat ini dan bukti lengkap ada di [`AUDIT_RUBRIK.md`](./AUDIT_RUBRIK.md) dan [`bukti/`](./bukti/).

## Alur presentasi

| Menit | Rubrik | Demo dan perintah | Hasil yang diharapkan |
|---|---|---|---|
| 0:00–1:00 | 1. Analisis masalah/kebutuhan | Buka `docs/SPEC_ROMBAK_V3.md` (masalah, sembilan role, tujuan) dan `docs/ASUMSI_DAN_KONFIRMASI.md`. Tunjukkan kebutuhan sekolah mana yang menjadi asumsi. | Dosen melihat trace kebutuhan dan asumsi; klaim di laporan lama `.docx` masih perlu dicocokkan. |
| 1:00–2:15 | 2. Perancangan basis data | Buka `docs/ERD_V3.md`, `docs/KAMUS_DATA.md`, lalu tampilkan inventaris [`bukti/01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt). Bila katalog sudah dibangun pada scratch yang disetujui: `psql -X -h 127.0.0.1 -p 5432 -U app_owner -d msbd_scratch_demo_20260612 -c "SELECT count(*) FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE';"` | Jumlah tabel terukur, lalu jelaskan ERD/kamus dan constraint. Target fresh yang diaudit memiliki 90 tabel; jangan jalankan query ke database utama saat demo. |
| 2:15–4:00 | 3. SQL/database programming | Tampilkan source view `vw_rekap_absensi_siswa`, CTE kehadiran di migration P4, dan `database/sql/demo/benchmark_p9.sql`. Tunjukkan function/procedure dan trigger dari tabel katalog di laporan. | Dosen melihat multi-JOIN, CTE, agregasi `FILTER`, window function, trigger dan pemrograman PL/pgSQL. |
| 4:00–5:30 | 4. Optimasi/transaksi/recovery | Tampilkan output `EXPLAIN (ANALYZE, BUFFERS)` tersimpan di [`bukti/17-benchmark-p9-script-scratch.txt`](./bukti/17-benchmark-p9-script-scratch.txt) beserta caveat fixture parsial. Untuk deadlock pada scratch tanpa data aplikasi, buka dua terminal dan ganti nama target dengan scratch unik yang sudah dipastikan ada: `psql -X -h 127.0.0.1 -p 5432 -U app_owner -d msbd_scratch_demo_20260612 -v session_a=true -f database/sql/demo/deadlock_demo.sql`, lalu jalankan lagi dengan `-v session_a=false` hampir bersamaan. | Salah satu sesi dibatalkan deadlock (exit 3); sesi lain commit (exit 0). Jika timing tidak sinkron, ulangi hanya pada scratch. Restore evidence: `bukti/05-backup-restore-scratch.txt`. |
| 5:30–7:00 | 5. Keamanan/kontrol | Buka `docs/MATRIKS_HAK_AKSES.md`, `docs/KEAMANAN.md`, serta policy/GRANT di inventaris. Tampilkan hasil penolakan UPDATE/DELETE pada `log_audit` di [`bukti/10-security-role-checks-scratch.txt`](./bukti/10-security-role-checks-scratch.txt). Jangan mencoba menulis ke database utama. | Tunjukkan 9 role, RLS, GRANT minimum dan audit append-only. Sampaikan jujur bahwa uji injection dan akses HTTP langsung ke file privat belum terverifikasi. |
| 7:00–7:45 | 6. Teknologi lanjutan | Tampilkan hasil query extension/tipe di [`bukti/01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt) dan temuan beda environment di [`bukti/14-main-extension-residue.txt`](./bukti/14-main-extension-residue.txt). | Ada JSONB dan materialized view; tidak ada tsvector/partisi/replikasi. Bedakan scratch fresh dari database utama yang memiliki `btree_gist`. |
| 7:45–10:15 | 7. Aplikasi | Buka aplikasi lokal, login memakai username demo satu peran yang telah disetujui, tanpa memperlihatkan password. Gunakan **`demo_tu`** untuk menu **Cap dan Identitas Dokumen**: unggah cap/logo fiktif, periksa pratinjau tata letak, lalu verifikasi cap muncul pada PDF resmi dan notifikasi diterima `demo_kepsek`. Tunjukkan dashboard, absensi per jam, input/progres nilai, rapor/verifikasi, dan kartu bila fixture ada. Ulangi pergantian role hanya untuk akun multi-role. | Menu identitas hanya tersedia bagi TU; Admin hanya melihat pengaturan teknis. Berkas cap tidak dibuka/ditampilkan langsung di browser; cap hanya tampak di PDF resmi yang dirender server. Tunjukkan jejak audit untuk perubahan. Jangan mengklaim semua 17 akun/semua halaman diuji: hasil audit terdahulu hanya membuktikan smoke halaman dan alur yang tercatat dalam laporan. |
| 10:15–11:45 | 8. Pengujian/evaluasi | Jalankan harness hanya pada nama scratch baru yang secara eksplisit disetujui: `.\scripts\run-all-tests.ps1 -ScratchDatabase msbd_scratch_demo_<inisial>`. Harness membangun ulang database scratch yang disebut dan menjalankan SQLite + tes PostgreSQL. | Hasil audit terdahulu: SQLite 284 lulus/0 gagal/0 skipped; PostgreSQL 8 lulus/0 gagal/0 skipped. Catat ulang hasil terbaru beserta exit code saat demo. Tidak ada skipped yang boleh disebut lulus. |
| 11:45–13:00 | 9. Dokumentasi/presentasi | Tampilkan `docs/PROGRESS.md`, changelog, audit, daftar pembaruan laporan dan skrip ini. Tunjukkan `docs/bukti/` sebagai keluaran perintah, bukan gambar hasil rekayasa. | Setiap klaim memiliki lokasi bukti dan temuan yang belum diverifikasi tetap dinyatakan terbuka. |
| 13:00–14:00 | 10. Kolaborasi/kepemimpinan | Tampilkan `git shortlog -sn` dan [`bukti/04-git-collaboration-stats.txt`](./bukti/04-git-collaboration-stats.txt). Setelah itu tunjukkan pembagian tugas, notulen, papan tugas, PR, dan kontribusi yang disiapkan anggota. | Statistik menunjukkan author commit, bukan kontribusi tim. Jangan menyimpulkan kontribusi anggota tanpa bukti kerja. |

## Perintah aman untuk persiapan tes

Harness menolak nama database non-scratch dan membangun ulang database scratch yang diberikan, termasuk menghapus database scratch bernama sama bila sudah ada. Gunakan nama baru yang unik dan pastikan belum berisi data scratch yang ingin dipertahankan; jangan menambahkan `-DropDatabase` kecuali memang ingin harness menghapus database scratch bernama sama.

```powershell
.\scripts\run-all-tests.ps1 -ScratchDatabase msbd_scratch_demo_20260612
```

Jalankan seeder performa hanya setelah tanggal fixture dan tanggal database selaras; pada audit ini seeder terhenti saat `2026-12-07` dianggap tanggal mendatang oleh database dengan `CURRENT_DATE=2026-12-06`. Jika seeding berhenti, jangan lanjutkan benchmark seolah-olah 180 hari/nilai/rapor telah tersedia.

## Pertanyaan yang mungkin ditanyakan dosen

- **Apakah proyek terdistribusi/Big Data?** Belum dibuktikan. Bukti sekarang adalah fitur PostgreSQL JSONB/materialized view, bukan replikasi aktif atau sistem Big Data.
- **Apakah semua tes hijau?** Harness audit yang dijalankan melaporkan 284 SQLite dan 8 PostgreSQL lulus, tanpa gagal/skipped. Itu bukan bukti semua jalur UI seluruh akun lulus.
- **Mengapa benchmark sekarang berbeda dari dokumen?** Fixture audit berhenti karena batas tanggal; query memakai data parsial sehingga angka bukan benchmark setara.
- **Apakah database utama bebas extension contrib?** Tidak dapat diklaim; pemeriksaan katalog read-only melihat `btree_gist` pada database utama. Tidak ada extension yang diubah selama audit.
- **Apakah semua kontribusi tim terbukti lewat Git?** Tidak. Statistik commit perlu dilengkapi PR, papan tugas, notulen, dan artefak kontribusi per anggota.
