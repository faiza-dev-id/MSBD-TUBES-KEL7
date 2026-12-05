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

Bagian ini diperbarui setelah benchmark sebelum/sesudah dijalankan pada data scratch. Setiap query harus memuat waktu eksekusi, buffer hit/read, dan perubahan node/rencana yang relevan; jangan menyimpulkan peningkatan hanya dari keberadaan indeks.

| Query | Sebelum: waktu / buffers / node | Sesudah: waktu / buffers / node | Catatan |
|---|---|---|---|
| Rekap absensi semester | Menunggu pengukuran | Menunggu pengukuran | |
| Progres nilai kelas × mapel | Menunggu pengukuran | Menunggu pengukuran | |
| Kelengkapan/rapor aktif | Menunggu pengukuran | Menunggu pengukuran | |
| Daftar anomali absensi | Menunggu pengukuran | Menunggu pengukuran | |

