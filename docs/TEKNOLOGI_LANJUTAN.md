# Teknologi PostgreSQL lanjutan

## JSONB

JSONB sudah digunakan untuk snapshot/konteks dan payload data yang memang bersifat fleksibel. Untuk kolom yang sering difilter, prioritaskan kolom relasional dan indeks B-tree; tambahkan GIN hanya jika query aktual dan pengukuran membuktikannya. Jangan menaruh identitas, relasi, atau aturan integritas penting hanya di JSONB.

## Pencarian teks

Ekstensi contrib tidak digunakan di lingkungan ini. Bila pencarian siswa/guru perlu dioptimalkan, gunakan `to_tsvector`/`to_tsquery` atau kolom tsvector terindeks GIN bawaan PostgreSQL. Bandingkan hasil dan `EXPLAIN (ANALYZE, BUFFERS)` dengan query saat ini sebelum menambah kolom atau indeks.

## Partisi log

`log_audit` dan `log_login` belum dipartisi. Perubahan partisi memerlukan pengujian ulang trigger append-only, retensi, indeks unik, pemulihan backup, dan kompatibilitas query audit; jangan melakukan migrasi partisi tanpa rencana maintenance dan bukti beban. `detail_absensi` tidak dipartisi karena relasi/FK dan triggernya.

## Materialized view

`mv_rekap_kehadiran_harian` sudah tersedia untuk ringkasan yang boleh direfresh. Refresh harus menggunakan koneksi berwenang dan `REFRESH MATERIALIZED VIEW CONCURRENTLY` setelah indeks unik yang dipersyaratkan tersedia; jangan menjadikan materialized view satu-satunya sumber kebenaran.

## Replikasi

Replikasi primary→standby hanya panduan operasional untuk tahap infrastruktur berikutnya dan tidak dijalankan pada P9. Uji failover, backup/PITR, dan konsistensi audit harus tersedia sebelum replikasi dipakai untuk produksi.
