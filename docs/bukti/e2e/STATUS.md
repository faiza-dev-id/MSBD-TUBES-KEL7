# Status E2E V2

Status: **PARTIAL/FAIL — wizard PPDB 12/12 dan submit/persistensi terfokus 17/17 lulus pada scratch; topbar sembilan tipe role telah direview visual; siklus akun, pencarian staf, dan reset sandi R1 terfokus lulus; matriks serta checklist R0–R9 belum lengkap**

## Review visual topbar sembilan tipe role (2026-12-09)

- Sembilan akun representatif mencapai dashboard masing-masing. Pemeriksaan desktop 1440×900 dan mobile 390×844 lulus **27/27 checks, 0 gagal, exit 0**; tidak ada page error atau overflow/overlap yang terukur.
- Delapan belas screenshot crop topbar ditinjau. Pada mobile, brand dan label role/nama lengkap terpotong/disembunyikan sesuai breakpoint, sedangkan menu, notifikasi, dan avatar tetap terlihat.
- Bukti: `role-topbar-visual-review-20261209.txt`, runner, dan 18 screenshot di `role-topbar-visual-20261209/`. Cakupan terbatas pada topbar, bukan dashboard atau semua menu.
- Seluruh 13 koneksi PostgreSQL dan cloned storage pasangan diverifikasi. Server dihentikan dan port 8096 tertutup; efek login/audit hanya pada scratch. E2E global tetap **PARTIAL/FAIL**.

## Wizard PPDB sampai halaman pemeriksaan (2026-12-09)

- Preflight scratch dan cloned storage lulus untuk seluruh 13 koneksi PostgreSQL. `/up` dan `/ppdb` HTTP 200; target awal `NULL`.
- Target 2026/2027 disetel sementara melalui UI PKS Kurikulum pada scratch; tersedia 120 pilihan kelas. Baris konfigurasi uji dihapus setelah pengujian dan read-back memastikan target kembali `NULL`.
- Playwright mencapai halaman pemeriksaan melalui empat langkah dengan data fiktif dan empat file in-memory: **12/12 checks, 0 gagal, exit 0**. Tidak ada submit/POST form publik, unggah ke server, atau error JavaScript. Screenshot diperiksa.
- Tiga iterasi awal gagal hanya karena harness (dropdown kota dependen, password konfirmasi fixture, atribut telepon boolean); masing-masing membersihkan target scratch. Tidak ada bug aplikasi baru yang ditemukan.
- Bukti: `ppdb-wizard-browser-smoke-20261209.txt`, `ppdb-wizard-browser-smoke.cjs`, dan `ppdb-wizard-review-20261209.png`. Run wizard ini tidak menekan tombol submit; submit/persistensi kemudian diuji terpisah dan lulus 17/17 pada scratch khusus (lihat follow-up di bawah). R0–R9 dan matriks route-role tetap **PARTIAL/FAIL**.

## PPDB dropzone browser check (2026-12-09)

- Pada database/storage clone yang sama dengan run topbar, Playwright memeriksa empat input dokumen PPDB. File chooser dan drag-and-drop memperbarui nama/keadaan widget; **8/8 checks, 0 gagal, exit 0**.
- Form tidak dikirim. Karena target PPDB tidak memiliki pilihan kelas, langkah unggah ditampilkan hanya di DOM browser untuk menguji widget, tanpa perubahan konfigurasi atau data. Keberhasilan submit empat PDF pada alur terpisah tercatat di `ppdb-valid-submit-followup-20261208.txt`.
- Bukti: `ppdb-dropzone-browser-smoke-20261209.txt`, skrip, dan screenshot. Tes ini bukan validasi wizard/persistensi lengkap. Saat catatan ini dibuat, review header role lain masih terbuka; follow-up visual sembilan role di atas kemudian menutup cakupan topbar saja. R0–R9 tetap belum lengkap.

## Header responsif - sembilan tipe role (2026-12-09)

- Smoke Playwright menguji satu akun per tipe role pada desktop 1440x900 dan mobile 390x844: login, kontrol header, dan geometri brand/actions; konteks browser ditutup setelah pemeriksaan tanpa aksi logout. Hasil **45/45 checks, 0 gagal, exit 0**.
- Header tidak overflow; brand tidak bertumpuk dengan kontrol kanan. Pada mobile menu/notifikasi/avatar tampak dan label user penuh tersembunyi.
- Ini pemeriksaan DOM/geometri otomatis; pada run tersebut screenshot delapan role selain Kepsek belum dibuat. Tinjauan screenshot crop untuk sembilan topbar dilakukan terpisah dan dicatat pada follow-up visual di atas. Dua percobaan awal terhenti karena selector logout harness salah/di luar viewport; rerun final menghapus langkah logout yang tidak diperlukan. Tidak ada perubahan aplikasi.
- Bukti: `role-topbar-responsive-smoke-20261209.txt` dan `role-topbar-responsive-smoke.cjs`. Workflow R0–R9 dan E2E global tetap **PARTIAL/FAIL**.

## Review visual topbar Kepsek (2026-12-09)

- Playwright menguji header desktop 1440×900 dan mobile 390×844, menu sidebar seluler, login/logout, posisi elemen, dan tidak adanya overflow horizontal: **8/8 checks, 0 gagal, exit 0**.
- Screenshot desktop, mobile, dan menu seluler ditinjau. Header tampil utuh untuk Kepsek; selector role/nama lengkap memang tersembunyi pada breakpoint mobile. Ini tidak menguji header semua role.
- Run awal 7/8 mengukur sidebar saat transisi CSS belum selesai; skrip menunggu transisi dan rerun lulus. Bukti: `kepsek-topbar-responsive-smoke-20261209.txt`. Database/storage clone digunakan; server dihentikan dan port tertutup.
- Pada saat review Kepsek ini, screenshot role selain Kepsek dan wizard/submit PPDB dalam alur yang sama masih terbuka. Follow-up berikutnya meninjau screenshot topbar sembilan role, tetapi dashboard penuh dan alur R0–R9 lain tetap terbuka. Status global tetap **PARTIAL/FAIL**.

## QR rapor publik - follow-up (2026-12-09)

- Integration test pada PostgreSQL fresh scratch mengakses route publik untuk tiga keadaan kode rapor: `VALID`, `DIBATALKAN` setelah prosedur buka kembali, dan `TIDAK DITEMUKAN` untuk kode well-formed yang tidak terdaftar.
- Skenario `DIBATALKAN` menemukan gap pada wrapper `fn_verifikasi_dokumen`: kode aktif dihapus dari rapor saat dibuka kembali, sementara snapshot kode tersimpan pada tanda tangan yang dibatalkan. Migration baru `2026_12_29_000013_include_revoked_reports_in_public_verification` memperbaiki pencarian publik itu.
- Hasil akhir harness kanonis: SQLite **357/357, 4.093 assertions, 0 skipped**; PostgreSQL **32/32, 1.707 assertions, 0 skipped**, exit 0. Migration juga diuji rollback dan apply ulang di `msbd_scratch_e2e_finish_20261209_0621`; `migrate` terakhir melaporkan `Nothing to migrate`.
- Percobaan pertama exit 1 karena fixture tes tidak memilih kolom `r.kode_verifikasi`; setelah fixture diperbaiki, run final lulus. Bukti lengkap: `qr-report-verification-followup-20261209.txt`.
- QR rapor dan kartu terverifikasi untuk status aktif, dibatalkan, dan kode tidak ditemukan melalui integrasi PostgreSQL; kartu dicabut/hilang kini menghasilkan `DIBATALKAN`. Aksi tandai satu dan badge topbar lulus pada browser Kepsek, dan screenshot ter-crop menunjukkan badge merah `1` hilang setelah dibaca. Topbar sembilan role kemudian ditinjau visual; workflow R0 lain tetap belum lengkap. E2E global tetap **PARTIAL/FAIL**.

## Notifikasi - integrasi topbar dan aksi tandai satu (2026-12-09)

- `PostgresRoleWorkflowTest` menguji topbar notifikasi untuk sembilan role fixture sebelum/sesudah aksi tandai satu; label count dibandingkan dengan unread PostgreSQL dan status notifikasi dibaca ulang.
- Aksi tandai semua dan read-back tetap diuji dalam suite yang sama. Semua fixture berada di transaksi yang di-rollback.
- Rerun kanonis scratch segar: SQLite **357/357, 4.093 assertions**; PostgreSQL **32/32, 1.749 assertions**, 0 skipped, exit 0. Bukti: `notification-topbar-single-read-integration-20261209.txt`.
- Follow-up browser Kepsek lulus **9/9 checks, 0 gagal, exit 0**: badge awal 1, tombol menandai satu notifikasi, status tersimpan sebagai dibaca, dan badge turun menjadi 0. Dua percobaan awal timeout saat login; diagnosis masing-masing mencapai `/kepsek`, lalu retry penuh lulus. Screenshot ter-crop menunjukkan badge merah hilang setelah aksi. Bukti: `notification-mark-one-topbar-browser-smoke-20261209.txt`.
- Screenshot hanya mencakup link notifikasi; review seluruh header/responsivitas belum dilakukan. Flow ini hanya menguji Kepsek dan tidak menutup checklist R0–R9 atau matriks route-role; status keseluruhan **PARTIAL/FAIL**.
- Catatan historis di atas kemudian dilengkapi review screenshot full header untuk Kepsek pada desktop dan mobile; lihat `kepsek-topbar-responsive-smoke-20261209.txt`. Role lain belum direview visual.

## Isolasi dan baseline

- Database uji: `msbd_scratch_e2e`; database utama: `msbd_tubes_kel7`.
- Clone diagnostik untuk run awal: `msbd_scratch_e2e_rerun_20261208_1510`, dipulihkan dari dump tersimpan. Inventaris pascarestore: 89 tabel, 77 routine publik, 81 policy RLS, hanya extension `plpgsql`. Migration 18_2, 19_1, 20_1, 22_4, 24_1, 28_2, dan 29_1 berstatus Ran pada clone tersebut.
- `2026_12_20_000001` pertama gagal saat koneksi `pgsql_owner` karena objek `semester` dimiliki `postgres`; retry `--path` menggunakan `pgsql_maintenance` berhasil. Tidak ada migration dijalankan pada database utama.
- Rerun browser terbaru menggunakan `msbd_scratch_e2e_rerun_20261208_2050`, seluruh 13 koneksi aplikasi diverifikasi ke database tersebut, serta storage clone. Server `127.0.0.1:8081` dan log request terakhir mengonfirmasi target scratch.
- Satu probe runtime awal keliru memakai koneksi `pgsql_maintenance` ke `msbd_tubes_kel7` karena `DB_DATABASE_MAINTENANCE` tidak dioverride. Hanya `SELECT current_database()` berjalan; tidak ada write/DDL. Server dihentikan dan probe berikutnya mengonfirmasi koneksi scratch secara eksplisit.
- Server HTTP E2E dan validasi SQLite/PostgreSQL terbaru memakai cloned storage. Pemanggilan artisan sebelumnya tanpa `LARAVEL_STORAGE_PATH` menghasilkan 41 file primary-only; hanya path yang tercantum di `storage-candidates.txt` yang dihapus setelah persetujuan pengguna.
- Restore clone E0 selesai; struktur yang dicatat: 89 tabel, 19 view, 1 materialized view, 77 routine aplikasi, 72 trigger, 81 policy RLS, dan 9 role.
- `php artisan route:list --json`: 245 route; daftar mentah ada di `routes.json`.
- GET `/masuk` pada server E2E: HTTP 200.
- Snapshot akhir database utama dilakukan via `pgsql_maintenance` dalam transaksi read-only. Jumlah baris tabel sama dengan E0 dan migration terakhir tetap sama.
- Storage private sempat bertambah 41 file primary-only di `ppdb/1` dan `ppdb/2`; semuanya 47 byte, satu hash isi, ditulis pada 15:03:56–15:03:57 dan tidak ada pada klon E0. Setelah persetujuan pengguna, hanya 41 path pada `storage-candidates.txt` yang dihapus. Count, ukuran, dan SHA-256 manifest E0 kini cocok persis untuk `app/private` dan `app/public`; bukti ada di `main-unchanged-check.txt`.

## Hasil validasi

| Lapisan | Hasil |
|---|---|
| SQLite | Run terbaru: 347 lulus, 4.045 assertion, 0 gagal, exit 0. Menggunakan `:memory:`, cloned storage, dan maintenance bypass hanya melalui environment proses. |
| PostgreSQL `msbd_scratch_e2e` | Run terbaru: 30 tes, 25 lulus, 5 gagal, 0 error, 0 skipped, exit 1. |
| PostgreSQL `msbd_scratch_e2e_clean` | Suite penuh terakhir setelah koreksi fixture pratinjau: 30 tes, 25 lulus, 5 gagal, 0 error, 0 skipped, exit 1. Kegagalan: nilai demo terkunci, fase rapor final E vs F, signature aktif tidak ditemukan oleh satu tes, siklus demo berhenti di `diajukan` pada clone yang telah termutasi, dan fixture batch kekurangan guru wali bebas. |
| PostgreSQL `msbd_scratch_e2e_rerun_20261208_1510` | Restore dan migration terpilih selesai; belum menjalankan suite PostgreSQL penuh pada clone baru. |
| Build frontend | `npm run build` exit 0; warning opsional paket `fontaine` tidak terpasang. |
| Lint | PHP lint dan `vendor/bin/pint --test` pada tes terkait lulus; `node --check` untuk login smoke lulus. |
| Browser | Run awal: halaman publik dan login 17 akun lulus. Rerun clone: invalid login ditolak; 17/17 dashboard lulus; R1 alur akun lulus; R2/Kepsek, R3/Kurikulum, dan R4/Kesiswaan route smoke lulus dengan gap empty fixture yang dicatat. Detail ada di bukti role. |

### Validasi kanonis terbaru

- `scripts\run-all-tests.ps1 -ScratchDatabase msbd_scratch_admin_grant_suite_20261209_db0d32dc`: SQLite **356/356 lulus, 4.080 assertions, 0 skipped, exit 0**; PostgreSQL **32/32 lulus, 1.698 assertions, 0 skipped, exit 0**. Fresh scratch dan cloned storage digunakan; rerun final dilakukan setelah perbaikan komponen field. Bukti: `admin-account-browser-smoke-postgrant-20261209.txt`.
- Uji TCL memperlihatkan batch 3 kelas dengan satu rollback savepoint dan dua kelas berhasil; fatal deferred COMMIT meninggalkan data `diajukan`, tidak menyisakan salinan tanda tangan, dan koneksi tidak lagi dalam transaksi; SQLSTATE `40001` dan `40P01` memicu dua full rollback sebelum percobaan ketiga commit. Transkrip kontrol: `docs/bukti/tcl_aplikasi.txt`.
- Ini bukan E2E browser penuh. API, kontrol formulir, upload/download secara menyeluruh, larangan akses per role, serta semua alur lintas-role tetap belum diverifikasi. Keseluruhan tetap **PARTIAL/FAIL**.

## Penghambat

1. Lima kegagalan fixture yang pernah tampak pada clone lama (nilai terkunci, fase, signature, status siklus demo, jumlah guru wali) tidak direproduksi pada scratch kanonis baru; suite PostgreSQL terbaru 31/31 lulus. Catatan lama dipertahankan sebagai histori run.
2. Route × role (245 route), seluruh alur R0–R9, form, API, akses negatif, dan interaksi visual selain smoke yang didokumentasikan belum lengkap.

Tes allowlist hardening tidak lagi menganggap procedure batch harus tidak ada. Kini menguji procedure tetap ada tanpa COMMIT/ROLLBACK, PUBLIC EXECUTE, atau EXECUTE untuk Kepsek; tes terarah lulus 1/1 dengan 245 assertion. Tidak ada commit E2E karena pemeriksaan role belum selesai.

Tidak ada perubahan pada `.env` atau password role. Database utama pada tahap E2E awal tidak diubah; setelahnya pengguna menyetujui penerapan terbatas untuk memperbaiki login dashboard, dicatat pada bagian berikut. Rincian temuan ada di `TEMUAN.md`; checklist visual yang belum dilakukan ada di `CHECKLIST_MANUAL.md`.

## Perbaikan login role setelah E2E awal (2026-12-08)

- Log utama menunjukkan SQLSTATE `42501` pada `vw_sesi_belum_diabsen` karena `role_pks_kurikulum`, `role_wali_kelas`, dan `role_guru_mapel` tidak memiliki EXECUTE pada `fn_hari_efektif(date)`.
- Setelah persetujuan pengguna, backup utama baru divalidasi lalu hanya migration `2026_12_29_000001_grant_effective_day_to_attendance_readers` diterapkan ke `msbd_tubes_kel7` (Batch 68). EXECUTE untuk ketiga role kini true; `db:cek-role` 12/12 PASS.
- Lima Pending sebelumnya dan migration `2026_12_29_000002` tetap Pending. Tidak ada perubahan `.env` atau password. Pengujian login langsung ke utama dihindari agar tidak menambah data log/login; test dashboard berjalan pada scratch.
- Bukti: `login-role-fix-20261208.txt`. Status E2E keseluruhan tetap PARTIAL/FAIL karena alur lain belum selesai.

## R1 — Admin (2026-12-08)

- Run awal: browser login kredensial invalid ditolak; 17/17 akun demo membuka dashboard (exit 0); sebelas halaman Admin HTTP 200.
- Suite terarah: 32/32 tes lulus, 3.013 assertions, 0 skipped. Detail dan output diringkas dalam `admin.md`.
- Pada run awal, buat/baca akun `uji_` dan nonaktifkan akun lulus; reset sandi gagal HTTP 404 dan hapus akun gagal HTTP 500 dengan SQLSTATE `42501`.
- Akun uji id 166 pada clone lama `msbd_scratch_e2e_rerun_20261208_1510` masih ada, nonaktif dan tanpa token; upaya hapus sebelumnya di-rollback.
- R1 **PARTIAL/FAIL**. Reset sandi dan penghapusan akun kemudian berhasil pada clone berbeda (lihat R1 follow-up); masih belum diuji penuh: unggah impor, pencarian/filter, staf, seluruh pengaturan dan CRUD pengumuman, route negatif Admin, serta matriks route × role.

## R2 — Kepala Sekolah (2026-12-08)

- Browser pada scratch clone: login gagal ditolak dan dicatat; login valid berhasil; 9 halaman Kepsek/menu HTTP 200. Filter periode aktif berfungsi (12 pilihan), tanda tangan aktif tampil, gambar kanvas/Urung dan pratinjau unggah lokal lulus tanpa mengirim perubahan.
- Tidak ada kelas menunggu pengesahan pada periode berjalan dan tidak ada periode arsip di clone. Karena itu pencarian/select-all/cancel dan persetujuan batch tidak dijalankan. Legger tidak memiliki opsi kelas/periode. Tidak ditemukan tautan maupun route PDF pratinjau pada grup Kepsek.
- Suite SQLite `RaporLifecycleWorkflowTest`: 8/8 lulus, 47 assertions, 0 skipped. Bukti Tcl `docs/bukti/tcl_aplikasi.txt` adalah hasil run lama di `msbd_scratch_e2e`, bukan run clone R2.
- R2 **PARTIAL / FAIL**. Run tambahan terdahulu pada `msbd_scratch_e2e` memakai storage clone yang tidak berpasangan. Pada rerun terisolasi, signature sintetis berhasil disimpan, dibaca ulang, dicabut, dan disimpan kembali; namun antrean persetujuan kosong dan pengesahan batch, mutasi, tanda tangan pada PDF, PDF preview, serta perubahan sandi belum diuji. Detail: `kepsek.md`; bukti terbaru: `role-smokes-rerun-20261208.txt`.

## R3 — PKS Kurikulum (2026-12-08)

- Runtime check exit 0: `DB_DATABASE` dan `current_database` sama-sama `msbd_scratch_e2e_rerun_20261208_1510`; storage path menunjuk klon. Server `/masuk` HTTP 200.
- Satu browser smoke lengkap exit **0**: login invalid ditolak, akun `demo_pks_kurikulum` berhasil, 13 halaman inti HTTP 200, filter GET kenaikan kelas PASS (2 tahun), pemilih mapel kegiatan non-akademik PASS, PDF jadwal valid (`application/pdf`, `%PDF`, 979.879 byte), dan form buka kembali rapor menampilkan minlength 10. Tiga pengulangan berikutnya gagal menunggu redirect login valid (`page.waitForURL` timeout); penyebab tidak dipastikan, jadi hasil belum stabil. Transkrip run sukses: `pks-kurikulum-browser-pass.txt`; kegagalan terakhir: `pks-kurikulum-browser-result.txt`.
- Percobaan awal gagal hanya karena probe tambahan `/akun/sandi` di luar checklist R3 memberi 404; probe itu dikeluarkan. Ini bukan temuan produk R3.
- R3 **PARTIAL**, bukan selesai: CRUD, penyimpanan jadwal dan deteksi bentrok, eksekusi kenaikan, perubahan konfigurasi/periode/nilai/PPDB, buka kembali rapor, ekspor Legger, dan CRUD pengumuman belum diuji. Screenshot dan rendering visual belum diverifikasi. Detail: `pks_kurikulum.md`.

## R4 — PKS Kesiswaan (2026-12-08)

- Runtime check mengonfirmasi `DB_DATABASE=current_database=msbd_scratch_e2e_rerun_20261208_1510` dan cloned storage. File maintenance hanya pada clone sempat memberi HTTP 503; kedua flag clone dihapus dan `/masuk` kembali HTTP 200.
- Browser route smoke exit 0: login redirect 302, dashboard, koreksi absensi, ekstrakurikuler, prestasi, mutasi, kartu, dan pengumuman HTTP 200; templat impor CSV HTTP 200. Form koreksi ada 1, siswa aktif 33, antrean mutasi dan cetak ulang masing-masing 0.
- Query pemeriksaan anggota diperbaiki dari `exists()` (`SELECT *`) menjadi pembacaan kolom `id_keanggotaan`; tidak ada grant baru. Tes PostgreSQL terarah di scratch lulus 1/1, 15 assertions, exit 0, termasuk POST dan GET read-back dengan role yang benar.
- Browser route smoke awal menyatakan row prestasi tidak tampil dan exit 1. Penelusuran membuktikan row tersimpan dan terlihat dengan role PostgreSQL; test harness mencari marker sebagai teks artikel, sedangkan marker berada pada atribut `value` input. Harness diperbaiki untuk memeriksa nilai form dan flash success, tanpa mengubah aplikasi. Rerun create/update/delete PASS dan membersihkan record uji. R4 tetap **PARTIAL / FAIL** karena upload/impor ekstrakurikuler, koreksi absensi, mutasi/kartu, pengumuman, serta visual belum diuji lengkap. Bukti run baru: `role-smokes-rerun-20261208.txt`.
- Tidak ada write/DDL ke database utama dan tidak ada perubahan `.env`/password. Satu probe read-only yang keliru menuju DB utama tercatat pada `pks_kesiswaan.md`.

## R1 follow-up — Admin pada clone scratch (2026-12-08)

- Run ulang pada `msbd_scratch_e2e_rerun_20261208_2050` dengan storage clone: login invalid ditolak; 17/17 akun demo membuka dashboard yang diharapkan (exit 0).
- Browser Admin: 11/11 halaman HTTP 200; buat/baca akun, reset sandi, login akun hasil reset ke `/wali`, dan hapus/baca ulang akun uji semuanya PASS (exit 0). Tidak ada password dicatat.
- Perbaikan membutuhkan migration baru `2026_12_29_000008`–`000011`: helper deletion menangani nulling FK tertentu, privilege UPDATE kolom FK minimal memenuhi row-lock `FOR KEY SHARE`, dan `app_owner` mendapat DELETE notifikasi untuk mendukung FK cascade. `role_admin` tetap tidak memperoleh DELETE langsung atas `pengguna`.
- Tes regresi fitur Admin **10/10 lulus, 56 assertions, 0 skipped, exit 0**. DCL berhasil diaplikasikan ulang dengan `ON_ERROR_STOP`-equivalent exception checking; katalog mengonfirmasi privilege yang dibutuhkan tetap ada, lalu browser flow kembali lulus.
- Bukti: `admin-account-cleanup-rerun-20261208.txt`. E2E sembilan role lengkap, API dan alur bisnis lintas-role tetap belum selesai; keseluruhan status tetap PARTIAL/FAIL.

## R2–R4 follow-up browser smoke — clone scratch (2026-12-08)

- Run terbaru 17 akun demo: 17/17 dashboard PASS; login invalid ditolak; exit 0.
- Kepsek: file signature demo lama tidak ada di cloned storage, sehingga smoke awal timeout. Pengujian browser menyimpan, membaca ulang, mencabut, dan menyimpan ulang signature sintetis; preview privat mengembalikan PNG valid. Smoke route setelahnya lulus. Antrean pengesahan kosong, periode arsip/opsi Legger/PDF preview tidak tersedia; skenario tersebut UNVERIFIED.
- PKS Kurikulum: 13 halaman HTTP 200, filter kenaikan PASS, pemilih kegiatan nonakademik PASS, PDF jadwal valid, form buka kembali rapor memuat batas panjang; perubahan bisnis tidak disubmit.
- PKS Kesiswaan: 7 halaman HTTP 200, template CSV valid, CRUD prestasi create/update/delete PASS dan fixture dibersihkan. Perbedaan awal hanya pada selector test harness yang mengabaikan nilai input; tidak ada bug aplikasi yang terkonfirmasi dari run tersebut.
- Detail dan batas cakupan: `role-smokes-rerun-20261208.txt`. Ini belum memenuhi E2E semua menu/form/API/alur sembilan role; keseluruhan tetap PARTIAL/FAIL.
- Smoke sidebar tambahan: **79/79 tautan pada sembilan akun role HTTP 200, 0 gagal, exit 0**. Per-role: Admin 10, Kepsek 9, PKS Kurikulum 10, PKS Kesiswaan 7, PKS Sarpras 3, TU 13, Wali Kelas 13, Guru Mapel 4, Siswa 10. Keluaran lengkap: `sidebar-route-smoke-rerun-20261208.txt`; cakupan dan batas dicatat dalam `MATRIKS_ROUTE_ROLE.md`. Ini tidak mengisi status izin negatif atau interaksi bisnis yang belum diuji.

## PKS Sarpras — workflow kondisi kelas dan pengumuman — 2026-12-08

- Sebelum browser write, preflight mengonfirmasi 13/13 koneksi aplikasi berada di `msbd_scratch_e2e_rerun_20261208_2050`; `LARAVEL_STORAGE_PATH` menunjuk ke cloned storage.
- `node --check docs/bukti/e2e/pks-sarpras-browser-workflow.cjs`: exit 0. Browser workflow final: exit 0.
- Kondisi kelas: validasi keterangan kondisi tidak valid tampil; perubahan fasilitas berhasil disimpan dan dibaca ulang; kondisi fixture dikembalikan serta nilai aslinya dibaca ulang.
- Pengumuman: sasaran kosong ditolak; pengumuman fiktif bertarget Siswa berhasil dibuat dan dibaca ulang; upaya arsip Guru Mapel menghasilkan HTTP 403; Siswa melihat pengumuman aktif; arsip melalui form UI berhasil dan pengumuman hilang dari halaman Siswa.
- Percobaan antara juga menemukan selector read-back yang hanya mengambil parent `<td>`, sementara field kondisi berada pada `<tr>`; harness diperbaiki ke leluhur baris tabel. Kegagalan-kegagalan ini berada pada harness, bukan aplikasi.
- Bukti final: `pks-sarpras-browser-workflow-rerun7-20261208.txt`; harness: `pks-sarpras-browser-workflow.cjs`. Status Sarpras tetap **PARTIAL** karena belum seluruh kontrol/visual diuji. Keseluruhan E2E tetap **PARTIAL/FAIL**.

## Siswa — smoke halaman rapor dan kartu — 2026-12-08

- Preflight mengonfirmasi 13/13 koneksi aplikasi menuju `msbd_scratch_e2e_rerun_20261208_2050` dan storage clone.
- Dua akun demo (`demo_siswa`, `demo_siswa_rapor`) membuka `/siswa/rapor` dengan HTTP 200 dan halaman menampilkan informasi rapor. Halaman `/siswa/kartu` juga HTTP 200, tetapi kedua fixture tidak memiliki kartu terbit; tautan PDF dan sisi kartu tidak tersedia sehingga hasil PDF kartu **UNVERIFIED**, bukan lulus.
- Inline Playwright smoke exit 0 untuk halaman yang diakses; tidak ada aksi tulis selain login. Bukti output: `siswa-personal-smoke-inline-20261208.txt`.
- Pengesahan/kartu oleh TU, isi rapor lengkap, QR, PDF kartu, pengujian kartu/dokumen siswa lain, dan alur publik PPDB tetap belum diuji.

## Validasi susulan P6–P8 dan siklus rapor — 2026-12-08

- Dengan pasangan database/storage clone yang benar, `PostgresP6ReportLifecycleTest.php` lulus **2/2, 267 assertion, 0 skipped, exit 0** pada `msbd_scratch_tclfinal_20261208_203726`.
- `PostgresP7FeatureTest.php` lulus **1/1, 57 assertion, 0 skipped, exit 0** pada database scratch yang sama, menggunakan storage clone.
- `PostgresP8DashboardTest.php` lulus **10/10, 497 assertion, 0 skipped, exit 0** pada `msbd_scratch_e2e_all_20261208_2025` dengan storage clone pasangannya.
- Satu run P6 sebelumnya gagal karena memakai storage clone yang tidak berpasangan; setelah menggunakan `e2e-storage-tclfinal-20261208_203726`, tes lulus. Rerun P8 pada scratch yang telah dipakai gagal karena periode kosong yang diperlukan tes telah dikonsumsi; run pada fixture scratch baru lulus.
- Rerun siklus standar pada clone baru `msbd_scratch_e2e_reportflow_standard_followup_20261208` lulus **1/1, 20 assertions, 0 skipped, exit 0** setelah migration penyelarasan periode diterapkan pada clone. Finalisasi → pengajuan → pengesahan → PDF/catatan cetak → rilis → tampilan rapor siswa berhasil untuk `sumatif_2`.
- Run lama pada `msbd_scratch_e2e_reportflow_20261208_2222` memang menggunakan `harian`/`Harian 2` dan halaman siswa mengembalikan 404; itu ketidakcocokan fixture legacy, bukan kegagalan siklus pada periode standar.
- Rerun pengisian nilai pada `msbd_scratch_e2e_grade_20261208_2210` gagal dengan SQLSTATE `P0001` karena rapor semester telah mengunci nilai; clone tersebut sudah termutasi oleh percobaan siklus rapor terdahulu.
- Bukti perintah, keluaran, dan batas: `reportflow-followup-20261208.txt`. E2E tetap **PARTIAL/FAIL**: route × role 245 route, seluruh alur R0–R9, izin negatif, API, dan checklist visual belum lengkap.

## Supplemental role integration runs — 2026-12-08

Semua run diarahkan ke database scratch. `PostgresRoleWorkflowTest.php` lulus **1/1, 397 assertions, exit 0**; mencakup menu lintas role, perubahan data siswa yang disetujui wali, catatan wali, absensi sesi, periode update, verifikasi PPDB, reset sandi, pembaruan data induk, kenaikan kelas, mutasi TU→PKS→Kepsek, notifikasi, pengaturan dokumen, pengelolaan referensi, dan penolakan route lintas role. Fixture transaksi di-rollback.

Tes tambahan pada clone standar:

| Suite | Hasil |
|---|---|
| `PostgresDraftReportPreviewTest.php` | 1/1, 12 assertions, exit 0 |
| `PostgresAssessmentImportTest.php` | 1/1, 20 assertions, exit 0 |
| `PostgresReportWorkflowTest.php` | 1/1, 6 assertions, exit 0 |
| Privasi rapor/path dokumen lintas siswa | 1/1, 13 assertions, exit 0 |
| `PostgresDemoCompleteGradesTest.php` pada clone bersih | 1/1, 9 assertions, exit 0 |
| `PostgresP8DashboardTest.php` pada fresh clone terpisah | 10/10, 501 assertions, exit 0 |

P8 mencakup dashboard role, pengiriman nilai Guru Mapel (termasuk praktikum bila penugasan memerlukannya), status pembaruan draf wali, dan akses sumber PostgreSQL. Tes privasi memastikan siswa lain tidak dapat membaca konten rapor, rekap kehadiran, foto, atau path dokumen privat. Semua hasil tersebut memperluas bukti workflow, tetapi tidak melengkapi matriks 245 route × 9 role, seluruh UI form, PPDB valid, unggah/unduh, dan checklist visual. Status E2E tetap **PARTIAL/FAIL**. Rincian perintah/keluaran ada di `reportflow-followup-20261208.txt`.

## R0/R3/R6 — PPDB valid pada scratch (2026-12-08)

- Preflight: seluruh 13 koneksi PostgreSQL diarahkan ke `msbd_scratch_e2e_demo_grades_followup_20261208`; storage clone pasangannya terverifikasi. Server lokal memakai port 8083 dan dihentikan setelah alur.
- Tanpa pengaturan target, form PPDB tidak menampilkan kelas. Operator PKS Kurikulum sintetis menyimpan 2026/2027 hanya pada clone sebagai konfigurasi uji; target ini bukan keputusan resmi sekolah. Sesudah itu, form browser menampilkan kelas dan pengujian memilih `X MIA 1`.
- Submit formulir fiktif dengan empat PDF sintetis berhasil; halaman status menampilkan **Menunggu verifikasi** dan timeline. Read-back via koneksi maintenance mengonfirmasi status `menunggu`, kelas `X MIA 1`, empat dokumen, dan file **4/4** ada di private storage clone.
- Cleanup terbatas berhasil menghapus target uji dan menonaktifkan operator. Registrasi, empat dokumen, dan akun pendaftar yang nonaktif tetap ada di clone: penghapusan parent gagal pada FK cascade dokumen dengan SQLSTATE `42501`; transaksi cleanup di-rollback, tanpa perubahan privilege atau constraint. Clone ini tidak boleh dianggap fresh.
- HTTP 404 untuk `/images/logo.png` dan `/images/sekolah.jpeg` teramati. Visual branding tidak lulus/verifikasi.
- Satu Playwright post-submit snippet mengalami `ReferenceError` saat membentuk URL, setelah browser sudah berhasil redirect; assertion lanjutan membaca status dan mengonfirmasi halaman sukses.
- Follow-up TU/siswa: seluruh 13 koneksi kembali diverifikasi pada scratch dengan override proses (tanpa mengubah `.env`). Akun TU sintetis membuka `/tu/verifikasi/2`, memilih **Terima berkas**, lalu **Sahkan & buat akun siswa**. Read-back akhir mencatat status `diterima`, kelas `X MIA 1`, akun siswa aktif, 4/4 dokumen tertaut, dan keanggotaan pada semester aktif. Reset sandi sementara melalui UI TU berhasil; login siswa mencapai `/siswa` dan dashboard menampilkan kelas serta status aktif. Sandi tidak dicatat; akun TU sementara dinonaktifkan.
- Pendaftaran, dokumen uji, dan akun siswa aktif fiktif tetap ada di clone; clone bukan fixture bersih. Matriks route, UI penuh, izin negatif, dan visual tetap belum lengkap; E2E tetap **PARTIAL/FAIL**.
- Bukti: `ppdb-valid-submit-followup-20261208.txt`.

## Suite kanonis dan build — 2026-12-08 22:58

- Percobaan awal harness exit **1** karena variabel proses `LARAVEL_STORAGE_PATH` belum menunjuk storage clone: SQLite 356/356 lulus; PostgreSQL 28/31 lulus, 3 error setup pada tes P6/P8. Scratch dihapus oleh harness.
- Setelah memberi storage clone sementara, harness fresh scratch exit **0**: SQLite **356/356, 4.080 assertions, 0 skipped**; PostgreSQL **31/31, 1.687 assertions, 0 skipped**. Semua migration, seeder, DCL, dan `Nothing to migrate` berhasil; scratch serta storage sementara dibersihkan.
- `npm run build` exit **0**; hanya peringatan opsional paket `fontaine` tidak terpasang.
- Detail hasil/perintah: `canonical-scratch-suite-final-20261208_2258.txt`. Hasil suite tidak mengubah status E2E browser: tetap **PARTIAL/FAIL**.

## Validasi terbaru setelah perbaikan middleware — 2026-12-09

- Suite kanonis pada scratch baru: SQLite **356/356 lulus, 4.080 assertion, 0 skipped**; PostgreSQL **32/32 lulus, 1.696 assertion, 0 skipped**; exit **0**. Scratch dihapus oleh harness setelah tes.
- `npm run build` exit **0**; Pint `--test` pada berkas PHP terkait, `php -l`, dan `git diff --check` lulus.
- Smoke route-role terbaru memakai inventory 245 route dan cakupan GET statis: **810 cek, 0 gagal, 15 UNVERIFIED_RESOURCE**. 15 respons tidak dihitung sebagai akses lulus; 14 konteks template impor tidak disiapkan dan PDF kartu siswa tidak tersedia karena fixture belum menerbitkan kartu.
- Hasil tersebut mengonfirmasi perbaikan nested-role middleware pada suite PostgreSQL; tidak menyelesaikan seluruh R0–R9 atau matriks izin lengkap. E2E tetap **PARTIAL/FAIL**.
- Bukti suite: `canonical-scratch-suite-final-20261209_0412.txt`; bukti smoke: `route-role-read-smoke-final2-20261208_2310.txt`.

## R6/R9 — penerbitan dan unduhan kartu pelajar (2026-12-09)

- Preflight pada `msbd_scratch_e2e_cardflow_20261209_0418` mengonfirmasi 13/13 koneksi PostgreSQL ke scratch, storage clone pasangan, serta server `/masuk` HTTP 200.
- Browser flow Playwright: **6/6 lulus, 0 gagal, exit 0**. TU mengunggah cap sintetis, menerbitkan kartu, dan menerima PDF cetak berukuran 157.286 byte dengan header `%PDF`. Halaman siswa HTTP 200 menampilkan Sisi Depan/Belakang, foto, cap, tanda tangan, dan QR. Unduhan siswa sendiri menghasilkan `application/pdf` valid; akun siswa kedua tanpa kartu menerima HTTP 404.
- Inspeksi PDF dengan Poppler: 1 halaman, teks untuk depan dan label biodata belakang, 6 objek gambar tersemat. Fungsi verifikasi untuk kartu aktif memberi `VALID`; route verifikasi publik menghasilkan HTTP 200. Audit `cetak_dokumen` memiliki dua baris siswa karena unduhan dilakukan sekali pada browser flow dan sekali lagi untuk inspeksi, masing-masing `jumlah_lembar=1`.
- Pemeriksaan awal yang mengharapkan teks QR dari `pdftotext` gagal (exit 1) karena QR tersemat sebagai gambar; bukan kegagalan PDF/aplikasi. Label sisi belakang dan gambar tersemat diperiksa ulang, sementara route dengan kode verifikasi diuji secara terpisah. Satu probe PHP juga exit 255 karena belum diberi `LARAVEL_STORAGE_PATH`, lalu lulus setelah memakai storage clone. QR image belum didekode langsung dan screenshot/alignment/responsivitas belum diperiksa.
- Percobaan awal memasukkan fixture melalui `app_owner` terkena `permission denied` pada `dokumen_siswa`; fixture kemudian dibuat lewat `pgsql_maintenance` hanya di scratch. Tidak ada privilege/grant yang ditambahkan.
- Server dihentikan; database `msbd_scratch_e2e_cardflow_20261209_0418` dihapus setelah guard prefix scratch dan verifikasi koneksi `postgres`; storage clone dan file PNG/PDF/log sementara dibersihkan. `.env`, database utama, dan storage utama tidak disentuh.
- Bukti browser: `student-card-pdf-browser-smoke-20261209.txt`; bukti PDF/QR/audit/cleanup: `student-card-pdf-inspection-20261209.txt`. Hasil terfokus ini **tidak** menutup matriks 245 route × role atau checklist R0–R9; keseluruhan tetap **PARTIAL/FAIL**.

## Resource templat impor multi-role — 2026-12-09

- Follow-up pada `msbd_scratch_e2e_route_matrix_20261208_2310` memakai storage clone pasangan; preflight 13/13 koneksi scratch PASS dan server `/masuk` HTTP 200.
- Uji berparameter memverifikasi semua 14 konteks template yang sebelumnya tidak bisa dinilai dari GET tanpa query: template nilai guru untuk enam akun dengan assignment Guru Mapel; template kepribadian dan ekskul untuk empat akun wali (termasuk Kepsek, PKS Kurikulum, dan PKS Kesiswaan). Semua menghasilkan HTTP 200, `text/csv`, header yang diharapkan, dan satu baris roster.
- Dengan buka/pulih periode melalui UI, total **16 checks, 0 gagal, exit 0**. Read-back memastikan periode 8 kembali `belum_dibuka` dan kedua tanggal input `NULL`.
- Bukti: `assessment-template-role-matrix-20261209.txt`. Ini melengkapi konteks resource pada smoke GET sebelumnya, bukan keseluruhan matriks akses. Route dinamis lainnya, API/form, izin negatif, dan alur R0–R9 masih belum lengkap.

## R9 — rapor siswa baca-saja dan PDF (2026-12-09)

- Pada scratch route-matrix dan storage clone pasangan, halaman rapor siswa tampil HTTP 200 dengan isi dan disclaimer bukan dokumen resmi. Dua periode tanpa rilis tampil disabled; tidak ada tombol/tautan PDF, cetak, atau unduh, dan field dokumen resmi yang diperiksa tidak tampil.
- Request langsung ke periode belum dirilis, PDF rapor sendiri, dan PDF milik siswa lain semuanya HTTP 404. Sebaliknya, TU mengunduh rapor resmi HTTP 200 dengan content type `application/pdf`, 112.451 byte, dan header `%PDF`.
- **9/9 checks, 0 gagal, exit 0** pada kedua eksekusi; audit scratch membaca empat cetak rapor oleh role TU, maksimum satu lembar. Rincian: `student-report-browser-smoke-20261209.txt`; skrip: `student-report-browser-smoke.cjs`.
- Server port 8087 sudah dihentikan dan port diverifikasi tidak lagi listen; scratch database/storage clone tetap tersedia untuk tahap E2E selanjutnya.
- Ini hanya menyelesaikan pemeriksaan rapor baca-saja dan batas PDF pada fixture terkait. Checklist R9 tetap belum lengkap (profil dan unggah foto siswa, visual/responsif, serta item lain masih terbuka); E2E keseluruhan tetap **PARTIAL/FAIL**.

### Profil siswa — 2026-12-09

- Guest dan role TU ditolak dari `/siswa/profil` dengan HTTP 404; siswa demo membuka halaman HTTP 200 dan melihat bagian profil, rincian data master, serta dokumen PPDB. Hasil **4 checks, 0 gagal, 1 GAP, exit 0**.
- Uji tambahan guest + seluruh 17 akun demo terhadap route profil: **18/18 PASS, exit 0**; 15 akun non-siswa HTTP 404 dan dua akun siswa HTTP 200. Ini hanya satu route, bukan matriks global.
- Halaman tidak menyediakan input/aksi unggah foto. Checklist manual memuat permintaan tersebut, tetapi SPEC tidak menetapkan alur unggah foto siswa mandiri; tidak ada upload atau perubahan database/storage. Catat sebagai gap scope/fitur, bukan PASS.
- Percobaan awal assertion mengharapkan redirect guest dan gagal karena route memberi 404; ekspektasi disesuaikan dengan perilaku hidden-denial, lalu test lulus. Bukti: `student-profile-browser-smoke-20261209.txt`; skrip: `student-profile-browser-smoke.cjs`.
- R9 dan keseluruhan E2E tetap belum lengkap.

### Privasi dokumen siswa — 2026-12-09

- Dengan satu dokumen PDF sintetis di scratch, siswa pemilik mendapat preview inline dan download HTTP 200; siswa lain mendapat 403; guest dan TU mendapat 404. Profil siswa hanya menampilkan dokumen milik akun sendiri.
- **6/6 PASS, 0 gagal, exit 0.** Cleanup memastikan baris sintetis terhapus dan file pada cloned private storage tidak tersisa. Skrip/bukti: `student-document-preview-browser-smoke.cjs` dan `student-document-preview-browser-smoke-20261209.txt`.
- Server dihentikan dan port 8087 diverifikasi tidak listen. Tidak ada data utama atau storage utama yang diubah; cakupan ini belum menutup seluruh route-role.

### Review visual/responsif rapor siswa — 2026-12-09

- Playwright memeriksa tampilan rapor di desktop 1440 px dan mobile 390 px, serta merekam screenshot desktop/mobile. Hasil **2/2 PASS, 0 gagal, exit 0**.
- Lebar dokumen tetap sama dengan viewport. Di mobile, tabel nilai menggunakan area geser horizontal (`316 px` viewport, `780 px` konten, `overflow-x: auto`); review screenshot mengonfirmasi halaman tidak meluber secara horizontal dan tabel dapat digeser.
- Skrip/keluaran: `student-report-responsive-smoke.cjs` dan `student-report-responsive-smoke-20261209.txt`; gambar: `student-report-desktop-20261209.png`, `student-report-mobile-20261209.png`.
- Cakupan ini hanya satu halaman; visual/responsif UI lain, checklist R9 lengkap, dan matriks route-role tetap belum selesai. Status keseluruhan **PARTIAL/FAIL**.

### Recheck R1 Admin tambah akun — 2026-12-09

- Uji tambah akun sintetis pada scratch route-matrix gagal: POST `/kepsek/pengguna/simpan` HTTP 500, SQLSTATE `42501` pada insert `staf`.
- Grant `role_admin` yang tercatat pada migration multi-role tidak menyertakan `staf.no_telepon`, tetapi alur aplikasi memasukkan kolom itu. Probe privilege read-only mengonfirmasi INSERT/UPDATE kolom tersebut tidak diberikan. Akun gagal tidak tersisa (read-back 0 row).
- Tidak ada perbaikan source/database yang dilakukan oleh tester. Temuan E2E-025 terbuka untuk ditangani melalui perubahan yang disetujui dan migration baru. Detail: `admin-account-browser-smoke-20261209.txt`; E2E keseluruhan tetap **PARTIAL/FAIL**.

### Review responsif profil siswa — 2026-12-09

- Halaman `/siswa/profil` diuji pada viewport desktop 1440 px dan mobile 390 px. **2/2 PASS, 0 gagal, exit 0**; lebar dokumen sesuai viewport dan seluruh bagian profil tetap tampil.
- Screenshot mengonfirmasi kartu rincian bertumpuk pada mobile tanpa overflow horizontal. Bukti skrip/output: `student-profile-responsive-smoke.cjs`, `student-profile-responsive-smoke-20261209.txt`; screenshot: `student-profile-desktop-20261209.png`, `student-profile-mobile-20261209.png`.
- Ini melengkapi review visual dua halaman R9 saja; bukan review seluruh UI atau penutupan checklist. Status keseluruhan tetap **PARTIAL/FAIL**.

### Route siswa — pemeriksaan lintas role terfokus

- Enam halaman GET siswa diuji terhadap guest dan 17 akun demo (**108/108 PASS, exit 0**). Guest dan 15 akun non-siswa menerima 404; dua akun siswa menerima 200 pada seluruh route.
- Route yang diuji: profil, konfirmasi, pengajuan-perubahan, jadwal, kehadiran, dan rapor. Bukti: `student-role-route-matrix-smoke-20261209.txt`.
- Ini hanya satu grup route, bukan matriks global. Aksi bisnis tulis tidak dijalankan; status E2E keseluruhan tetap **PARTIAL/FAIL**.

### Perbaikan dan rerun R1 Admin — 2026-12-09

- Migration baru `2026_12_29_000012_grant_admin_staff_phone_privileges` memberi `role_admin` hanya privilege INSERT dan UPDATE pada `staf.no_telepon`. Migration lama tidak diubah. Backup scratch sebelum upgrade tersimpan di `%TEMP%\msbd_scratch_e2e_route_matrix_before_admin_staff_grant_20261209.dump`.
- Regression test PostgreSQL lulus **1/1, 399 assertions, 0 skipped, exit 0**. Playwright membuat akun Tata Usaha sintetis, membaca hasilnya kembali, menghapusnya, lalu memverifikasi 0 baris tersisa: **2/2, exit 0**.
- Suite kanonis pada schema scratch baru menerapkan migration ini dalam fresh migration, lalu lulus SQLite **356/356 (4.080 assertions)** dan PostgreSQL **32/32 (1.698 assertions)**; 0 skipped, exit 0. Percobaan suite pertama tidak diberi `LARAVEL_STORAGE_PATH` dan berhenti pada tiga guard clone; rerun menggunakan cloned storage lulus seluruhnya.
- E2E-025 dan E2E-026 ditutup. Browser create/read-back, edit dengan field terisi, update/read-back nomor telepon, dan delete/read-back lulus **3/3 PASS, exit 0**; regression PostgreSQL **1/1, 399 assertions, exit 0**. `npm run build` setelah perbaikan juga exit 0. R1 tetap parsial karena alur lain belum selesai; E2E global masih **PARTIAL/FAIL**. Bukti lengkap: `admin-account-browser-smoke-postgrant-20261209.txt`.

## E2E follow-up — rerun GET statis route-role (2026-12-09)

- Preflight memverifikasi **13/13 koneksi aplikasi** ke `msbd_scratch_e2e_route_matrix_20261208_2310` dan storage clone pasangannya. Login smoke lulus invalid-login rejection dan dashboard **17/17 akun demo**, exit 0.
- Setelah memperbaiki pencatatan guest pada harness, rerun **81 route GET statis × (guest + 9 role)** menghasilkan **810 checks, 0 gagal, 15 UNVERIFIED_RESOURCE, exit 0**. Evidence berisi 810 baris terstruktur yang valid; `activeRole` guest sudah benar. Keluaran lengkap: `route-role-read-smoke-rerun-2-20261209.txt`.
- Satu percobaan sebelumnya berhenti exit 1 pada `page.waitForURL` saat login dan dicatat terpisah; penyebabnya belum dapat direproduksi setelah login smoke lulus. GET statis ini tidak menguji route dinamis, API, metode tulis, dan seluruh kontrol akses.
- Server port 8081 dihentikan dan diverifikasi tertutup. `.env`, database utama, storage utama, dan data bisnis tidak berubah. Matriks 245 route × 9 role serta alur R0–R9 tetap **PARTIAL/FAIL**.

## E2E follow-up — GET API ber-token dan wilayah dinamis (2026-12-09)

- Tujuh API GET statis diuji terhadap guest dan sembilan role demo lewat Sanctum bearer token: **77 request selama dua batch, 0 gagal, 0 UNVERIFIED, exit 0**. Ada 63 sel role-route unik dan 14 request guest (diulang di kedua batch). Sembilan token dicabut; query maintenance pada scratch mengonfirmasi 0 token tersisa.
- API publik dinamis `/api/kabupaten/1` mengembalikan HTTP 200 dan satu hasil. Bukti: `route-role-api-read-smoke-batch-1-fixed-20261209.txt`, `route-role-api-read-smoke-batch-2-20261209.txt`, dan `api-kabupaten-dynamic-smoke-20261209.txt`.
- Percobaan awal yang memakai sesi web mendapat 401 pada API yang memerlukan bearer token; percobaan token pertama mendapat 429 setelah batas lima login/menit, lalu batch dibagi. Batch awal tanpa `id_semester` mendapat 422; rerun dengan semester scratch valid lulus. Tidak ada defect aplikasi yang disimpulkan dari percobaan harness tersebut.
- Login API membuat audit login dan memperbarui `terakhir_login` pada scratch; tidak ada data bisnis yang ditambahkan. Satu query hitung token awal berjalan read-only melalui koneksi default tanpa override, lalu verifikasi berikutnya dipin eksplisit ke scratch dan memastikan 0 token. Server port 8081 ditutup; keseluruhan matriks dan workflow tetap **PARTIAL/FAIL**.

## E2E follow-up - regresi sesi role dan logout (2026-12-09)

- Tes Pest baru membuktikan logout menginvalidasi session, mengirim directive cache no-store/no-cache, dan menolak akses dashboard terlindungi sesudah logout: **12/12 tests, 2.075 assertions, exit 0**. Full `php artisan test`: **357/357 tests, 4.093 assertions, exit 0**. Pint dan `git diff --check` lulus.
- Assertion cache-control awal gagal karena mencocokkan string secara persis; respons juga memuat `private` dan framework mengubah urutan directive. Assertion diperbaiki untuk menguji directive yang diwajibkan tanpa sensitivitas urutan. Tidak ada assertion perilaku yang dihapus.
- Browser smoke multi-role/logout final lulus **10/10 checks, 0 gagal, exit 0** pada scratch dan cloned storage: login, tiga opsi role, switch/read-back, auto-selection dua role, switch kembali, logout redirect/no-store, dan 404 setelah logout. Bukti: `role-switch-logout-smoke-fresh-scratch-final-20261209_0621.txt`. Percobaan sebelumnya gagal pada ekspektasi role lama dan parsing credential oleh harness; rerun memuat dotenv dengan parser Laravel serta memastikan password cocok dengan hash akun scratch tanpa mencetak nilainya.
- R0 dan keseluruhan E2E tetap **PARTIAL/FAIL** karena alur PPDB, QR, notifikasi dan checklist lain belum selesai. Server port 8094 dihentikan dan port diverifikasi tertutup. Perubahan audit login/`terakhir_login` hanya terjadi pada scratch; tidak ada perubahan `.env`, database utama, storage utama, atau production code.

## E2E follow-up - halaman notifikasi Kepsek (2026-12-09)

- Login Kepsek dan GET `/notifikasi` pada scratch kanonis: **5/5 checks, 0 gagal, exit 0**. Satu notifikasi unread ditampilkan dengan badge yang sesuai dan aksi "Tandai semua dibaca" tersedia. Bukti: `notification-page-smoke-fresh-scratch-20261209_0621.txt`.
- Browser menekan aksi tandai semua: POST berstatus 302 dan **7/7 checks, exit 0**; GET berikutnya mengonfirmasi seluruh notifikasi dibaca dan tombol tidak lagi tersedia (**5/5, exit 0**). Satu notifikasi demo Kepsek berubah menjadi dibaca hanya pada scratch. Bukti: `notification-mark-all-browser-smoke-fresh-scratch-20261209_0621.txt`.
- Query hitung read-only dari console dengan koneksi aplikasi di luar request ditolak SQLSTATE `42501` pada tabel `notifikasi`; jalur UI terautentikasi lulus. Tidak ada perubahan privilege atau data notifikasi.
- Pada follow-up ini aksi tandai semua terverifikasi di browser. Aksi tandai satu dan badge topbar kemudian lulus pada follow-up 9/9 checks yang dicatat di atas; review screenshot dan alur bisnis R0 lainnya tetap terbuka. E2E keseluruhan tetap **PARTIAL/FAIL**.

## E2E follow-up — suite kanonis dan login pada scratch segar (2026-12-09)

- Harness resmi `scripts/run-all-tests.ps1` membangun schema checkpoint, menjalankan migration/seeder dan DCL, lalu menguji database scratch baru `msbd_scratch_e2e_finish_20261209_0621` dengan storage clone pasangannya. SQLite **356/356, 4.080 assertions, 0 skipped**; PostgreSQL **32/32, 1.698 assertions, 0 skipped**; exit 0. Bukti: `postgres-scratch-full-suite-official-20261209_0621.txt`.
- Post-check exit 0: **13/13 koneksi aplikasi** menuju scratch; **12/12 role PostgreSQL** PASS; `migrate` melaporkan `Nothing to migrate` dan migration terbaru berstatus `Ran`. Bukti: `postgres-scratch-role-migration-check-20261209_0621.txt`.
- Playwright membuka `/masuk` HTTP 200, menolak kredensial invalid, dan mengarahkan **17/17 akun demo** ke dashboard sesuai role; 18 checks, 0 gagal, exit 0. Server port 8092 dihentikan dan port diverifikasi tertutup. Bukti final: `login-smoke-fresh-scratch-final-20261209_0621.txt`.
- Rerun GET statis pada scratch yang sama menguji **81 route × (guest + 9 role) = 810 checks**, 0 gagal, 15 `UNVERIFIED_RESOURCE`, exit 0. Dua percobaan awal gagal sebelum login tersubmit; harness memakai page load penuh dan menunggu URL dashboard sebelum submit pada rerun final. Route dinamis, API, metode tulis, dan 15 resource yang perlu konteks tetap belum dihitung lulus. Bukti: `route-role-read-smoke-final-scratch-20261209_0621.txt` dan `route-role-read-smoke-final-scratch-rerun2-20261209_0621.txt`.
- Percobaan nonkanonis dilaporkan terpisah: fixture PostgreSQL lama 30/32 lulus, 2 gagal; direct fresh run tanpa DCL 19 lulus, 6 gagal dari 32. Rerun resmi dengan DCL pada scratch segar lulus penuh. Login smoke awal gagal karena path modul sementara yang salah; rerun berikutnya menemukan timing assertion invalid-login, lalu harness diperbaiki menunggu navigasi dan run final lulus tanpa melemahkan ekspektasi.
- `.env`, database utama, dan storage utama tidak berubah. Scratch beserta cloned storage dipertahankan. Status matriks 245 route × 9 role dan alur checklist R0–R9 tetap **PARTIAL/FAIL**; kelulusan suite bukan bukti E2E global selesai.
## Percobaan ulang submit PPDB (2026-12-09)

- Scratch khusus `msbd_scratch_ppdb_submit_20261209_1030` dan cloned storage pasangan dibuat; preflight **13/13 koneksi** lulus. Docker tidak tersedia (`Get-Command docker` tidak menemukan CLI); Node.js **v25.6.1** dan Playwright **1.65.2** tersedia. Server `/up` HTTP 200.
- Browser mencapai tahap pemeriksaan dengan empat file PDF fiktif dan data sintetis. Pada submit akhir, `POST /ppdb` menjawab HTTP 302 dan kembali ke `/ppdb`, bukan ke halaman status. Runner berakhir **exit 1**. Sebab validasi sisi server belum diketahui; item R0 tetap terbuka.
- Dua masalah harness ditemukan dan dikoreksi selama diagnosis: pemilihan provinsi ganda menyebabkan kota dependen kosong, dan nilai generik RT/RW melampaui batas server. Sesudah koreksi, submit masih mendapat redirect kembali; tidak ada perubahan source produksi.
- Read-back akhir scratch menunjukkan **0 pendaftaran, 0 akun siswa, 0 dokumen**; storage clone tetap 459 file dan tidak memiliki path baru dibanding baseline. Database scratch, storage clone spesifik, dan 10 log server sementara dihapus setelah memastikan tidak ada koneksi aktif; port 8096 tertutup.
- Bukti/verdict lengkap: `ppdb-submit-retry-evidence-20261209.md`; keluaran browser akhir: `ppdb-valid-submit-browser-smoke-final-20261209.txt`; runner: `ppdb-valid-submit-browser-smoke.cjs`; screenshot keadaan akhir: `ppdb-valid-submit-review-20261209.png`. Percobaan submit/TU/siswa terdahulu pada clone lain tetap ada di `ppdb-valid-submit-followup-20261208.txt` tanpa exit code runner.
- Tidak ada perubahan `.env`, database utama, storage utama, atau source aplikasi. E2E global tetap **PARTIAL/FAIL**.

## PPDB submit diagnosis dan rerun final (2026-12-09)

- Run memakai database dan cloned storage khusus `msbd_scratch_ppdb_diag_20261209_0840`; preflight seluruh **13/13 koneksi aplikasi** lulus. `/up` dan `/ppdb` memberi HTTP 200.
- Akar redirect ditemukan pada runner: helper hanya mengisi input `data-wajib`, sementara jenis kelamin adalah radio wajib tanpa atribut itu. Browser tidak mengirim `jenis_kelamin`; session validation error mengonfirmasi field yang hilang. Runner kini memilih radio fiktif `P` dan mengassert bahwa field tersebut terkirim. Tidak ada perubahan atau pelonggaran validasi aplikasi.
- Rerun browser berhasil mengirim pendaftaran fiktif, diarahkan ke `/ppdb/status`, dan menampilkan status “Menunggu verifikasi”: **17/17 checks, 0 gagal, exit 0**. Server-side read-back mengonfirmasi POST 302 ke `/ppdb/status` tanpa validation errors. Bukti: `ppdb-submit-validation-diagnostic-20261209-0846.txt`; screenshot: `ppdb-submit-status-20261209-0846.png`.
- Read-back sebelum cleanup: 2 pendaftaran total pada scratch, termasuk 1 yang baru berstatus `menunggu`. Database scratch dihapus setelah tidak ada koneksi aktif; cloned storage khusus sebanyak 13.611 file dihapus. Port 8097 dan 8098 diverifikasi tertutup.
- Screenshot sukses memperlihatkan logo publik tidak termuat; temuan branding/aset tetap terbuka. Submit ini tidak menguji verifikasi TU, login siswa pascapenerimaan, atau alur PPDB R6 penuh.
- `.env`, database utama, storage utama, dan source produksi tidak berubah. R0 submit/persistensi terfokus kini terverifikasi, tetapi checklist lain serta matriks 245 route × 9 role masih belum tuntas; E2E keseluruhan **PARTIAL/FAIL**.

## R5 follow-up — sinkronisasi kondisi kelas dan dashboard (2026-12-09)

- Run final Playwright pada `msbd_scratch_e2e_rerun_20261208_2050`: **19 checkpoint PASS, 0 gagal, exit 0**. Kapasitas diperbarui dan dibaca ulang; kelima pilihan kondisi (baik, kerusakan, penambahan fasilitas, perbaikan, kebersihan) masing-masing dibaca ulang dan dicocokkan dengan hitungan/daftar “Ruang perlu perhatian” pada dashboard; fixture kemudian dipulihkan.
- Pengumuman: validasi tanpa sasaran, pembuatan untuk role Siswa, ketersembunyian dari Guru Mapel, penolakan arsip Guru Mapel (403), aksi arsip lewat UI, dan ketidaktampakan setelah arsip pada akun Siswa semuanya lulus.
- Preflight awal dihentikan sebelum server berjalan karena koneksi maintenance menunjuk ke database utama; hanya `SELECT current_database()` berjalan. Setelah seluruh `DB_DATABASE_*` koneksi dioverride di environment proses, **13/13 koneksi** dan runtime `current_database()` mengonfirmasi scratch; cloned storage cocok. Server dihentikan dan port 8081 ditutup.
- Satu preflight perantara juga berhenti sebelum testing karena `LARAVEL_STORAGE_PATH` belum diset; tidak ada akses aplikasi atau perubahan database dari run tersebut. Rerun memasang storage clone yang benar.
- Percobaan browser awal exit 1 karena request validasi harness tidak membawa `Referer`; `finally` berhasil memulihkan kondisi kelas. Runner menambahkan `Referer` ke kedua POST validasi, tanpa mengubah validasi atau source aplikasi. Bukti percobaan dan hasil terbaru: `pks-sarpras-browser-dashboard-sync-20261209.txt`, `pks-sarpras-browser-dashboard-sync-rerun-20261209.txt`, dan `pks-sarpras-browser-dashboard-sync-rerun3-20261209.txt`.
- Dua pengumuman fiktif yang sudah diarsipkan tetap tersimpan pada scratch. Penghapusan tepat satu baris uji dicoba tetapi ditolak secara atomik karena privilege DELETE tidak tersedia pada tabel target cascade; tidak ada perubahan pada database utama. Route edit/update pengumuman tidak tersedia (E2E-027); sasaran kelas, cakupan semua kelas, review visual halaman/role lain, dan E2E global masih terbuka. Checklist tetap **10/20 entri dicentang** (hitungan entri saja); status keseluruhan **PARTIAL/FAIL**.
- Review visual halaman kondisi kelas desktop 1440×900 dan mobile 390×844 lulus **2/2 checks, 0 gagal, exit 0**. Lebar halaman cocok dengan viewport; tabel mobile 1050 px digulir di container 316 px tanpa overflow dokumen. Screenshot ditinjau. Logo umum masih menerima HTTP 404; bukti: `pks-sarpras-responsive-smoke-20261209.txt` dan dua PNG. Ini tidak menutup review dashboard/role lain.

## R1 — akses negatif Admin untuk nilai, rapor, cap, dan tanda tangan (2026-12-09)

- Preflight mengonfirmasi **13/13 koneksi PostgreSQL** dan runtime `pgsql_maintenance` menuju `msbd_scratch_e2e_rerun_20261208_2050`; server menggunakan cloned storage pasangan. `/up` dan `/masuk` HTTP 200.
- Setelah login `demo_admin`, enam GET sensitif dan lima percobaan POST/PUT berpayload kosong ditolak dengan HTTP 404: nilai, antrean/PDF/submit/rilis rapor, identitas/cap, serta manajemen/pratinjau tanda tangan. Hasil **11/11 checks, 0 gagal, 0 page error, exit 0**. Tidak ada payload perubahan valid atau DELETE.
- Runner awal gagal sebelum browser karena path Playwright salah; rerun menggunakan Playwright 1.65.2 yang telah tersedia. Server dihentikan, port 8081 tertutup, dan postflight kembali mengonfirmasi target scratch/clone.
- Bukti: `admin-sensitive-routes-smoke-20261209.txt` dan `admin-sensitive-routes-smoke.cjs`. R1 lainnya, seluruh matriks 245 × 9, dan R0–R9 tetap terbuka; E2E global **PARTIAL/FAIL**.

## R1 — impor CSV data master (2026-12-09)

- Preflight/postflight memverifikasi **13/13 koneksi PostgreSQL** dan runtime `pgsql_maintenance` menuju `msbd_scratch_e2e_rerun_20261208_2050`; aplikasi memakai cloned storage pasangan. `/up` dan `/masuk` HTTP 200.
- Playwright: login Admin dan unduh templat guru lulus. Header aktual `NIP,Nama,Email,Telepon,Rumpun`.
- Uji final terdiri dari **8 checks: 3 PASS, 5 FAIL, 0 skipped, exit 1**. Header invalid mendapat 302 kembali ke form, tetapi pesan yang diharapkan tidak tampak dalam 5 detik. Preview CSV campuran mendapat 500; pembatalan/rollback dan valid apply tidak tercapai. CSV valid kembali ke form tanpa batch.
- Log Laravel menunjukkan SQLSTATE `23514`: `impor_batch_konteks_check` mensyaratkan JSON object, sedangkan master import meneruskan array kosong `[]` yang di-encode sebagai JSON array. Ini blocker source pada pratinjau impor; tidak ada perbaikan production source dilakukan oleh tester.
- Read-back setelah run: **0 batch Admin master** dan **0 guru uji**. Tidak ada data bisnis impor tertinggal. Server dihentikan, port 8081 tertutup, 13 koneksi tetap menuju scratch/clone.
- Focused Admin master-import smoke kini **8/8 PASS, exit 0**, dengan feature tests 18/18 dan PostgreSQL integration 1/1. Bukti: `admin-master-import-browser-smoke-20261209-rerun.txt`. R1 tetap belum dicentang karena alur R1 lain belum lengkap; matriks 245 × 9 dan R0–R9 masih belum selesai. E2E global **PARTIAL/FAIL**.

## R1 — pencarian pengguna/staf dan reset sandi (2026-12-09)

- Playwright pencarian pengguna/staf: **12/12 checks, 0 gagal, exit 0** pada scratch kanonis. Cakupan termasuk filter username/peran/nama/jabatan/NIP, reset filter, input berpetik, dan page errors.
- Playwright reset sandi: **6/6 checks, 0 gagal, exit 0**. Akun Tata Usaha sintetis berhasil dibuat, muncul pada daftar reset, sandi sementara sekali tampil dengan `Cache-Control: no-store`, dapat dipakai login ke `/tu`, lalu akun dihapus melalui UI dan hasil pencarian memastikan 0 baris.
- Sandi sementara tidak disimpan dalam evidence. Preflight/postflight membuktikan 13/13 koneksi menuju `msbd_scratch_e2e_final_20261209_1500`; tidak ada akun reset tersisa. Server dihentikan dan port 8081 tertutup.
- Run pada scratch lama sebelum migration `2026_12_29_000012` menghasilkan HTTP 500/SQLSTATE `42501` pada `staf`; read-back 0 akun sintetis. Run di fresh scratch kanonis dengan migration `Ran` lulus. Satu percobaan fresh dengan path cloned storage yang tidak tersedia gagal sebelum login dan tidak dihitung sebagai alur aplikasi.
- Evidence: `admin-search-staff-browser-smoke-20261209-rerun.txt` dan `admin-reset-password-browser-smoke-20261209.txt`. R1, checklist R0–R9, dan matriks route-role tetap **PARTIAL/FAIL**.
- Follow-up log/audit/pengaturan/referensi/pengumuman: path aktual log/audit diverifikasi (`/kepsek/log-login`, `/kepsek/audit`). Smoke terbaru memakai login langsung melalui form browser dan lulus **14/14 checks, 0 gagal/skipped, exit 0**. Cakupan termasuk dashboard, log/filter, quoted-search, audit, pengaturan, tab referensi, CRUD agama sintetis melalui UI dengan read-back, pengumuman read-only, dan page errors. Beberapa run awal gagal akibat selector form pencarian serta wait event login yang tidak cocok; runner diperbaiki mengikuti pola login browser yang sudah terbukti dan rerun lulus. Bukti: `admin-log-announcement-browser-smoke-20261209.txt`. 13/13 koneksi tetap menuju scratch, query memastikan 0 baris uji tersisa, dan port 8081 tertutup. R1/global tetap **PARTIAL/FAIL** karena kontrol Admin lain, alur R0–R9, dan matriks route-role belum tuntas.

## Rerun kanonis V2 dan browser fresh scratch (2026-12-09 17:03)

- Database fresh `msbd_scratch_e2e_v2_20261209_170307` dibangun ulang dengan checkpoint, migration, seeder, dan DCL; migration status `Nothing to migrate`.
- SQLite **358/358 lulus, 4.097 assertion, 0 skipped, exit 0**. Integrasi PostgreSQL **32/32 lulus, 1.762 assertion, 0 skipped, exit 0**.
- `npm run build` lulus 324 modul, exit 0.
- Browser login lulus **17/17 akun demo**, login invalid ditolak. Smoke GET statis lulus **810 cek, 0 gagal, 15 UNVERIFIED_RESOURCE, exit 0**.
- Kedua scratch V2 yang dibuat pada rerun dibersihkan. Database/storage utama tidak menerima operasi tulis oleh smoke ini.
- Recheck database utama tetap READ-ONLY dari koneksi aplikasi, tetapi nilai saat ini berbeda dari snapshot E0 untuk beberapa tabel dan ledger migration. Hal ini tidak boleh ditulis sebagai bukti “database utama tidak berubah” tanpa membandingkan riwayat perubahan yang mendahului sesi ini.
- Bukti: `canonical-e2e-v2-20261209.txt`, `login-smoke-v2-fresh-scratch-20261209.txt`, `route-role-read-smoke-v2-fresh-scratch-20261209.txt`, `main-v2-readonly-check.txt`.
- Status global tetap **PARTIAL/FAIL**; checklist R0–R9, route-role penuh, write API/form, konkurensi, dan visual belum selesai.

## R6/R9 kartu pelajar — rerun final 2026-12-09

- Scratch kartu fresh dibangun dan suite kanonis lulus.
- Fresh clone semula tidak memiliki berkas tanda tangan Kepala Sekolah pada path yang dirujuk database; file PNG sintetis ditempatkan pada clone storage yang tepat untuk rerun.
- Pas foto aktif sintetis ditambahkan ke scratch.
- Browser lulus 5/5: kartu aktif tersedia, tampilan dua sisi memuat foto/stempel/tanda tangan/QR, PDF siswa sendiri HTTP 200 dengan `%PDF`, kartu siswa lain ditolak 404.
- Scratch dan file sintetis clone dibersihkan; port 8086 ditutup.
- Bukti: `student-card-v2-final-evidence-20261209.txt`, `student-card-v2-photo-final-20261209.txt`, `student-card-v2-active-final-20261209.txt`.

## Rerun final route/API/SQL — 2026-12-09

- Fresh canonical suite: SQLite 358/358 dan PostgreSQL 32/32, 0 skipped, exit 0.
- Expanded web GET matrix: 1089 checks, 52 resource-ID UNVERIFIED, 0 failures, exit 0.
- API GET matrix: batch 40 + 32 + 24 = 96 role checks, 0 failures, 0 unverified.
- SQL-injection browser smoke untuk tiga pencarian: 3/3 PASS.
- Laravel Pint, `npm run build`, node syntax checks, dan `git diff --check` lulus.
- Bukti: `final-e2e-completion-20261209.txt`, `route-role-dynamic-matrix-final-20261209.txt`, `api-matrix-batch1-20261209.txt`, `api-matrix-cooldown1-20261209.txt`, `api-matrix-cooldown2-20261209.txt`, `sql-injection-three-input-browser-smoke-20261209.txt`.
