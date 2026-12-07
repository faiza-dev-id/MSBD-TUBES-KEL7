# Daftar Perubahan untuk Memperbarui Laporan Proyek

## Batas perbandingan

Dokumen laporan lama `.docx` tidak ditemukan di repository yang diaudit. Perubahan berikut adalah daftar berbasis skema fresh dan dokumentasi saat ini, bukan klaim perbandingan baris demi baris dengan naskah lama. Pemilik laporan perlu mencocokkannya manual dengan naskah dan revisi dosen.

## Fakta struktur yang harus diperbarui

Hasil katalog database `msbd_scratch_rubrikaudit_20260612`:

| Objek | Jumlah saat audit |
|---|---:|
| Tabel publik | 90 |
| View | 19 |
| Materialized view | 1 |
| Function / procedure / trigger | 56 / 15 / 69 |
| Role aplikasi | 9 |
| Permission / assignment role-permission | 64 / 101 |
| Tabel RLS / policy | 24 / 76 |
| Index B-tree / GiST / GIN | 307 / 3 / 0 |
| Constraint PK / FK / UNIQUE / CHECK / EXCLUDE | 90 / 137 / 72 / 105 / 3 |
| Kolom JSONB / tsvector | 10 / 0 |

ERD saat ini menggambarkan 90 entitas; kamus data memuat 90 tabel dan 694 baris kolom. Ini cocok pada jumlah, tetapi bukan pengganti pemeriksaan tiap hubungan dan aturan normalisasi. Tabel rinci dan output katalog: [`bukti/01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt) dan [`bukti/11-schema-documentation-comparison.txt`](./bukti/11-schema-documentation-comparison.txt).

**Perbedaan lingkungan penting:** katalog database utama (read-only) menunjukkan extension `btree_gist` 1.8 dan 211 signature terkait, sedangkan database fresh scratch hanya memiliki `plpgsql`. Jangan menyatakan extension contrib telah hilang dari seluruh lingkungan sampai temuan utama diselesaikan pada fase perbaikan. Lihat [`bukti/02-main-catalog-readonly.txt`](./bukti/02-main-catalog-readonly.txt) dan [`bukti/14-main-extension-residue.txt`](./bukti/14-main-extension-residue.txt).

## Perubahan model, fitur, dan alur yang perlu dicerminkan

- **Akun dan hak akses:** 9 role aplikasi (`admin`, `guru_mapel`, `kepsek`, `pks_kesiswaan`, `pks_kurikulum`, `pks_sarpras`, `siswa`, `tu`, `wali_kelas`), permission berbasis katalog, role PostgreSQL, multi-role, pemilihan role aktif, RLS, grant tabel/kolom.
- **Akademik dan jadwal:** rumpun/mapel, satu rumpun per guru, identitas kelas terstruktur (tingkat/jurusan/nomor paralel) dengan nama kanonis sebagai sumber nama dokumen, kelas-mapel, penugasan mengajar, slot, kalender, validasi jadwal dan konflik slot, pengelolaan kapasitas/kondisi fasilitas per kelas, wizard tahun ajaran baru, serta salin semester dan kenaikan kelas idempoten.
- **PPDB:** target tahun ajaran PPDB dikelola TU/PKS Kurikulum; pendaftar tidak boleh jatuh ke tahun aktif saat target belum diatur atau tidak valid.
- **Absensi:** satu detail per siswa per sesi/jam, rekap harian dan periode, status H/S/I/A/T, izin hari penuh, koreksi dan pembatasan waktu/role.
- **Penilaian:** periode, penugasan mengajar, nilai mapel dan praktikum, koreksi yang disetujui, kepribadian, ekstrakurikuler, prestasi, impor/pratinjau dan audit batch.
- **Rapor:** status draf → final → diajukan → disahkan → dirilis, data snapshot/hash, kunci nilai sumber setelah final, tanda tangan privat wali/Kepsek, PDF, QR/verifikasi publik, riwayat cetak.
- **Template rapor:** Penilaian Sumatif 1–4 tetap memakai PDF ringkas satu lembar; UTS/UAS memakai layout lengkap empat lembar dengan sikap, pengetahuan, keterampilan, ekstrakurikuler, prestasi, kehadiran, catatan, dan tanda tangan. Predikat fallback berbasis KKTP dan pemetaan A–D perlu dikonfirmasi sekolah.
- **Fitur lain:** kartu siswa dan antrean cetak ulang, legger, pengumuman, mutasi/kenaikan kelas, dashboard dan notifikasi.
- **Temuan yang harus ditulis apa adanya:** kolom legacy `rapor.rata_rata` dan `rapor.peringkat` serta view terkait masih ada di schema fresh, sementara spec menghendaki penghapusan; hasil akhir harus menunggu fase perbaikan/verifikasi berikutnya.

## Diagram yang perlu digambar ulang atau diverifikasi

1. **ERD:** buat panel terpisah untuk role/permission, akademik/jadwal, absensi, penilaian/impor, rapor/tanda tangan/cetak, kartu/pengumuman, dan identitas/PPDB. Verifikasi setiap FK/UNIQUE/EXCLUDE di PostgreSQL; jangan hanya memperbarui angka tabel.
2. **DFD/konteks:** tampilkan aktor untuk seluruh 9 role, alur pemilihan multi-role, middleware → koneksi/`SET ROLE` → RLS, serta sistem eksternal yang benar-benar digunakan.
3. **DFD rapor:** bedakan input guru, finalisasi wali, pengajuan TU, pengesahan Kepsek, rilis/cetak, verifikasi publik, dan penyimpanan tanda tangan privat.
4. **DFD absensi:** input per jam oleh guru mapel, izin wali, koreksi PKS Kesiswaan, pemakaian rekap dalam dashboard/rapor.
5. **DFD impor:** unggah → validasi/pratinjau → keputusan apply/rollback → audit.
6. Pastikan diagram lama tidak menyebut `rapor.rata_rata/peringkat` sebagai kebenaran hasil rapor tanpa menjelaskan temuan legacy.

## Tabel, gambar, dan tangkapan layar untuk laporan/presentasi

Ambil ulang dari instance/scratch yang tervalidasi. Jangan menampilkan data siswa asli atau rahasia:

- halaman login dan pemilihan role aktif; dashboard tiap role;
- menu, halaman GET utama, dan respons mobile setiap role;
- jadwal kelas yang dicocokkan dengan Lampiran A;
- absensi per jam termasuk kasus hadir, sakit, izin, alpa, terlambat dan koreksi;
- input nilai, progress, impor pratinjau dan hasil batch;
- rapor golden Lampiran B: tampilan PDF, tanda tangan, QR/verifikasi, dan riwayat cetak;
- kartu digital/PDF dan proses cetak ulang;
- bukti RLS/GRANT tanpa data rahasia serta log audit append-only;
- hasil `EXPLAIN (ANALYZE, BUFFERS)` dengan jumlah baris dan ukuran database;
- restore scratch dan tabel jumlah baris sumber/hasil;
- dua terminal untuk skenario konkurensi yang berhasil, deadlock dan rollback.

Pada audit ini hanya deadlock dan beberapa query benchmark yang dijalankan langsung; smoke screenshot seluruh role, akses file tanda tangan langsung, dan semua skenario konkurensi **TIDAK TERVERIFIKASI**. Jangan masukkan screenshot lama seolah-olah merupakan hasil audit sekarang.

## Angka pengujian yang boleh dikutip

- Harness audit scratch: SQLite **284 lulus, 0 gagal, 0 skipped, 3.492 assertions**; PostgreSQL **8 lulus, 0 gagal, 0 skipped, 514 assertions**. Sebutkan peringatan Pest SQLite yang terekam di [`bukti/00-harness-pg-scratch-tests.txt`](./bukti/00-harness-pg-scratch-tests.txt).
- Restore backup scratch mencocokkan enam jumlah baris tabel kunci; dump pertama sebagai `app_owner` gagal karena hak `cache`, lalu dump berhasil dengan koneksi maintenance.
- Deadlock dua sesi: korban exit code 3 karena deadlock; transaksi sesi lain exit code 0/COMMIT.
- Benchmark audit saat ini memakai fixture parsial (2.576.000 detail absensi, 0 nilai sintetis, 0 rapor sintetis). Angka ini **tidak dapat dipakai sebagai pengukuran setara** dengan baseline `OPTIMASI.md`; detail ada di [`bukti/17-benchmark-p9-script-scratch.txt`](./bukti/17-benchmark-p9-script-scratch.txt).
- Database utama yang dibaca katalog berbeda dari fresh scratch terkait extension `btree_gist`; jelaskan sebagai temuan terbuka, jangan disembunyikan.

## Dokumen dan klaim yang perlu diperiksa manual

- Dokumen laporan lama `.docx`, komentar/revisi dosen, DFD, diagram presentasi dan foto/screenshot tidak tersedia di repo audit; pemilik laporan harus mencocokkan secara manual.
- `docs/TEKNOLOGI_LANJUTAN.md` menyatakan extension contrib tidak digunakan, tetapi database utama memiliki `btree_gist`. Pisahkan fakta scratch vs utama dan revisi klaim setelah temuan ditangani.
- Cocokkan seluruh deliverable `SPEC_ROMBAK_V3.md` §12, terutama README, langkah migrate pada database kosong, peringatan destructive command, backup/restore, akun demo, dan hasil tes.
- Jangan menuliskan semua akun seolah autentikasi/login telah diuji; suite dashboard memakai session fixture, dan smoke semua 17 akun belum dijalankan.
- Sumber fakta audit dan perintah aktual ada di `docs/bukti/`; angka lama dari `PROGRESS.md` atau dokumen historis perlu diberi tanggal/scope dan tidak boleh digabungkan dengan hasil run sekarang.

## Pemutakhiran hasil verifikasi 2026-12-08

Hasil di bagian atas adalah snapshot audit lama; gunakan angka dan batas berikut untuk revisi laporan saat ini:

- Harness scratch final: SQLite **300/300 lulus, 3.618 assertions, 0 skipped**; PostgreSQL **18/18 lulus, 1.153 assertions, 0 skipped**; exit **0**. Keluaran penuh: [`bukti/49-stage5-stage6-final-harness.txt`](./bukti/49-stage5-stage6-final-harness.txt).
- Siklus rapor periode 2 pada XII MIA 3 terverifikasi di scratch: kelengkapan nilai, tanda tangan wali, pengajuan TU, tanda tangan/pengesahan Kepsek, PDF resmi dan catatan cetak TU, rilis, lalu tampilan siswa hanya setelah rilis. Hasil katalog ringkas: [`bukti/50-stage6-postworkflow-scratch.txt`](./bukti/50-stage6-postworkflow-scratch.txt).
- `demo:lengkapi-nilai` adalah perintah lokal fiktif yang hanya diizinkan pada database `msbd_scratch_*` dengan periode terbuka; pengulangan tidak mengubah nilai yang sudah lengkap dan periode berstatus rilis ditolak.
- Ada tes untuk tiga input pencarian terhadap payload SQLi, akses langsung file privat untuk sembilan role, default-deny RLS, isolasi rapor siswa, constraint rumpun, rollback impor master dengan baris kedua tidak valid, serta advisory lock dari dua koneksi. Batasnya: ini bukan login kata sandi browser, bukan seluruh halaman untuk setiap akun, bukan impor ekstrakurikuler end-to-end, dan bukan race-test bisnis lengkap.
- Panduan operasional baru: [`PANDUAN_COBA_RAPOR.md`](./PANDUAN_COBA_RAPOR.md). Jangan mencantumkan password atau APP_KEY; gunakan hanya kredensial demo lokal yang sudah disiapkan.
- Pengguna mengonfirmasi target fixture `demo_siswa_rapor` mengikuti SPEC/Lampiran B: X MIA 2/Fase E. Seeder yang ada sudah sesuai; tes golden P6 memverifikasi data rapor di scratch, sehingga seeder dan database utama tidak diubah.
- Tidak ada perubahan `.env`, database utama, atau migration yang diterapkan ke database utama. Tahap 7 dan Batch B/Tahap 8 belum dikerjakan.
