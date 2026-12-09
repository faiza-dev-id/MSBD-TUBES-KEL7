# R1 — Admin

Tanggal: 2026-12-08
Status: **PARTIAL / FAIL — alur akun yang semula gagal telah lolos pada rerun; checklist R1 belum lengkap**

## Lingkungan dan isolasi

- Database aplikasi: `msbd_scratch_e2e_rerun_20261208_1510`, koneksi `pgsql`; dikonfirmasi melalui pemeriksaan runtime dan `db:show`.
- PostgreSQL 18.6, PHP 8.4.12, Node.js v25.6.1, Playwright 1.65.2. Docker tidak tersedia.
- Server PHP pada `127.0.0.1:8081` siap; GET `/masuk` mengembalikan HTTP 200. Server memakai storage clone. Clone awal dengan marker maintenance menghasilkan HTTP 503; storage clone terpisah tanpa marker dipakai untuk pengujian. Storage utama tidak diubah.
- Login invalid ditolak; 17/17 akun demo berhasil masuk ke dashboard yang diharapkan (exit 0).

## Hasil terverifikasi

| Pemeriksaan | Hasil |
|---|---|
| Halaman Admin yang diuji di browser | 11 halaman, semua HTTP 200 dan teks kunci ditemukan (exit 0) |
| Buat akun `uji_` dan baca kembali | Lulus |
| Form edit memprefill nama/username, update nomor telepon dan baca kembali | Lulus pada rerun 3/3 |
| Nonaktifkan akun uji | Lulus; keadaan akhir diverifikasi `is_aktif=false` |
| Reset sandi akun uji | Rerun pada clone baru berhasil; akun hasil reset berhasil masuk ke `/wali` |
| Hapus akun uji | Rerun setelah privilege correction berhasil menghapus akun dan memverifikasi read-back |
| Tes integrasi terarah | 32 lulus, 0 gagal, 0 skipped; 3.013 assertions; seluruh perintah tes berakhir exit 0 |

Tes terarah yang lulus:

- `PostgresP8DashboardTest`: 9 tes, 482 assertions.
- `PostgresRoleWorkflowTest`: 1 tes, 397 assertions.
- `PostgresAssessmentImportTest`: 1 tes, 20 assertions.
- Admin feature tests (SQLite `:memory:`): 9 tes, 48 assertions.
- `RoleAuthorizationTest`: 11 tes, 2.062 assertions.
- `AnnouncementTargetUiTest`: 1 tes, 4 assertions.

Run Admin feature pertama dengan storage bawaan menghasilkan HTTP 503 karena marker maintenance. Pengulangan dengan cloned storage lulus 9/9; hasil awal tidak dihitung sebagai hasil akhir.

## Temuan awal dan sisa cakupan

1. Run awal mengirim reset sandi ke route TU yang tidak tersedia dan mendapat 404; pada rerun terisolasi, reset dan login dengan sandi baru berhasil.
2. Penghapusan awal gagal pada FK dengan SQLSTATE `42501`. Penelusuran lanjutan dan perbaikan privilege dicatat di bagian follow-up di bawah.
3. Akun uji id `166` (`uji_r1_...`) masih ada di database scratch dan berstatus nonaktif; jumlah tokennya nol. Penghapusan langsung di scratch dicoba dalam transaksi, tetapi gagal pada pemeriksaan privilege dan transaksi di-rollback. Akun demo tidak diubah.
4. Belum selesai: unggah impor valid/invalid dan rollback, pencarian/filter seluruh daftar, pengelolaan staf, pemeriksaan cadangan dan konfigurasi, CRUD pengumuman dari browser, seluruh route negatif Admin terhadap rapor/nilai/cap/tanda tangan, serta matriks route × role lengkap.
5. Tidak ada perubahan `.env` atau password role dan tidak ada tes yang dilemahkan. Migration cleanup hanya diterapkan ke scratch; database utama tidak disentuh.

## Verdict

```yaml
environment:
  docker: UNAVAILABLE — Docker CLI tidak tersedia
  node: AVAILABLE — v25.6.1
  playwright: AVAILABLE — 1.65.2; Chromium headless berhasil menjalankan browser test
  infra-tier: PRIMARY — PostgreSQL 18.6 lokal pada database scratch
  browser-tier: PRIMARY — Playwright
startup: PASS — PHP server; GET /masuk HTTP 200 (sekitar 8 detik)
integration: PASS — exit_code: 0, passed: 32, failed: 0, skipped: 0, scope: enam suite terarah Admin/role pada SQLite dan PostgreSQL scratch
e2e: PARTIAL — exit_code: 0 pada rerun alur halaman, pembuatan, reset/login, dan hapus/read-back; cakupan tombol, validasi, serta akses negatif belum lengkap
overall: NEEDS_SIGNOFF — blocker awal terselesaikan di scratch; cakupan R1 dan keseluruhan E2E belum lengkap
```

## Follow-up — perbaikan alur hapus dan rerun (2026-12-08)

- Database `msbd_scratch_e2e_rerun_20261208_2050` dan storage clone diverifikasi sebelum penerapan migration. Tidak ada migration dijalankan pada database utama.
- Error pertama menunjuk `mutasi_siswa.id_pengaju`; setelah SELECT kolom diberikan, PostgreSQL masih membutuhkan UPDATE kolom FK untuk `SELECT ... FOR KEY SHARE`. Error berikutnya berpindah ke `nilai_siswa.id_penginput`. Uji probe dengan UPDATE kolom pada scratch membuktikan hak row-lock yang kurang; grant probe langsung dicabut.
- Setelah privilege kolom FK minimal diterapkan melalui migration 000009–000010, trigger `ON DELETE CASCADE` untuk `notifikasi` memerlukan DELETE pada tabel bagi `app_owner`; migration 000011 memberi hak tersebut hanya ke owner routine. `role_admin` tetap tidak memiliki DELETE langsung.
- Rerun browser setelah migration 000011 lulus: 11 halaman HTTP 200, buat/baca, reset sandi, login ke `/wali`, dan delete/read-back; exit 0. Setelah DCL diaplikasikan ulang pada scratch, alur ini diulang dan tetap lulus.
- Run regresi terbaru `php artisan test tests/Feature/Admin/PenggunaControllerTest.php`: **10/10 lulus, 56 assertions, exit 0**. Pint, `php -l` migration baru, dan `git diff --check` lulus.
- Run invalid login plus dashboard 17 akun demo: **17/17 lulus**, invalid login ditolak, 0 kegagalan, exit 0. Bukti lengkap output: `admin-account-cleanup-rerun-20261208.txt`.

## R1 recheck — tambah akun pada scratch route-matrix (2026-12-09)

- Server E2E siap (`GET /masuk` HTTP 200); preflight memverifikasi **13/13 koneksi PostgreSQL** menuju `msbd_scratch_e2e_route_matrix_20261208_2310` dan pasangan storage clone. Database utama dan storage utama tidak dipakai.
- Pengujian browser login `demo_admin`, buka form tambah akun, lalu submit akun Tata Usaha sintetis. POST `/kepsek/pengguna/simpan` mengembalikan HTTP 500; run **exit 1**. Laravel mencatat SQLSTATE `42501`, `permission denied for table staf`.
- Insert `staf` menyertakan `no_telepon` walaupun nilainya null. Probe privilege read-only menunjukkan `role_admin` tidak memiliki INSERT maupun UPDATE pada kolom `staf.no_telepon`; `app_login` juga tidak memiliki INSERT kolom tersebut. Migration `2026_12_02_000001_add_multi_role_authorization_and_rls` tercatat applied, tetapi grant INSERT/UPDATE `role_admin` untuk `staf` tidak mencakup `no_telepon`.
- Cleanup/read-back selesai: username sintetis tidak ditemukan dan query maintenance read-only mengonfirmasi **0 baris** untuk akun tersebut di tabel `pengguna`. Server dihentikan dan port 8087 diverifikasi tidak listen. Tidak ada source, migration, `.env`, data utama, atau storage utama yang diubah.
- Ini menemukan celah privilege yang belum terdeteksi oleh rerun R1 pada scratch sebelumnya. Temuan dibuka sebagai E2E-025; perubahan yang diperlukan harus melalui migration baru atau perubahan alur simpan, lalu suite PostgreSQL dan browser harus diulang. Status R1 dan keseluruhan E2E tetap **PARTIAL/FAIL**.

## R1 follow-up — perbaikan privilege dan rerun (2026-12-09)

- Migration baru `2026_12_29_000012_grant_admin_staff_phone_privileges` memberi `role_admin` INSERT/UPDATE hanya untuk kolom `staf.no_telepon`; migration lama dan `.env` tidak diubah.
- Form edit awalnya kosong karena komponen `x-field` mengabaikan prop `value`. Komponen kini memakai `old($name, $value)`; browser mengonfirmasi nama/username terprefill, perubahan telepon tersimpan dan terbaca kembali, lalu akun uji dihapus.
- Regression `PostgresRoleWorkflowTest`: **1/1 tes, 399 assertions, 0 skipped, exit 0**. Browser create/read-back, edit/update/read-back, dan delete/read-back: **3/3 PASS, exit 0**; akun sintetis telah terhapus.
- Fresh scratch suite setelah perbaikan menerapkan migration dan lulus SQLite **356/356, 4.080 assertions** serta PostgreSQL **32/32, 1.698 assertions**, 0 skipped, exit 0. `npm run build` lulus dengan 324 modules transformed dan warning opsional `fontaine`.
- E2E-025 dan E2E-026 ditutup; keseluruhan R1 masih **PARTIAL/FAIL** karena impor, pengaturan, pengumuman, akses negatif lengkap, dan kontrol lain belum dituntaskan. Bukti: `admin-account-browser-smoke-postgrant-20261209.txt`.

## R1 follow-up — impor CSV data master (2026-12-09)

- Implementasi kini menyerialisasi konteks staging sebagai JSON object, menjaga XLSX tetap divalidasi berdasarkan tipe konten, menerima CSV teks dengan MIME umum, menampilkan error validasi, serta mengembalikan kegagalan prosedur rollback sebagai validation feedback.
- Feature suite terkait: **18/18 PASS, 95 assertions, exit 0**. Tes PostgreSQL scratch: **1/1 PASS, 20 assertions, exit 0**. Pint, `node --check`, dan `git diff --check` juga lulus.
- Final browser smoke: **8/8 PASS, 0 gagal/skipped, exit 0**. Login, template download, header invalid beserta feedback, mixed preview, cancel-all/rollback feedback, valid one-row preview dan apply, serta browser page errors diuji.
- Preflight/postflight mengonfirmasi **13/13 koneksi PostgreSQL** tetap pada `msbd_scratch_e2e_rerun_20261208_2050`, storage clone pasangannya, `/up`, `/masuk`, logo, dan background HTTP 200. Server dihentikan dan port 8081 tertutup.
- Read-back final: batch mixed tetap `pratinjau` (1 valid, 1 gagal; tidak ada guru rollback); valid batch `diterapkan` (1 valid, konteks object; guru sintetis terbaca). Penghapusan test data ditolak PostgreSQL dengan SQLSTATE `42501` pada `impor_baris`; transaksi cleanup rollback, sehingga 9 batch sintetis dan 3 guru sintetis tetap di scratch. Tidak ada upaya mengubah privilege atau menghapus database.
- Bukti lengkap: `admin-master-import-browser-smoke-20261209-rerun.txt`. Awalnya server E2E tanpa `-t public` memberi 404 pada aset statis; setelah document root diperbaiki, kedua aset HTTP 200.
- R1 masih belum selesai dan tidak dicentang; matriks 245 × 9 serta R0–R9 tetap belum lengkap. E2E global tetap **PARTIAL/FAIL**. Tidak dibuat commit karena worktree berisi perubahan campuran.

## R1 follow-up — pencarian staf dan reset sandi (2026-12-09)

- Browser smoke pencarian pengguna/staf lulus **12/12 checks, 0 gagal, exit 0**: daftar pengguna, pencarian username/peran, input berpetik, reset filter, pencarian staf menurut username/nama/jabatan/NIP, dan tidak ada page error.
- Alur reset sandi end-to-end lulus **6/6 checks, 0 gagal, exit 0** pada `msbd_scratch_e2e_final_20261209_1500`: Admin membuat akun Tata Usaha sintetis, membaca target reset, menerima dialog konfirmasi, memakai sandi sementara sekali untuk login ke dashboard `/tu`, lalu menghapus akun lewat UI dan memastikan read-back 0 baris.
- Sandi sementara tidak dicatat pada output atau log runner. Respons reset memiliki `Cache-Control: no-store`; preflight dan postflight memastikan 13/13 koneksi menuju scratch, tidak ada akun uji tersisa, server dihentikan, dan port 8081 tertutup.
- Percobaan pada scratch lama `msbd_scratch_e2e_rerun_20261208_2050` mendapat HTTP 500 ketika membuat staf karena migration privilege `2026_12_29_000012` belum diterapkan di scratch itu; SQLSTATE `42501` menamai tabel `staf`. Read-back membuktikan 0 akun uji tertinggal. Rerun pada scratch kanonis fresh yang telah menerapkan migration tersebut lulus. Percobaan pada fresh scratch yang memakai path cloned storage tidak ada dihentikan sebelum login dan tidak mengubah akun/data.
- Bukti: `admin-search-staff-browser-smoke-20261209-rerun.txt` dan `admin-reset-password-browser-smoke-20261209.txt`. R1 tetap **PARTIAL/FAIL** karena log, pengumuman, kontrol lainnya, dan validasi akses menyeluruh belum selesai; E2E global serta matriks 245 × 9 tetap belum lengkap. Tidak dibuat commit karena worktree berisi perubahan campuran.

## R1 follow-up — log login, audit, dan pengumuman (2026-12-09)

- Pemeriksaan route aktual menunjukkan halaman log dan audit terdaftar pada `/kepsek/log-login` dan `/kepsek/audit` (bukan `/admin/...`). Group route menerima role Admin/Kepala Sekolah dan permission seeder mencakup Admin; runner diperbarui memakai path yang benar.
- Pengisian field login melalui interaksi browser tidak mempertahankan username dan password bersamaan; satu run diagnostik berhenti sebelum POST (1 gagal, exit 1). Runner tidak mengubah validasi aplikasi: ia mengambil CSRF token dari halaman login, mengirim POST lewat `BrowserContext.request`, lalu membuka dashboard di browser dengan sesi yang sama. Interaksi mengetik langsung pada form login tetap **tidak terverifikasi secara visual**.
- Rerun terbaru memperluas smoke dengan CRUD data agama sintetis melalui UI. Percobaan awal gagal karena selector runner memilih form pencarian; selector diperbaiki untuk menargetkan form POST di panel tambah. Dua percobaan login lanjutan juga timeout pada wait event runner; setelah memakai pola yang sama dengan smoke login berhasil (form fill, klik, tunggu URL), Playwright memverifikasi **14/14 checks, 0 gagal, 0 skipped, exit 0**: login visual/sesi, dashboard/KPI, log login dan filter (10 baris cocok), quoted-search, audit, pengaturan, tab referensi, tambah dan read-back, ubah dan read-back, hapus dan read-back, pengumuman read-only, serta 0 page error.
- `/up`, `/masuk`, logo, dan gambar latar HTTP 200. Preflight/postflight memverifikasi **13/13 koneksi PostgreSQL** tetap di `msbd_scratch_e2e_final_20261209_1500`; query akhir memastikan 0 baris `agama` dengan nama `Uji E2E` tersisa. Storage clone digunakan, server dihentikan, dan port 8081 tertutup.
- Bukti akhir: `admin-log-announcement-browser-smoke-20261209.txt`; runner: `admin-log-announcement-browser-smoke-20261209.cjs`. Pengisian field dan submit form login browser kini terverifikasi; pengaturan serta pengumuman hanya dibaca. Tidak ada perubahan source produksi, `.env`, database utama, atau storage utama; R1 dan E2E keseluruhan tetap **PARTIAL/FAIL** karena kontrol Admin lain, alur R0–R9, dan matriks route-role belum lengkap. Suite aplikasi, build, dan Pint tidak dijalankan ulang; `node --check` dan `git diff --check` lulus. Commit tidak dibuat karena worktree berisi perubahan campuran.
