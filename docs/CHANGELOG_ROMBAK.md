# Changelog rombak V3

Ringkasan ini mengikuti fase pada `SPEC_ROMBAK_V3.md`. Rincian perubahan, validasi, dan keterbatasan ada pada `PROGRESS.md`.

| Fase | Ringkasan |
|---|---|
| P0 | Baseline PHP/PostgreSQL, backup, database scratch, penghapusan dependensi extension `btree_gist` dari jalur instalasi baru, serta diagnosis bootstrap schema dump. |
| P1 | Refaktor controller dan validasi request tanpa perubahan route/perilaku yang disengaja. |
| P2 | Multi-role, matriks permission, koneksi role PostgreSQL, konteks pengguna, serta fondasi RLS. |
| P3 | Model akademik, guru/mapel/kelas, jadwal dan data demo fiktif. |
| P4 | Absensi per jam, koreksi, audit, rekap dan tampilan terkait. |
| P5 | Periode penilaian, nilai mapel, kepribadian, ekstrakurikuler, koreksi, serta impor pratinjau/terapan. |
| P6 | Siklus rapor, tanda tangan, snapshot/hash, PDF, verifikasi dan pencatatan cetak. |
| P6 (layout lengkap) | Memisahkan PDF ringkas Penilaian Sumatif dari layout empat lembar UTS/UAS; menyimpan predikat/deskripsi sikap pada penilaian dan snapshot rapor. |
| P7 | Kartu pelajar, legger, pengumuman dan rekomendasi mutasi. |
| P8 | Dashboard role dan navigasi/responsivitas. |
| P9 | Optimasi berbasis EXPLAIN, dataset sintetis, pengujian konkurensi, backup/restore, dokumentasi skema dan regresi penuh (bukti akhir berada pada `PROGRESS.md`). |
| B5 | Identitas kelas terstruktur, label cetak untuk dokumen, serta fixture demo XII MIA 3/XII MIA 7 yang selaras dengan Lampiran A/B (validasi scratch dicatat di `PROGRESS.md`). |
| B6 | Cleanup tahun ajaran masa depan pada scratch melalui dry-run/rollback dan migration aditif. |
| B7 | Pratinjau dan eksekusi kenaikan kelas idempoten dengan pembuatan kelas tujuan otomatis dalam transaksi. |
| B8 | Target tahun ajaran PPDB terkonfigurasi; fallback ke tahun aktif dicegah. |
| B9 | Wizard PKS 1 untuk membuat tahun ajaran, dua semester, periode standar, dan kelas paralel. |
| B5 (penyederhanaan) | Menghapus label cetak khusus kelas; daftar, kartu, jadwal, dan rapor memakai nama kelas kanonis. |
| Aturan penilaian terbaru | Mengganti enam tahap lama menjadi tiga tahap aktif per semester (dua Laporan Sumatif dan UAS), mengarsipkan periode lama, dan menerapkan pemetaan fase sekolah X=A/B, XI=C/D, XII=E/F untuk Ganjil/Genap. |

