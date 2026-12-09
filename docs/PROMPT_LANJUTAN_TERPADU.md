# PROMPT LANJUTAN TERPADU (v2) — MSBD-TUBES-KEL7

```
Lanjutkan pekerjaan di repo ini. Baca docs/PROMPT_LANJUTAN_TERPADU.md SELURUHNYA,
lalu AGENTS.md, docs/SPEC_ROMBAK_V3.md, docs/PROGRESS.md, dan semua berkas docs/.
Mulai dari TAHAP 0: periksa keadaan sebenarnya (git, tes, PROGRESS) dan jangan mengulang yang
sudah selesai. Kerjakan tahap berurutan, commit per langkah, ikuti titik STOP, dan jangan
menyentuh database utama atau .env tanpa persetujuanku. Laporkan hasil nyata tiap tahap
(lulus/gagal/skipped). Jika kredit atau konteksmu hampir habis, tulis status terakhir ke
docs/PROGRESS.md sebelum berhenti.
```

> Simpan berkas ini di repo sebagai `docs/PROMPT_LANJUTAN_TERPADU.md`, lalu kirim pesan pembuka di bagian paling bawah ke asisten kode (Copilot atau OpenCode, mode Agent/Build).
> Berkas ini menggabungkan semua instruksi lanjutan yang tertunda: perbaikan hasil audit (Batch A dan B), pemindahan cap ke Tata Usaha, perbaikan Alur Rapor wali kelas, rombak Rapor Siswa (hanya melihat), dan panduan mencoba rapor.

---

## 1. KONTEKS DAN ATURAN

Repo: MSBD-TUBES-KEL7 (sistem akademik SMA Swasta Methodist-2 Medan; Laravel, PostgreSQL 18 lokal, Pest). Branch kerja: `rombak-v3`. Lingkungan: Windows + PowerShell, path berspasi.

Baca terlebih dahulu: `AGENTS.md`, `docs/SPEC_ROMBAK_V3.md`, `docs/PROGRESS.md`, `docs/AUDIT_RUBRIK.md`, `docs/ASUMSI_DAN_KONFIRMASI.md`, `docs/bukti/`, dan semua berkas lain di `docs/`.

Aturan keras (rincian di SPEC Bagian 0 dan `AGENTS.md`):
- Perubahan database hanya lewat **migration baru**, diuji dulu di database scratch bersih (nama berawalan `msbd_scratch_`). **Jangan menyentuh database utama** `msbd_tubes_kel7` untuk perubahan apa pun tanpa persetujuan tertulis dari pengguna ("terapkan ..."), dan hanya setelah backup baru (`pg_dump -Fc`).
- Tanya dulu sebelum: mengubah/menghapus entri `.env` yang sudah ada, mengubah password role PostgreSQL, menghapus file di luar rencana, `git push --force`, atau `DROP` apa pun di database utama.
- Jangan mencetak password/APP_KEY. Jangan memakai ekstensi contrib PostgreSQL (DLL-nya diblokir Windows Application Control). Data contoh harus fiktif.
- **Jangan melemahkan atau menghapus tes agar lulus.** Tes yang di-skip bukan tes yang lulus: laporkan lulus/gagal/skipped dengan keluaran nyata; target skipped = 0.
- **Pertahankan gaya UI yang ada** (layout, komponen Blade, kelas Tailwind, warna, tipografi). Ubah tampilan hanya pada halaman yang disebut di bawah.
- Jangan mengklaim berhasil tanpa menjalankan perintahnya dan melihat keluarannya.
- Kerja dalam langkah kecil, commit terpisah per langkah bermakna, perbarui `docs/PROGRESS.md` setelah tiap tahap. Jika konteks atau kredit hampir habis, tulis status terakhir ke `PROGRESS.md` SEBELUM berhenti.

## 2. KEPUTUSAN PRODUK FINAL (sudah disetujui pengguna, jangan diubah tanpa bertanya)

1. **Siswa hanya melihat rapor**, tidak bisa mengunduh atau mencetak. Rapor resmi yang dicetak hanya satu: dicetak **Tata Usaha** setelah berstatus `disahkan`. Salinan untuk orang tua diminta ke TU dan tercatat di `cetak_dokumen`.
2. **Wali kelas** tidak mencetak rapor resmi dan tidak mengajukan ke Kepsek; ia hanya melihat **pratinjau DRAF** (watermark). Alur: Draf → Final (wali kelas, ttd wali) → Diajukan (TU) → Disahkan (Kepsek, ttd kepsek) → Dicetak dan Dirilis (TU).
3. **Cap sekolah, logo, dan identitas dokumen dikelola Tata Usaha** (Opsi B): TU mengunggah/mengganti, Kepsek menerima notifikasi setiap perubahan cap, semua perubahan masuk audit. Admin tidak boleh mengubah atau membaca berkas cap.
4. Aturan terbaru: rapor memiliki **3 periode aktif per semester** (Laporan Sumatif 1, Laporan Sumatif 2, UAS). Tidak ada UTS, penilaian harian, atau rapor bulanan. Tidak ada rata-rata, total, peringkat, maupun predikat huruf di rapor. Deskripsi capaian dihitung dari rata-rata Nilai Pengetahuan dan Nilai Tugas (SPEC 2.4).
5. Tampilan siswa memuat data yang **identik** dengan rapor resmi (kecuali tanda tangan, cap, nomor dokumen, QR).
6. **Rilis ke siswa dikendalikan Tata Usaha secara real-time**: TU menekan Rilis kapan pun ia mau (per kelas atau banyak kelas sekaligus) dan tampilan siswa langsung terbuka saat itu juga. Tidak ada penjadwalan tanggal rilis otomatis dan **tidak ada fitur pencatatan penerimaan rapor fisik** (keputusan pengguna: tidak dibuat). Asumsi yang wajib dicatat di `ASUMSI_DAN_KONFIRMASI.md`: pembagian rapor fisik dan tanda tangan basah orang tua tetap berlangsung di luar sistem, dan sistem tidak menggantikannya (tuliskan sebagai batasan sistem).

## 3. URUTAN KERJA (berhenti di titik STOP)

### TAHAP 0 — Periksa keadaan, jangan mengulang
- `git status`, `git log --oneline -30`, `git diff --stat`, baca `docs/PROGRESS.md`. Tentukan butir Batch A/B dan tahap di bawah yang SUDAH selesai (verifikasi dengan bukti nyata, jangan percaya klaim lama) dan yang belum. Lewati yang sudah terbukti selesai; catat hasilnya di `PROGRESS.md`.
- Jika masih ada perubahan yang belum di-commit: pastikan `.env`, `backup/`, dan dump tidak ikut, lalu commit checkpoint.
- Buat backup baru database utama (`pg_dump -Fc` ke `backup/`, jangan di-commit).
- Pastikan harness tes (`scripts/run-all-tests.ps1` atau yang setara) membangun database scratch BARU dan menjalankan SQLite + `tests/Integration` dengan semua variabel `RUN_LIVE_PGSQL_*` aktif. Catat baseline lulus/gagal/skipped.

### TAHAP 1 — Kebenaran inti: wali kelas harus memakai alur rapor yang baru
- `Wali\AksiFormController` masih memanggil `sp_finalisasi_rapor` versi dua argumen (alur lama). Alihkan ke `RaporLifecycleService` dan versi tiga argumen `(id_kelas, id_periode, id_pengguna)`.
- Tes wajib: finalisasi lewat wali kelas **menolak** bila data tidak lengkap (dengan rincian yang kurang), **menolak** bila wali kelas belum punya tanda tangan aktif, dan **membubuhkan tanda tangan wali** saat berhasil; wali kelas tidak bisa mengajukan, mengesahkan, atau mencetak resmi.
- JANGAN menghapus overload versi dua argumen dulu (dilakukan di Tahap 8 setelah semua pemanggil dialihkan dan teruji).

### TAHAP 2 — Rapor Siswa: hanya melihat, identik dengan rapor asli
Halaman saat ini (role siswa) masih memakai format lama: ada kotak Rata-rata/Predikat, satu kolom "Nilai", baris Biologi/Kimia/Fisika ganda (mapel dan praktikum tercampur), tidak ada Kepribadian, dan ketidakhadiran berbentuk "Sakit/Izin/Tanpa keterangan" tanpa Terlambat.
1. **Sumber data**: HANYA rapor berstatus `dirilis` milik siswa itu, dibaca dari snapshot `rapor` + `detail_rapor` + `penilaian_kepribadian` + jumlah kehadiran yang tersimpan pada rapor (BUKAN tabel nilai lama, dan tanpa `fn_rata_nilai_siswa`/`fn_predikat_nilai`). Buat satu partial/komponen tampilan bersama yang juga dipakai templat PDF, agar isi halaman siswa dan PDF identik.
2. **Tata letak** mengikuti SPEC 2.2: judul periode (`judul_rapor`), tahun ajaran, semester, kelas, fase, nomor urut kelas (snapshot), NIS/NISN; tabel kolom No, Mata Pelajaran, KKTP, Nilai Pengetahuan, Nilai Tugas, Capaian Proses Pembelajaran, dikelompokkan Wajib / Pilihan / Muatan Lokal; blok **PRAKTIKUM** terpisah (satu angka per baris, tanpa deskripsi); Kepribadian (perilaku, kerajinan, kerapian, kebersihan); Ketidakhadiran (Sakit, Izin, Alpa, Terlambat; nol tampil "-"); Catatan Wali Kelas. **Hapus** kotak Rata-rata dan Predikat serta semua perhitungannya di halaman ini.
3. **Pemilih rapor**: dropdown semester (mis. "Ganjil 2026/2027") + tab untuk enam periode semester itu; periode yang belum dirilis tampil abu-abu "Belum dirilis" dan tidak bisa dibuka. Default: rapor dirilis terbaru. Dukung parameter URL (semester dan periode).
4. **Hanya melihat**: hapus tombol unduh/cetak; route PDF rapor menolak role siswa di server (404/403) dan juga ditutup oleh RLS/policy/GRANT. Jangan tampilkan tanda tangan, cap, nomor dokumen, atau QR. Tampilkan catatan: "Tampilan informasi, bukan dokumen resmi. Rapor resmi diterima langsung dari wali kelas."
5. **Keamanan akses**: rapor berstatus selain `dirilis` tidak bisa diakses siswa lewat URL langsung; siswa tidak bisa melihat rapor siswa lain (uji eksplisit, termasuk manipulasi id di URL).
6. **Data demo**: pastikan ada akun siswa demo yang rapor periode 1-nya (status `dirilis`) identik dengan SPEC Lampiran B (`demo_siswa_rapor`, kelas XII MIA 7). Jika data demo di aplikasi yang berjalan berbeda (mis. kelas "X MIA 1"), laporkan perbedaannya dan perbaiki seeder demo agar Lampiran B benar-benar ada.
7. **Tes**: data `demo_siswa_rapor` identik dengan Lampiran B (baris, KKTP, nilai, deskripsi, praktikum, kepribadian, ketidakhadiran); selektor semester/periode; rapor belum dirilis tidak tampil; unduh ditolak; tidak ada rata-rata/predikat; siswa tidak bisa melihat rapor siswa lain.

### TAHAP 3 — Cap, logo, dan identitas dokumen dipindah ke Tata Usaha
1. Perbarui `docs/SPEC_ROMBAK_V3.md` (matriks 3.4, 6.2, 7.1, 7.6) dan `docs/MATRIKS_HAK_AKSES.md`: hak pengelolaan cap/logo/identitas dokumen (`stempel_path`, `logo_path`, `sekolah_nama`, `sekolah_alamat`, `sekolah_kota_ttd`) menjadi milik **TU**; Admin hanya pengaturan teknis. Catat keputusan di `PROGRESS.md`.
2. Migration baru: sesuaikan `role_hak_akses` dan GRANT/REVOKE pada `pengaturan_sistem` untuk kunci di atas; perbarui `database/sql/dcl/02_privileges.sql`. Berkas cap tetap di disk privat dan hanya dirender di server saat PDF resmi dibuat.
3. UI: menu **"Cap dan Identitas Dokumen"** di role TU; hapus dari menu Admin. Validasi unggahan dengan `SafeUploadFile`, simpan ulang sebagai PNG transparan, batasi ukuran/dimensi, beri pratinjau "begini tampilannya di rapor". Kirim notifikasi ke Kepsek setiap cap berubah.
4. Tes: TU boleh; Admin, Kepsek, Wali, Guru, Siswa ditolak (404/403); berkas cap tidak bisa diakses langsung; PDF resmi memakai cap terbaru; audit tercatat.

### TAHAP 4 — Alur Rapor wali kelas: kelengkapan terlihat jelas
1. Di halaman **Alur Rapor** (menu "Rapor dan Finalisasi") tambahkan kolom **"Kelengkapan"** per siswa memakai `fn_cek_kelengkapan_rapor`: tampilkan "12/16 mapel terisi" dan rincian yang kurang (mapel, kepribadian) pada tooltip atau baris yang bisa dibuka, dengan warna hijau/kuning/merah dan tautan ke Legger yang sudah terfilter pada mapel yang kurang.
2. Ringkasan di atas tabel: "X dari Y siswa lengkap" dan daftar guru yang belum menginput.
3. Tampilkan waktu terakhir draf diperbarui; bila ada nilai baru sejak draf dibuat, tampilkan "Draf perlu diperbarui" di dekat tombol "Buat / perbarui draf".
4. Tombol Finalisasi tetap aktif, tetapi bila data kurang tampilkan alasan terperinci (bukan error umum).
5. Dashboard wali kelas: SEMUA mapel kelas muncul di "Kelengkapan nilai periode aktif" (jangan dibatasi 8; periksa mengapa Biologi muncul di Legger tetapi tidak di dashboard), dan tiap baris menaut ke Legger yang sudah terfilter.
6. Tes untuk semua poin di atas.

### TAHAP 5 — Tutup semua butir yang belum terbukti (jadikan tes otomatis, simpan keluaran di `docs/bukti/`)
- Smoke test semua halaman GET utama untuk setiap akun demo (17 akun, semua role) dan alur inti per role: absensi per jam, input nilai, finalisasi, ajukan, sahkan, cetak resmi oleh TU, rilis, impor ekskul, tanda tangan, cap oleh TU.
- Uji SQL injection pada minimal 3 input; akses langsung ke berkas tanda tangan privat dan cap harus gagal untuk semua role yang tidak berhak.
- Perbaiki seeder performa (jangan berhenti di tanggal mendatang), jalankan ulang `demo:seed-besar` di scratch, lalu `EXPLAIN (ANALYZE, BUFFERS)` sebelum/sesudah index untuk minimal 4 query berat; perbarui `docs/OPTIMASI.md` dengan angka nyata.
- Tambahkan tes integrasi PostgreSQL untuk: RLS per tabel (siapa boleh/tidak, termasuk siswa hanya rapor `dirilis` miliknya), constraint satu guru satu rumpun, transisi status rapor, rollback impor, konkurensi dua koneksi. Selidiki satu warning Pest di SQLite.

### TAHAP 6 — Panduan coba rapor dan data demo siap pakai
- Tulis `docs/PANDUAN_COBA_RAPOR.md`: langkah klik demi klik (menu dan URL yang BENAR di aplikasi saat ini) untuk (1) melihat rapor dirilis oleh siswa demo, (2) cetak resmi oleh TU, (3) alur penuh periode 2 dari tanda tangan wali/kepsek dan cap TU sampai rilis.
- Jika belum ada, buat perintah lokal `php artisan demo:lengkapi-nilai --kelas=<nama kelas> --periode=<urutan>` yang mengisi nilai dan kepribadian lengkap untuk satu kelas. Hanya boleh berjalan di `APP_ENV=local`, tidak mengubah data periode yang sudah dirilis.
- Jalankan alur penuhnya sendiri di database scratch dan laporkan hasil nyata tiap langkah, termasuk yang gagal. Perbarui `docs/SKRIP_DEMO.md` dan `docs/DAFTAR_PERUBAHAN_UNTUK_LAPORAN.md`.

### TAHAP 7 — Kontrol rilis oleh TU (real-time)
Fitur **penerimaan rapor fisik** dan **tanggal rilis terjadwal** TIDAK dibuat (keputusan pengguna). Jangan membuat tabel `penerimaan_rapor` atau kolom `tanggal_rilis`.
1. **Rilis langsung**: di halaman Alur Rapor TU, tombol **Rilis** (memakai `sp_rilis_rapor` yang sudah ada) bekerja per kelas dan juga untuk banyak kelas sekaligus dalam satu aksi; hasil per kelas ditampilkan. Karena akses siswa dibaca dari status `dirilis` (RLS dan query siswa), efeknya **seketika**, tanpa penjadwal. Verifikasi dengan tes bahwa siswa baru bisa melihat rapor setelah rilis.
2. **Status rilis** di halaman TU: jumlah siswa yang sudah/belum dirilis per kelas dan periode, serta waktu dan nama pelaku rilis terakhir (dari audit atau kolom `dirilis_oleh/pada` yang sudah ada).
3. **USULAN TAMBAHAN KECIL (hapus bagian ini bila pengguna tidak menginginkannya): Tarik Rilis.** Prosedur baru `sp_tarik_rilis_rapor(id_kelas, id_periode, alasan, id_pengguna)` mengembalikan `dirilis -> disahkan` dengan alasan wajib dan audit; siswa langsung tidak bisa melihat rapor itu lagi; pengesahan dan tanda tangan TIDAK gugur. Hanya TU. Migration baru, GRANT, tes, diuji di scratch, belum diterapkan ke database utama.
4. Perbarui SPEC 6.1, 7.6, 7.9, `MATRIKS_HAK_AKSES.md` (hak `rapor.rilis` milik TU; bila usulan 3 dikerjakan, tambahkan `rapor.tarik_rilis` milik TU), dan `ASUMSI_DAN_KONFIRMASI.md`.
5. Tes: hanya TU yang bisa rilis/tarik rilis (role lain ditolak); rilis banyak kelas; siswa melihat seketika setelah rilis dan tidak melihat setelah tarik rilis; transisi status yang tidak valid ditolak; audit tercatat.

### ⛔ STOP SETELAH TAHAP 6 (atau 7)
Ringkas dalam maksimal 25 baris (lulus/gagal/skipped nyata, berkas yang dibuat, hal yang tertunda). **Tunggu instruksi pengguna** sebelum Tahap 8. Perubahan yang sudah dikerjakan di Tahap 1-7 diuji di scratch; penerapan ke database utama menunggu persetujuan "terapkan".

### TAHAP 8 — Batch B (SIAPKAN dan UJI di scratch; JANGAN terapkan ke database utama)
- **B1 Hardening:** tambahkan `pg_temp` di akhir `search_path` semua function `SECURITY DEFINER` (51 dari 53 belum punya); pertimbangkan `REVOKE TEMPORARY ON DATABASE ... FROM PUBLIC`; untuk tiap function definer yang tidak memeriksa `app_user_id()`/role, tambahkan pemeriksaan atau tulis justifikasinya di `docs/KEAMANAN.md` (RLS melindungi akses langsung; function terkontrol memeriksa sendiri). Jangan menyalakan `FORCE RLS`.
- **B2 Pengesahan jadwal:** dibatalkan berdasarkan keputusan pengguna terbaru. PDF jadwal tanpa tanda tangan/cap; dukungan jenis dokumen jadwal pada tabel tanda tangan dihapus lewat migration.
- **B3 Penamaan dan pembersihan:** lima function bernama `sp_*` diganti `fn_*` (atau dijadikan procedure bila cocok) dengan semua pemanggil diperbarui; buang overload `sp_finalisasi_rapor(bigint, varchar)` setelah Tahap 1 terbukti; tentukan nasib `fn_predikat_nilai` dan `fn_rata_nilai_siswa` berdasarkan pemanggilnya.
- **B4 Ekstensi:** rencana `DROP EXTENSION btree_gist` (cek dependensi, laporkan, jangan dijalankan).
- Jalankan semua migration di scratch fresh dan scratch upgrade, jalankan seluruh tes (skipped = 0), lalu BERHENTI dan tampilkan migration, dampaknya, dan rencana rollback. Tunggu "terapkan Batch B" dari pengguna.

## 4. DEFINISI SELESAI DAN LAPORAN
- Seluruh suite SQLite dan integrasi PostgreSQL lulus, skipped = 0, dengan keluaran nyata; `npm run build` dan `pint` lulus untuk berkas yang diubah.
- Tidak ada perubahan pada database utama, `.env`, atau kebijakan Windows tanpa persetujuan.
- Dokumen yang diperbarui: `SPEC_ROMBAK_V3.md`, `MATRIKS_HAK_AKSES.md`, `ASUMSI_DAN_KONFIRMASI.md`, `PROGRESS.md`, `OPTIMASI.md`, `KEAMANAN.md`, `PANDUAN_COBA_RAPOR.md`, `SKRIP_DEMO.md`, `DAFTAR_PERUBAHAN_UNTUK_LAPORAN.md`, dan `bukti/`.
- Laporan akhir (Bahasa Indonesia): ringkasan per tahap, keluaran tes nyata, daftar migration baru (belum diterapkan ke database utama), tabel akun demo, asumsi yang perlu dikonfirmasi ke sekolah, risiko tersisa, dan hal yang tertunda beserta alasannya.

---
