# Asumsi dan Konfirmasi

## Dasar teknis P0

- `database/schema/pgsql-schema.sql` adalah checkpoint schema Laravel yang mencatat migration 1–28. Fresh install menggunakan schema dump tersebut lalu menjalankan migration setelah checkpoint; menjalankan semua migration dari nomor 1 bukan jalur bootstrap yang didukung oleh repository saat ini.
- Tidak menggunakan extension PostgreSQL contrib. Diagnosis pada scratch hanya menemukan `plpgsql`. Referensi `btree_gist` di migration dan schema dump dihapus atas izin eksplisit; constraint EXCLUDE berbasis range tetap tervalidasi tanpa extension tersebut.
- Kesetaraan fresh/upgrade dinilai dari tabel, kolom, constraint, routine, view, trigger, ownership, dan ACL, bukan kesamaan byte dump. Ketiga scratch memiliki jumlah objek yang sama dan ACL/ownership sama.
- Diff schema-only memiliki dua perbedaan yang dipertahankan dan dilaporkan: upgrade memiliki komentar kosong pada schema `public`, dan posisi fisik `dokumen_siswa.is_aktif` berbeda. Himpunan dan definisi kolom sama. Tidak ada normalisasi atau perubahan database untuk menyembunyikan perbedaan ini.
- Tes aplikasi saat ini mensyaratkan SQLite `:memory:`. Pada baseline, koneksi PostgreSQL aplikasi diarahkan ke `msbd_scratch_test`; suite ini bukan suite integrasi PostgreSQL khusus.
- `database/sql/dcl/02_privileges.sql` tidak diubah. Saat diaplikasikan pada scratch, dua grant sequence menunjuk sequence yang tidak ada dan satu pernyataan `ALTER FUNCTION` gagal sintaks. `psql` tetap exit 0 dan melanjutkan pernyataan lain; ACL katalog yang dihasilkan sama pada ketiga scratch.

## Konfirmasi sebelum pekerjaan terkait

- Jika “setara” harus mencakup urutan fisik kolom dan komentar schema yang identik, tentukan apakah kedua perbedaan `pg_dump` tersebut perlu diseragamkan pada fase database. Belum ada perubahan untuk menyamarkannya.
- Sebelum mengubah `database/sql/dcl/02_privileges.sql`, konfirmasi perbaikan yang diinginkan untuk dua sequence yang tidak ada dan pernyataan `ALTER FUNCTION` yang salah. File tersebut sudah memiliki perubahan lokal sebelumnya dan dipertahankan.
- Tidak ada fakta/data sekolah yang diasumsikan atau direka selama P0. Nilai sekolah dan data demo harus mengikuti sumber acuan spesifikasi atau dikonfirmasi sebelum digunakan.
