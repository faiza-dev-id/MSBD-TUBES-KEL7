# PROMPT UJI END-TO-END (v2) — MSBD-TUBES-KEL7

> Simpan di repo sebagai `docs/PROMPT_UJI_E2E_V2.md`, lalu kirim pesan pembuka di bagian paling bawah ke asisten kode (mode Agent/Build).
> Perbedaan utama dari versi sebelumnya: pengujian berjalan pada **klon database dan klon storage** (database utama tidak disentuh, jadi tidak ada langkah pemulihan yang berisiko), checklist diselaraskan dengan keputusan produk, ada cara kerja yang tahan terhadap limit kredit, dan setiap klaim harus berbukti.

---

## 1. TUJUAN
Uji menyeluruh seluruh route, menu sidebar, filter/pencarian, tombol aksi, form submit, upload (dropzone), ekspor PDF, dan keamanan (RLS PostgreSQL, hak akses) untuk **9 role** dan halaman publik. Jika ditemukan error HTTP 500, error PostgreSQL (`42501`, constraint violation, RLS mismatch), validasi rusak, atau tampilan/PDF gagal dirender: perbaiki di akar masalah **tanpa menambah fitur, menu, atau halaman baru**, lalu uji ulang bagian itu.

## 2. ATURAN KERAS
1. **Database utama (`msbd_tubes_kel7`) dan `storage/` utama TIDAK BOLEH diubah selama pengujian.** Semua pengujian berjalan pada klon (lihat Bagian 3). Tidak ada `pg_restore --clean` ke database utama, tidak ada `TRUNCATE`/`DELETE`/`DROP` pada database utama.
2. Jangan mengubah `.env` dan jangan mengubah password role PostgreSQL. Pengalihan ke klon dilakukan lewat **variabel lingkungan proses** (Laravel tidak menimpa variabel lingkungan yang sudah ada oleh `.env`).
3. Jangan melonggarkan privilege (`GRANT ALL` dilarang). Perbaikan hak akses harus berupa `GRANT` spesifik lewat **migration baru** (nama terurut setelah migration terakhir di folder), diuji di klon, dan **tidak diterapkan ke database utama** sebelum pengguna menyetujui.
4. **Jangan melemahkan tes atau mengubah ekspektasi agar hasil "lulus".** Jika perilaku aplikasi berbeda dari keputusan produk (Bagian 7) atau SPEC, itu **temuan/bug**, bukan alasan mengubah asersi. Jika SPEC tidak jelas, laporkan dan tanyakan.
5. Jangan mencetak password, `APP_KEY`, atau token ke laporan/log. Password akun demo diambil dari `DEMO_ROLE_PASSWORD`; sebut nama variabelnya saja.
6. Untuk uji yang merusak (hapus pengguna, dsb.) pakai akun/data uji khusus berawalan `uji_` yang dibuat di klon; jangan menghapus akun demo bawaan.
7. Jangan memakai ekstensi contrib PostgreSQL. Jangan memakai `ctid`/`updateOrInsert` (beberapa role hanya punya hak `SELECT` per kolom).
8. Bila kredit/konteks hampir habis, tulis status terakhir ke `docs/PROGRESS.md` dan `docs/bukti/e2e/STATUS.md` SEBELUM berhenti, supaya sesi berikutnya bisa melanjutkan tanpa mengulang.

## 3. PERSIAPAN (TAHAP E0)
1. `git status`/`git log`; pastikan tidak ada perubahan tak terduga. Catat versi PHP/PostgreSQL.
2. **Baseline database utama (read-only):** `COUNT(*)` seluruh tabel inti, nama migration terakhir, dan hash/jumlah berkas di `storage/app/private` dan `storage/app/public`. Simpan di `docs/bukti/e2e/baseline_utama.txt`.
3. **Klon database:** `pg_dump -Fc` database utama ke berkas sementara (di luar repo atau di folder yang di-ignore git), lalu buat `msbd_scratch_e2e` (owner `app_owner`) dan `pg_restore` **dengan owner dan hak akses dipertahankan** (jangan pakai `--no-owner`/`--no-privileges`; jangan pakai `--clean` pada database utama). Verifikasi klon: jumlah tabel, view, function/procedure buatan kita, trigger, policy RLS, dan 9 role harus sama dengan database utama. Jika `CREATE DATABASE` butuh hak yang tidak ada, berhenti dan minta pengguna.
4. **Klon storage:** salin seluruh folder `storage` ke folder sementara (mis. `...\storage-e2e`).
5. **Jalankan aplikasi pada klon** dengan variabel lingkungan sesi (PowerShell), tanpa mengubah `.env`:
   - `$env:DB_DATABASE='msbd_scratch_e2e'`
   - `$env:LARAVEL_STORAGE_PATH='<folder storage-e2e>'`
   - `php artisan serve --port=8081` di sesi yang sama.
   Buktikan isolasi: dari aplikasi (tinker/route uji) jalankan `SELECT current_database()` dan tampilkan hasilnya; harus `msbd_scratch_e2e`. Jika bukan, berhenti.
6. Jalankan `php artisan migrate:status` pada klon. Jika ada migration yang belum diterapkan di klon (mis. `harden_routine_execute_privileges`), terapkan **hanya pada klon** dan catat bahwa database utama perlu disetujui pengguna.
7. Jalankan seluruh tes yang ada (SQLite + integrasi PostgreSQL, skipped = 0) sebagai baseline. Periksa `tests/Feature/P7ServicesTest.php`: bila masih mengharapkan jumlah halaman PDF kartu lama, selaraskan dengan layout kartu 2 sisi yang baru tanpa melemahkan asersi.

## 4. METODE UJI
- **Tingkat HTTP (wajib, otomatis):** tes Feature/Integration dengan sesi login per akun demo untuk setiap route (`GET/POST/PUT/PATCH/DELETE`), memeriksa kode status, redirect, pesan error validasi, isi respons kunci, dan efek di database klon. PDF: respons 200, `application/pdf`, isi diawali `%PDF`, ukuran > 0, jumlah halaman sesuai templat, dan (bila ada pustaka) isi teks memuat data kunci.
- **Tingkat browser (usahakan):** gunakan Playwright atau Dusk bila bisa dipasang dan dijalankan di mesin ini (mesin ini memakai Windows Application Control yang bisa memblokir biner baru; jika diblokir, jangan mencoba mematikan proteksi). Dipakai untuk perilaku JavaScript: dropzone upload, kanvas tanda tangan, pengalih role, Alpine/tab periode, dan interaksi tombol. Jika tidak memungkinkan, tandai bagian itu **"TIDAK TERVERIFIKASI SECARA VISUAL"** dan tulis langkah manual yang dapat dilakukan pengguna di `docs/bukti/e2e/CHECKLIST_MANUAL.md`. Jangan mengklaim sudah menguji yang tidak diuji.
- Simpan keluaran dan temuan di `docs/bukti/e2e/` (satu berkas per role), bukan menempelkan log panjang di chat. Di chat cukup ringkasan.

## 5. INVENTARIS ROUTE DAN MATRIKS (TAHAP E1)
1. `php artisan route:list` → cocokkan dengan checklist Bagian 6 agar tidak ada endpoint yang terlewat; daftar endpoint yang tidak tercakup checklist dan uji juga.
2. Buat `docs/bukti/e2e/MATRIKS_ROUTE_ROLE.md`: untuk setiap route × 9 role (+ tamu), hasil yang diharapkan (diizinkan / 403 / 404 / redirect login) dibandingkan hasil nyata. Harapan diturunkan dari `docs/MATRIKS_HAK_AKSES.md` dan SPEC 3.4. Setiap selisih = temuan.

## 6. CHECKLIST PER ROLE (kerjakan berurutan: R0 publik, R1 admin, ... R9 siswa; setelah tiap role: commit perbaikan, tulis `docs/bukti/e2e/<role>.md`, perbarui `STATUS.md`)

**R0. Publik, autentikasi, pengalih role, keamanan lintas role**
- Login valid/gagal (tercatat di Log Login), lonceng notifikasi/pengumuman di topbar, pengalih role "Ganti" pada akun multi-role, tombol Keluar.
- Halaman publik: beranda, formulir PPDB baru + unggah berkas wajib (dropzone), cek status PPDB, halaman verifikasi QR `/verifikasi/{kode}` untuk rapor valid, rapor dibatalkan, kartu valid, kode tidak ditemukan (tanpa menampilkan nilai).
- Uji negatif: `siswa` mengakses route admin/tu/kepsek/guru_mapel/wali_kelas/pks_* dan ID rapor/kartu siswa lain → 403/404, bukan 500.

**R1. `admin`**
- Dashboard: KPI, pengumuman, tautan cepat (Kelola pengguna, Log login, Jejak audit), panel Akun per role dan Ketersediaan layanan.
- Daftar Pengguna: pencarian/filter, Tambah, Ubah, Nonaktifkan, Aktifkan, Hapus (hanya akun `uji_`).
- Staf: pencarian, Ubah (dan tambah bila ada).
- Impor guru/siswa: unduh templat; unggah CSV/XLSX valid dan invalid (pratinjau, baris gagal, konfirmasi, rollback).
- Reset Sandi: reset akun uji lalu login dengan sandi baru berhasil.
- Pengaturan teknis, pengecekan cadangan, Data Referensi (tab/tabel; tambah/ubah bila ada), Log Login, Jejak Audit (filter, paginasi), Pengumuman (buat untuk sasaran role, ubah, nonaktifkan, hapus).
- Negatif: admin TIDAK bisa melihat/mengubah nilai, rapor, cap sekolah, atau berkas tanda tangan (403/404).

**R2. `kepsek`**
- Ringkasan (KPI, banner tahun ajaran, Lihat jejak audit).
- Pengesahan Rapor: filter periode, pencarian kelas, Pilih semua kelas, Batalkan pilihan, Sahkan kelas terpilih, Sahkan semua kelas diajukan (verifikasi transaksi `REPEATABLE READ` + `SAVEPOINT` per kelas: satu kelas dipaksa gagal → kelas lain tetap tersahkan, kelas gagal tetap `diajukan`, tidak ada berkas tanda tangan yatim), pratinjau PDF.
- Tanda Tangan Saya: unggah via dropzone, gambar di kanvas, aktifkan; muncul otomatis di rapor dan kartu yang disahkan.
- Persetujuan Mutasi (setuju/tolak), Legger (filter kelas/periode), Log Login, Jejak Audit, Pengumuman, Ganti Sandi.

**R3. `pks_kurikulum`**
- Dashboard (KPI, tautan cepat, Progres kelas dan mapel, Rapor per status).
- Daftar Kelas dan Wali (buat/ubah kelas, penetapan wali), Kenaikan Kelas (pratinjau/eksekusi `sp_naik_kelas`; satu kelas gagal tidak membatalkan semua bila memakai savepoint).
- Konfigurasi Akademik (tahun ajaran, semester, mapel, KKTP, penugasan mengajar).
- Jadwal Pelajaran: pilih kelas, Simpan jadwal, deteksi bentrok guru/kelas, Unduh PDF jadwal.
- Periode dan Nilai: buat/ubah periode (`ringkas` dan `lengkap`), pantau progres. Target PPDB: simpan pengaturan.
- Buka Kembali Rapor: alasan valid → pengesahan dan tanda tangan gugur, status kembali draf.
- Legger, Pengumuman.

**R4. `pks_kesiswaan`**
- Dashboard (KPI, tautan cepat, Anomali absensi terbaru).
- Koreksi Absensi (filter, simpan koreksi), Ekstrakurikuler (tambah/ubah/hapus), Prestasi Siswa (tambah/ubah/hapus), impor nilai ekskul sekolah (templat, pratinjau, konfirmasi).
- Rekomendasi Mutasi, Kartu Pelajar (Setujui/Tolak cetak ulang dengan catatan), Pengumuman.

**R5. `pks_sarpras`**
- Dashboard: kartu Ruang aktif, Jadwal ruang hari ini, Ruang perlu perhatian harus sinkron dengan data kelas aktif.
- Kondisi dan Fasilitas Kelas: ubah Kapasitas, dropdown jenis masalah (Normal/Baik, Kerusakan Fasilitas, Penambahan Fasilitas, Perbaikan/Pemeliharaan, Kebersihan/Sanitasi), Keterangan, Simpan per baris; perubahan muncul di dashboard.
- Pengumuman (buat/ubah sesuai hak).

**R6. `tu`**
- Meja TU (KPI, tautan cepat, Lihat semua dan cari pada antrean PPDB).
- Antrean Verifikasi PPDB (filter/cari, pratinjau berkas, Valid/Perlu diperbaiki, penetapan seleksi), Tahun Ajaran Target (simpan).
- Data Induk Siswa (cari, ubah, penempatan ke kelas), Periode Update (buka/tutup; proses/setujui/tolak pengajuan siswa), Mutasi Siswa (`sp_proses_mutasi`), Reset Sandi akun siswa.
- Proses Rapor: filter kelas/periode, **Ajukan ke Kepala Sekolah**, **Rilis kepada siswa** (siswa langsung bisa melihat setelah rilis; bila ada Tarik Rilis, uji juga), **Unduh PDF resmi** (hanya status ≥ `disahkan`; header `%PDF`; memuat kedua tanda tangan dan cap; tercatat di `cetak_dokumen`).
- Kartu Pelajar: Terbitkan kartu terpilih, Cetak PDF kartu terpilih (2 sisi sejajar, tanpa error), Ajukan cetak ulang.
- Legger, Cap dan Identitas Dokumen (simpan identitas, unggah logo dan cap via dropzone; Kepsek menerima notifikasi perubahan cap), Pengumuman, Keluar.

**R7. `wali_kelas`**
- Dashboard (KPI, tautan cepat, Buka Legger pada kelengkapan nilai; SEMUA mapel kelas tampil).
- Daftar Siswa Kelas, Kelengkapan Data, Validasi Pengajuan, Catatan Wali Kelas, Izin/Sakit Sehari, Koreksi Absensi.
- Kepribadian Siswa: 4 aspek (+ sikap spiritual dan sosial pada periode lengkap bila ada).
- Legger kelas perwalian.
- Rapor dan Finalisasi: **Buat/perbarui draf**, detail kelengkapan siswa, **Pratinjau DRAF PDF** (ringkas dan lengkap; laporkan jumlah halaman nyata vs SPEC), **Finalisasi + tanda tangan** (ditolak bila data tidak lengkap atau belum punya tanda tangan aktif; sukses membubuhkan tanda tangan wali).
- Negatif: wali kelas TIDAK bisa mengajukan, mengesahkan, rilis, atau mengunduh PDF resmi; tidak bisa mengubah nilai guru lain; tidak melihat kelas lain.
- Tanda Tangan Saya, Pengumuman, Ganti Sandi.

**R8. `guru_mapel`**
- Dashboard (KPI, tautan cepat, Sesi absensi hari ini, Progres nilai periode aktif).
- Absensi per Jam: pilih sesi dari jadwal sendiri, status H/S/I/A/T, simpan; salin ke jam berikutnya dalam blok; batas edit; tidak bisa membuka sesi guru lain.
- Input Nilai: Nilai Pengetahuan, Tugas, Praktikum (bila mapel berpraktikum), simpan, kosongkan nilai, impor/ekspor bila ada, ajukan koreksi setelah periode ditutup. **Catatan:** keputusan produk TIDAK memakai komponen/bobot; bila ada fitur bobot, laporkan sebagai ketidaksesuaian, dan jangan membuat fitur yang tidak ada.
- Negatif: hanya kelas dan mapel penugasannya.

**R9. `siswa`** (uji dengan akun siswa demo dan akun `demo_siswa_rapor` yang datanya sesuai SPEC Lampiran B)
- Beranda: KPI, pengumuman, banner periode update (Data saya tidak berubah / Ajukan perubahan), pintasan, Pengajuan terakhir.
- Jadwal Pelajaran, Kehadiran (H/S/I/A/T).
- **Rapor Siswa (hanya melihat):** pemilih semester dan tab periode (periode belum dirilis tidak bisa dibuka); isi **identik dengan rapor resmi** (judul periode, nomor kelas, NIS/NISN, KKTP, Nilai Pengetahuan, Nilai Tugas, Capaian, blok Praktikum terpisah, Kepribadian, Ketidakhadiran termasuk Terlambat, Catatan); **tidak ada** rata-rata, predikat, tanda tangan, cap, nomor dokumen, atau QR. **Tidak ada tombol unduh/cetak**, dan akses langsung ke route PDF rapor oleh siswa → 403/404. Siswa tidak bisa membuka rapor berstatus selain `dirilis` atau rapor siswa lain (manipulasi ID).
- Kartu Pelajar: tampilan 2 sisi (depan: foto 3x4, tanda tangan dan cap kepsek; belakang: biodata dan QR). **Keputusan produk (dikonfirmasi pengguna): siswa BOLEH mengunduh PDF kartu pelajarnya sendiri.** Uji tombol **Unduh kartu PDF**: respons 200, `application/pdf`, diawali `%PDF`, 2 sisi sejajar, foto 3x4, tanda tangan dan cap kepsek, serta QR yang membuka `/verifikasi/{kode}` dengan status valid. Negatif: kartu siswa lain, kartu yang belum diterbitkan, atau yang berstatus hilang/dicabut → 403/404 atau QR tidak valid (laporkan perilaku nyata). Periksa apakah unduhan siswa tercatat di `cetak_dokumen` (laporkan saja; jangan menambah fitur bila belum ada).
- Profil Saya (unggah pas foto 3x4 via dropzone), Konfirmasi Data dan Ubah Data (dengan bukti unggahan), Pengumuman, Ganti Sandi, Keluar.

## 7. KEPUTUSAN PRODUK YANG HARUS TERBUKTI (tiap butir = tes otomatis + bukti)
1. Siswa hanya melihat rapor; cetak resmi hanya TU setelah `disahkan`; wali kelas hanya pratinjau DRAF.
2. Alur rapor: Draf → Final (wali kelas, ttd wali) → Diajukan (TU) → Disahkan (Kepsek, ttd kepsek) → Dicetak dan Dirilis (TU). Rilis langsung terlihat siswa.
3. Cap, logo, identitas dokumen hanya dikelola TU; Admin tidak bisa membaca/mengubah.
4. Tidak ada rata-rata, total, peringkat, atau predikat huruf di rapor; deskripsi capaian dari rata-rata Nilai Pengetahuan dan Tugas (golden test SPEC Lampiran B).
5. Satu guru satu rumpun; jadwal tanpa bentrok guru/kelas; absensi per jam oleh guru mapel.
6. Siswa boleh mengunduh PDF kartu pelajarnya sendiri (hanya miliknya, hanya yang sudah diterbitkan), sedangkan rapor tidak boleh diunduh siswa.
7. Semua definer function yang menerima id (`fn_konten_kanonik_rapor`, `fn_rekap_kehadiran`, `fn_path_dokumen`, `fn_path_foto_kartu_siswa`, `fn_deskripsi_capaian`) dipanggil di tingkat SQL sebagai `role_siswa` dengan id MILIK ORANG LAIN: laporkan hasil nyata (data bocor atau ditolak).

## 8. UJI LINTAS ROLE DAN TINGKAT SQL (TAHAP E3)
- Matriks role × procedure `sp_*`: hanya role yang berhak yang bisa `CALL`/`EXECUTE`.
- RLS: untuk setiap tabel ber-RLS, uji sebagai role yang tidak berhak (baca dan tulis) dan sebagai pemilik yang berhak. Uji juga dengan `app.user_id` kosong (tidak boleh ada baris yang lolos).
- Konkurensi dua koneksi: finalisasi vs input nilai; dua pengesahan bersamaan tidak menggandakan `nomor_dokumen`; dua penerbitan kartu tidak menghasilkan nomor kembar.
- SQL injection pada minimal 3 input teks (pencarian, form, filter) dan akses langsung ke berkas privat (tanda tangan, cap) harus gagal untuk role yang tidak berhak.

## 9. PERBAIKAN (TAHAP E4)
Untuk setiap temuan: reproduksi → akar masalah → perbaikan minimal → tes regresi → uji ulang. Perbaikan kode boleh langsung; perbaikan database **hanya lewat migration baru** yang diuji di klon dan **tidak diterapkan ke database utama**. Catat setiap temuan di `docs/bukti/e2e/TEMUAN.md` (ID, role, halaman/route, gejala, akar masalah, perbaikan, status). Jika perilaku bertentangan dengan keputusan produk atau SPEC tidak jelas, tulis sebagai pertanyaan untuk pengguna dan jangan mengubah perilakunya.

## 10. PENUTUPAN (TAHAP E5)
1. Jalankan `php artisan test` (SQLite + integrasi, skipped = 0), `npm run build`, `vendor/bin/pint --test` untuk berkas yang diubah.
2. **Verifikasi database utama tidak berubah:** ulangi `COUNT(*)` seluruh tabel inti, migration terakhir, dan hash/jumlah berkas `storage` utama; bandingkan dengan baseline Tahap E0. Semua harus identik.
3. Dokumen saja (bukan perilaku aplikasi): selaraskan `docs/MATRIKS_HAK_AKSES.md` dan SPEC bagian kartu pelajar dengan keputusan "siswa boleh mengunduh kartunya sendiri" bila masih tertulis "hanya lihat"; catat di `PROGRESS.md`.
4. Hentikan `php artisan serve`, hapus `msbd_scratch_e2e`, folder `storage-e2e`, dan berkas dump sementara; pastikan tidak ada berkas uji tertinggal di repo.
5. Hapus skrip uji sementara yang tidak untuk disimpan; simpan tes otomatis yang bernilai sebagai bagian suite.
6. Laporan akhir (Bahasa Indonesia): per role (menu/tombol yang diuji, yang TIDAK TERVERIFIKASI SECARA VISUAL), temuan dan perbaikannya, hasil tes nyata, daftar migration baru yang menunggu persetujuan, pertanyaan keputusan untuk pengguna, dan konfirmasi bahwa database utama serta storage utama tidak berubah.

---