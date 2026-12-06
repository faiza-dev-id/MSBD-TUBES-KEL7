# Optimasi PostgreSQL dan bukti pengukuran

## Dataset

Gunakan `php artisan demo:seed-besar --confirm` hanya pada environment `local` dengan `pgsql_maintenance` menunjuk ke database `msbd_scratch_*`. Seeder menghasilkan data fiktif (2.000 siswa, 60 kelas, 80 guru, 180 hari efektif, delapan slot per hari, nilai tiga periode, dan rapor draf); trigger audit dan validasi tetap aktif.

Catat jumlah baris sebenarnya, ukuran database/tabel, waktu seeding, versi PostgreSQL, dan nama scratch di `PROGRESS.md`.

## Query yang diukur

Jalankan `database/sql/demo/benchmark_p9.sql` sebelum dan sesudah migration indeks dengan nilai fixture dari scratch. Keempat query adalah:

1. `fn_rekap_kehadiran` untuk satu siswa dan satu rentang semester, ditambah agregasi detail dasarnya agar penggunaan indeks terlihat pada rencana.
2. `vw_progres_nilai` yang difilter menurut kelas dan periode.
3. Jumlah rapor berstatus aktif menurut semester/periode.
4. `vw_anomali_absensi_harian` untuk satu kelas.

Gunakan `psql -X -v ON_ERROR_STOP=1`, simpan keluaran `EXPLAIN (ANALYZE, BUFFERS, VERBOSE)`, dan jangan menghapus `ANALYZE` atau mengubah query di antara dua pengukuran. Isi parameter dari baris P9 sintetis, bukan data sekolah.

## Indeks

- Migration `2026_12_15_000001_add_p9_query_indexes.php` menambahkan indeks B-tree pada FK publik yang belum memiliki indeks dengan prefix kolom FK yang sama.
- Indeks dibuat `CONCURRENTLY` agar tidak mengunci penulisan tabel selama build. Migration tidak memakai extension contrib.
- Indeks parsial khusus rapor aktif tidak dipertahankan: pada dataset ukur planner memilih indeks FK periode yang juga mendukung query tersebut, sedangkan indeks parsial tambahan tidak dipakai.
- Indeks kebutuhan absensi/nilai yang sudah ada dipertahankan. Penambahan indeks harus ditinjau kembali memakai workload aktual; indeks meningkatkan biaya tulis dan penggunaan disk.

## Hasil aktual

Benchmark tiga kali dijalankan sebelum dan sesudah migration indeks pada scratch dengan dataset sintetis identik. Catatan hasil menghindari kesimpulan bahwa setiap indeks pasti mempercepat workload.

| Query | Sebelum: waktu / buffers / node | Sesudah: waktu / buffers / node | Catatan |
|---|---|---|---|
| Rekap absensi semester | Median 15,331 ms; 16.915 hit / 255 read; `Function Scan` | Median 14,769 ms; 16.916 hit / 310 read; `Function Scan` | Rencana tidak berubah; perbedaan waktu kecil dan tidak membuktikan manfaat indeks P9. |
| Progres nilai kelas × mapel | Median 0,649 ms; 312 hit / 14 read; `Seq Scan` 2.015 baris | Median 0,463 ms; 309 hit / 14 read; `Index Scan` `p9_fk_76689c9cd5f50a0b_idx` | Node scan berubah dari sequential menjadi indeks; waktu median turun sekitar 29%. |
| Kelengkapan/rapor aktif | Median 0,434 ms; 118 hit; `Bitmap Index Scan` `rapor_status_periode_p6_idx` | Median 0,415 ms; 166 hit; `Index Scan` `p9_fk_471b7f656745a521_idx` | Rencana memakai indeks FK P9; waktu median turun sekitar 4%, bukan peningkatan besar. |
| Daftar anomali absensi | Median 65,812 ms; 24.709 hit / 625 read | Median 64,564 ms; 24.086 hit / 758 read | Rencana serupa; peningkatan waktu sekitar 2% tidak meyakinkan. |

Waktu adalah median tiga pengukuran `EXPLAIN (ANALYZE, BUFFERS, VERBOSE)` pada dua database scratch berisi dataset identik. Hitungan buffer di tabel adalah total query pada pengukuran pertama; untuk node scan nilai relevan juga dicatat di atas. Query pendukung 1a (agregasi `detail_absensi`) memiliki median 0,883 ms sebelum dan 0,784 ms sesudah, dengan 743 dan 744 buffer hit; kedua rencana memakai indeks absensi P4 yang sudah ada. Karena manfaat indeks baru terbatas pada query progres nilai dan jumlah rapor, tinjau kembali indeks P9 terhadap workload sekolah sebelum menambah indeks serupa.

Pada `msbd_scratch_p9before`, pengukuran katalog setelah seeding menunjukkan ukuran database 1.727 MB dengan 2.880.005 baris `detail_absensi`, 2.002 siswa, 183 kelas, 93 guru, 6.016 `penilaian_mapel`, dan 6.001 rapor. Durasi proses seeding tidak tercatat pada eksekusi awal; angka ukuran dan baris di atas adalah pengukuran langsung, bukan estimasi.

## Validasi ulang dataset P9 besar — 2026-12-07

Perbaikan `SeedLargeDemoDataset` mengambil tanggal efektif dari PostgreSQL, bukan jam PHP, dan membatasi rentangnya hingga `CURRENT_DATE`. Pada `msbd_scratch_p5large_7e21`, seed penuh menghasilkan 60 kelas, 2.000 siswa, 80 guru, 180 hari efektif, 2.880.000 detail absensi, 86.400 sesi, 6.000 nilai, dan 6.000 draf. Eksekusi penuh yang diamati memerlukan 159,1 detik. Pengulangan idempoten sesudah indeks dipulihkan selesai dalam 10,1 detik; outputnya tersimpan di `bukti/40-seed-large-database-clock.txt`.

Validasi SQL mencatat rentang hari efektif `2026-03-31`–`2026-12-07`, tepat 180 tanggal dan semuanya `<= CURRENT_DATE` (`bukti/41-seed-large-date-validation.txt`). Ukuran database pada pengulangan idempoten adalah 1.780 MB; ukuran ini tidak disamakan dengan hasil seed penuh sebelum benchmark karena pengukuran dilakukan pada keadaan indeks yang berbeda.

Benchmark di scratch yang sama mengukur tiga kali sebelum/sesudah indeks; tabel berikut menggunakan median `Execution Time`:

| Query | Indeks dilepas sementara | Indeks dipulihkan | Catatan |
|---|---:|---:|---|
| Rekap kehadiran satu siswa | 16,224 ms | 15,485 ms | Rencana tetap `Function Scan`; selisih kecil. |
| Agregasi dasar detail absensi | 0,977 ms | 0,849 ms | Kedua rencana memakai indeks absensi P4. |
| Progres nilai kelas/periode | 0,728 ms | 0,505 ms | Rencana beralih dari `Seq Scan` ke `Index Scan` pada `penilaian_mapel`. |
| Jumlah rapor aktif | 0,964 ms | 0,510 ms | Indeks FK periode dipakai setelah dipulihkan. |
| Anomali absensi kelas | 70,268 ms | 66,248 ms | Perubahan kecil; belum membuktikan peningkatan stabil. |

Setelah benchmark, katalog mengonfirmasi 80 indeks `p9_fk_*` telah dipulihkan. Keluaran lengkap `EXPLAIN (ANALYZE, BUFFERS, VERBOSE)` tersimpan sebagai enam berkas `bukti/38-p9-explain-before-*.txt` dan `bukti/39-p9-explain-after-*.txt`. Angka ini adalah pengukuran scratch sintetis, bukan SLA atau jaminan peningkatan pada workload sekolah. Scratch khusus telah dihapus dan ketiadaannya diverifikasi setelah bukti disimpan.

