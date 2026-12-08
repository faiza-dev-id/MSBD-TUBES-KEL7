# R1 — Admin

Tanggal: 2026-12-08
Status: **BLOCKED — alur reset sandi dan hapus akun gagal**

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
| Nonaktifkan akun uji | Lulus; keadaan akhir diverifikasi `is_aktif=false` |
| Reset sandi akun uji | Gagal: POST ke `/tu/reset-sandi/166` mengembalikan HTTP 404 |
| Hapus akun uji | Gagal: HTTP 500; log aplikasi menunjukkan SQLSTATE `42501`, role aplikasi ditolak saat membaca `mutasi_siswa` |
| Tes integrasi terarah | 32 lulus, 0 gagal, 0 skipped; 3.013 assertions; seluruh perintah tes berakhir exit 0 |

Tes terarah yang lulus:

- `PostgresP8DashboardTest`: 9 tes, 482 assertions.
- `PostgresRoleWorkflowTest`: 1 tes, 397 assertions.
- `PostgresAssessmentImportTest`: 1 tes, 20 assertions.
- Admin feature tests (SQLite `:memory:`): 9 tes, 48 assertions.
- `RoleAuthorizationTest`: 11 tes, 2.062 assertions.
- `AnnouncementTargetUiTest`: 1 tes, 4 assertions.

Run Admin feature pertama dengan storage bawaan menghasilkan HTTP 503 karena marker maintenance. Pengulangan dengan cloned storage lulus 9/9; hasil awal tidak dihitung sebagai hasil akhir.

## Temuan dan sisa cakupan

1. View reset sandi yang dipakai halaman Admin mengirim ke route `tu.reset.proses`, sedangkan endpoint Admin terdaftar pada route Admin. POST yang diamati menuju URL TU dan menghasilkan 404. Rujukan kode: `resources/views/tu/reset-sandi.blade.php` dan `routes/web.php`.
2. Penghapusan akun gagal saat `PenggunaController::destroy` memeriksa riwayat pada `mutasi_siswa`; koneksi aplikasi tidak memiliki hak `SELECT` yang diperlukan. Tidak ada perubahan privilege yang dilakukan.
3. Akun uji id `166` (`uji_r1_...`) masih ada di database scratch dan berstatus nonaktif; jumlah tokennya nol. Penghapusan langsung di scratch dicoba dalam transaksi, tetapi gagal pada pemeriksaan privilege dan transaksi di-rollback. Akun demo tidak diubah.
4. Belum selesai: unggah impor valid/invalid dan rollback, pencarian/filter seluruh daftar, pengelolaan staf, pemeriksaan cadangan dan konfigurasi, CRUD pengumuman dari browser, seluruh route negatif Admin terhadap rapor/nilai/cap/tanda tangan, serta matriks route × role lengkap.
5. Tidak ada kode produksi, `.env`, password role, atau database utama yang diubah. Tidak ada tes yang dilemahkan.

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
e2e: FAIL — exit_code: 1 pada probe reset sandi dan hapus akun; 17 login dan 11 halaman Admin lulus
overall: FAIL — reset sandi 404 dan hapus akun 500; cakupan R1 belum lengkap
```
