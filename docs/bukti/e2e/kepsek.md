# R2 — Kepala Sekolah

Tanggal: 2026-12-08
Status: **PARTIAL — beberapa alur inti tidak dapat diverifikasi pada clone**

## Lingkungan dan hasil

- Database aplikasi: `msbd_scratch_e2e_rerun_20261208_1510`, koneksi `pgsql`; `php artisan db:show --database=pgsql` menampilkan PostgreSQL 18.6, database yang sama, 92 tabel. Storage menggunakan clone, bukan `storage/` utama.
- Server `/masuk` siap dengan HTTP 200. Playwright 1.65.2 + Chromium headless, Node.js v25.6.1; Docker CLI tidak tersedia.
- Kredensial login invalid ditolak; login `demo_kepsek` berhasil. Percobaan gagal tercatat dan terbaca kembali pada Log Login.
- Sembilan halaman (`/kepsek`, alur rapor, tanda tangan, mutasi, Legger, Log Login, Jejak Audit, Pengumuman, Ganti Kata Sandi) semuanya HTTP 200 dan memuat teks utama yang diharapkan.
- Filter periode alur rapor aktif berfungsi. Tersedia 12 periode berjalan, tetapi tidak ada kelas menunggu pengesahan. Arsip tidak menyediakan periode pada clone.
- Tidak ada berkas tautan PDF pratinjau pada alur Kepsek yang diuji. Route PDF yang ditemukan berada pada grup wali/TU/role lain, bukan grup `kepsek`; ini tidak memenuhi butir pratinjau PDF pada checklist R2.
- Legger HTTP 200, tetapi pilihan kelas/periode kosong; filter tidak dapat dijalankan.
- Tanda tangan aktif berhasil dimuat. Kanvas gambar, pratinjau, dan Urung bekerja. Pemilihan PNG menampilkan pratinjau lokal. Form unggah **tidak dikirim** agar tanda tangan demo tidak berubah.
- Persetujuan mutasi hanya dibuka; tombol setuju/tolak tidak dijalankan. Ganti sandi hanya dibuka; tidak ada kredensial yang diubah.

## Tes

- `node docs\bukti\e2e\kepsek-browser-smoke.cjs`: **exit 0**. Hasil lengkap di bawah; halaman, login, Log Login, kontrol kanvas, dan pratinjau unggah lulus. Antrian kosong, sehingga pencarian kelas dan Pilih semua/Batalkan pilihan tidak dapat diuji.
- `php artisan test tests\Feature\RaporLifecycleWorkflowTest.php --compact` dengan SQLite `:memory:`: **8 lulus, 47 assertions, 0 gagal, 0 skipped, exit 0**.
- Bukti `docs/bukti/tcl_aplikasi.txt` dari run sebelumnya mencatat uji batch pada `msbd_scratch_e2e`: dua kelas berhasil, satu kelas dipaksa gagal; kelas gagal tetap `diajukan`, tidak ada tanda tangan yatim, dan log memuat `REPEATABLE READ`, `SAVEPOINT`, `ROLLBACK TO SAVEPOINT`, serta `COMMIT`. Bukti ini **bukan** run pada clone R2 saat ini; test tersebut tidak diulang karena membuat fixture persisten dan menulis berkas bukti yang sedang berubah di worktree.

## Percobaan tambahan pada clone lama

- Database `msbd_scratch_e2e` dikonfirmasi scratch melalui `db:show`; seluruh halaman yang diuji tetap HTTP 200 dan antrean tetap kosong.
- Skrip berakhir **exit 1** setelah menunggu pratinjau tanda tangan aktif selama 30 detik. Run ini memakai `storage-e2e-r1-ready-20261208`, yang disiapkan untuk database `msbd_scratch_e2e_rerun_20261208_1510`, bukan pasangan storage yang diverifikasi untuk clone lama. Karena pasangan clone tidak cocok, hasil ini dicatat sebagai kegagalan setup dan bukan bukti kegagalan aplikasi; tidak ada aksi bisnis tulis, sementara autentikasi menghasilkan catatan login pada database scratch.

## Keluaran browser R2

```text
DB_DATABASE=msbd_scratch_e2e_rerun_20261208_1510; DB_CONNECTION=pgsql
kepsek-invalid-login=PASS rejected
kepsek-login=PASS route=/kepsek
9 page probes: PASS, HTTP 200
kepsek-invalid-login-log-readback=PASS
approval-period-options-berjalan=12
approval-queue-classes-berjalan=0
approval-queue-filter-select-cancel-berjalan=UNVERIFIED empty queue
approval-period-filter-berjalan=PASS
approval-period-options-arsip=0
approval-queue-classes-arsip=0
approval-queue-filter-select-cancel-arsip=UNVERIFIED empty queue
approval-period-filter-arsip=UNVERIFIED insufficient options
kepsek-report-pdf-preview-links=0
legger-class-period-filter=UNVERIFIED missing options
active-signature-preview=PASS
signature-canvas-draw-preview-undo=PASS
signature-upload-local-preview=PASS; submit=NOT PERFORMED
kepsek-browser=PASS read-only workflow checks complete
kepsek-browser-smoke exit_code=0
```

## Verdict

```yaml
environment:
  docker: UNAVAILABLE — Docker CLI tidak tersedia
  node: AVAILABLE — v25.6.1
  playwright: AVAILABLE — 1.65.2; browser dijalankan
  infra-tier: PRIMARY — PostgreSQL 18.6 lokal pada database scratch
  browser-tier: PRIMARY — Playwright
startup: PASS — PHP server; GET /masuk HTTP 200
integration: PASS — exit_code: 0, passed: 8, failed: 0, skipped: 0, SQLite :memory:
e2e: FAIL — primary clone exit_code: 0; supplemental clone run exit_code: 1 karena storage tidak berpasangan dan pratinjau tanda tangan timeout
overall: FAIL — alur utama belum lengkap; antrean kosong, Legger tanpa opsi, dan pratinjau PDF Kepsek tidak ditemukan
```

Tidak ada perubahan kode produksi, `.env`, password role, privilege, database utama, atau storage utama.

## Follow-up visual topbar responsif — 2026-12-09

- Database `msbd_scratch_qrcardfresh_20261209_0745`; cloned storage `msbd-e2e-runall-finish-storage-20261209-0621`; 13/13 koneksi aplikasi terarah ke scratch dan storage path cocok.
- Playwright 1.65.2 menguji login/logout dan header pada desktop 1440×900 serta mobile 390×844, tanpa overflow/overlap; menu seluler terbuka. **8/8 checks, 0 gagal, exit 0**.
- Screenshot penuh ditinjau: desktop menampilkan selector role, lonceng, identitas, avatar, dan jam; mobile menyembunyikan selector role/nama penuh namun mempertahankan tombol menu/notifikasi/avatar. Bukti: `kepsek-topbar-responsive-smoke-20261209.txt` dan tiga screenshot `kepsek-topbar-*-20261209.png`.
- Percobaan awal 7/8 mengukur sidebar sebelum transisi CSS selesai; skrip menunggu transisi dan rerun lulus. Server dihentikan, port 8096 tertutup. Login/logout hanya memengaruhi audit dan `terakhir_login` scratch; tidak ada perubahan bisnis.
- Hanya Kepsek yang diperiksa visual; role lain dan keseluruhan R0–R9 tetap belum lengkap. Tidak ada perubahan produksi, `.env`, database utama, atau storage utama.

## Rerun fresh scratch V2 — 2026-12-09

- `msbd_scratch_e2e_v2_role_20261209_1705` dibangun ulang penuh dan DCL applied. Runner login/halaman lulus untuk sembilan route Kepala Sekolah. Filter periode aktif lulus; antrean berjalan/arsip tetap kosong sehingga PILIH semua dan BATALKAN tidak bisa mengassert baris nyata.
- Kanvas tanda tangan, Urung, dan pratinjau PNG lokal lulus. Pratinjau gambar tanda tangan aktif pada fresh scratch **gagal dimuat** (`active-signature-preview=FAIL not-loaded`). Pengiriman unggah dan aktivasi tidak dilakukan agar data demo tidak berubah.
- Legger tidak punya opsi kelas/periode pada fixture sehingga filter tetap UNVERIFIED. PDF preview antrean tidak tersedia.
- Bukti: `kepsek-v2-fresh-scratch-rerun-20261209.txt`.
