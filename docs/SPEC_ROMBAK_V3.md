# SPEC ROMBAK V3 — Sistem Akademik SMA Swasta Methodist-2 Medan (MSBD-TUBES-KEL7)

> Spesifikasi tunggal untuk Copilot (Agent mode). **Baca seluruh dokumen sebelum mengubah apa pun.**
> Simpan di repo sebagai `docs/SPEC_ROMBAK_V3.md`. Stack: Laravel 13, PHP 8.3, PostgreSQL, Tailwind, Alpine, dompdf, Pest.

---

## 0. ATURAN MAIN (WAJIB, TIDAK BOLEH DILANGGAR)

### 0.1 Cara kerja
1. Kerjakan per **FASE** (Bagian 14) secara berurutan. Setelah tiap fase: jalankan semua tes, perbaiki sampai hijau, `git commit` di branch `rombak-v3`, lalu perbarui `docs/PROGRESS.md` (fase selesai, keputusan, masalah terbuka). Bila konteks percakapan hilang, baca `docs/PROGRESS.md` + bagian spec yang relevan, lalu lanjutkan.
2. **Jangan mengklaim "berhasil/selesai/lulus" tanpa menjalankan perintahnya dan melihat keluarannya.** Laporan akhir harus memuat ringkasan keluaran nyata (jumlah tes, status migrasi, dst.).
3. Bahasa: nama tabel/kolom/fungsi, teks UI, pesan error, komentar = **Bahasa Indonesia**, ikuti konvensi repo (`snake_case`, `id_<entitas>`).
4. **Jangan menebak data sekolah.** Setiap asumsi dicatat di `docs/ASUMSI_DAN_KONFIRMASI.md` (pertanyaan, asumsi default, dampak jika salah). Pengguna akan memverifikasi ke sekolah.
5. Inspeksi dulu sebelum menulis: baca `database/schema/pgsql-schema.sql`, seluruh `database/migrations`, `database/sql/dcl/*.sql`, `config/database.php`, middleware (`EnsureRole`, `CheckPermission`, `SetAuditContext`), `routes/web.php`, dan `tests/`. Sesuaikan nama kolom/tabel nyata; contoh di spec ini adalah arah desain, bukan pengganti inspeksi.

### 0.2 Izin dan batasan
**Boleh (tanpa bertanya):**
- Mengakses database lokal; menambah/mengubah tabel, view, fungsi, prosedur, trigger, index, role DB **lewat migration Laravel**.
- Menambah paket composer/npm yang dibutuhkan (bila > 3 paket baru, sebutkan alasannya di `PROGRESS.md`).
- **Menambah** variabel baru di `.env` dan `.env.example`.
- Menjalankan tes, `pint`, build front-end.

**WAJIB berhenti, lapor, dan menunggu jawaban pengguna sebelum:**
- Mengubah nilai atau menghapus **entri `.env` yang sudah ada**.
- Perintah destruktif pada DB utama: `migrate:fresh`, `DROP DATABASE`, `TRUNCATE` data riil, menghapus kolom/tabel yang berisi data.
- Mengubah password role PostgreSQL (lihat catatan keamanan 0.4).
- Menghapus file di luar daftar yang disebut spec ini; `git push --force`; menulis ulang riwayat git.

**Larangan mutlak:**
- Mencetak nilai rahasia (password, `APP_KEY`, token) ke log/laporan/commit. Sebut nama variabelnya saja.
- Mengedit migration lama. Semua perubahan = **migration baru** (timestamp setelah migration terakhir di repo).
- Memasukkan data pribadi siswa sungguhan (nama, NISN, nilai dari foto rapor asli) ke kode, seeder, tes, atau dokumen. Semua data contoh **fiktif**.

### 0.3 Pengamanan data sebelum menyentuh DB utama
1. Backup: `pg_dump -Fc` ke `backup/pra-rombak-v3_<yyyymmdd>.dump` (pastikan `backup/` ada di `.gitignore`).
2. Buat 3 database scratch: `msbd_scratch_fresh` (migrate dari kosong + seed), `msbd_scratch_upgrade` (hasil `pg_restore` dari backup tadi, lalu migrate maju), `msbd_scratch_test` (untuk suite integrasi).
3. Seluruh migration baru harus sukses di `msbd_scratch_fresh` **dan** `msbd_scratch_upgrade` sebelum diterapkan ke DB utama.
4. DDL yang butuh hak owner memakai koneksi `pgsql_owner`, meniru pola migration yang sudah ada (mis. `2026_11_29_165126_drop_unused_tables_cleanup.php`). Setiap objek baru: `OWNER TO` owner yang sama, `GRANT` ke role DB yang sesuai, dan perbarui `database/sql/dcl/02_privileges.sql` (gaya grant per-kolom yang sudah dipakai).
5. Perbarui `database/schema/pgsql-schema.sql` (hasil `pg_dump --schema-only`) di akhir tiap fase DB agar snapshot sinkron dengan migration.

### 0.4 Catatan .env dan keamanan
- Saat inspeksi `.env`, **laporkan hanya nama variabel dan apakah terisi**, bukan nilainya.
- Ada indikasi password role PostgreSQL di `.env` sangat lemah. **Jangan ubah sendiri.** Laporkan sebagai rekomendasi dan tanyakan apakah pengguna mau mengganti (butuh `ALTER ROLE` + ubah `.env` sekaligus).
- `.env` ikut ter-zip di pengiriman sebelumnya: pastikan `.env` ada di `.gitignore`, dan sertakan `.env.example` lengkap (tanpa nilai rahasia) dengan variabel baru.
- Variabel baru yang boleh ditambah (contoh): `DB_USERNAME_ADMIN`, `DB_USERNAME_PKS_KURIKULUM`, `DB_USERNAME_PKS_KESISWAAN`, `DB_USERNAME_PKS_SARPRAS`, `DB_USERNAME_GURU_MAPEL` (+ password-nya, mengikuti pola `DB_*_<SUFFIX>` di `config/database.php`), `DEMO_ROLE_PASSWORD` (bila belum ada), `ABSENSI_BATAS_EDIT_HARI=1`.

### 0.5 Kualitas kode
- Form Request untuk validasi; query berparameter (tanpa interpolasi SQL); otorisasi lewat middleware role + permission; tidak ada catch kosong; tidak ada `@` suppress.
- Keamanan: CSRF, escape output, `throttle` pada login/reset/verifikasi/pengesahan/unggah, validasi MIME+ekstensi+ukuran pada upload (pakai `App\Rules\SafeUploadFile` yang sudah ada), file privat hanya disajikan lewat controller yang memeriksa hak akses.
- Suite tes default (`phpunit.xml`) memakai **SQLite in-memory**. Fitur khusus PostgreSQL (RLS, prosedur, trigger, view) hanya diuji di suite terpisah `tests/Integration` dengan `phpunit.pgsql.xml` ke `msbd_scratch_test`. Migration khusus PG harus diberi guard driver seperti pola yang sudah ada agar suite SQLite tidak pecah. Daftarkan `Integration` di `tests/Pest.php`.

---

## 1. RINGKASAN KEPUTUSAN FINAL

| Topik | Keputusan |
|---|---|
| Role | 9: `admin`, `kepsek`, `pks_kurikulum`, `pks_kesiswaan`, `pks_sarpras`, `tu`, `wali_kelas`, `guru_mapel`, `siswa`. Satu akun boleh punya banyak role (multi-role). |
| Guru | **Satu guru = satu rumpun mapel** (dipaksa DB). Kepsek, PKS 1/2/3, wali kelas boleh merangkap guru mapel. |
| Kurikulum | **Kurikulum Merdeka dengan pemetaan fase khusus sekolah.** KKTP default 75. Fase ditentukan oleh tingkat dan semester: X = A/B, XI = C/D, XII = E/F (Ganjil/Genap). |
| Penilaian | Per siswa × mapel × periode: **Nilai Pengetahuan** dan **Nilai Tugas** (+ **Praktikum** untuk Biologi/Kimia/Fisika). Tanpa bobot, tanpa rata-rata, tanpa peringkat di rapor. |
| Rapor | **3 dokumen per semester**: Laporan Sumatif 1, Laporan Sumatif 2, dan UAS. Laporan Sumatif memakai templat ringkas **1 lembar**; UAS memakai templat lengkap **4 lembar**. |
| Deskripsi capaian | Otomatis dari **rata-rata Nilai Pengetahuan dan Nilai Tugas**. |
| Tanda tangan | Wali Kelas dan Kepala Sekolah masing-masing punya tanda tangan digital (gambar langsung **atau** unggah file); tempel otomatis di rapor. Orang tua/wali = garis kosong (tanda tangan basah). Cap sekolah ditempel otomatis. |
| Alur rapor | Draf → **Final (Wali Kelas, ttd wali)** → **Diajukan (TU)** → **Disahkan (Kepsek, ttd kepsek)** → **Dicetak dan Dirilis (TU)**. Wali Kelas tidak mencetak rapor resmi. |
| Absensi | **Per jam pelajaran oleh guru mapel.** Status H/S/I/A/T. Tidak ada pengajuan izin/sakit oleh siswa. |
| Ekskul | Nilai diimpor dari file Excel/CSV (mentor → Wali Kelas atau PKS 2), bukan input manual. |
| Nomor kelas di rapor | Dihitung dinamis (urut alfabet nama), disalin permanen saat rapor difinalisasi. |
| Keamanan DB | `SET ROLE` per request (sudah ada) diperluas ke 9 role + **Row-Level Security** sebagai lapisan kedua. |
| Tambahan | Kartu pelajar (PDF + digital), jadwal PDF tanpa tanda tangan/cap, legger, log cetak, verifikasi keaslian dokumen via QR, impor massal. |

---

## 2. FAKTA DOKUMEN ASLI SEKOLAH (ACUAN TAMPILAN, WAJIB DIREPLIKASI)

### 2.1 Jadwal pelajaran
- Hari kerja **Senin–Jumat**, **8 jam pelajaran** per hari. Slot waktu (seed ke tabel `slot_waktu`):

| Urutan | Jenis | Jam ke | Mulai | Selesai |
|---|---|---|---|---|
| 1 | pelajaran | 1 | 07:00 | 07:40 |
| 2 | pelajaran | 2 | 07:40 | 08:20 |
| 3 | pelajaran | 3 | 08:20 | 09:00 |
| 4 | istirahat | – | 09:00 | 09:20 |
| 5 | pelajaran | 4 | 09:20 | 10:00 |
| 6 | pelajaran | 5 | 10:00 | 10:40 |
| 7 | pelajaran | 6 | 10:40 | 11:20 |
| 8 | istirahat | – | 11:20 | 11:30 |
| 9 | pelajaran | 7 | 11:30 | 12:10 |
| 10 | pelajaran | 8 | 12:10 | 12:50 |

- Banyak mapel berupa **blok 2 jam berturut-turut**. Ada **kegiatan tanpa guru mapel**: *Upacara* (Senin jam 1) dan *Kebaktian*.
- Ada **Matematika Wajib (W)** dan **Matematika Peminatan/Tingkat Lanjut (P)**, serta *Writing* (rumpun Bahasa Inggris).
- Tata letak cetak: kop (logo + nama sekolah + alamat), judul **JADWAL PELAJARAN**, **TAHUN AJARAN 2026/2027**, baris `Wali Kelas : …` kiri dan `Kelas : XII MIA 3` kanan, serta tabel (kolom = jam ke-1..8 dengan rentang waktu; baris = hari). PDF jadwal tidak memakai blok tanda tangan atau cap.

### 2.2 Rapor ringkas 1 lembar (Laporan Sumatif 1 dan 2)
Urutan elemen dari atas:
1. Kop: logo kiri, **SMA SWASTA METHODIST - 2**, **JALAN M. H. THAMRIN NO. 96 MEDAN**, garis bawah.
2. Judul tengah tebal: **LAPORAN HASIL BELAJAR**, lalu `<judul periode> TAHUN AJARAN 2026 / 2027` (contoh: *PENILAIAN SUMATIF 1*).
3. Blok identitas dua kolom: kiri `Nama Peserta Didik`, `No. Kelas`, `NIS / NISN` (format `NIS / NISN`); kanan `Kelas` (diambil dari nama kanonis, mis. `XII MIA 7`), `Fase` (hasil pemetaan tingkat dan semester), `Semester` (`1` atau `2`).
4. Tabel nilai: kolom `No.`, `MATA PELAJARAN`, `KKTP`, `NILAI PENGETAHUAN`, `NILAI TUGAS`, `CAPAIAN PROSES PEMBELAJARAN`. Baris judul kelompok tebal: **MATA PELAJARAN WAJIB** (1..8), **MATA PELAJARAN PILIHAN** (1..6), **Muatan Lokal** (1). Lalu blok **PRAKTIKUM** (label vertikal di kiri; baris `1. Biologi`, `2. Kimia`, `3. Fisika`) yang **hanya punya nilai di kolom Nilai Pengetahuan** dan kolom capaian kosong.
5. Dua kotak berdampingan: **KEPRIBADIAN** (a. Perilaku, b. Kerajinan, c. Kerapian, d. Kebersihan → huruf, format `a. Perilaku : A`) dan **KETIDAKHADIRAN** (a. Sakit, b. Izin, c. Alpa, d. **Terlambat** → `1 hari`; nilai nol ditampilkan `-`).
6. Kotak **CATATAN WALI KELAS :** (boleh kosong).
7. Blok tanda tangan: kiri `Mengetahui` / `Orang Tua / Wali,` + garis kosong; kanan atas `Medan, <tanggal rapor>` / `Wali Kelas,` + **gambar tanda tangan wali kelas** + nama wali kelas bergaris bawah; kanan bawah `Mengetahui` / `Kepala Sekolah,` + **gambar tanda tangan kepsek** + nama kepsek bergaris bawah (**Drs. Kusno**); **cap sekolah** (stempel biru) menimpa sebagian area di sekitar tanda tangan kepsek.
8. Watermark logo sekolah transparan di tengah halaman.

Isi contoh kolom capaian: `Sangat baik dan melebihi capaian tujuan pembelajaran` / `Baik dan sudah melebihi capaian tujuan pembelajaran` / `Baik dan sudah mencapai ketuntasan tujuan pembelajaran`.

### 2.3 Rapor lengkap UAS (4 lembar)
Layout UAS mengikuti empat lembar rapor fisik yang diberikan pengguna. Layout PDF ringkas pada `resources/views/rapor/pdf.blade.php` dipakai untuk Laporan Sumatif 1 dan 2.

- **Lembar 1 — Pencapaian Kompetensi Peserta Didik / Sikap:** identitas, sikap spiritual dan sosial dengan predikat/deskripsi, serta emblem Tut Wuri Handayani.
- **Lembar 2 — B. Pengetahuan:** tabel nilai, predikat, deskripsi, dan kelompok mapel A–D.
- **Lembar 3 — C. Keterampilan:** tabel keterampilan; jika nilai khusus keterampilan tidak tersedia, gunakan komponen tugas/praktikum yang tersimpan.
- **Lembar 4 — Ekstrakurikuler, Prestasi, Ketidakhadiran, Catatan, Tanda Tangan:** minimal lima baris ekstrakurikuler dan tiga baris prestasi, ringkasan ketidakhadiran, catatan wali, dan tanda tangan segitiga.
- Setiap lembar memakai A4 portrait, logo, bingkai ganda dan watermark samar. Penanda periode `uts` dan `uas` harus menggunakan `templat = 'lengkap'`; periode sumatif memakai `ringkas`.
- Pemetaan kelompok mapel pada tampilan lengkap: A (Umum) = Pendidikan Agama dan Budi Pekerti, Pendidikan Pancasila dan Kewarganegaraan, Bahasa Indonesia, Matematika, Sejarah, Bahasa Inggris; B (Umum) = Seni Budaya, PJOK, Prakarya dan Kewirausahaan, Informatika; C (Peminatan) = Biologi, Fisika, Kimia, Matematika Tingkat Lanjut; D (Lintas Minat) = Bahasa Mandarin dan Bahasa Inggris Tingkat Lanjut. Nama master lama seperti `Pend. Agama & Budi Pekerti` dan `Seni Musik` mengikuti pemetaan nama yang sudah dikonfirmasi pengguna.

### 2.4 Skala deskripsi capaian
Dihitung dari **rata-rata Nilai Pengetahuan dan Nilai Tugas** `(p + t) / 2`, dengan batas bawah inklusif dan batas atas eksklusif:

| Rentang rata-rata | Deskripsi |
|---|---|
| 93 ≤ x ≤ 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| 84 ≤ x < 93 | Baik dan sudah melebihi capaian tujuan pembelajaran |
| 75 ≤ x < 84 | Baik dan sudah mencapai ketuntasan tujuan pembelajaran |
| 0 ≤ x < 75 | **(teks belum dikonfirmasi)** default: `Belum mencapai ketuntasan tujuan pembelajaran dan perlu bimbingan` |

Simpan di tabel `skala_deskripsi_capaian` (bisa diubah PKS 1), bukan hardcode. Kasus uji emas (golden test) ada di Lampiran B.

---

## 3. ROLE, MULTI-ROLE, DAN HAK AKSES

### 3.1 Role
`role.nama_role`: `admin`, `kepsek`, `pks_kurikulum`, `pks_kesiswaan`, `pks_sarpras`, `tu`, `wali_kelas`, `guru_mapel`, `siswa`. Yang sudah ada: `siswa`, `tu`, `kepsek`, `wali_kelas` (role `guru` lama sudah dihapus). Tambahkan lima role baru lewat migration + seeder idempoten.

### 3.2 Skema
- **`pengguna_role`** `(id_pengguna FK, id_role FK, sumber varchar CHECK IN ('manual','penugasan'), dibuat_pada)`, PK `(id_pengguna, id_role)`. Migrasikan data dari `pengguna.id_role`. Kolom `pengguna.id_role` dipertahankan sementara; hapus **hanya setelah** semua kode dan tes beralih (minta konfirmasi bila ada ketergantungan view/trigger).
- **`hak_akses`** `(id_hak_akses, kode UNIQUE, nama, modul)` dan **`role_hak_akses`** `(id_role, id_hak_akses)` — dihidupkan kembali dan **benar-benar dipakai**. Matriks di 3.4 di-seed dari **satu sumber** (hapus `Pengguna::HAK_AKSES_PER_ROLE` yang hardcode; ganti dengan pembacaan DB yang di-cache per role).
- **Sinkron otomatis**: `guru_mapel` otomatis untuk setiap `pengguna` yang terhubung ke `guru` aktif; `wali_kelas` untuk `pengguna` yang punya `penugasan_wali_kelas` di semester aktif (`sumber='penugasan'`). Fungsi `sp_sinkron_role_penugasan()` dipanggil oleh trigger pada `guru`, `penugasan_wali_kelas`, dan saat semester diaktifkan.

### 3.3 Role aktif dan middleware
- Sesi menyimpan `role_aktif`. Header memiliki **pengalih role** (`POST /ganti-role`, validasi bahwa pengguna memang punya role itu). Dashboard dan menu mengikuti role aktif.
- Middleware `role:tu` diperluas menerima beberapa role (`role:pks_kurikulum,admin`). Logika: jika `role_aktif` termasuk yang diizinkan route → pakai; jika tidak, tetapi pengguna punya salah satu role yang diizinkan → **otomatis memakai role itu** (agar tautan langsung ke halaman input nilai tetap jalan walau role aktif = wali_kelas); jika tidak punya → 404.
- Pada tiap request: `SET ROLE role_<nama>` sesuai role yang dipakai halaman itu, `RESET ROLE` di `finally` (pola yang sudah ada di `EnsureRole`), plus `set_config('app.role', <nama>, ...)` dan `app.user_id` (sudah ada di `SetAuditContext`).
- Buat role DB `role_admin`, `role_pks_kurikulum`, `role_pks_kesiswaan`, `role_pks_sarpras`, `role_guru_mapel` (NOLOGIN, tanpa BYPASSRLS, anggota login role — **tiru cara role `role_siswa` dkk dibuat**). Tambahkan koneksi `pgsql_admin`, `pgsql_pks_kurikulum`, `pgsql_pks_kesiswaan`, `pgsql_pks_sarpras`, `pgsql_guru_mapel` di `config/database.php` dan perluas perintah `db:cek-role`.
- `config('sekolah.role_ganti_sandi')`: reset sandi **staf** oleh Admin, reset sandi **siswa** oleh Admin atau TU.

### 3.4 Matriks hak akses (seed ke `role_hak_akses`)
Legenda: ✓ = boleh (dalam lingkup role), R = hanya baca, kosong = tidak. Kolom: ADM=admin, KS=kepsek, PK1=pks_kurikulum, PK2=pks_kesiswaan, PK3=pks_sarpras, TU, WK=wali_kelas, GM=guru_mapel, SW=siswa.

| Kode hak akses | ADM | KS | PK1 | PK2 | PK3 | TU | WK | GM | SW |
|---|---|---|---|---|---|---|---|---|---|
| `akun.kelola` (buat/nonaktifkan akun staf, tetapkan role) | ✓ | | | | | | | | |
| `akun.reset_sandi_staf` | ✓ | | | | | | | | |
| `akun.reset_sandi_siswa` | ✓ | | | | | ✓ | | | |
| `hak_akses.kelola` | ✓ | | | | | | | | |
| `pengaturan.kelola` (cap, logo, identitas dokumen) | | | | | | ✓ | | | |
| `pengaturan.teknis.kelola` (batas login dan unggahan) | ✓ | | | | | | | | |
| `impor.data_master` (guru/siswa CSV) | ✓ | | | | | | | | |
| `audit.lihat`, `log_login.lihat` | R | R | | | | | | | |
| `ppdb.verifikasi` | | | | | | ✓ | | | |
| `ppdb.statistik` | | R | | R | | ✓ | | | |
| `siswa.data_induk.kelola`, `dokumen_siswa.kelola` | | | | | | ✓ | | | |
| `siswa.lihat_semua` | | R | R | R | | ✓ | | | |
| `siswa.lihat_perwalian` | | | | | | | R | | |
| `siswa.lihat_kelas_ajar` (nama, NIS, foto saja) | | | | | | | | R | |
| `pembaruan_data.periode.kelola` | | | | | | ✓ | | | |
| `pengajuan_perubahan.validasi_wali` | | | | | | | ✓ | | |
| `pengajuan_perubahan.setujui` (pertahankan alur yang ada) | | | | | | ✓ | | | |
| `mutasi.ajukan` | | | | | | ✓ | | | |
| `mutasi.rekomendasi` | | | | ✓ | | | | | |
| `mutasi.putuskan` | | ✓ | | | | | | | |
| `mutasi.lihat` | | R | R | R | | ✓ | | | |
| `akademik.master.kelola` (tahun ajaran, semester, rumpun, mapel, kelas, `kelas_mapel`, kalender) | | | ✓ | | | | | | |
| `penugasan.kelola` (mengajar dan wali kelas) | | | ✓ | | | | | | |
| `kelas.penempatan_siswa` | | | ✓ | | | ✓ | | | |
| `kenaikan_kelas.proses` | | | ✓ | | | | | | |
| `jadwal.kelola` | | | ✓ | | | | | | |
| `jadwal.lihat_semua` | | R | R | R | R | R | | | |
| `jadwal.lihat_sendiri` | | | | | | | R | R | R |
| `jadwal.sahkan` | | ✓ | | | | | | | |
| `ruang.kelola` | | | | | ✓ | | | | |
| `pengumuman.kelola` | | ✓ | | | ✓ | | | | |
| `pengumuman.lihat` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `absensi.isi_sesi` (hanya jadwal miliknya) | | | | | | | | ✓ | |
| `absensi.koreksi` | | | | ✓ | | | ✓ | | |
| `absensi.izin_hari_penuh` | | | | | | | ✓ | | |
| `absensi.lihat_kelas` | | | | | | | R | | |
| `absensi.lihat_semua` | | R | R | R | | | | | |
| `absensi.lihat_sendiri` | | | | | | | | | R |
| `periode_penilaian.kelola` | | | ✓ | | | | | | |
| `nilai.input_sendiri`, `impor.nilai_mapel`, `nilai.koreksi_ajukan` | | | | | | | | ✓ | |
| `nilai.koreksi_putuskan` | | | ✓ | | | | | | |
| `nilai.lihat_kelas` (semua mapel kelas perwalian) | | | | | | | R | | |
| `nilai.lihat_semua` | | R | R | | | | | | |
| `kepribadian.input` | | | | | | | ✓ | | |
| `ekskul.master.kelola`, `prestasi.kelola`, `ekskul.impor_sekolah` | | | | ✓ | | | | | |
| `ekskul.impor_kelas` | | | | | | | ✓ | | |
| `rapor.finalisasi` | | | | | | | ✓ | | |
| `rapor.pratinjau` (PDF berwatermark DRAF) | | ✓ | R | | | ✓ | ✓ | | |
| `rapor.ajukan`, `rapor.cetak`, `rapor.rilis` | | | | | | ✓ | | | |
| `rapor.sahkan` | | ✓ | | | | | | | |
| `rapor.buka_kembali` | | | ✓ | | | | | | |
| `rapor.lihat_sendiri` (hanya yang berstatus dirilis) | | | | | | | | | R |
| `legger.lihat` | | R | R | | | R | R | | |
| `ttd.kelola_sendiri` | | ✓ | | | | | ✓ | | |
| `kartu.cetak` | | | | | | ✓ | | | |
| `kartu.kelola` (setujui cetak ulang) | | | | ✓ | | | | | |
| `kartu.lihat_sendiri` | | | | | | | | | R |

Tes wajib: **tes matriks otomatis** — untuk setiap route bermiddleware role, uji setiap role (izin → 2xx/3xx, tidak izin → 404/403) dan pastikan isi `role_hak_akses` sama dengan tabel ini.


---

## 4. MODEL DATA (MIGRATION BARU)

> Nama kolom di bawah adalah arah desain. Sesuaikan dengan konvensi dan tipe yang sudah ada (`bigint` untuk id, `timestamptz` untuk waktu). Semua tabel baru: PK, FK dengan `ON DELETE` yang disengaja, `CHECK` untuk domain nilai, index untuk kolom FK dan filter utama, trigger audit sesuai pola `database/sql/02_audit_triggers.sql`.

### 4.1 Akademik dasar
- **`kelas`** (ubah): identitas operasional dipisahkan menjadi `id_tingkat`, `id_jurusan`, dan `nomor_paralel`; `UNIQUE (id_tahun_ajaran, id_tingkat, id_jurusan, nomor_paralel)`. `nama_kelas` mengikuti format kanonis `[Tingkat] [MIA|IIS] [Nomor]` (contoh `XII MIA 7`) dan menjadi sumber nama untuk daftar serta dokumen. Nama lama yang tidak cocok pola tidak boleh ditebak saat backfill.
- **Wizard tahun ajaran baru (PKS 1):** menerima nama tahun ajaran, rentang Ganjil/Genap, serta jumlah paralel MIA/IIS untuk X/XI/XII. Sistem menolak rentang semester yang tumpang tindih, membuat TA baru berstatus direncanakan, dua semester nonaktif, enam periode standar per semester, dan kelas sesuai paralel. Pembuatan massal hanya boleh dipakai pada tahun yang dibuat melalui wizard.
- **Target PPDB:** pengaturan `ppdb.tahun_ajaran_target` dikelola TU/PKS 1 dan menentukan kelas tujuan PPDB. Jika target belum valid, daftar kelas tujuan kosong; sistem tidak boleh otomatis menjatuhkan pendaftar ke tahun ajaran aktif.
- **`rumpun_mapel`** `(id_rumpun, nama UNIQUE)`. Seed: Matematika, Bahasa Indonesia, Bahasa Inggris, Biologi, Kimia, Fisika, Informatika, Pendidikan Pancasila, Pendidikan Agama, Sejarah, Seni Budaya, PJOK, Bahasa Mandarin.
- **`mata_pelajaran`** (ubah): tambah `id_rumpun FK`, `jenis CHECK IN ('akademik','kegiatan') DEFAULT 'akademik'`, `kelompok CHECK IN ('wajib','pilihan','muatan_lokal')` (NULL untuk kegiatan), `urutan_tampil smallint`, `kktp smallint DEFAULT 75 CHECK 0..100`, `punya_praktikum boolean DEFAULT false`, `nama_singkat varchar(30)` (mis. `Mate (W)`). `CHECK (jenis = 'kegiatan' OR id_rumpun IS NOT NULL)`. `UNIQUE (id_mata_pelajaran, id_rumpun)` (untuk FK komposit). Ganti hack deteksi nama di `App\Support\MapelNonAkademik` dengan kolom `jenis` (Upacara, Kebaktian = `kegiatan`).
  Seed mapel sesuai rapor/jadwal: Pend. Agama & Budi Pekerti, Pendidikan Pancasila (jadwal: PPKn), Bahasa Indonesia, Matematika (jadwal: *Mate (W)*), Bahasa Inggris, PJOK, Sejarah, Seni Musik (jadwal: S. Budaya) → `wajib`; Biologi, Kimia, Fisika (`punya_praktikum=true`), Informatika (jadwal: *Tinkom*), Matematika Tingkat Lanjut (jadwal: *Mate (P)*), Bahasa Inggris Tingkat Lanjut (jadwal: *Writing*) → `pilihan`; Bahasa Mandarin → `muatan_lokal`. Pemetaan alias ini adalah **asumsi** → catat di `ASUMSI_DAN_KONFIRMASI.md`.
- **`guru`** (ubah): tambah `id_rumpun FK NOT NULL` (backfill dari data jadwal/penugasan yang ada; yang tak terpetakan → laporkan ke pengguna, jangan diisi sembarang), `UNIQUE (id_guru, id_rumpun)`.
- **`kelas_mapel`** `(id_kelas, id_mata_pelajaran, PK gabungan)` — daftar mapel yang ditawarkan di sebuah kelas (kurikulum kelas). Asumsi: peminatan ditentukan per kelas, bukan per siswa.
- **`penugasan_mengajar`** `(id_penugasan_mengajar, id_guru, id_rumpun, id_mata_pelajaran, id_kelas, id_semester, jam_per_minggu)`:
  - FK komposit `(id_guru, id_rumpun) → guru(id_guru, id_rumpun)` dan `(id_mata_pelajaran, id_rumpun) → mata_pelajaran(id_mata_pelajaran, id_rumpun)` ⇒ **guru mustahil ditugaskan di luar rumpunnya** (inilah penegakan aturan "1 guru 1 mapel" di level DB).
  - FK `(id_kelas, id_mata_pelajaran) → kelas_mapel`.
  - `UNIQUE (id_kelas, id_mata_pelajaran, id_semester)`.
- **`penugasan_wali_kelas`** (sudah ada; pastikan): `UNIQUE (id_kelas, id_semester)` dan `UNIQUE (id_guru, id_semester)` (satu wali per kelas, satu guru hanya satu kelas perwalian per semester).
- **`slot_waktu`** `(urutan, jenis, jam_ke, mulai, selesai, label)` — seed Bagian 2.1.
- **`kelas`** (ubah): kapasitas nullable dengan default 36; `kondisi_ruang` CHECK IN (`baik`, `kerusakan`, `penambahan_fasilitas`, `perbaikan`, `kebersihan`) dan `keterangan_kondisi` nullable. PKS Sarpras mencatat kondisi langsung pada kelas aktif tahun ajaran berjalan; tidak ada master ruang atau penempatan ruang terpisah.
- **`kalender_akademik`** `(tanggal PK, jenis CHECK IN ('efektif','libur','ujian'), keterangan)`; fungsi `fn_hari_efektif(date)` = Senin–Jumat kecuali tercatat `libur`.
- **`jadwal_pelajaran`** (ubah): tambah `id_penugasan_mengajar` (NULL untuk kegiatan), `jam_ke smallint CHECK BETWEEN 1 AND 8`; `hari` 1..5 (Senin..Jumat). Jadwal tidak menetapkan ruang; data kondisi fasilitas disimpan pada kelas. **Satu baris = satu jam pelajaran** (blok 2 jam = 2 baris). Unique:
  - `UNIQUE (id_semester, id_kelas, hari, jam_ke)`
  - `UNIQUE (id_semester, id_guru, hari, jam_ke) WHERE id_guru IS NOT NULL`
  Tidak ada kolom/pilihan ruang per slot. Hapus aturan lama "guru kosong → otomatis wali kelas". Trigger `trg_jadwal_validasi`: mapel `akademik` ⇒ wajib `id_penugasan_mengajar` yang cocok (kelas, mapel, semester sama) dan `id_guru` diisi dari penugasan; mapel `kegiatan` ⇒ `id_penugasan_mengajar` NULL dan `id_guru` NULL.

### 4.2 Absensi per jam
- **`status_kehadiran`** (ubah/seed): `H` Hadir, `S` Sakit, `I` Izin, `A` Alpa, `T` Terlambat; kolom `dihitung_hadir boolean` (H dan T = true).
- **`sesi_absensi`** (pakai tabel yang ada): `UNIQUE (id_jadwal, tanggal)`. Satu sesi per slot jadwal per tanggal. Kolom tambahan bila perlu: `status_sesi CHECK IN ('dibuka','selesai')`. Wali kelas tidak lagi mengisi absensi harian kecuali sebagai guru mapel.
- **`detail_absensi`**: `UNIQUE (id_sesi, id_siswa)`, tambah `waktu_tiba time NULL`, `keterangan text`. Index `(id_siswa, tanggal)` (denormalisasi `tanggal` bila perlu untuk performa) dan `(id_sesi)`.
- **`izin_hari_penuh`** `(id_izin, id_siswa, tanggal, status CHECK IN ('S','I'), keterangan, id_pencatat, UNIQUE (id_siswa, tanggal))` — dicatat wali kelas; saat guru membuka sesi tanggal itu, siswa ter-**prefill** S/I.
- Aturan sesi: guru hanya boleh membuka/menyimpan sesi dari jadwalnya sendiri; tanggal tidak boleh di masa depan; hari harus sesuai `jadwal.hari` dan `fn_hari_efektif`; edit setelah `ABSENSI_BATAS_EDIT_HARI` hari hanya oleh `absensi.koreksi` (WK untuk kelasnya, PK2) dengan keterangan, tercatat di audit. Jadwal berjenis `kegiatan` **tidak** punya sesi absensi.
- UI: daftar siswa terisi default **H**, tombol **Simpan** menulis semua baris (status sesi → `selesai`). Tombol **"Terapkan ke jam berikutnya dalam blok yang sama"** menyalin hasil ke slot berurutan mapel+kelas+hari yang sama (blok 2 jam cukup sekali isi).

### 4.3 Periode penilaian, nilai, dan koreksi
- **`periode_penilaian`** `(id_periode_penilaian, id_semester, urutan smallint, jenis CHECK IN ('sumatif_1','sumatif_2','uas','arsip'), paruh smallint CHECK IN (1,2), label varchar(60), judul_rapor varchar(120), templat CHECK IN ('ringkas','lengkap'), tanggal_mulai_input, tanggal_akhir_input, tanggal_cutoff date, tanggal_rapor date, status CHECK IN ('belum_dibuka','dibuka','ditutup'), UNIQUE (id_semester, urutan))`.
  - Tiga baris standar aktif per semester dibuat oleh **`sp_buat_periode_standar(id_semester)`**: 1 `sumatif_1` "Laporan Sumatif 1"; 2 `sumatif_2` "Laporan Sumatif 2"; 3 `uas` "UAS (Semester 1)" untuk Ganjil atau "UAS (Semester 2)" untuk Genap. Periode lama dipertahankan sebagai `arsip`, ditutup dan tidak tersedia untuk input baru.
  - `templat`: dua laporan sumatif = `ringkas`; UAS = `lengkap`. `judul_rapor` dapat diedit PKS 1 tanpa mengubah jenis/tahap periode.
  - Fase rapor ditentukan otomatis: X + Ganjil/Genap = A/B; XI + Ganjil/Genap = C/D; XII + Ganjil/Genap = E/F. Tidak memakai pemetaan fase Kurikulum Merdeka standar.
  - Periode bersifat **serentak se-sekolah** (satu baris untuk semua kelas).
  - `tanggal_cutoff` = batas hitung kehadiran untuk rapor periode itu. Asumsi default: hitung **kumulatif dari awal semester sampai cutoff** (catat di asumsi).
- **`penilaian_mapel`** `(id_penilaian, id_keanggotaan FK, id_penugasan_mengajar FK, id_periode_penilaian FK, nilai_pengetahuan numeric(5,2) CHECK 0..100 NULL, nilai_tugas numeric(5,2) CHECK 0..100 NULL, nilai_praktikum numeric(5,2) CHECK 0..100 NULL, id_penginput, diperbarui_pada, UNIQUE (id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian))`. Guru menginput angka akhir langsung (tanpa bobot). `nilai_praktikum` hanya boleh terisi jika mapelnya `punya_praktikum`.
- **`koreksi_nilai`** `(id_koreksi, id_penilaian, nilai_lama jsonb, nilai_baru jsonb, alasan, id_pengaju, status CHECK IN ('menunggu','disetujui','ditolak'), id_pemutus, catatan_pemutus, diajukan_pada, diputuskan_pada)` — dipakai saat periode sudah `ditutup` atau rapor sudah `final+`.
- **`skala_deskripsi_capaian`** `(id, nilai_min numeric, nilai_maks_eksklusif numeric, deskripsi text)` — seed Bagian 2.4. (Tabel pengganti `fn_predikat_nilai` lama yang memakai skala 85/75/65/55 dan **tidak cocok** dengan sekolah; fungsi lama dibuang/tidak dipakai rapor.)

### 4.4 Kepribadian, ekskul, prestasi
- **`penilaian_kepribadian`** `(id, id_keanggotaan, id_periode_penilaian, perilaku, kerajinan, kerapian, kebersihan char(1) CHECK IN ('A','B','C','D'), predikat_sikap_spiritual char(1) NULL, deskripsi_sikap_spiritual text NULL, predikat_sikap_sosial char(1) NULL, deskripsi_sikap_sosial text NULL, id_penginput, UNIQUE (id_keanggotaan, id_periode_penilaian))`. Predikat sikap baru harus A–D dan diperlukan bersama deskripsi untuk finalisasi periode bertemplat lengkap; skala huruf dan redaksi resmi **belum dikonfirmasi** (asumsi A–D). Fitur **`sp_salin_kepribadian(id_kelas, dari_periode, ke_periode)`** menyalin kedua field sikap baru; wali kelas dapat mengubah pengecualian.
- Pada form input wali kelas, atribut kepribadian yang belum memiliki nilai ditampilkan dengan pilihan awal **A**; nilai tersimpan dan input lama setelah validasi gagal tetap dipertahankan.
- **`ekstrakurikuler`** `(id_ekskul, nama UNIQUE, is_aktif)` dikelola PKS 2.
- **`nilai_ekskul`** `(id, id_siswa, id_ekskul, id_semester, nilai char(1) CHECK IN ('A','B','C','D'), keterangan text NULL, id_penginput, id_impor_batch NULL, UNIQUE (id_siswa, id_ekskul, id_semester))`. Keanggotaan ekskul **implisit** dari baris nilai (tanpa tabel keanggotaan terpisah). Tampil di rapor `lengkap` (UAS).
- **`prestasi_siswa`** `(id, id_siswa, id_semester, jenis_kegiatan, keterangan, id_pencatat)` dikelola PK 2; tampil di rapor `lengkap`.

### 4.5 Rapor
- **`rapor`** (rombak): `(id_rapor, id_keanggotaan, id_periode_penilaian, nomor_urut smallint NULL, fase char(1), status CHECK IN ('draf','final','diajukan','disahkan','dirilis'), catatan_wali text, jumlah_sakit, jumlah_izin, jumlah_alpa, jumlah_terlambat smallint, id_wali_kelas_snapshot, nama_wali_snapshot, nama_kelas_snapshot, nis_snapshot, nisn_snapshot, nama_siswa_snapshot, predikat_sikap_spiritual_snapshot char(1) NULL, deskripsi_sikap_spiritual_snapshot text NULL, predikat_sikap_sosial_snapshot char(1) NULL, deskripsi_sikap_sosial_snapshot text NULL, difinalisasi_oleh/pada, diajukan_oleh/pada, disahkan_oleh/pada, dirilis_oleh/pada, nomor_dokumen UNIQUE NULL, kode_verifikasi UNIQUE NULL, hash_dokumen char(64) NULL, UNIQUE (id_keanggotaan, id_periode_penilaian))`. Predikat dan deskripsi sikap disalin saat finalisasi sebagai bagian dari snapshot. **Hapus kolom `rata_rata` dan `peringkat`** (dan view yang bergantung padanya: `vw_nilai_rata_siswa`, `vw_rapor_siap_cetak` — tulis ulang atau buang; **bukan** untuk dicetak di rapor).
- **`detail_rapor`** `(id_detail_rapor, id_rapor, jenis_baris CHECK IN ('mapel','praktikum'), kelompok, urutan, id_mata_pelajaran, nama_mapel_snapshot, kktp_snapshot, nilai_pengetahuan, nilai_tugas, deskripsi_capaian text)` — **snapshot** saat generate/finalisasi agar perubahan master tidak mengubah rapor final. Baris `praktikum`: nilai di `nilai_pengetahuan`, `nilai_tugas` dan deskripsi NULL.
- Fase: `X → 'E'`, `XI/XII → 'F'`.

### 4.6 Tanda tangan, pengesahan, kartu, cetak
- **`tanda_tangan_pengguna`** `(id_tanda_tangan, id_pengguna, metode CHECK IN ('gambar','unggah'), path_berkas, mime, ukuran, sha256, is_aktif, dibuat_pada, dicabut_pada)`; **unique parsial** satu aktif per pengguna: `UNIQUE (id_pengguna) WHERE is_aktif`. Berkas di disk **privat** (`storage/app/private/ttd/`), nama acak, tanpa URL publik.
- **`tanda_tangan_dokumen`** `(id, jenis_dokumen CHECK IN ('rapor','kartu_pelajar'), id_dokumen, peran CHECK IN ('wali_kelas','kepsek'), id_pengguna, nama_snapshot, jabatan_snapshot, path_berkas_salinan, ditandatangani_pada, hash_dokumen, status CHECK IN ('berlaku','dibatalkan'), alasan_batal, dibatalkan_pada, dibatalkan_oleh)`; unique parsial `(jenis_dokumen, id_dokumen, peran) WHERE status = 'berlaku'`. `path_berkas_salinan` adalah **salinan tak berubah** gambar tanda tangan saat dibubuhkan (mengganti tanda tangan di kemudian hari tidak mengubah dokumen lama, dan TU/Wali tidak perlu akses langsung ke `tanda_tangan_pengguna`).
- **`kartu_pelajar`** `(id_kartu, id_siswa, nomor_kartu UNIQUE, tahun_terbit, berlaku_sampai, status CHECK IN ('antrean','tercetak','aktif','hilang','dicabut'), kode_verifikasi UNIQUE, jumlah_cetak, alasan_cetak_ulang, id_penyetuju_cetak_ulang, dicetak_oleh/pada)`. Foto dari `dokumen_siswa` dengan `jenis_dokumen = 'Pas Foto 3x4'` dan `is_aktif`; bila tak ada → placeholder + peringatan di antrean TU.
- **`cetak_dokumen`** `(id_cetak, jenis_dokumen, id_dokumen, id_pencetak, role_saat_cetak, dicetak_pada, jumlah_lembar, ip, hash_dokumen)` — log **setiap** unduhan/cetak dokumen resmi (rapor, kartu, jadwal, legger).
- **`urutan_dokumen`** `(jenis, tahun, terakhir)` untuk penomoran dokumen (`RPR/2026/00001`) dengan `UPDATE ... RETURNING` (kunci baris) — aman dari konkurensi.
- **`pengaturan_sistem`** (kunci baru): `sekolah_nama`, `sekolah_alamat`, `sekolah_kota_ttd` (`Medan`), `stempel_path`, `logo_path` (default `public/images/logo.png`).
- Nama Kepala Sekolah diambil dari `staf.nama_staf` milik pengguna ber-role `kepsek` yang aktif (seed: **Drs. Kusno**). Jika tidak ada atau lebih dari satu → pengesahan diblokir dengan pesan jelas. Nama wali kelas dari `guru.nama_guru`.

### 4.7 Impor massal
- **`impor_batch`** `(id_impor_batch, jenis CHECK IN ('nilai_mapel','nilai_ekskul','kepribadian','data_guru','data_siswa'), id_pengunggah, role_saat_unggah, nama_file, sha256, total_baris, baris_valid, baris_gagal, status CHECK IN ('pratinjau','diterapkan','dibatalkan','gagal'), konteks jsonb, dibuat_pada, diterapkan_pada)`.
- **`impor_baris`** `(id, id_impor_batch, nomor_baris, data jsonb, status CHECK IN ('valid','gagal','dilewati'), pesan)`. Tabel ini **dikecualikan** dari trigger audit (volume besar), tetapi `impor_batch` diaudit.
- Satu **mesin impor** (service + templat Blade + prosedur penerap) dipakai untuk nilai mapel (guru), ekskul (wali kelas/PK2), kepribadian (wali kelas), dan data master (admin).

---

## 5. LOGIKA DATABASE (FUNGSI, PROSEDUR, TRIGGER, VIEW, RLS)

### 5.1 Fungsi pembantu
- `app_user_id()`, `app_role_aktif()` — baca GUC `app.user_id`, `app.role` (`current_setting(..., true)`, NULL-safe).
- `fn_id_guru_pengguna(bigint)`, `fn_id_siswa_pengguna(bigint)`, `fn_kelas_perwalian_pengguna(bigint)`.
- `fn_deskripsi_capaian(p numeric, t numeric) RETURNS text` — rata-rata `(p+t)/2` lalu cari di `skala_deskripsi_capaian`; NULL bila salah satu NULL.
- `fn_rekap_kehadiran(p_id_siswa, p_dari date, p_sampai date) RETURNS TABLE(sakit int, izin int, alpa int, terlambat int)` dengan aturan:
  - Hanya sesi **akademik** pada hari efektif yang tercatat.
  - Hari dihitung **tidak hadir** bila siswa berstatus S/I/A pada **semua** sesi akademik hari itu. Jenisnya = status yang paling sering muncul hari itu; seri → prioritas Sakit > Izin > Alpa.
  - Hari dihitung **terlambat** bila ada status **T pada sesi akademik pertama hari itu** (jam_ke terkecil yang punya sesi). T di sesi lain hanya informasi.
  - Hari yang tidak hadir hanya di sebagian sesi **tidak** masuk rapor, tetapi muncul di `vw_anomali_absensi_harian`.
  - Catat aturan ini di `ASUMSI_DAN_KONFIRMASI.md` (belum dikonfirmasi sekolah).
- `fn_cek_kelengkapan_rapor(p_id_kelas, p_id_periode) RETURNS TABLE(id_siswa, nama, item_kurang text)`: tiap siswa aktif harus punya, untuk **setiap mapel akademik di `kelas_mapel`**, `penilaian_mapel` dengan `nilai_pengetahuan` dan `nilai_tugas` terisi (+ `nilai_praktikum` bila `punya_praktikum`), serta `penilaian_kepribadian` lengkap 4 aspek. Catatan wali opsional.
- `fn_nomor_dokumen(jenis, tahun)`, `fn_kode_verifikasi()` (`replace(gen_random_uuid()::text,'-','')`).

### 5.2 Prosedur/fungsi proses (semua atomik; gagal → `RAISE EXCEPTION` agar transaksi Laravel di-rollback)
| Nama | Isi |
|---|---|
| `sp_buat_periode_standar(id_semester)` | Membuat 6 periode standar (idempoten). |
| `sp_generate_rapor(id_kelas, id_periode)` | Untuk siswa aktif kelas itu: buat/refresh `rapor` + `detail_rapor` (snapshot dari `penilaian_mapel` + urutan `kelas_mapel`, deskripsi via `fn_deskripsi_capaian`, baris praktikum). Hanya untuk rapor berstatus `draf`. Boleh dijalankan sebagian lengkap. |
| `sp_finalisasi_rapor(id_kelas, id_periode, id_pengguna)` | `SELECT ... FOR UPDATE` pada rapor kelas; gagal bila `fn_cek_kelengkapan_rapor` mengembalikan baris; salin `nomor_urut` (dari `vw_nomor_urut_kelas`), snapshot identitas/wali, hitung `fn_rekap_kehadiran` (awal semester → `tanggal_cutoff`), set `status='final'`, **bubuhkan tanda tangan wali kelas** (lihat 6.2). |
| `sp_ajukan_rapor(id_kelas, id_periode, id_pengguna)` | `final → diajukan` (TU). |
| `sp_sahkan_rapor(id_kelas, id_periode, id_pengesah)` | Syarat: kepsek tunggal aktif + tanda tangan aktif; `diajukan → disahkan`; isi `nomor_dokumen`, `kode_verifikasi`, `hash_dokumen`; tulis `tanda_tangan_dokumen` peran `kepsek`. |
| `sp_rilis_rapor(id_kelas, id_periode, id_pengguna)` | `disahkan → dirilis` (terlihat siswa). |
| `sp_buka_kembali_rapor(id_kelas, id_periode, alasan, id_pengguna)` | PK 1: kembali ke `draf`, tanda tangan `berlaku → dibatalkan`, nomor dokumen dibatalkan, audit. |
| `sp_terapkan_koreksi_nilai(id_koreksi, id_pemutus)` | Menerapkan koreksi yang disetujui dalam satu transaksi (set GUC `app.bypass_periode='on'` hanya di dalam prosedur ini), lalu membuka kembali rapor terkait bila perlu. |
| `sp_salin_kepribadian(...)`, `sp_terapkan_impor(id_impor_batch)` | Lihat 4.4 dan Bagian 8. |
| `sp_terbitkan_kartu(id_siswa, id_pengguna)` | Penerbitan kartu (nomor via `urutan_dokumen`). |
| `sp_sinkron_role_penugasan()` | Bagian 3.2. |
| `sp_setujui_pengajuan` | **Pertahankan** yang sudah ada. |

Konkurensi: `sp_finalisasi_rapor` dan input nilai berlomba → `SELECT ... FOR UPDATE` + trigger kunci memastikan salah satu menang secara konsisten. Penomoran dokumen/kartu memakai penguncian baris (`urutan_dokumen`).

### 5.3 Trigger
- `trg_jadwal_validasi` (4.1), `trg_penilaian_cek_periode` (input nilai hanya saat periode `dibuka` dan tanggal dalam rentang; anggota kelas = kelas penugasan; penginput = guru penugasan; `nilai_praktikum` hanya untuk mapel praktikum; bypass hanya via `app.bypass_periode`).
- `trg_kunci_rapor_final`: tolak ubah `penilaian_mapel`, `penilaian_kepribadian`, `nilai_ekskul`, `catatan_wali` bila rapor terkait berstatus `final` atau lebih (kecuali lewat `sp_buka_kembali_rapor`).
- `trg_absensi_validasi` (aturan sesi 4.2), `trg_sinkron_role_*`.
- Perluas `fn_audit_trail`/trigger audit ke tabel baru (kecuali `impor_baris`); `fn_cek_penginput_wali_kelas` lama diganti logika guru mapel (jangan merusak trigger lain yang memakai `app.role`).
- Pertahankan trigger append-only pada log.

### 5.4 View (dan satu materialized view)
`vw_nomor_urut_kelas` (`ROW_NUMBER() OVER (PARTITION BY id_kelas ORDER BY nama_lengkap, id_siswa)` untuk anggota aktif), `vw_ringkasan_sesi_absensi` (sesi, kelas, mapel, guru, tanggal, jam_ke, jumlah_siswa, hadir, sakit, izin, alpa, terlambat, belum_dicatat), `vw_anomali_absensi_harian` (hadir/terlambat di sesi ke-k tetapi S/I/A di sesi berikutnya hari yang sama), `vw_sesi_belum_diabsen` (jadwal akademik hari efektif sampai jam sekarang tanpa sesi `selesai`), `vw_progres_nilai` (kelas × mapel × periode: jumlah siswa, terisi, persen), `vw_kelengkapan_rapor`, `vw_status_rapor_kelas`, `vw_beban_mengajar_guru`, `vw_keterpakaian_ruang`, `vw_rekap_kehadiran_siswa`, dan **materialized** `mv_rekap_kehadiran_harian` (di-refresh terjadwal `php artisan absensi:refresh-rekap` tiap jam via scheduler). Perbarui `vw_dashboard_kepsek`, `vw_kelengkapan_data_kelas`, `vw_rekap_absensi_siswa` agar sesuai skema baru.

### 5.5 Row-Level Security (lapisan kedua di atas `SET ROLE` + GRANT)
Aktifkan `ENABLE ROW LEVEL SECURITY` (tanpa `FORCE`, agar owner untuk migrasi/seed tidak terblokir) pada tabel berikut. Role aplikasi tidak boleh punya `BYPASSRLS`. Jika `app.user_id` kosong → tidak ada baris yang lolos.

| Tabel | Kebijakan |
|---|---|
| `penilaian_mapel` | `role_guru_mapel`: SELECT/INSERT/UPDATE hanya bila `penugasan_mengajar.id_guru = fn_id_guru_pengguna(app_user_id())`. `role_wali_kelas`: SELECT untuk siswa kelas perwaliannya. `role_pks_kurikulum`, `role_kepsek`: SELECT semua. Role lain: tidak ada. |
| `penilaian_kepribadian`, `nilai_ekskul` | Wali kelas: SELECT/INSERT/UPDATE untuk kelas perwaliannya (ekskul: hanya siswa kelas itu). PK 2: ALL pada `nilai_ekskul`. Kepsek/PK1: SELECT. |
| `sesi_absensi`, `detail_absensi` | Guru mapel: ALL untuk sesi dari jadwal miliknya. Wali kelas: SELECT + UPDATE (koreksi) untuk kelas perwalian. PK1, PK2, Kepsek: SELECT. Siswa: SELECT baris miliknya saja. |
| `izin_hari_penuh` | Wali kelas: ALL untuk kelas perwalian. PK2: SELECT. Siswa: SELECT miliknya. |
| `rapor`, `detail_rapor` | Wali kelas: SELECT kelas perwalian (UPDATE hanya lewat prosedur). TU: SELECT semua yang berstatus ≥ `final`. Kepsek: SELECT berstatus ≥ `diajukan`. PK1: SELECT semua. Siswa: SELECT miliknya **hanya bila `status = 'dirilis'`**. |
| `tanda_tangan_pengguna` | Hanya baris milik pengguna sendiri (kepsek/wali kelas). Role lain tidak boleh baca. |
| `tanda_tangan_dokumen` | SELECT oleh role yang berhak mencetak/melihat dokumen terkait (TU, wali kelas kelasnya, kepsek, PK1). |
| `kartu_pelajar` | Siswa: SELECT miliknya. TU, PK2: SELECT/UPDATE sesuai hak. |

Tes integrasi RLS wajib (Bagian 11): guru A tidak bisa membaca/menulis nilai kelas guru B; wali kelas tidak bisa menulis `penilaian_mapel`; siswa tidak bisa membaca rapor yang belum `dirilis` maupun rapor siswa lain; TU tidak bisa membaca `tanda_tangan_pengguna`.

### 5.6 Optimasi (bukti untuk rubrik)
- Index: `detail_absensi (id_siswa, tanggal)`, `(id_sesi)`; `sesi_absensi (id_jadwal, tanggal)`; `penilaian_mapel (id_penugasan_mengajar, id_periode_penilaian)` dan `(id_keanggotaan, id_periode_penilaian)`; indeks parsial untuk `rapor` berstatus aktif; indeks FK lain yang belum ada.
- Dokumentasikan `EXPLAIN (ANALYZE, BUFFERS)` **sebelum dan sesudah** untuk minimal 4 query berat (rekap kehadiran semester, progres nilai kelas×mapel, kelengkapan rapor, daftar anomali) pada data besar (Bagian 10.3).
- **Teknologi lanjutan:** kolom `jsonb` (`konteks`, `nilai_lama/baru`, `data`), pencarian teks dengan `tsvector` + GIN bawaan untuk pencarian siswa/guru (`pg_trgm` tidak dipakai; seluruh ekstensi contrib PostgreSQL dilarang), **partisi bulanan** untuk `log_audit` dan `log_login` (aman karena append-only dan tanpa FK masuk; lakukan hanya bila tes hijau). Partisi `detail_absensi` **opsional di fase terakhir**, hanya jika aman terhadap FK; jangan dipaksakan.

---

## 6. ALUR RAPOR, TANDA TANGAN, DAN PDF

### 6.1 Alur status per kelas per periode
```
draf --(Wali Kelas: Finalisasi + ttd wali)--> final
     --(TU: Ajukan)--> diajukan
     --(Kepsek: Sahkan + ttd kepsek)--> disahkan
     --(TU: Cetak dan Rilis)--> dirilis
```
- **Guru mapel** mengisi `penilaian_mapel` saat periode `dibuka`. **Wali kelas** melengkapi kepribadian, catatan, (ekskul pada UAS), lalu Finalisasi. Wali kelas **tidak** mengajukan ke kepsek dan **tidak** mencetak rapor resmi; ia hanya bisa **pratinjau PDF berwatermark "DRAF"**.
- **TU** mengajukan (per kelas atau banyak kelas sekaligus), dan setelah disahkan mencetak serta merilis ke siswa.
- **Kepsek** mengesahkan **banyak kelas sekaligus** untuk satu periode tanpa konfirmasi kata sandi (centang kelas). Tiap kelas diproses dalam transaksinya sendiri; hasil per kelas ditampilkan (sebagian boleh gagal tanpa membatalkan yang lain).
- **PK 1** membuka/menutup periode, memantau progres, menyetujui koreksi, dan boleh `buka_kembali` rapor (pengesahan dan tanda tangan gugur otomatis).
- Setiap rapor selalu dapat dicetak sebagai **pratinjau berwatermark DRAF** sebelum `disahkan`; **resmi (tanpa watermark, dengan kedua tanda tangan + cap)** hanya bila `status ≥ disahkan` dan hanya oleh TU. Setiap cetak resmi masuk `cetak_dokumen`.
- Siswa hanya melihat isi snapshot rapor miliknya yang berstatus `dirilis` melalui halaman web. Siswa tidak dapat mengunduh atau mencetak PDF rapor, serta tidak melihat tanda tangan, cap, nomor dokumen, atau QR. Tampilkan catatan: “Tampilan informasi, bukan dokumen resmi. Rapor resmi diterima langsung dari wali kelas.”

### 6.2 Tanda tangan digital (Wali Kelas dan Kepala Sekolah) serta identitas dokumen
Halaman **"Tanda Tangan Saya"** untuk `kepsek` dan `wali_kelas` (hak `ttd.kelola_sendiri`):
- **Opsi A — gambar langsung:** kanvas (Pointer Events, mouse dan sentuh, **tanpa CDN eksternal**), tombol Hapus/Urung, pilihan ketebalan pena. Hasil PNG transparan dikirim ke server.
- **Opsi B — unggah file:** PNG/JPG ≤ 2 MB. Validasi dengan `SafeUploadFile`, decode ulang via GD/Imagick dan **simpan ulang sebagai PNG** (membuang metadata), batasi dimensi (mis. ≤ 1200×600), ubah latar putih menjadi transparan (ambang), tampilkan **pratinjau "begini tampilannya di rapor"** sebelum disimpan.
- Hanya satu tanda tangan **aktif** per pengguna; yang lama menjadi riwayat dan bisa dicabut.
- File disimpan di disk **privat**; endpoint pratinjau hanya untuk pemiliknya. Tidak ada URL publik.

Pembubuhan:
- **Wali kelas:** saat menekan **Finalisasi** (konfirmasi kata sandi). Bila belum punya tanda tangan aktif → finalisasi diblokir dengan pesan yang mengarahkan ke halaman Tanda Tangan Saya. Tertempel di posisi "Wali Kelas," beserta nama wali kelas.
- **Kepsek:** saat **Sahkan** tanpa konfirmasi kata sandi (`throttle:5,1`). Tertempel di posisi "Kepala Sekolah," beserta nama kepsek (**Drs. Kusno**).
- Setiap pembubuhan menyalin gambar ke `tanda_tangan_dokumen.path_berkas_salinan` (tak berubah), menyimpan `hash_dokumen` = SHA-256 dari JSON kanonik isi rapor (identitas, periode, baris nilai, kepribadian, kehadiran, catatan), dan masuk audit.
- **Orang Tua/Wali:** hanya garis kosong untuk tanda tangan basah. **Cap sekolah** (`stempel_path`, diunggah Tata Usaha) ditempel otomatis menimpa sebagian area tanda tangan kepsek, hanya pada rapor resmi.
- Tata Usaha mengelola **cap, logo, nama sekolah, alamat sekolah, dan kota tanda tangan** melalui menu **Cap dan Identitas Dokumen** dengan hak `pengaturan.kelola`. Unggahan PNG/JPG divalidasi menggunakan `SafeUploadFile`, dibatasi maksimal 2 MB dan 1600 × 1000 piksel, lalu dinormalisasi menjadi PNG transparan. Pratinjau memperlihatkan posisi cap tanpa mengirim isi cap ke browser.
- Berkas cap disimpan di disk privat, tidak memiliki URL publik/endpoint unduh, dan hanya dibaca server saat merender PDF resmi. Penggantian cap mengirim notifikasi kepada Kepala Sekolah dan perubahan konfigurasi tercatat di audit.
- Admin hanya memiliki `pengaturan.teknis.kelola` untuk pengaturan teknis aplikasi; Admin tidak dapat mengubah identitas dokumen, membaca path cap, atau membaca berkas cap. Kepala Sekolah, Wali, Guru, dan Siswa tidak dapat membuka menu pengelolaan identitas.
- Tanda tangan digital hanya digunakan untuk rapor dan, bila diaktifkan, kartu pelajar. Jadwal pelajaran tidak memiliki alur pengesahan atau tanda tangan digital. Pengaturan cap sekolah tetap tersedia untuk dokumen rapor.

### 6.3 Verifikasi keaslian
- QR kecil di rapor resmi dan kartu → `GET /verifikasi/{kode}` (publik, `throttle`). Halaman menampilkan: jenis dokumen, nama sekolah, **inisial** nama siswa, kelas, periode, tanggal pengesahan, dan status **VALID / DIBATALKAN / TIDAK DITEMUKAN**, dengan membandingkan hash tersimpan terhadap hash yang dihitung ulang. **Tidak menampilkan nilai.**
- QR dibuat tanpa jaringan (mis. `endroid/qr-code` → PNG data-URI); dompdf dijalankan dengan `isRemoteEnabled = false`, semua gambar sebagai data-URI atau path lokal.

### 6.4 Templat PDF
- `resources/views/rapor/pdf.blade.php` adalah PDF ringkas satu lembar A4 portrait untuk Laporan Sumatif 1 dan 2. `resources/views/rapor/pdf-lengkap.blade.php` adalah PDF empat lembar A4 portrait untuk UAS; masing-masing lembar mengulang logo dan identitas, memakai bingkai ganda dan watermark, dan mengikuti struktur Bagian 2.3. Perutean memakai `periode_penilaian.templat`; dokumen lama tetap disajikan dari snapshot tersimpan.
- Judul periode dari `periode_penilaian.judul_rapor`; `Semester` dari semester aktif (1 = Ganjil, 2 = Genap); tanggal `Medan, <tanggal_rapor>` format Indonesia (`30 Oktober 2026`).
- `jadwal-kelas.blade.php` (kop, `Wali Kelas`, `Kelas`, grid jam 1–8 × Senin–Jumat dengan rentang waktu, kegiatan *UPACARA*/*Kebaktian* ditampilkan; tanpa blok tanda tangan/cap dan memakai watermark DRAF).
- `kartu-pelajar.blade.php` (CR80 85,6×54 mm: logo, nama sekolah, foto 3×4, nama, NIS/NISN, kelas, berlaku s.d., QR; sisi belakang tata tertib/alamat; cetak massal 8 kartu per A4).
- `legger-kelas` (PDF dan XLSX): siswa × mapel (pengetahuan, tugas) **tanpa rata-rata/peringkat**.


---

## 7. FITUR DAN DASHBOARD PER ROLE

Tanda: **[ADA]** sudah ada, pakai ulang dan sesuaikan seperlunya; **[UBAH]** ada tapi perlu disesuaikan; **[BARU]** dibuat baru. Prefix route: `/admin`, `/kepsek`, `/kurikulum` (PKS 1), `/kesiswaan` (PKS 2), `/sarpras` (PKS 3), `/tu`, `/wali` (wali kelas; fitur wali kelas yang kini di `/guru` dipindah ke sini dengan **redirect 301 dari URL lama**), `/guru` (guru mapel), `/siswa`. Pertahankan nama route yang masih valid; jika berubah, perbarui tes. Semua dashboard memakai view/query di 5.4, memuat pengumuman aktif, dan **memuat sisi layar yang rapi di ponsel** (siswa dan guru sering memakai HP).

### 7.0 Umum
- Pengalih role di header (3.3); notifikasi **[ADA]**; ganti sandi, lupa sandi **[ADA]**; profil.
- Setiap aksi penting masuk log audit. Setiap tombol aksi yang destruktif memakai konfirmasi di dalam halaman (bukan `confirm()` bawaan browser).

### 7.1 Admin/Operator (`/admin`)
- **Dashboard:** jumlah akun per role (aktif/nonaktif), login gagal dan akun terkunci 24 jam, permintaan reset sandi, status backup terakhir (tanggal, ukuran, sukses/gagal — baca dari file/metadata yang dihasilkan skrip backup), versi migrasi dan ukuran database.
- **Fitur:** kelola akun staf dan penetapan multi-role **[UBAH]** (pindah dari Kepsek); matriks hak akses (lihat/ubah `role_hak_akses`) **[BARU]**; reset sandi staf dan siswa **[UBAH]**; pengaturan teknis aplikasi **[UBAH]**; impor data guru/siswa (CSV/XLSX) **[BARU]**; lihat log login dan log audit **[ADA]**.
- **Batasan:** tidak bisa melihat atau mengubah nilai/rapor.

### 7.2 Kepala Sekolah (`/kepsek`)
- **Dashboard:** siswa aktif per tingkat/kelas, statistik PPDB, mutasi menunggu keputusan, kehadiran rata-rata, **progres nilai per periode/kelas/guru**, **rapor menunggu pengesahan** (jumlah kelas + tombol langsung), ringkasan audit. **[UBAH]** dari dashboard kepsek yang ada.
- **Fitur:** keputusan mutasi **[ADA]**; **Tanda Tangan Saya** **[BARU]**; **pengesahan rapor banyak kelas sekaligus** **[BARU]**; pengesahan jadwal semester **[BARU]**; laporan dan ekspor **[UBAH]**; lihat jadwal sekolah dan audit; menu Mengajar bila merangkap guru mapel (role `guru_mapel`).
- **Batasan:** akses akademik hanya baca, kecuali mutasi dan pengesahan.

### 7.3 PKS 1 — Kurikulum (`/kurikulum`)
- **Dashboard:** semester dan periode aktif + hitung mundur penutupan input; **matriks progres kelas × mapel** (persen terisi, tautan ke guru yang belum input); rapor per status; permintaan koreksi menunggu; peringatan jadwal (kelas tanpa guru, jam kosong); beban mengajar guru (jam/minggu); guru yang belum mengisi absensi hari ini.
- **Fitur:** master akademik (tahun ajaran, semester, tingkat, jurusan, rumpun, mapel, kelas, `kelas_mapel`, kalender akademik) **[UBAH]** pindahan dari TU; **penugasan mengajar** **[BARU]**; penugasan wali kelas **[ADA]**; **editor jadwal grid** (blok 2 jam, kegiatan tanpa guru, tanpa pilihan ruang per slot, guru wajib, deteksi bentrok) + cetak PDF tanpa tanda tangan/cap **[UBAH]**; **periode penilaian** (buat 6 periode standar, atur tanggal, buka/tutup, judul rapor) **[BARU]**; skala deskripsi capaian dan KKTP per mapel **[UBAH]**; **koreksi nilai** (setujui/tolak) **[BARU]**; `buka_kembali` rapor **[BARU]**; kenaikan kelas **[ADA]**; legger **[BARU]**.

### 7.4 PKS 2 — Kesiswaan (`/kesiswaan`)
- **Dashboard:** kehadiran dan siswa dengan alpa/terlambat melewati ambang (ambang di pengaturan), **anomali absensi harian**, kelengkapan data per kelas **[ADA]** (`vw_kelengkapan_data_kelas`), status kartu pelajar (antrean, hampir kedaluwarsa, cetak ulang menunggu), mutasi diproses.
- **Fitur:** pemantauan absensi per kelas/siswa/mapel **[BARU]**; koreksi absensi **[BARU]**; **master ekskul**, **prestasi siswa**, dan **impor nilai ekskul seluruh sekolah** **[BARU]**; persetujuan cetak ulang kartu **[BARU]**; rekomendasi mutasi sebelum ke Kepsek **[BARU]**; statistik PPDB.

### 7.5 PKS 3 — Sarpras dan Humas (`/sarpras`)
- **Dashboard:** jumlah kelas aktif dan jadwal pelajaran hari ini, daftar kelas dengan kondisi selain baik beserta jenis masalah dan keterangannya, pengumuman aktif.
- **Fitur:** pengelolaan kapasitas, kondisi, dan keterangan fasilitas ruang langsung per kelas aktif pada dashboard yang sudah ada (tanpa master ruang atau dropdown penempatan); pengumuman dengan sasaran (semua, per role, per kelas) dan masa tayang **[BARU]**.

### 7.6 Tata Usaha (`/tu`)
- **Dashboard:** antrean verifikasi PPDB, pengajuan perubahan menunggu, dokumen belum lengkap, **antrean cetak kartu**, **rapor siap diajukan/dicetak/dirilis**, mutasi aktif, progres periode pembaruan data **[ADA, diperluas]**.
- **Fitur:** verifikasi PPDB + pengesahan akun **[ADA]**; data induk dan dokumen siswa **[ADA]**; periode pembaruan data **[ADA]**; mutasi masuk/keluar **[ADA]**; reset sandi siswa **[ADA]**; **cap dan identitas dokumen** (logo, nama/alamat sekolah, kota tanda tangan) **[BARU]**; **ajukan rapor ke Kepsek** (per kelas/banyak kelas) **[BARU]**; **cetak resmi rapor + rilis ke siswa** **[BARU]**; **cetak kartu pelajar** satuan/massal/cetak ulang **[BARU]**; ekspor laporan **[UBAH]**.
- **Batasan:** konfigurasi akademik dan jadwal dipindah ke PKS 1; tidak menginput nilai.

### 7.7 Wali Kelas (`/wali`)
- **Dashboard:** ringkasan kelas (jumlah, L/P), **kelengkapan nilai per mapel untuk periode aktif** (guru mana belum input), **absensi: rekap, anomali, sesi belum diisi**, pengajuan perubahan menunggu validasi, siswa di bawah KKTP, status rapor per periode.
- **Fitur:** siswa perwalian **[ADA]**; validasi pengajuan perubahan data **[ADA]**; **izin/sakit hari penuh (prefill absensi)** **[BARU]**; rekap kehadiran dan koreksi absensi kelasnya **[BARU]**; catatan wali kelas **[ADA]**; **kepribadian per periode + salin dari periode sebelumnya** **[BARU]**; **impor nilai ekskul kelas** **[BARU]**; lihat semua nilai kelas (baca) dan legger **[BARU]**; **Finalisasi rapor** (+ ttd wali) dan **pratinjau DRAF** **[UBAH]**; **Tanda Tangan Saya** **[BARU]**.
- **Batasan:** tidak mengubah nilai mapel guru lain; tidak mengajukan/mencetak rapor resmi; tidak melihat kelas lain. Bila ia juga guru mapel, nilai mapelnya diinput lewat role Guru Mapel.

### 7.8 Guru Mata Pelajaran (`/guru`)
- **Dashboard:** jadwal hari ini (jam, kelas, mata pelajaran) dan minggu ini, **sesi absensi yang belum diisi**, kelas yang diajar + progres input nilai per periode aktif, sisa hari periode, siswa di bawah KKTP.
- **Fitur:** jadwal mengajar (grid + cetak) **[ADA, disesuaikan]**; **absensi per jam** (status H/S/I/A/T, waktu tiba untuk T, keterangan, salin ke jam berikutnya dalam blok) **[BARU]**; **input nilai per kelas ajar** (grid: Pengetahuan, Tugas, Praktikum bila relevan; simpan draf; tab periode) **[BARU]**; **impor nilai dari Excel/CSV** **[BARU]**; ajukan koreksi nilai setelah periode ditutup **[BARU]**; rekap nilai mapelnya.
- **Batasan:** hanya kelas dan mapel penugasannya (dipaksa RLS); data siswa hanya nama, NIS, foto.

### 7.9 Siswa (`/siswa`)
- **Dashboard:** status PPDB (sebelum akun aktif), jadwal hari ini, persentase kehadiran (H/S/I/A/T), banner konfirmasi data dan status pengajuan, notifikasi rapor dirilis dan kartu, pengumuman. **[ADA, diperluas]**
- **Fitur:** PPDB, profil, konfirmasi/pengajuan perubahan data, jadwal, kehadiran **[ADA]**; rapor yang dirilis ditampilkan melalui web tanpa unduh/cetak PDF **[UBAH]**; **kartu pelajar digital** **[BARU]** (siswa boleh mengunduh PDF dua sisi miliknya sendiri yang sudah diterbitkan).
- **Tidak ada** fitur pengajuan izin/sakit oleh siswa (hapus klaim ini dari laporan: `docs/` + catat di `PROGRESS.md`).

---

## 8. MESIN IMPOR MASSAL (EXCEL/CSV)

Dipakai oleh: nilai mapel (guru), nilai ekskul (wali kelas, PK 2), kepribadian (wali kelas), data guru/siswa (admin).

1. **Templat**: tombol Unduh Templat menghasilkan XLSX/CSV sesuai konteks (mis. kelas + periode). Kolom NIS/NISN dan Nama **terisi otomatis** (nama hanya penanda, tidak dipakai mencocokkan); hanya kolom nilai yang diisi pengguna. Sel awal berawalan `= + - @` di ekspor dan impor **dinetralkan** (mencegah CSV/formula injection).
2. **Unggah** → file dibaca ke tabel **staging** (`impor_baris`), tidak langsung ke tabel tujuan. Batas: ≤ 2 MB, ≤ 5.000 baris, ekstensi/MIME divalidasi, tidak ada eksekusi formula. Simpan `sha256` dan metadata di `impor_batch`.
3. **Pratinjau**: tabel baris `valid` / `gagal` + pesan (NIS/NISN tidak dikenal, siswa bukan di kelas/penugasan yang boleh, nilai di luar 0–100 atau huruf di luar A–D, ekskul tidak terdaftar, baris ganda, periode tidak dibuka). Pencocokan **berdasarkan NISN** (fallback NIS), bukan nama.
4. **Konfirmasi** → `sp_terapkan_impor(id_impor_batch)` menulis baris valid dalam **satu transaksi** (upsert `ON CONFLICT`), opsi "batalkan semua bila ada baris gagal" atau "lewati baris gagal". Hasil dan jumlah tercatat; batch bisa diunggah ulang untuk menimpa.
5. **Lingkup per role** (dipaksa di server, bukan hanya UI):
   - Wali kelas: hanya baris siswa **kelas perwaliannya**; baris kelas lain **dilewati dan dilaporkan** (file mentor biasanya per ekskul dan lintas kelas).
   - PK 2: `nilai_ekskul` seluruh sekolah.
   - Guru mapel: hanya kelas dan mapel penugasannya.
   - Admin: data master.
6. Tes: baris valid dan gagal bercampur, rollback penuh, upsert menimpa, lingkup role, formula injection, file terlalu besar/salah tipe.

---

## 9. REFAKTOR STRUKTUR KODE (FASE 1, TANPA PERUBAHAN PERILAKU)

- `PageController` (±121 KB) dan `AksiFormController` (±116 KB) **dipecah per modul/role** ke namespace `App\Http\Controllers\{Admin,Kepsek,Kurikulum,Kesiswaan,Sarpras,Tu,Wali,Guru,Siswa,Publik}`, dengan Form Request dan Service per fitur. Tujuannya: 5 anggota tim bisa bekerja paralel tanpa konflik merge. Seluruh tes harus tetap hijau setelah fase ini (perilaku tidak berubah).
- `App\Services\ActiveSiakadDataPreparation` (utilitas persiapan data dengan nama orang tertanam) **dikeluarkan dari `app/`**: pindahkan ke `dev-tools/` di luar autoload, hapus registrasi perintah `siakad:prepare-active-data` dari `routes/console.php`, dan laporkan kepada pengguna. (Reversibel lewat git.)
- Hapus `Pengguna::HAK_AKSES_PER_ROLE` (diganti pembacaan DB, 3.2) dan hack nama di `MapelNonAkademik` (4.1) **di fase yang relevan**, bukan di fase 1.
- Jangan menyentuh `.mcp.json`, `opencode.json`, `boost.json`, folder `backup/` selain memastikan `.gitignore` yang benar.

---

## 10. DATA DEMO, AKUN, DAN DATA BESAR

### 10.1 Akun demo per role
Pakai/perluas `DemoRoleAccountsSeeder` (hanya `APP_ENV=local`, idempoten; **jangan** diaktifkan di environment lain). Semua akun memakai password dari `DEMO_ROLE_PASSWORD`:
- Jika `DEMO_ROLE_PASSWORD` **belum ada atau kosong** → tambahkan dengan nilai `Demo@Methodist2026`.
- Jika **sudah ada isinya** → **jangan diubah**; seeder memakai nilainya, dan laporan akhir menyebutkan password efektif.
- **Pengecualian atas 0.2:** password akun DEMO lokal ini **wajib dicantumkan** di laporan akhir karena pengguna memintanya.

Pertahankan username lama (`demo_siswa`, `demo_tu`, `demo_kepsek`, `demo_wali_kelas`) dan tambahkan sisanya:

| Username | Role | Catatan |
|---|---|---|
| `demo_admin` | admin | |
| `demo_kepsek` | kepsek + guru_mapel | nama staf **Drs. Kusno**; mengajar Sejarah (multi-role) |
| `demo_pks_kurikulum` | pks_kurikulum + guru_mapel | rumpun Matematika (mengajar Mate W dan P) |
| `demo_pks_kesiswaan` | pks_kesiswaan + guru_mapel | rumpun PJOK |
| `demo_pks_sarpras` | pks_sarpras + guru_mapel | rumpun Seni Budaya |
| `demo_tu` | tu | |
| `demo_wali_kelas` | wali_kelas + guru_mapel | wali **XII MIA 3**, rumpun Biologi |
| `demo_wali_kelas_2` | wali_kelas + guru_mapel | wali **XII MIA 7**, rumpun Kimia |
| `demo_guru_mapel` | guru_mapel | rumpun Bahasa Indonesia |
| `demo_guru_fisika`, `demo_guru_inggris`, `demo_guru_mandarin`, `demo_guru_informatika`, `demo_guru_agama`, `demo_guru_pancasila` | guru_mapel | rumpun sesuai nama |
| `demo_siswa` | siswa | NISN `9999999999` (yang sudah ada), anggota XII MIA 3 |
| `demo_siswa_rapor` | siswa | anggota **XII MIA 7**, data PPDB fiktif lengkap, dan rapor demo |

Semua nama orang di data demo **fiktif**, kecuali Kepala Sekolah (**Drs. Kusno**) sesuai permintaan pengguna.

### 10.2 Data akademik demo (`DemoAkademikSeeder`, hanya local)
Tahun ajaran 2026/2027, semester Ganjil aktif; 3 periode aktif via `sp_buat_periode_standar`; rumpun/mapel/guru/penugasan/`kelas_mapel` lengkap; kelas kanonis **XII MIA 3** (jadwal persis Lampiran A) dan **XII MIA 7** (wali `demo_wali_kelas_2` dan anggota `demo_siswa_rapor`); kelas X.1 kecil untuk uji tingkat/fase A. Daftar mapel rapor Lampiran B dipetakan ke XII MIA 7, sehingga fase untuk XII Ganjil adalah E. Periode urutan 1 `ditutup` dengan nilai lengkap dan rapor `demo_siswa_rapor` berstatus `dirilis`; periode urutan 2 `dibuka` dengan sebagian nilai terisi (agar fitur kelengkapan dan progres bisa dicoba); periode urutan 3 tetap tersedia untuk UAS. Sertakan beberapa sesi absensi (termasuk status T dan satu anomali) untuk satu minggu.

### 10.3 Data besar untuk bukti optimasi (`php artisan demo:seed-besar`, hanya local, **tidak** dijalankan di tes default)
±2.000 siswa, ±60 kelas, ±80 guru, absensi per jam satu semester (±3 juta baris `detail_absensi`), nilai tiga periode. Dipakai untuk `EXPLAIN (ANALYZE, BUFFERS)` sebelum/sesudah index (5.6). Dokumentasikan waktu seed dan ukuran tabel. Gunakan insert bertahap (chunk); jangan menonaktifkan trigger secara permanen.

---

## 11. PENGUJIAN DAN DEFINISI SELESAI

### 11.1 Yang wajib ada
**Feature (SQLite, `tests/Feature`):**
- Tes matriks akses otomatis (3.4): setiap route × setiap role.
- Multi-role: pengalih role, pemilihan role otomatis berdasarkan halaman, 404 untuk role yang tak dimiliki.
- Alur rapor end-to-end di level aplikasi: input nilai → finalisasi (diblokir bila tak lengkap / tanpa ttd wali) → ajukan (TU) → sahkan (Kepsek tanpa konfirmasi kata sandi) → cetak → rilis; wali kelas **tidak** bisa ajukan/cetak resmi; siswa tidak melihat rapor sebelum `dirilis`.
- Tanda tangan: unggah valid/invalid (MIME, ukuran, bukan gambar), kanvas (base64 PNG), hanya satu aktif, file privat tidak bisa diakses publik dan oleh role lain.
- Impor: skenario di Bagian 8. Absensi per jam: izin/prefill, blok jam, batas edit, status T.
- PDF smoke: rapor ringkas/lengkap, jadwal, kartu, legger → respons 200, `application/pdf`, isi diawali `%PDF`, ukuran > 0, watermark DRAF vs resmi.
- Halaman verifikasi publik: VALID / DIBATALKAN / TIDAK DITEMUKAN, tanpa menampilkan nilai.
- **Smoke test per akun demo:** login sebagai tiap akun di 10.1 dan buka semua halaman GET utama rolenya → tidak ada 500.
- Semua tes lama yang masih relevan **tetap hijau** (perbarui yang berubah karena rombak; jangan menghapus tes untuk meloloskan build, dan jelaskan setiap perubahan tes di `PROGRESS.md`).

**Integrasi PostgreSQL (`tests/Integration`, DB `msbd_scratch_test`):**
- Constraint: guru tidak bisa ditugaskan di luar rumpunnya; jadwal bentrok (kelas/guru) ditolak; kapasitas kelas 1–100 bila diisi; kondisi ruang kelas memakai nilai yang ditetapkan; kegiatan tanpa guru; satu wali per kelas.
- `fn_deskripsi_capaian` terhadap **kasus emas Lampiran B**; `fn_rekap_kehadiran` (hari penuh vs sebagian, T pada sesi pertama, prioritas S>I>A).
- Trigger periode/kunci rapor; `sp_finalisasi_rapor`, `sp_sahkan_rapor`, `sp_buka_kembali_rapor`; `sp_terapkan_impor` (rollback penuh bila gagal).
- **RLS** (5.5) untuk tiap tabel dan role; verifikasi role DB tidak punya `BYPASSRLS`.
- **Konkurensi** dengan dua koneksi: (a) guru menyimpan nilai saat wali kelas finalisasi → hasil konsisten; (b) dua pengesahan bersamaan tidak menggandakan `nomor_dokumen`; (c) dua penerbitan kartu bersamaan tidak menghasilkan nomor kembar.
- Migration: `migrate:fresh --seed` di `msbd_scratch_fresh` dan `migrate` di `msbd_scratch_upgrade` tanpa error; `php artisan migrate:status` bersih.

### 11.2 Definisi selesai (semua harus benar, dengan bukti keluaran nyata)
1. `php artisan test` (SQLite) **hijau**; suite integrasi PG **hijau**.
2. `npm run build` sukses; `vendor/bin/pint --test` lulus untuk file yang diubah.
3. `php artisan route:list` tanpa error; aplikasi boot; tidak ada warning/error baru di `storage/logs`.
4. Migration sukses di DB scratch (fresh dan upgrade) **sebelum** diterapkan ke DB utama; setelah diterapkan, `migrate:status` bersih dan `db:cek-role` lulus untuk 9 role.
5. Seluruh akun demo bisa login dan seluruh dashboard terbuka.
6. Rapor demo `demo_siswa_rapor` menghasilkan data yang **identik dengan Lampiran B** (golden test) dan PDF ringkas terbentuk.
7. Dokumen di Bagian 12 ada dan akurat.

---

## 12. DOKUMENTASI YANG HARUS DIHASILKAN (`docs/`)
- `PROGRESS.md` (status fase, keputusan, perubahan tes, masalah terbuka).
- `ASUMSI_DAN_KONFIRMASI.md` (semua asumsi; tandai yang perlu dikonfirmasi ke sekolah).
- `MATRIKS_HAK_AKSES.md` (dihasilkan dari DB, bukan ditulis tangan).
- `ERD_V3.md` (diagram **Mermaid** `erDiagram`, dikelompokkan per klaster) dan `KAMUS_DATA.md` (dihasilkan dari `information_schema`: tabel, kolom, tipe, constraint, deskripsi).
- `KEAMANAN.md` (SET ROLE + RLS + GRANT per kolom + audit append-only + tanda tangan privat + verifikasi).
- `TCL_DAN_KONKURENSI.md` + skrip dua-sesi di `database/sql/demo/` (mis. `konkurensi_finalisasi_vs_input.sql`, `deadlock_demo.sql`, `rollback_impor.sql`), lengkap dengan cara menjalankannya di dua jendela `psql` dan keluaran yang diharapkan.
- `OPTIMASI.md` (query, indeks, `EXPLAIN ANALYZE` sebelum/sesudah, angka waktu, ukuran data).
- `BACKUP_RECOVERY.md` + skrip `scripts/backup.ps1` (Windows PowerShell, `pg_dump -Fc`, retensi) dan `scripts/restore.ps1` (`pg_restore` ke database uji) — **uji restore benar-benar dijalankan** dan hasilnya dicatat.
- `TEKNOLOGI_LANJUTAN.md` (jsonb, pencarian teks, partisi log, materialized view; panduan opsional replikasi primary→replica **tanpa dieksekusi**).
- `CHANGELOG_ROMBAK.md` (ringkasan perubahan skema/kode/fitur per fase) dan README yang diperbarui (cara install, migrate, seed demo, akun demo, menjalankan tes).

---

## 13. ASUMSI AWAL (SALIN KE `ASUMSI_DAN_KONFIRMASI.md`, JANGAN DIUBAH TANPA PERSETUJUAN PENGGUNA)
1. Judul resmi tiap periode rapor belum pasti; default di 4.3, dapat diubah PKS 1.
2. Contoh fisik empat lembar UAS telah diberikan pengguna. Laporan Sumatif 1 dan 2 memakai layout ringkas 1 lembar; UAS memakai layout lengkap 4 lembar. Batas nilai predikat fallback memakai KKTP: C mulai KKTP, B mulai KKTP+9, A mulai KKTP+18, dan D di bawah KKTP; sekolah perlu mengonfirmasi rumus predikat serta deskripsi fallback sikap yang disusun dari predikat lama.
3. Ketidakhadiran rapor dihitung **kumulatif** dari awal semester sampai `tanggal_cutoff` periode itu.
4. Aturan menghitung "hari" S/I/A/T (5.1) dan "sesi pertama hari itu" untuk terlambat.
5. Skala kepribadian A–D; teks deskripsi untuk rata-rata < 75.
6. Nomor kelas = urut alfabet nama siswa aktif.
7. Alias mapel: *Mate (W)* = Matematika, *Mate (P)* = Matematika Tingkat Lanjut, *Writing* = Bahasa Inggris Tingkat Lanjut, *Tinkom* = Informatika, *S. Budaya* = Seni Musik/Budaya, *PPKn* = Pendidikan Pancasila.
8. Peminatan mapel ditentukan per kelas (`kelas_mapel`), bukan per siswa.
9. Praktikum ada di semua periode (bukan hanya UAS) untuk Biologi/Kimia/Fisika.
10. Absensi dicatat per jam pelajaran; blok 2 jam disalin dengan satu klik.
11. Nilai ekskul tampil di rapor UAS saja.
12. Kepsek tunggal aktif; tanda tangan wali kelas diwajibkan untuk finalisasi.

---

## 14. FASE KERJA (KERJAKAN BERURUTAN; TIAP FASE = COMMIT + TES HIJAU + UPDATE `PROGRESS.md`)

| Fase | Isi | Kriteria selesai |
|---|---|---|
| **P0** Baseline dan pengamanan | Branch `rombak-v3`; baca semua yang disebut 0.1(5); laporkan inventaris `.env` (nama saja) dan versi PG/PHP; backup; buat 3 DB scratch; jalankan tes yang ada dan catat baseline (jumlah lulus/gagal). **Tidak ada perubahan kode.** | Laporan baseline + backup ada. |
| **P1** Refaktor struktur | Bagian 9 (pecah controller, keluarkan utilitas data, tanpa perubahan perilaku). | Semua tes baseline tetap hijau. |
| **P2** Role dan keamanan | Bagian 3 dan 5.5 fondasi: `pengguna_role`, `hak_akses`/`role_hak_akses`, 5 role baru + role DB, middleware multi-role, pengalih role, koneksi + `db:cek-role`, helper `app_user_id()`/`app_role_aktif()`, seeder akun demo (10.1), tes matriks. | Tes matriks + multi-role hijau; semua akun demo bisa login. |
| **P3** Akademik dasar dan jadwal | 4.1: rumpun, mapel, guru, `kelas_mapel`, `penugasan_mengajar`, `slot_waktu`, `kalender_akademik`, refaktor jadwal + editor grid + PDF jadwal; `DemoAkademikSeeder`; Lampiran A. | Jadwal XII MIA 3 tereplikasi persis; constraint terbukti di tes integrasi. |
| **P4** Absensi per jam | 4.2, `fn_rekap_kehadiran`, view absensi, UI guru mapel, izin hari penuh, dashboard terkait. | Tes absensi + kasus S/I/A/T hijau. |
| **P5** Penilaian | 4.3–4.4, 4.7, bagian 8: periode, `penilaian_mapel`, koreksi, kepribadian, ekskul, prestasi, mesin impor, input nilai (UI guru) + progres. | Tes input/koreksi/impor hijau; golden `fn_deskripsi_capaian` lulus. |
| **P6** Rapor, tanda tangan, PDF | 4.5–4.6, 5.2, bagian 6: alur status, `Tanda Tangan Saya` (wali + kepsek), pengesahan massal, templat PDF ringkas dan lengkap, verifikasi QR, `cetak_dokumen`. | Golden rapor Lampiran B; alur end-to-end hijau; PDF terbentuk. |
| **P7** Kartu, legger, pengumuman, mutasi | Kartu pelajar (PDF + digital), legger, pengumuman, rekomendasi mutasi PK 2. | Tes dan PDF smoke hijau. |
| **P8** Dashboard dan UI | Seluruh dashboard Bagian 7 + responsif ponsel + rapikan menu per role. | Smoke test semua akun demo hijau. |
| **P9** Optimasi, dokumentasi, regresi | Bagian 5.6, 10.3, 12; skrip backup/restore **dijalankan**; tes konkurensi; regresi penuh; perbarui `pgsql-schema.sql` dan `02_privileges.sql`. | Definisi selesai 11.2 terpenuhi seluruhnya. |

Setelah **tiap fase** yang menyentuh DB: uji di `msbd_scratch_fresh` dan `msbd_scratch_upgrade` dahulu. Terapkan ke DB utama **hanya** setelah backup (0.3) dan setelah P2 dan seterusnya sukses di scratch.

---

## 15. FORMAT LAPORAN AKHIR (BAHASA INDONESIA)
1. Ringkasan per fase (apa yang dibuat/diubah, file utama).
2. **Keluaran nyata** perintah verifikasi: jumlah tes lulus/gagal (SQLite dan integrasi), `migrate:status`, `npm run build`, `pint`, `db:cek-role`.
3. **Tabel akun demo** (username, role, password efektif) + cara login (siswa memakai NISN atau username sesuai logika login yang ada).
4. Daftar perubahan `.env` (variabel yang **ditambah**; yang diubah/dihapus hanya bila sudah disetujui).
5. Asumsi yang masih perlu dikonfirmasi ke sekolah (dari `ASUMSI_DAN_KONFIRMASI.md`).
6. Rekomendasi keamanan: password role PostgreSQL yang lemah, `.env` di zip, dsb. (tanpa mencetak nilainya).
7. Hal yang **tidak** selesai atau ditunda beserta alasannya. Jujur; jangan menutup-nutupi kegagalan.
8. Cara menjalankan: instal, migrate, seed demo, tes, backup/restore.

---

## LAMPIRAN A — Jadwal kelas XII MIA 3 (replikasi jadwal; satu baris per jam)

| Hari | J1 | J2 | J3 | J4 | J5 | J6 | J7 | J8 |
|---|---|---|---|---|---|---|---|---|
| Senin | UPACARA | Biologi | Biologi | Writing | Mate (P) | Mate (P) | B.Inggris | B.Inggris |
| Selasa | PPKn | Kebaktian | B.Inggris | Mate (P) | B. Indonesia | B. Indonesia | Fisika | Fisika |
| Rabu | Tinkom | Tinkom | Agama | B. Mandarin | PPKn | Sejarah | Mate (W) | Mate (W) |
| Kamis | Mate (W) | Mate (W) | Kimia | Kimia | Fisika | Fisika | B.Inggris | B.Inggris |
| Jumat | Biologi | Biologi | B. Indonesia | B. Indonesia | B. Mandarin | S. Budaya | Kimia | Kimia |

Total 40 jam/minggu. Wali kelas `demo_wali_kelas` bertugas di XII MIA 3; tanggal pengesahan contoh: `13 Juli 2026`.

## LAMPIRAN B — Kasus emas rapor (data **fiktif**, nilai meniru contoh asli; siswa `demo_siswa_rapor`, XII MIA 7, Fase E, Semester 1/Ganjil, KKTP 75)

| Kelompok | Mapel | Pengetahuan | Tugas | Deskripsi yang HARUS dihasilkan |
|---|---|---|---|---|
| Wajib | Pend. Agama & Budi Pekerti | 100 | 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Wajib | Pendidikan Pancasila | 100 | 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Wajib | Bahasa Indonesia | 100 | 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Wajib | Matematika | 80 | 85 | Baik dan sudah mencapai ketuntasan tujuan pembelajaran |
| Wajib | Bahasa Inggris | 100 | 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Wajib | Pend. Jasmani Olahraga & Kesehatan | 95 | 98 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Wajib | Sejarah | 100 | 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Wajib | Seni Musik | 90 | 90 | Baik dan sudah melebihi capaian tujuan pembelajaran |
| Pilihan | Biologi | 100 | 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Pilihan | Kimia | 100 | 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Pilihan | Fisika | 100 | 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Pilihan | Informatika | 100 | 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Pilihan | Matematika Tingkat Lanjut | 86 | 95 | Baik dan sudah melebihi capaian tujuan pembelajaran |
| Pilihan | Bahasa Inggris Tingkat Lanjut | 92 | 92 | Baik dan sudah melebihi capaian tujuan pembelajaran |
| Muatan Lokal | Bahasa Mandarin | 100 | 100 | Sangat baik dan melebihi capaian tujuan pembelajaran |
| Praktikum | Biologi | 100 | – | (kosong) |
| Praktikum | Kimia | 92 | – | (kosong) |
| Praktikum | Fisika | 98 | – | (kosong) |

Kepribadian: Perilaku A, Kerajinan A, Kerapian A, Kebersihan A. Ketidakhadiran: Sakit 1 hari, Izin `-`, Alpa `-`, Terlambat `-`. Catatan wali kelas: kosong. Nomor urut: bebas (mis. 39 bila kelas diisi demikian; hasilnya mengikuti urutan alfabet data demo). Tanggal rapor: `30 Oktober 2026`. Kepala Sekolah: Drs. Kusno.

Verifikasi tambahan `fn_deskripsi_capaian`: (92.99 rata-rata → "Baik dan sudah melebihi"), (93 → "Sangat baik dan melebihi"), (83.99 → "Baik dan sudah mencapai ketuntasan"), (84 → "Baik dan sudah melebihi"), (75 → "Baik dan sudah mencapai ketuntasan"), (74.99 → teks < 75), nilai NULL → NULL.
