# Matriks Route × Role — Status Belum Lengkap

Inventaris `php artisan route:list --json` menghasilkan **245 route** dan disimpan pada [`routes.json`](./routes.json).

## Rerun GET statis — 2026-12-09

Rerun terbaru `route-role-read-smoke.cjs` menguji **81 route GET statis** untuk sembilan akun role dan tamu: **810 cek, 0 gagal, 15 UNVERIFIED_RESOURCE, exit 0**. Hasilnya diparse ulang: 810 record valid, tidak ada field log yang hilang, dan seluruh baris guest mencatat `activeRole=guest`. Bukti terbaru: [`route-role-read-smoke-rerun-2-20261209.txt`](./route-role-read-smoke-rerun-2-20261209.txt). Rerun terdahulu berada di [`route-role-read-smoke-final2-20261208_2310.txt`](./route-role-read-smoke-final2-20261208_2310.txt).

Run tambahan pada scratch kanonis `msbd_scratch_e2e_finish_20261209_0621` mengulangi cakupan sama: **810 checks, 0 gagal, 15 UNVERIFIED_RESOURCE, exit 0**. Dua percobaan awal berhenti di tahap login; harness kini menunggu page load penuh dan memasang waiter dashboard sebelum submit. Bukti percobaan dan rerun final: [`route-role-read-smoke-final-scratch-20261209_0621.txt`](./route-role-read-smoke-final-scratch-20261209_0621.txt) dan [`route-role-read-smoke-final-scratch-rerun2-20261209_0621.txt`](./route-role-read-smoke-final-scratch-rerun2-20261209_0621.txt).

Perbaikan harness mengisi argumen `resultRow()` guest yang sebelumnya bergeser sehingga kolom `activeRole`/`result` salah posisi. Satu percobaan sebelum rerun final berhenti exit 1 pada `page.waitForURL` saat login; login smoke terpisah membuktikan **17/17 akun demo** membuka dashboard (0 gagal, exit 0), kemudian rerun penuh berhasil. Keluaran percobaan tersebut disimpan di [`route-role-read-smoke-rerun-20261209.txt`](./route-role-read-smoke-rerun-20261209.txt); penyebab timeout belum dapat direproduksi.

Sebanyak **15 hasil UNVERIFIED_RESOURCE** tidak dihitung sebagai lulus: route templat impor memerlukan konteks kelas/semester/penugasan, sedangkan `/siswa/kartu/pdf` memerlukan kartu aktif yang belum ada di fixture. Skrip mengecualikan route dinamis, API, dan operasi tulis. Karena itu hasil ini hanya smoke GET statis, bukan matriks otorisasi lengkap 245 route × 9 role.

### GET API ber-token dan route wilayah — 2026-12-09

Tujuh API GET statis diuji untuk guest dan sembilan role demo menggunakan `/api/login` + bearer token, lalu token dicabut melalui `/api/logout`: **63 cek role-route unik dan 14 request guest (guest diulang per batch), total 77 request, 0 gagal, 0 UNVERIFIED, exit 0**. Sembilan token dibuat dan dicabut; query scratch setelah tes memastikan 0 token tertinggal. Output batch: [`route-role-api-read-smoke-batch-1-fixed-20261209.txt`](./route-role-api-read-smoke-batch-1-fixed-20261209.txt) dan [`route-role-api-read-smoke-batch-2-20261209.txt`](./route-role-api-read-smoke-batch-2-20261209.txt).

Route API publik berparameter `/api/kabupaten/1` juga memberi HTTP 200 dengan satu hasil pada scratch; bukti: [`api-kabupaten-dynamic-smoke-20261209.txt`](./api-kabupaten-dynamic-smoke-20261209.txt). Route dinamis lainnya, API tulis, dan seluruh pasangan izin tetap belum diuji. Percobaan sebelumnya berbasis sesi web mendapat 401 karena API menggunakan Sanctum bearer token; percobaan pertama tanpa `id_semester` mendapat 422 dan rerun dengan parameter valid lulus. Login dibatasi lima per menit, sehingga role dibagi dua batch.

### Follow-up konteks resource — 2026-12-09

Empat belas konteks template impor yang sebelumnya berstatus `UNVERIFIED_RESOURCE` telah diuji dengan query assignment/kelas/semester yang benar untuk akun-akun demo multi-role. Semua route menghasilkan CSV HTTP 200 dengan header yang diharapkan dan satu baris roster; periode scratch dipulihkan ke keadaan awal. `/siswa/kartu/pdf` kemudian diuji pada flow kartu terpisah: siswa dengan kartu aktif mengunduh PDF 200, dan siswa kedua tanpa kartu mendapat 404. Bukti: [`assessment-template-role-matrix-20261209.txt`](./assessment-template-role-matrix-20261209.txt), [`student-card-pdf-browser-smoke-20261209.txt`](./student-card-pdf-browser-smoke-20261209.txt), dan [`student-card-pdf-inspection-20261209.txt`](./student-card-pdf-inspection-20261209.txt).

Dengan demikian 15 resource gap pada output statis lama memiliki follow-up kontekstual, tetapi sel route × role lain yang belum diuji tetap **UNVERIFIED**. Hasil ini tidak menyatakan matriks 245 × 9 lengkap.

### Follow-up rapor siswa — 2026-12-09

Playwright memeriksa tampilan rapor siswa serta batas akses: halaman hanya-baca HTTP 200, periode belum dirilis disabled dan direct request 404, tidak ada aksi/tautan cetak atau unduh, dan request PDF rapor sendiri maupun siswa lain mendapat 404. Akun TU menerima PDF resmi valid (HTTP 200, `%PDF`). Hasil **9/9, exit 0** pada scratch; bukti dan skrip: [`student-report-browser-smoke-20261209.txt`](./student-report-browser-smoke-20261209.txt) dan [`student-report-browser-smoke.cjs`](./student-report-browser-smoke.cjs). Ini hanya mengisi alur rapor terkait, bukan matriks semua route-role atau checklist R9 lengkap.

Follow-up profil siswa menunjukkan `/siswa/profil` memberi HTTP 404 kepada guest dan role TU, serta HTTP 200 kepada siswa. Halaman tidak mempunyai kontrol unggah foto; hasil **4 checks, 0 gagal, 1 GAP, exit 0**. Rincian: [`student-profile-browser-smoke-20261209.txt`](./student-profile-browser-smoke-20261209.txt). Temuan ini tidak melengkapi seluruh role untuk route tersebut dan bukan hasil matriks route-role lengkap.

Uji langsung satu route `/siswa/profil` terhadap guest dan 17 akun demo menghasilkan **18/18 respons sesuai harapan** (15 akun non-siswa 404, dua akun siswa 200). Bukti: [`student-profile-route-role-smoke-20261209.txt`](./student-profile-route-role-smoke-20261209.txt). Cakupan satu route ini tetap tidak menutup matriks 245 route × 9 role.

Pada route privat `/siswa/dokumen/{id}/preview`, fixture PDF sintetis membuktikan pemilik dapat preview/download (200), siswa lain ditolak (403), serta guest/TU ditolak (404), **6/6 PASS**. Fixture dibersihkan. Bukti: [`student-document-preview-browser-smoke-20261209.txt`](./student-document-preview-browser-smoke-20261209.txt). Ini hanya satu resource berparameter dan tidak melengkapi matriks global.

Pemeriksaan HTTP terdokumentasi mencakup login/dashboard dan smoke GET untuk tautan sidebar yang ditemukan pada sembilan akun demo. Playwright headless menguji penolakan login tidak valid, 17/17 akun menuju dashboard yang diharapkan, serta 79/79 tautan sidebar HTTP 200 (0 gagal, exit 0; bukti terkait ditautkan di bawah). Ini **bukan** hasil matriks izin lengkap route × 9 role.

Belum ada hasil izin/403/404/redirect per route dan per role yang cukup untuk mengisi sel secara faktual. Matriks lengkap harus dilanjutkan dengan menurunkan harapan dari `docs/MATRIKS_HAK_AKSES.md` dan SPEC 3.4; sel yang belum diuji tidak boleh dianggap lulus.

## Smoke terbaru — tautan sidebar pada sembilan akun role

Run `node docs/bukti/e2e/menu-route-smoke.cjs` pada server `127.0.0.1:8081` yang diarahkan ke `msbd_scratch_e2e_rerun_20261208_2050` dan cloned storage menghasilkan **79 tautan sidebar diperiksa, 79 HTTP 200, 0 gagal, exit 0**. Rincian per role:

| Akun demo | Route sidebar diperiksa | Hasil |
|---|---:|---|
| Admin | 10 | 10/10 HTTP 200 |
| Kepala Sekolah | 9 | 9/9 HTTP 200 |
| PKS Kurikulum | 10 | 10/10 HTTP 200 |
| PKS Kesiswaan | 7 | 7/7 HTTP 200 |
| PKS Sarpras | 3 | 3/3 HTTP 200 |
| Tata Usaha | 13 | 13/13 HTTP 200 |
| Wali Kelas | 13 | 13/13 HTTP 200 |
| Guru Mapel | 4 | 4/4 HTTP 200 |
| Siswa | 10 | 10/10 HTTP 200 |
| **Total** | **79** | **79 lulus; 0 gagal** |

Bukti keluaran persis: [`sidebar-route-smoke-rerun-20261208.txt`](./sidebar-route-smoke-rerun-20261208.txt). Pemeriksaan ini hanya membuka tautan sidebar yang ditemukan untuk tiap akun; tidak memverifikasi POST/PUT/DELETE, route tersembunyi/tidak tertaut, izin negatif, API, atau interaksi form. Status matriks izin lengkap tetap **belum diverifikasi**.

## Bukti integrasi role tambahan

Pada clone PostgreSQL standar, `PostgresRoleWorkflowTest.php` lulus **1/1, 397 assertions, exit 0** dan memverifikasi sejumlah halaman/menu serta workflow lintas siswa, wali, TU, PKS Kurikulum, PKS Kesiswaan, dan Kepsek; fixture transaksi di-rollback. `PostgresP8DashboardTest.php` lulus **10/10, 501 assertions, exit 0** pada clone migrasi baru, mencakup dashboard role, submit nilai Guru Mapel, dan sumber PostgreSQL terotorisasi. Tes privasi laporan lintas siswa lulus **1/1, 13 assertions**.

Tes tersebut memperluas bukti workflow/API dan kontrol akses, tetapi tidak mengisi matriks semua **245 route × 9 role**. Sel izin yang belum diuji tetap **UNVERIFIED**; daftar visual dan interaksi form lengkap tetap ada di [`CHECKLIST_MANUAL.md`](./CHECKLIST_MANUAL.md).

Satu alur browser tambahan telah submit formulir PPDB fiktif pada scratch setelah operator uji memilih target sementara. Status menunggu verifikasi dan empat file dibaca kembali dari PostgreSQL/storage clone. Ini tidak mengisi sel izin per route/role atau menyatakan target itu resmi; bukti dan batas cleanup ada di [`ppdb-valid-submit-followup-20261208.txt`](./ppdb-valid-submit-followup-20261208.txt).

Review screenshot responsif untuk halaman rapor siswa mencakup viewport desktop 1440 px dan mobile 390 px. **2/2 PASS, exit 0**; lebar dokumen sesuai viewport, sedangkan tabel nilai mobile berada dalam scroller horizontal. Bukti: [`student-report-responsive-smoke-20261209.txt`](./student-report-responsive-smoke-20261209.txt), [`student-report-desktop-20261209.png`](./student-report-desktop-20261209.png), [`student-report-mobile-20261209.png`](./student-report-mobile-20261209.png). Cakupan visual ini tidak melengkapi seluruh matriks route-role atau review UI lainnya.

Halaman profil siswa kemudian diperiksa pada ukuran desktop dan mobile. **2/2 PASS, exit 0**; bagian profil tetap terlihat, konten bertumpuk vertikal pada mobile, dan lebar dokumen tidak melewati viewport. Bukti: [`student-profile-responsive-smoke-20261209.txt`](./student-profile-responsive-smoke-20261209.txt), [`student-profile-desktop-20261209.png`](./student-profile-desktop-20261209.png), [`student-profile-mobile-20261209.png`](./student-profile-mobile-20261209.png). Ini hanya review visual halaman profil dan tidak mengisi matriks izin global.

Pemeriksaan route siswa diperluas menjadi enam halaman GET terhadap guest dan 17 akun demo: **108/108 PASS, exit 0**. Guest dan 15 non-siswa menerima 404, sedangkan dua siswa menerima 200 untuk `/siswa/profil`, `/siswa/konfirmasi`, `/siswa/pengajuan-perubahan`, `/siswa/jadwal`, `/siswa/kehadiran`, dan `/siswa/rapor`. Bukti: [`student-role-route-matrix-smoke-20261209.txt`](./student-role-route-matrix-smoke-20261209.txt). Ini hanya grup route siswa dan tidak melengkapi matriks 245 × 9.

## Subset akses negatif Admin — 2026-12-09

Playwright login `demo_admin` memeriksa 6 route baca dan 5 operasi POST/PUT dengan payload JSON kosong serta CSRF valid: input nilai, antrean/PDF rapor, ajukan/rilis rapor, identitas/cap, dan tanda tangan/pratinjaunya. Seluruh **11/11 request ditolak dengan HTTP 404**, exit 0. Payload kosong dipakai agar tes tidak mengubah data jika validasi mencapai controller; tidak ada DELETE atau perubahan valid yang dicoba. Bukti keluaran: [`admin-sensitive-routes-smoke-20261209.txt`](./admin-sensitive-routes-smoke-20261209.txt). Hasil ini mencakup satu akun Admin dan 11 operasi saja; semua sel lain tetap UNVERIFIED dan matriks 245 × 9 tetap belum lengkap.

## Final route/API matrix rerun — 2026-12-09

- Route inventory refreshed: 245 route total; 161 static, 84 dynamic, 245 route × 9 role coverage requires every method/fixture.
- Web GET rerun: 109 route (static + parameterized) × 9 role = 1089 checks, 52 resource-ID UNVERIFIED, 0 failures, exit 0.
- API GET rerun: 96 role checks across two static/dynamic batch sets, 0 failures, 0 unverified, exit 0.
- Public verification routes rerun with a real report code and a synthetic missing-card code; both returned the expected public HTTP 200 behavior.
- SQL-injection smoke: 3/3 search inputs passed.
- The GET matrix is the largest automated matrix evidence so far, but POST/PUT/PATCH/DELETE route coverage is still represented by suites and targeted browser runs, not by 245×9 write cells.
