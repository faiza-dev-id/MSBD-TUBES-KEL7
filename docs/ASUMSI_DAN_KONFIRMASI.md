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

## Dasar teknis P2

- Role `pengguna.id_role` yang sudah ada dipindahkan ke `pengguna_role` sebagai assignment manual; role turunan guru mapel/wali kelas disinkronkan dari data guru aktif dan penugasan pada semester aktif. Kolom legacy `pengguna.id_role` tetap dipertahankan.
- Matriks permission hanya berasal dari `Database\Seeders\PermissionSeeder`; assignment dan daftar akun demo yang dibuat seeder bersifat lokal/fiktif. Kata sandi efektif akun demo berasal dari variabel `DEMO_ROLE_PASSWORD`; nilainya tidak ditulis ke dokumentasi.
- Role PostgreSQL baru dibuat melalui koneksi pemeliharaan karena `app_owner` tidak memiliki hak `CREATEROLE`. Koneksi pemeliharaan harus menunjuk ke database yang sama dengan koneksi migration.
- RLS P2 hanya dipasang pada tabel yang sudah ada saat fase ini (`sesi_absensi`, `detail_absensi`, `rapor`, `detail_rapor`). Policy tabel baru mengikuti fase yang membuat tabel tersebut.
- `db:cek-role` terverifikasi di `msbd_scratch_test`; probe RLS data nyata dilakukan dalam transaksi rollback pada `msbd_scratch_upgrade`. Tes workflow PostgreSQL opt-in yang sudah ada masih gagal di pembuatan fixture karena `permission denied for table kelas`; penyebabnya belum dituntaskan dan tidak boleh dianggap sebagai tes integrasi lulus.
- DCL mendapat tambahan grant `app_owner` pada tabel `migrations` supaya status migration dapat diperiksa. Perubahan lokal lain pada DCL tetap dipertahankan terpisah.

## Konfirmasi P3

- Pengguna mengonfirmasi bahwa jadwal legacy 40 slot di `msbd_scratch_upgrade` adalah fixture/template fiktif dan boleh dibangun ulang di scratch sesuai Lampiran A.
- Fixture 40 slot tersebut tersimpan pada kelas legacy `X MIA 1`, bukan `XII MIA 3`; karena urutan mapel/hari/jam cocok dengan Lampiran A, seeder demo memindahkannya ke kelas demo `XII.3`. Perubahan ini hanya untuk fixture lokal yang sudah dikonfirmasi fiktif.
- Pengguna juga mengonfirmasi bahwa seluruh 15 record guru legacy di scratch adalah fixture fiktif dan boleh dibangun ulang di scratch. Konfirmasi ini hanya menjadi dasar pekerjaan/validasi scratch; database utama belum diubah.
- Alias mapel dan rumpun untuk data demo mengikuti daftar eksplisit Bagian 4.1 dan role/akun demo Bagian 10.1. Data tersebut adalah pemetaan demo fiktif, bukan klaim mengenai penugasan guru sekolah yang nyata.

## Konfirmasi P4

- Batas edit absensi menggunakan default **7 hari** melalui `ABSENSI_BATAS_EDIT_HARI`; sekolah perlu mengonfirmasi jangka waktu yang berlaku.
- Rekap rapor menghitung sakit/izin/alpa hanya bila seluruh sesi akademik siswa pada hari efektif sudah tercatat dan seluruhnya berstatus S/I/A. Jika frekuensinya seri, prioritasnya S > I > A. Status T hanya dihitung terlambat bila tercatat pada sesi akademik pertama hari itu. Kebijakan rekap ini mengikuti spesifikasi dan masih perlu dikonfirmasi sekolah.
- Prefill izin/sakit sehari dari wali kelas dan fixture absensi pada `DemoAkademikSeeder` adalah data uji fiktif. Data tersebut tidak menyatakan kejadian atau kebijakan sekolah yang sebenarnya.

## Konfirmasi P5

- Skala kepribadian dan nilai ekstrakurikuler memakai A–D sesuai Lampiran A; sekolah perlu mengonfirmasi skala huruf dan deskripsi resminya.
- Enam judul periode default mengikuti Bagian 4.3 (`Penilaian Sumatif 1..4`, `Penilaian Tengah Semester`, `Penilaian Akhir Semester`). Judul ini dapat diedit PKS Kurikulum dan masih perlu dikonfirmasi sebagai istilah resmi sekolah.
- `tanggal_cutoff` dimaksudkan menghitung kehadiran kumulatif sejak awal semester sampai tanggal cutoff, sesuai asumsi Bagian 4.3; sekolah perlu mengonfirmasi kebijakan tersebut.
- Impor data master Admin tidak membuat/mengubah akun login, role, atau penempatan kelas. Guru dicocokkan berdasarkan NIP; siswa berdasarkan NISN, lalu NIS. Rumpun/agama/status hanya mengacu pada referensi yang sudah ada. Saat update, nilai opsional kosong berarti pertahankan nilai tersimpan; mohon konfirmasi kebijakan ini ke sekolah.
- Tanggal numerik dalam berkas Excel diperlakukan sebagai serial tanggal Excel dan dinormalisasi ke `YYYY-MM-DD`; CSV sebaiknya menggunakan format `YYYY-MM-DD`.
- Contoh nilai/ekskul/prestasi yang kelak digunakan pada seeder harus sepenuhnya fiktif. Belum ada seeder penilaian P5 yang menambahkan nilai atau prestasi demo.

## Konfirmasi P6

- **Label PJOK:** Bagian 4.1 menetapkan nama master `PJOK`, sedangkan Lampiran B menampilkan `Pend. Jasmani Olahraga & Kesehatan`. Seeder dan snapshot demo saat ini memakai `PJOK` mengikuti nama master; mohon konfirmasi label resmi yang harus ditampilkan pada PDF sebelum normalisasi label dilakukan.
- **Koreksi kategori Biologi:** migration P3 memberi kategori `wajib`, berbeda dengan Bagian 4.1 dan Lampiran B yang menetapkan `pilihan`. Migration koreksi P6 mengubah master Biologi ke `pilihan` untuk instalasi berikutnya. Snapshot rapor yang sudah final tidak ditulis ulang, karena perubahan master tidak boleh mengubah dokumen final.
- Nama dan tanda tangan Kepala Sekolah pada fixture demo mengikuti pengecualian eksplisit di spesifikasi (`Drs. Kusno`); semua nama serta nilai demo lainnya fiktif.

## Konfirmasi P7

- **Masa berlaku kartu:** migration menyediakan `berlaku_sampai`, tetapi belum ada masa berlaku yang ditetapkan. Mohon sekolah mengonfirmasi durasi dan aturan kedaluwarsa sebelum tanggal berlaku diisi untuk kartu nyata.
- **Alamat pada kartu:** sisi belakang PDF mengambil alamat dari `config('sekolah.alamat')` dan memakai placeholder bila konfigurasi belum tersedia. Alamat resmi harus dikonfirmasi sebelum penerbitan kartu nyata.
- **Kartu digital:** implementasi hanya menampilkan kartu digital setelah kartu fisik berstatus aktif; kartu aktif tidak dapat dicetak ulang tanpa melalui antrean persetujuan. Konfirmasi sekolah diperlukan bila kebijakan penerbitan/ketersediaan digital berbeda.
- Semua akun, data kartu, dan pengumuman yang dibuat untuk validasi bersifat demo/fiktif. Database utama tidak disentuh pada P7; `.env` aktif tidak berubah.

## Konfirmasi B1/B8/B9

- Rentang Ganjil/Genap tahun ajaran 2026/2027 dan 2027/2028 mengikuti asumsi migrasi; sekolah perlu mengonfirmasi tanggal resmi Ganjil/Genap.
- Wizard tahun ajaran baru membuat tahun ajaran berstatus direncanakan dan kedua semester belum aktif. Aktivasi tetap harus melewati penjaga tanggal.
- Pengaturan `ppdb.tahun_ajaran_target` harus dipilih secara eksplisit oleh TU/PKS 1. Tanpa target, pendaftaran tidak diarahkan ke tahun aktif sebagai fallback.

## Konfirmasi Tahap B

- Rentang semester Ganjil/Genap diasumsikan 1 Juli–31 Desember dan 1 Januari–30 Juni: 2026/2027 (2026-07-01–2026-12-31; 2027-01-01–2027-06-30) dan 2027/2028 (2027-07-01–2027-12-31; 2028-01-01–2028-06-30). Sekolah perlu mengonfirmasi tanggal akademik resmi sebelum penerapan ke database utama.
- Tahun ajaran 2026/2027 tetap aktif dan hanya Ganjil 2026/2027 aktif per 2026-12-07; semester lainnya belum aktif. Tanggal dan status ini mengikuti persetujuan Tahap B, bukan verifikasi kalender resmi sekolah.
- Penyalinan penugasan dan jadwal hanya tersedia antarsemester dalam tahun ajaran yang sama; penyalinan lintas tahun ditahan agar pemetaan kelas tidak salah sebelum proses kenaikan kelas. Mohon konfirmasi apakah kebijakan ini sesuai.
- Untuk meniru dokumen sumber pada demo, identitas kanonis ditetapkan `XII MIA 3` dengan `nama_cetak` `XII.3`, dan `XII MIA 7` dengan `nama_cetak` `XII.7`. Ini mengikuti arahan B5 dan perlu dikonfirmasi sekolah; arahan tersebut menggantikan penempatan fixture rapor lama di X MIA 2/Fase E yang tercatat pada riwayat P6.
- Backfill B5 hanya memetakan nama kanonis `[X|XI|XII] [MIA|IIS] [nomor]` serta alias eksplisit `XII.3`/`XII.7`. Nama demo `X.1` tidak cocok pola dan sengaja tidak diberi jurusan/nomor paralel; tidak ada inferensi untuk nama yang tak terpetakan.

## Konfirmasi B5b — kelas operasional

- Kelas dianggap operasional jika memiliki setidaknya satu keanggotaan kelas, relasi kelas-mapel, penugasan mengajar, penugasan wali kelas, atau jadwal pada semester mana pun. Relasi historis juga dihitung; sekolah perlu mengonfirmasi apakah kelas yang hanya memiliki data historis atau konfigurasi kelas-mapel memang harus tetap tampil pada pilihan operasional.
- Kelas yang tidak memiliki seluruh relasi tersebut tetap disimpan dan hanya ditampilkan pada pengelolaan kelas saat filter “Semua kelas” dipilih. Filter berlaku pada daftar dan pilihan operasional, bukan pada daftar tujuan PPDB, mutasi, atau kenaikan kelas.
- PKS Sarpras mendapat hak baca kolom `id_kelas` saja pada keanggotaan dan penugasan wali agar sasaran pengumuman dapat difilter; tidak ada hak baca isi data anggota atau identitas wali yang ditambahkan.
