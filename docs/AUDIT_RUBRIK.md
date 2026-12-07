# Audit Kesesuaian dengan Rubrik Dosen

**Ruang lingkup:** audit read-only; seluruh eksekusi database memakai `msbd_scratch_rubrikaudit_20260612`. Database utama hanya dibaca katalog dalam transaksi `READ ONLY`. Tidak ada source, skema, `.env`, atau data database utama yang diubah. Output perintah tersimpan di [`bukti/`](./bukti/).

Status hanya memakai **TERPENUHI**, **SEBAGIAN**, atau **BELUM**. Area yang tidak dijalankan secara langsung ditulis **TIDAK TERVERIFIKASI**; keberadaan kode atau klaim dokumentasi saja bukan bukti hasil runtime. Tidak dibuat skor total.

> Catatan versi: temuan utama di bawah mencerminkan audit bertanggal 2026-12-06. Addendum “Pemutakhiran 2026-12-08” mencatat pemeriksaan tambahan sejak itu dan menggantikan hanya status uji yang disebut eksplisit; temuan lain tetap historis/terbuka.

## Ringkasan sepuluh aspek

| Aspek | Bobot | CPMK | Status | Bukti utama | Celah / tindakan berikutnya | Usaha |
|---|---:|---|---|---|---|---|
| Analisis masalah dan kebutuhan | 10% | CPMK083 | SEBAGIAN | `SPEC_ROMBAK_V3.md`; `ASUMSI_DAN_KONFIRMASI.md`; [`18-docs-security-transaction-search.txt`](./bukti/18-docs-security-transaction-search.txt) | Tujuan dan kebutuhan peran ada di spesifikasi; laporan `.docx` lama berada di luar repo dan rumusan masalahnya **TIDAK TERVERIFIKASI**. Minta pengguna/dosen memeriksa kesesuaian narasi masalah. | Sedang |
| Perancangan basis data | 10% | CPMK083 | SEBAGIAN | [`11-schema-documentation-comparison.txt`](./bukti/11-schema-documentation-comparison.txt); [`01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt) | ERD, kamus, dan database sama-sama 90 tabel/694 kolom; kesamaan hitungan tidak membuktikan semua relasi/normalisasi benar. `rapor.rata_rata` dan `rapor.peringkat` serta view terkait masih ada dan perlu dibandingkan dengan spec. | Sedang |
| Implementasi SQL dan pemrograman database | 16% | CPMK063 | SEBAGIAN | [`01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt); [`03-routine-execution-scratch.txt`](./bukti/03-routine-execution-scratch.txt); [`15-sql-and-test-source-search.txt`](./bukti/15-sql-and-test-source-search.txt) | Ada tabel, view, trigger, function, procedure, CTE, JOIN, window function dan PL/pgSQL. Uji pemanggilan 71 routine dengan argumen NULL menghasilkan 32 `OK` dan 39 error prasyarat/konteks/trigger; ini bukan uji end-to-end setiap alur dengan fixture valid. | Tinggi |
| Optimasi dan transaksi | 7% | CPMK063 | SEBAGIAN | [`17-benchmark-p9-script-scratch.txt`](./bukti/17-benchmark-p9-script-scratch.txt); [`09-deadlock-two-session.txt`](./bukti/09-deadlock-two-session.txt); [`05-backup-restore-scratch.txt`](./bukti/05-backup-restore-scratch.txt) | Benchmark dijalankan ulang pada fixture P9 parsial, bukan dataset historis setara. Deadlock dua sesi dan restore scratch berhasil; race finalisasi/input, dua pengesahan, kartu, rollback impor tidak dijalankan ulang pada audit ini. PITR/WAL archiving tidak aktif. | Tinggi |
| Keamanan dan kontrol basis data | 7% | CPMK063 | SEBAGIAN | [`01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt); [`10-security-role-checks-scratch.txt`](./bukti/10-security-role-checks-scratch.txt); [`28-secdef-sql-reference-and-extra-catalog-scratch.txt`](./bukti/28-secdef-sql-reference-and-extra-catalog-scratch.txt) | Scratch memiliki 9 role, 24 tabel RLS, 76 policy; tidak ada role `BYPASSRLS`. Namun seluruh tabel RLS dimiliki `app_owner`, tidak ada yang FORCE RLS, dan semua 53 SECURITY DEFINER berjalan sebagai `app_owner`; 51 search_path tidak memuat `pg_temp`, serta 11 routine yang menyentuh tabel RLS tidak memiliki marker pemeriksaan konteks. UPDATE/DELETE log ditolak; injection dan akses HTTP file privat **TIDAK TERVERIFIKASI**. DB utama juga memiliki `btree_gist`. | Tinggi |
| Teknologi basis data lanjutan | 6% | CPMK091 | SEBAGIAN | [`01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt); [`02-main-catalog-readonly.txt`](./bukti/02-main-catalog-readonly.txt); [`14-main-extension-residue.txt`](./bukti/14-main-extension-residue.txt) | Scratch memakai 10 kolom JSONB dan 1 materialized view; tidak ada tsvector, partisi, atau replikasi. Ini menunjukkan penggunaan fitur PostgreSQL, tetapi belum menunjukkan distribusi/NoSQL/Big Data; pemenuhan indikator lanjutan terbatas. | Sedang |
| Pengembangan aplikasi | 14% | CPMK091 | SEBAGIAN | [`00-harness-pg-scratch-tests.txt`](./bukti/00-harness-pg-scratch-tests.txt); [`33-source-call-map.txt`](./bukti/33-source-call-map.txt); [`35-schedule-approval-source-map.txt`](./bukti/35-schedule-approval-source-map.txt); `tests/Integration/PostgresP8DashboardTest.php`; `tests/Integration/PostgresP6ReportLifecycleTest.php` | Tes mencakup dashboard 9 role melalui session fixture; 17 akun demo ada. Smoke login nyata seluruh akun dan semua GET utama **TIDAK TERVERIFIKASI**. Spec menetapkan pengesahan jadwal oleh Kepsek, tetapi tidak ditemukan alur approval; simpan jadwal langsung dilakukan PKS Kurikulum. | Tinggi |
| Pengujian dan evaluasi | 10% | CPMK091 | SEBAGIAN | [`00-harness-pg-scratch-tests.txt`](./bukti/00-harness-pg-scratch-tests.txt); [`17-benchmark-p9-script-scratch.txt`](./bukti/17-benchmark-p9-script-scratch.txt); [`10-security-role-checks-scratch.txt`](./bukti/10-security-role-checks-scratch.txt) | Suite yang dijalankan: SQLite 284 lulus/0 gagal/0 skipped; PostgreSQL 8 lulus/0 gagal/0 skipped. Peringatan Pest SQLite tercatat. Uji browser semua role, injection, file privat, dan benchmark pada data setara belum lengkap. | Tinggi |
| Dokumentasi dan presentasi | 10% | CPMK051 | SEBAGIAN | [`18-docs-security-transaction-search.txt`](./bukti/18-docs-security-transaction-search.txt); dokumen di `docs/` | Deliverable inti §12 tersedia; audit ini menambahkan laporan audit, daftar pembaruan laporan, dan skrip demo. Ada klaim ekstensi yang bertentangan dengan katalog DB utama; laporan `.docx` lama dan tangkapan layar aktual perlu diperiksa/diperbarui manual. | Sedang |
| Kolaborasi dan kepemimpinan tim | 10% | CPMK051 | SEBAGIAN | [`04-git-collaboration-stats.txt`](./bukti/04-git-collaboration-stats.txt) | `git shortlog`: 29 dari 37 commit oleh satu akun (78,4%); ada 3 penulis lain. Statistik Git tidak membuktikan pembagian kerja, koordinasi, atau kontribusi nyata. Bukti papan tugas/notulen/PR perlu dilampirkan anggota. | Sedang |

## Metode dan batas audit

- Inventaris utama dibuat dengan `psql` pada database scratch hasil harness; katalog database utama hanya diperiksa dalam `BEGIN READ ONLY ... ROLLBACK`.
- Perintah, hasil, dan exit code tersimpan pada berkas `bukti/*.txt` yang ditautkan pada tiap temuan.
- Data P9 sintetis pada scratch tidak lengkap: 60 kelas, 2.000 siswa, 80 guru, 77.280 sesi dan 2.576.000 detail absensi, tetapi 0 penilaian dan 0 rapor sintetis. Seeder berhenti ketika trigger menolak tanggal 2026-12-07 sebagai tanggal mendatang menurut `CURRENT_DATE` database (2026-12-06). Tidak ada perubahan pada seeder dalam audit read-only.
- Hasil seed sebagian tidak diperlakukan sebagai data sekolah maupun sebagai benchmark yang setara dengan ukuran di `OPTIMASI.md`.

## Inventaris database scratch

| Objek/metrik | Hasil yang diamati |
|---|---:|
| Tabel publik / view / materialized view | 90 / 19 / 1 |
| Function / procedure / trigger non-internal | 56 / 15 / 69 |
| Index B-tree / GiST / GIN | 307 / 3 / 0 |
| Index parsial / komposit | 16 / 67 |
| Constraint PK / FK / UNIQUE / CHECK / EXCLUDE | 90 / 137 / 72 / 105 / 3 |
| Constraint NOT NULL | 418 |
| Tabel tanpa primary key / FK tanpa indeks (heuristik katalog) | 0 / 0 |
| Tabel RLS / policy | 24 / 76 |
| Role aplikasi / permission / assignment permission-role | 9 / 64 / 101 |
| Role `BYPASSRLS` | 0 |
| Kolom JSONB / tsvector / tabel partisi | 10 / 0 / 0 |
| Extension pada scratch | `plpgsql` |

Inventaris rinci index, constraint, grant per role/per kolom, role membership, policy, trigger, signature routine, dan tipe kolom ada di [`01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt). Database utama memiliki 90 tabel, 19 view, 1 materialized view, 283 routine public (268 function, 15 procedure), dan extension `btree_gist`; katalog utama dibaca read-only. Terdapat 211 signature routine tambahan yang cocok dengan keluarga `btree_gist` pada database utama dibanding schema fresh. Lihat [`02-main-catalog-readonly.txt`](./bukti/02-main-catalog-readonly.txt), [`13-main-vs-fresh-routines.txt`](./bukti/13-main-vs-fresh-routines.txt), dan [`14-main-extension-residue.txt`](./bukti/14-main-extension-residue.txt).

### Function dan procedure: makna uji eksekusi

Semua 71 routine dicoba di scratch dalam transaksi yang di-rollback, menggunakan argumen NULL bertipe sesuai signature. Hasil lengkap per routine berada di [`03-routine-execution-scratch.txt`](./bukti/03-routine-execution-scratch.txt). `OK` hanya berarti pemanggilan contoh tersebut tidak melempar error; `ERROR` sebagian besar adalah guard yang menolak konteks/fixture kosong atau function trigger yang memang tidak dapat dipanggil langsung. Ini bukan bukti alur bisnis gagal atau berhasil tanpa fixture valid.

| Alur/routine | Caller yang ditemukan | Tes/hasil nyata pada audit |
|---|---|---|
| `sp_generate_rapor`, `sp_finalisasi_rapor` | `RaporLifecycleService`; overload legacy finalisasi juga dipanggil `Wali\AksiFormController` | Panggilan NULL menghasilkan guard. P6 menguji report demo yang sudah dirilis/verifikasi, bukan seluruh transisi lifecycle; probe valid tambahan dicatat di bagian audit routine dan [`27-principal-routine-execution-scratch.txt`](./bukti/27-principal-routine-execution-scratch.txt). |
| `sp_ajukan_rapor`, `sp_sahkan_rapor`, `sp_rilis_rapor`, `sp_buka_kembali_rapor` | `RaporLifecycleService` | Panggilan NULL ditolak karena state/aktor tidak tersedia. Tes P6 memverifikasi report demo yang sudah dirilis/verifikasi, bukan seluruh transisi lifecycle; konkurensi dua pengesahan tidak dijalankan ulang dalam audit ini. |
| `sp_buat_periode_standar`, `sp_terapkan_koreksi_nilai` | `Kurikulum\PenilaianController` | Panggilan NULL ditolak karena konteks/parameter; suite SQLite dan PostgreSQL lulus. |
| `sp_terapkan_impor` | `AssessmentImportController`, `Guru\GradeImportController` | Panggilan NULL ditolak karena role aktif; `PostgresAssessmentImportTest` ada dan suite PostgreSQL lulus. |
| `sp_koreksi_absensi`, `sp_simpan_detail_absensi`, `fn_rekap_kehadiran` | `AbsensiCorrectionController`, `Guru\AbsensiController`, `AbsensiService` | Function rekap NULL selesai; mutasi NULL ditolak guard konteks. Benchmark P9 aktual berada di [`17-benchmark-p9-script-scratch.txt`](./bukti/17-benchmark-p9-script-scratch.txt). |
| `sp_terbitkan_kartu` | `KartuPelajarController` | Panggilan NULL ditolak karena siswa tidak ada; `PostgresP7FeatureTest` ada dan suite PostgreSQL lulus. |
| `sp_sinkron_role_penugasan` | Trigger pada `guru`, `mata_pelajaran`, `penugasan_mengajar` | Hanya bisa dijalankan oleh trigger; dipanggil langsung menghasilkan error PostgreSQL yang diharapkan. |
| `fn_verifikasi_rapor`, `fn_cek_kelengkapan_rapor`, `fn_deskripsi_capaian` | `RaporLifecycleService` atau prosedur rapor | Verifikasi/kelengkapan/deskripsi menerima panggilan NULL; golden rapor P6 lulus di suite. |

Nama, bahasa, hasil pemanggilan, pemanggil aplikasi, dan tes yang secara eksplisit mereferensikan masing-masing routine dipetakan pada lampiran katalog yang dibuat di bagian akhir laporan. Function/trigger tanpa pemanggilan aplikasi langsung ditandai sebagai trigger/database-only atau tidak ditemukan, bukan dianggap telah diuji secara langsung.

## Tambahan audit routine SQL (scratch bersih, 2026-12-06)

Harness scratch baru `msbd_scratch_rubrikaudit_supp_20261206` dibangun dengan `scripts/run-all-tests.ps1`. Keluaran aktual: SQLite 284/284 lulus, 0 gagal, 0 skipped; PostgreSQL 8/8 lulus, 0 gagal, 0 skipped; exit code 0. Log harness awal: [`23-supplemental-scratch-harness.txt`](./bukti/23-supplemental-scratch-harness.txt). Pengulangan terakhir juga lulus dengan hitungan sama; scratch lalu dihapus melalui opsi harness dan query katalog verifikasi menghasilkan `0` database tersisa, lihat [`36-scratch-cleanup-and-final-harness.txt`](./bukti/36-scratch-cleanup-and-final-harness.txt). Database utama tidak dipakai untuk eksekusi.

### SECURITY DEFINER dan pemeriksaan RLS

Query katalog menemukan **53** routine public `SECURITY DEFINER`: semuanya dimiliki `app_owner`, `rolbypassrls=false`, dan semua mempunyai `search_path` tetap. **51** memakai `pg_catalog, public` tanpa `pg_temp`; dua routine audit (`fn_audit_absensi_trail`, `fn_audit_trail`) sudah menaruh `pg_temp` di akhir. Seluruh 24 tabel RLS juga dimiliki `app_owner`, tetapi **0/24** memakai `FORCE ROW LEVEL SECURITY`. Karena pemilik tabel dapat melewati RLS tanpa atribut `BYPASSRLS`, pemeriksaan role/konteks di dalam routine menjadi batas keamanan penting. Detail per signature—owner, proconfig, ACL, marker `app_user_id()`/`app_role_aktif()`, urutan teks, dan referensi SQL langsung ke tabel RLS—ada di [`28-secdef-sql-reference-and-extra-catalog-scratch.txt`](./bukti/28-secdef-sql-reference-and-extra-catalog-scratch.txt); definisi lengkap ke-53 routine ada di [`24-secdef-audit-scratch.txt`](./bukti/24-secdef-audit-scratch.txt).

Routine yang secara statis membaca/menulis tabel RLS tanpa marker `app_user_id()`, `app_role_aktif()`, atau role pada body:

| Routine | Referensi tabel RLS | Penilaian/celah |
|---|---|---|
| `fn_cek_kelengkapan_rapor(bigint,bigint)` | `periode_penilaian`, `penilaian_mapel`, `penilaian_kepribadian` | Tanpa scope kelas/pengguna di body; grant ke beberapa role aplikasi memungkinkan pemanggil menanyakan kelengkapan kelas/periode lain. Batasi EXECUTE atau tambahkan otorisasi scope sebelum query. |
| `fn_deskripsi_capaian(numeric,numeric)` | `skala_deskripsi_capaian` | Hanya membaca skala referensi; tidak tampak membawa data pribadi. Tetap dokumentasikan sebagai helper universal atau keluarkan dari SECURITY DEFINER bila tidak diperlukan. |
| `fn_guru_memiliki_sesi(bigint,bigint)` | `sesi_absensi` | Helper kebijakan RLS menerima ID pengguna sebagai argumen tanpa menyamakannya dengan `app_user_id()`; ACL katalog menunjukkan EXECUTE PUBLIC. Cabut EXECUTE PUBLIC dan ikat argumen ke konteks atau panggil hanya melalui kebijakan yang tepercaya. |
| `fn_kunci_rapor_final()` | `rapor` dan data rapor terkait | Trigger-only, tidak memeriksa aktor; pertahankan batas pemanggilan trigger dan pastikan EXECUTE tidak diberikan ke caller aplikasi. |
| `fn_kunci_sumber_rapor()` | `rapor` | Trigger-only dan tanpa pemeriksaan aktor; jangan diekspos sebagai API SQL langsung. |
| `fn_nomor_dokumen(varchar,integer)` | `urutan_dokumen` | Menulis sequence dokumen tanpa guard pengguna; batasi ke routine pemilik yang memvalidasi aktor. |
| `fn_siswa_memiliki_sesi(bigint,bigint)` | `detail_absensi` | Helper kebijakan RLS menerima ID pengguna bebas; ACL katalog menunjukkan EXECUTE PUBLIC. Cabut EXECUTE PUBLIC dan validasi konteks pemanggil. |
| `fn_verifikasi_dokumen(varchar)` | `rapor`, `kartu_pelajar` | Tidak memakai konteks aplikasi; tampak sengaja menjadi pemeriksa kode publik dan hanya mengembalikan jenis/status. Pertahankan output minimal, kode berentropi tinggi, dan rate limit. |
| `fn_verifikasi_kartu(varchar)` | `kartu_pelajar` | Pemeriksa status publik; sama seperti di atas. |
| `fn_verifikasi_rapor(varchar)` | `rapor`, `tanda_tangan_dokumen` | Pemeriksa status/hash publik; sama seperti di atas. |
| `fn_wali_memiliki_sesi(bigint,bigint)` | `sesi_absensi` | Helper kebijakan RLS menerima ID pengguna bebas tanpa pemeriksaan `app_user_id()`; ACL katalog menunjukkan EXECUTE PUBLIC. Cabut EXECUTE PUBLIC dan validasi konteks. |

Marker konteks saja belum membuktikan pemeriksaan terjadi sebelum pembacaan: `fn_absensi_validasi_detail()` membaca `sesi_absensi` sebelum pengecekan role bersyarat untuk koreksi lama; `fn_kepribadian_validasi()` dan `fn_penilaian_validasi()` membaca referensi sebelum keputusan otorisasi di trigger; `fn_konten_kanonik_rapor()` dan `fn_pengumuman_terlihat()` menggunakan kondisi role/user sebagai filter SQL, bukan guard prosedural sebelum query. `fn_kunci_nilai_rapor()` memakai role hanya untuk jalur bypass periode; fungsi lainnya harus dinilai dari konteks pemanggil/ACL. Pemeriksaan query katalog bersifat statis dan tidak membuktikan alur kontrol atau dependency tak langsung.

### Overload finalisasi, penamaan, dan pemanggil

Scratch memiliki dua **procedure** dengan signature berikut:

| Signature | Jenis/keamanan | Pemanggil aplikasi ditemukan | Hasil scratch di dalam `BEGIN ... ROLLBACK` |
|---|---|---|---|
| `sp_finalisasi_rapor(bigint,bigint,bigint)` | procedure, `SECURITY DEFINER`, owner `app_owner`, `search_path=pg_catalog,public` | `RaporLifecycleService` | Dipanggil dengan kelas/periode dan wali yang benar untuk fixture report `dirilis`; ditolak dengan `P0001: Belum semua siswa memiliki rapor draf yang siap difinalisasi.` Tidak ada transisi sukses karena fixture bukan draf. |
| `sp_finalisasi_rapor(bigint,varchar)` | procedure biasa, bukan `SECURITY DEFINER`, owner `app_owner`, tidak memiliki `proconfig` search_path | `Wali\AksiFormController` | Pemanggilan pada ID rapor fixture berhasil dan mengubah `status_rapor` di transaksi; perubahan hilang setelah `ROLLBACK`. Body hanya mengubah status ini dan tidak memeriksa aktor. |

Pencarian source tidak menemukan pemanggilan literal signature tersebut dari tests. **Jangan menghapus overload dua argumen saat ini**: masih ada caller aktif di `Wali\AksiFormController`. Rekomendasi setelah backup baru: alihkan caller ke alur lifecycle tiga argumen yang berotorisasi, jalankan tes migrasi/route, pastikan tidak ada caller lain, baru pertimbangkan migration untuk menghapus overload lama. Hasil routine dan verifikasi jumlah report tetap satu setelah rollback ada di [`27-principal-routine-execution-scratch.txt`](./bukti/27-principal-routine-execution-scratch.txt); metadata signature/ACL ada di [`26-routine-metadata-and-fixtures-scratch.txt`](./bukti/26-routine-metadata-and-fixtures-scratch.txt).

Function dengan prefix `sp_` tetapi `prokind='f'` (bukan procedure): `sp_koreksi_absensi(...)`, `sp_simpan_detail_absensi(...)`, `sp_sinkron_role_pengguna(bigint)`, `sp_sinkron_role_penugasan()`, dan `sp_terapkan_koreksi_nilai(bigint,bigint)`. Untuk konsistensi, gunakan `sp_*` hanya untuk procedure; rename function biasa menjadi `fn_*` dan trigger function menjadi `trg_*`/`fn_*` melalui migration yang turut mengubah trigger, ACL, dan caller.

`fn_predikat_nilai(numeric)` dipanggil dari `Siswa\PageController` dan tidak ditemukan referensi tes langsung. `fn_rata_nilai_siswa(bigint)` tidak ditemukan pemanggil pada `app/`, `tests/`, view, trigger, atau SQL lain; yang ditemukan hanya definisi schema dan pernyataan grant/revoke. Jangan hapus sebelum dependency runtime di luar repo juga diperiksa. Pencarian lengkap: [`33-source-call-map.txt`](./bukti/33-source-call-map.txt).

### Pengesahan jadwal dan rekomendasi hardening

`sp_sahkan_jadwal` tidak ada di katalog scratch (0 hasil), dan pencarian source tidak menemukan prosedur atau penggunaan permission `jadwal.sahkan`. Sementara itu SPEC menetapkan permission tersebut untuk Kepsek dan fitur pengesahan jadwal semester (§3.4, §7.2). Route POST jadwal berada pada group middleware `role:pks_kurikulum`; `Kurikulum\AksiFormController::jadwalSimpan` langsung melakukan insert/update/delete dalam transaksi. `trg_jadwal_validasi` memvalidasi domain/bentrok, bukan persetujuan. Dengan demikian pengesahan Kepsek belum terbukti/terimplementasi dan perlu dirancang sebagai alur terpisah sebelum klaim sesuai SPEC. Bukti query katalog dan pencarian/source lines: [`28-secdef-sql-reference-and-extra-catalog-scratch.txt`](./bukti/28-secdef-sql-reference-and-extra-catalog-scratch.txt), [`35-schedule-approval-source-map.txt`](./bukti/35-schedule-approval-source-map.txt).

Rekomendasi yang **tidak dijalankan** dalam audit ini (tetap perlu backup baru dan instruksi “lanjut perbaiki”):

1. Tambahkan migration baru yang mengunci ulang seluruh `SECURITY DEFINER` menjadi `search_path=pg_catalog, public, pg_temp`; 51 routine memerlukan perubahan, dua fungsi audit sudah sesuai.
2. Evaluasi `REVOKE TEMPORARY ON DATABASE ... FROM PUBLIC` setelah memastikan kebutuhan TEMP seluruh deployment. Scratch menunjukkan PUBLIC mempunyai TEMPORARY dan `app_owner` juga mempunyai TEMPORARY; query katalog scratch ada di [`34-public-temp-privilege-scratch.txt`](./bukti/34-public-temp-privilege-scratch.txt).
3. Pertimbangkan menghapus `sp_finalisasi_rapor(bigint,varchar)` hanya setelah caller aktifnya dialihkan dan backup baru tersedia.

Routine yang berhasil dieksekusi dengan data demo di transaksi rollback pada probe tambahan: `fn_konten_kanonik_rapor` (menghasilkan JSON object), `fn_cek_kelengkapan_rapor` (0 baris kurang), `fn_rekap_kehadiran` (1 baris hasil), `sp_generate_rapor` (CALL berhasil), dan overload finalisasi dua argumen (CALL berhasil). Probe tiga argumen mengembalikan guard state rapor, bukan sukses bisnis. Hasil ini melengkapi—tidak menggantikan—71 pemanggilan typed-NULL terdokumentasi di [`03-routine-execution-scratch.txt`](./bukti/03-routine-execution-scratch.txt). Beberapa pemanggilan bertipe NULL sebelumnya dalam suite tidak dianggap pengganti uji lifecycle valid; tes integrasi P6 saat ini menguji report yang sudah dirilis/verifikasi, bukan seluruh transisi finalisasi-ajukan-sahkan-rilis.

### View, query kompleks, dan pemrograman SQL

Lima bukti query kompleks yang benar-benar ada di repository:

1. `database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php` — CTE rentang/kehadiran, agregasi `FILTER`, dan penggabungan data absensi per jam.
2. `database/sql/vw_rekap_absensi_siswa.sql` — multi-JOIN dan agregasi status hadir/sakit/izin/alpa.
3. `database/sql/vw_nilai_rata_siswa.sql` — CTE nilai berbobot, JOIN siswa/kelas, agregasi.
4. `database/migrations/2026_12_11_000001_add_report_signing_and_publication_workflow.php` — CTE, `row_number() OVER (...)`, pemilihan urutan nilai/baris rapor.
5. `database/sql/demo/benchmark_p9.sql` — rekap berbasis function, progres nilai, hitung rapor, serta deteksi anomali multi-join.

Pencarian source saat ini menemukan `SECURITY DEFINER`, `RAISE EXCEPTION`, loop PL/pgSQL, `EXECUTE format`, `SELECT ... FOR UPDATE/FOR SHARE`, dan `pg_advisory_xact_lock`. Explicit `SAVEPOINT` dan `SET TRANSACTION ... ISOLATION LEVEL` tidak ditemukan pada pencarian `app/`, `database/`, dan `tests/`; tingkat isolasi yang diterapkan setiap sesi tidak diubah oleh skrip deadlock. Bukti positif ada di [`15-sql-and-test-source-search.txt`](./bukti/15-sql-and-test-source-search.txt), dan pencarian negatif eksplisit di [`20-transaction-pattern-negative-search.txt`](./bukti/20-transaction-pattern-negative-search.txt).

## Optimasi, transaksi, dan recovery

Script `database/sql/demo/benchmark_p9.sql` dijalankan ulang pada scratch parsial. Perbandingan dengan median historis di `OPTIMASI.md`:

| Query | Run audit sekarang | Median `OPTIMASI.md` sesudah index | Interpretasi |
|---|---:|---:|---|
| Rekap absensi semester (`fn_rekap_kehadiran`) | 16,534 ms | 14,769 ms | Satu run dan fixture 161 hari, bukan 180 hari; tidak setara. |
| Agregasi dasar absensi 1a | 0,805 ms; bitmap index menghasilkan 1.288 baris | 0,784 ms | Rencana memakai indeks `(id_siswa,tanggal)`; perbedaan kecil, dataset tidak identik. |
| Progres nilai kelas/periode | 0,206 ms | 0,463 ms | Tidak setara: fixture audit tidak memiliki nilai sintetis. |
| Hitung rapor aktif | 0,028 ms; 0 baris | 0,415 ms | Tidak setara: fixture audit tidak memiliki rapor sintetis. |
| Anomali absensi kelas | 60,404 ms | 64,564 ms | Satu run, data sesi hanya parsial; bukan median/benchmark sebanding. |

Rencana lengkap ada di [`17-benchmark-p9-script-scratch.txt`](./bukti/17-benchmark-p9-script-scratch.txt); angka historis berada di `OPTIMASI.md`. Jangan menyimpulkan peningkatan kinerja umum dari tabel ini.

- Dua sesi `database/sql/demo/deadlock_demo.sql` dijalankan di scratch: sesi korban exit code 3 dengan pesan deadlock; sesi lain exit code 0 dan `COMMIT`. Script menggunakan advisory lock dan tidak mengubah tabel aplikasi. Bukti: [`09-deadlock-two-session.txt`](./bukti/09-deadlock-two-session.txt).
- Backup custom-format awal sebagai `app_owner` gagal karena tidak memiliki hak pada tabel `cache`. Retry menggunakan koneksi maintenance berhasil; restore ke scratch baru cocok pada enam jumlah baris tabel kunci (`detail_absensi`, `detail_rapor`, `kelas`, `pengguna`, `rapor`, `siswa`). Backup sementara dan target restore telah dibersihkan. Bukti: [`05-backup-restore-scratch.txt`](./bukti/05-backup-restore-scratch.txt) dan [`06-pg-dump-privilege-diagnosis.txt`](./bukti/06-pg-dump-privilege-diagnosis.txt).
- `archive_mode=off`, `archive_command=(disabled)`, `wal_level=replica`: backup/restore bukan bukti PITR; tidak ada PITR/WAL archiving aktif pada instance yang diperiksa.
- Uji dua-sesi finalisasi/input, pengesahan simultan, penerbitan kartu simultan, dan rollback impor dalam audit ini **TIDAK TERVERIFIKASI**. File contoh dan hasil lama di dokumentasi bukan pengganti menjalankan ulang skenario tersebut.

## Keamanan dan kontrol

- Scratch memiliki 9 role aplikasi: `admin`, `kepsek`, `pks_kesiswaan`, `pks_kurikulum`, `pks_sarpras`, `guru_mapel`, `wali_kelas`, `tu`, `siswa`. Pemeriksaan role mencatat 17 akun demo, 6 multi-role; semua role database yang diperiksa `rolbypassrls=false`.
- Ada 24 tabel ber-RLS dan 76 policy pada scratch. Grant tabel dan kolom tersedia per role; bandingkan rinciannya dengan `docs/MATRIKS_HAK_AKSES.md` dan matriks spec §3.4. Inventaris aktual ada di `01-db-inventory-scratch.txt`.
- Percobaan `UPDATE` dan `DELETE` atas `log_audit` ditolak trigger append-only dengan pesan bahwa log tidak dapat diubah. Hasil: [`10-security-role-checks-scratch.txt`](./bukti/10-security-role-checks-scratch.txt).
- Route login API memiliki throttle 5/menit; route reset memakai throttle. Password disimpan sebagai hash di alur aplikasi dan tes role memeriksa `Hash::check`; keberadaan kode bukan uji brute-force/lockout lengkap.
- Direktori disk `private` dan layanan tanda tangan menggunakan storage privat; file tidak diekspos sebagai path publik pada konfigurasi yang diperiksa. Akses langsung melalui HTTP dan penolakan akses file tanpa otorisasi **TIDAK TERVERIFIKASI**.
- Uji injeksi SQL untuk sekurangnya tiga input **TIDAK TERVERIFIKASI**. Query berparameter dan validasi input yang tampak dalam source tidak dihitung sebagai bukti uji serangan.
- Temuan environment: katalog database utama (read-only) menunjukkan extension `btree_gist` versi 1.8 dan 211 function signature extension, sementara scratch fresh hanya `plpgsql`. Tidak ada upaya menghapus atau mengubah extension utama.

## Teknologi lanjutan

JSONB (10 kolom) dan satu materialized view dipakai; tsvector, tabel partisi, dan replikasi tidak ditemukan. Scratch tidak memiliki extension contrib; database utama memiliki `btree_gist`. Dengan rubrik yang menyebut distribusi, NoSQL/Big Data, atau model lanjutan, bukti yang ada lebih tepat dinilai sebagai **penerapan fitur PostgreSQL lanjutan terbatas**, bukan sistem terdistribusi atau Big Data.

## Aplikasi, tes, dan keterlacakan

Harness scratch menjalankan suite SQLite serta tes integrasi PostgreSQL dengan variabel `RUN_LIVE_PGSQL_*` yang dipakai harness. Hasil yang tersimpan:

| Kelompok | Cakupan yang ada | Hasil |
|---|---|---|
| Fungsi / integrasi | SQLite feature suites; PostgreSQL workflow, report lifecycle, import, P7, P8, roles | SQLite 284 lulus, 0 gagal, 0 skipped; PostgreSQL 8 lulus, 0 gagal, 0 skipped. |
| Keamanan | Role/permission, RLS, append-only, autentikasi/otorisasi di unit dan integration tests | Test suites lulus; tidak mencakup injection 3 payload dan direct HTTP private-file probe pada audit ini. |
| Kinerja | `EXPLAIN (ANALYZE, BUFFERS)` script P9 | Query dijalankan; fixture parsial dan tiga query tidak punya nilai/rapor sintetis, sehingga bukti benchmark setara **BELUM**. |
| Siklus rapor | Golden case, penguncian sumber, PDF/hash/verifikasi dalam tes P6 | Suite PostgreSQL P6 lulus; perlu dibedakan dari tes login/browser seluruh demo user. |
| Dashboard/halaman | `PostgresP8DashboardTest` memakai session fixture 9 akun | Lulus sebagai integration test; login autentikasi nyata 17 akun dan seluruh GET utama belum diverifikasi. |

Pemetaan kebutuhan ke tes yang dapat ditelusuri:

| Kebutuhan | Bukti test | Batas bukti |
|---|---|---|
| Login/role, RLS, matriks hak akses | `tests/Integration/PostgresRoleWorkflowTest.php`, `tests/Feature/RoleAuthorizationTest.php` | Bukan smoke test browser setiap akun demo. |
| Absensi per jam dan rekap | Tes workflow PostgreSQL pada harness; fungsi `fn_rekap_kehadiran` juga di benchmark P9 | Dataset benchmark parsial; smoke UI per semua role belum lengkap. |
| Nilai, koreksi, periode, impor | `tests/Integration/PostgresAssessmentImportTest.php`; `tests/Feature/GuruPenilaianTest.php` | Routine `sp_terapkan_koreksi_nilai` tidak diuji dengan panggilan NULL audit sebagai business-flow test. |
| Generate/finalisasi/ajukan/sahkan/rilis/cetak/verifikasi rapor | `tests/Integration/PostgresP6ReportLifecycleTest.php`, `PostgresReportWorkflowTest.php` | Pengesahan simultan tidak diulang pada audit ini. |
| Kartu, pengumuman, legger | `tests/Integration/PostgresP7FeatureTest.php` | Setiap halaman role dan jalur cetak langsung tidak seluruhnya diuji. |
| Dashboard | `tests/Integration/PostgresP8DashboardTest.php` | 9 session fixture, bukan 17 login autentikasi. |
| Kinerja | `database/sql/demo/benchmark_p9.sql` | Run audit tidak sebanding penuh dengan `OPTIMASI.md`. |
| Security audit log | Uji eksplisit UPDATE/DELETE pada `log_audit` di `10-security-role-checks-scratch.txt` | Append-only terbukti; akses file privat/injection belum diuji. |

## Pemeriksaan revisi dosen sebelumnya

| Catatan | Status bukti | Hasil audit |
|---|---|---|
| Hak akses jelas: matriks + RLS | SEBAGIAN | Matriks dokumen, 9 role, 24 tabel RLS/76 policy ada. Perlu demo hak akses per aktor dari sesi nyata dan pembandingan menyeluruh matriks kolom. |
| 9 role dan multi-role | TERPENUHI pada katalog scratch | 9 role aplikasi, 17 akun demo dan 6 akun multi-role ditemukan. Perilaku login setiap akun belum dibuktikan. |
| Cetak rapor dan nilai sesuai spec 2.2/Lampiran B | SEBAGIAN | Tes P6 mencakup golden report dan PDF/hash; perlu cocokkan visual cetak asli dan validasi manual oleh dosen/sekolah. |
| Guru mapel dibatasi satu rumpun oleh DB | SEBAGIAN | Constraint/unique terkait `guru.id_rumpun` ada; definisi dan tes harus dicocokkan di `PostgresRoleWorkflowTest`/`GuruPenilaianTest`. Uji pelanggaran constraint langsung tidak dijalankan ulang khusus audit ini. |
| TCL didemonstrasikan | SEBAGIAN | Deadlock nyata dua sesi dibuktikan sekarang; skenario transaksi lainnya ada sebagai script/dokumentasi namun tidak semua diulang pada audit ini. |

## 10 risiko utama yang dapat mengurangi nilai

Urutan berdasar dampak terhadap keterbuktian rubrik, bukan skor.

1. **Risiko batas RLS pada SECURITY DEFINER:** semua 24 tabel RLS dimiliki `app_owner`, tidak ada FORCE RLS, dan 53 routine SECURITY DEFINER juga berjalan sebagai pemilik; 51 search_path tidak menyertakan `pg_temp`, sementara 11 routine memiliki referensi langsung tabel RLS tanpa marker konteks/role. Ini perlu tinjauan kontrol alur/ACL dan uji lintas role sebelum dinilai aman.
2. **Pengesahan jadwal oleh Kepsek belum ditemukan:** spec dan seeder memuat `jadwal.sahkan`, tetapi source/catalog hanya menunjukkan simpan jadwal oleh PKS Kurikulum serta trigger validasi domain, bukan approval.
3. **Sebagian besar smoke test web tidak dilakukan dengan login nyata** untuk semua 17 akun dan semua GET/alur; bukti dashboard hanya 9 session fixture.
4. **Benchmark saat ini tidak setara** dengan baseline historis; fixture besar berhenti karena tanggal sintetis melewati `CURRENT_DATE`, sehingga nilai dan rapor sintetis tidak terisi.
5. **Database utama mengandung `btree_gist`** sedangkan dokumentasi menyebut extension contrib tidak digunakan dan aturan proyek melarang pemakaiannya; temuan hanya dari katalog read-only.
6. **Routine business tidak semua dijalankan dengan fixture valid**; 39/71 typed-NULL calls berakhir pada guard/konteks/trigger, bukan uji fungsi penuh.
7. **Tidak ada PITR/WAL archiving** yang aktif; restore backup membuktikan pemulihan terbatas, bukan pemulihan point-in-time.
8. **Uji SQL injection tiga input belum terverifikasi** dan direct HTTP access ke tanda tangan privat belum diuji.
9. **Konkurensi selain deadlock tidak diulang saat audit ini**; ERD/kamus yang cocok jumlahnya bukan validasi semantik penuh dan kolom legacy `rapor.rata_rata/peringkat` masih ada meskipun spec meminta penghapusan.
10. **Bukti kolaborasi tim tidak cukup**: 29/37 commit oleh satu author dan tidak ada bukti eksternal kontribusi tiap anggota di repo yang diperiksa.

## Bukti kolaborasi yang harus dilengkapi anggota

Statistik `git shortlog -sn` (37 commit): `hannandebug` 29; `DavidMorganNeuron` 3; `faiza-dev-id` 3; `Eka` 2. Satu akun menyumbang 78,4% commit. Commit Git tidak membuktikan siapa yang merancang, menulis, meninjau, atau menguji pekerjaan; isi tabel berikut harus diisi dengan bukti sah oleh tim.

| Anggota | Tugas/area | Rentang tanggal | Bukti PR/commit/tiket | Notulen/papan tugas | Hasil yang dapat diverifikasi |
|---|---|---|---|---|---|
| (isi anggota) |  |  |  |  |  |
| (isi anggota) |  |  |  |  |  |
| (isi anggota) |  |  |  |  |  |

## Lampiran katalog objek

Rincian lengkap 56 function, 15 procedure, 69 trigger, dan 19 view/1 materialized view disusun dari query katalog scratch serta pencarian source dan tes. Ringkasan yang tidak dapat dipetakan ke pemanggil atau tes langsung ditandai secara eksplisit; jangan menafsirkan ketiadaan kecocokan nama sebagai bukti tidak ada jalur tidak langsung.


### Katalog function dan procedure (hasil katalog + pemetaan string caller/test)

Kolom caller/test hanya mencatat referensi nama yang ditemukan dalam source; tes yang menguji efek tidak langsung harus tetap dibaca sebagai cakupan perilaku, bukan pemanggilan routine langsung. Pesan error adalah hasil pemanggilan berargumen NULL bertipe di scratch, bukan hasil validasi kasus bisnis yang lengkap.

| Signature | Jenis/bahasa | Tujuan | Caller aplikasi / SQL | Referensi tes langsung | Hasil eksekusi nyata |
|---|---|---|---|---|---|
| `app_role_aktif()` | function / sql | Mengambil role aplikasi aktif dari konteks sesi database. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php, database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `app_user_id()` | function / sql | Mengambil ID pengguna aplikasi dari konteks sesi database. | app/Console/Commands/SeedLargeDemoDataset.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_absensi_validasi_detail()` | function / plpgsql | Memvalidasi aturan domain pada operasi database/trigger. | database-only/trigger; database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_absensi_validasi_izin()` | function / plpgsql | Memvalidasi aturan domain pada operasi database/trigger. | database-only/trigger; database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_absensi_validasi_sesi()` | function / plpgsql | Memvalidasi aturan domain pada operasi database/trigger. | database-only/trigger; database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_audit_absensi_trail()` | function / plpgsql | Mencatat perubahan absensi ke log audit. | database-only/trigger; database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_audit_trail()` | function / plpgsql | Mencatat perubahan baris ke log audit. | app/Http/Middleware/SetAuditContext.php, app/Support/AuditContext.php | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_blokir_ubah_log()` | function / plpgsql | Menolak perubahan/hapus log append-only. | database-only/trigger; database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_buat_konfirmasi_data()` | function / plpgsql | Helper database untuk buat konfirmasi data. | database-only/trigger; database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_cek_kelengkapan_rapor(bigint,bigint)` | function / sql | Memeriksa kelengkapan data rapor kelas/periode. | database-only/trigger; database/migrations/2026_12_11_000001_add_report_signing_and_publication_workflow.php, database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_cek_penginput_wali_kelas()` | function / plpgsql | Helper database untuk cek penginput wali kelas. | database-only/trigger; database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_dashboard_progres_guru(bigint)` | function / sql | Menyediakan progres input nilai untuk guru. | app/Services/DashboardService.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_dashboard_progres_wali(bigint)` | function / sql | Menyediakan progres nilai kelas wali. | app/Services/DashboardService.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_deskripsi_capaian(numeric,numeric)` | function / sql | Menghasilkan deskripsi capaian dari nilai pengetahuan dan tugas. | database-only/trigger; database/migrations/2026_12_05_000001_add_assessment_and_import_workflow.php, database/migrations/2026_12_11_000001_add_report_signing_and_publication_workflow.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_guru_memiliki_jadwal(bigint,bigint)` | function / sql | Helper database untuk guru memiliki jadwal. | database-only/trigger; database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php, database/migrations/2026_12_15_000013_allow_teacher_attendance_upsert_rls.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_guru_memiliki_sesi(bigint,bigint)` | function / sql | Helper database untuk guru memiliki sesi. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php, database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_hari_efektif(date)` | function / sql | Helper database untuk hari efektif. | app/Console/Commands/SeedLargeDemoDataset.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_id_guru_pengguna(bigint)` | function / sql | Helper database untuk id guru pengguna. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php, database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_id_siswa_pengguna(bigint)` | function / sql | Helper database untuk id siswa pengguna. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php, database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_jumlah_siswa_kelas(bigint)` | function / sql | Helper database untuk jumlah siswa kelas. | database-only/trigger; database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_kelas_perwalian_pengguna(bigint)` | function / sql | Helper database untuk kelas perwalian pengguna. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php, database/migrations/2026_12_14_000004_add_guarded_wali_dashboard_progress.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_kepribadian_validasi()` | function / plpgsql | Memvalidasi aturan domain pada operasi database/trigger. | database-only/trigger; database/migrations/2026_12_05_000001_add_assessment_and_import_workflow.php, database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_kode_verifikasi()` | function / sql | Memverifikasi kode atau status dokumen terkait. | database-only/trigger; database/migrations/2026_12_11_000001_add_report_signing_and_publication_workflow.php, database/migrations/2026_12_13_000001_add_cards_announcements_and_legger.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_konfirmasi_terbuka()` | function / plpgsql | Helper database untuk konfirmasi terbuka. | database-only/trigger; database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_konten_kanonik_rapor(bigint)` | function / sql | Membentuk representasi kanonik konten rapor untuk hash. | app/Services/RaporLifecycleService.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_koreksi_nilai_validasi()` | function / plpgsql | Memvalidasi aturan domain pada operasi database/trigger. | database-only/trigger; database/migrations/2026_12_05_000001_add_assessment_and_import_workflow.php, database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_kunci_nilai_rapor()` | function / plpgsql | Menjaga integritas dan penguncian data rapor/sumbernya. | database-only/trigger; database/migrations/2026_12_05_000001_add_assessment_and_import_workflow.php, database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_kunci_rapor_final()` | function / plpgsql | Menjaga integritas dan penguncian data rapor/sumbernya. | database-only/trigger; database/migrations/2026_12_11_000001_add_report_signing_and_publication_workflow.php | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_kunci_sumber_rapor()` | function / plpgsql | Menjaga integritas dan penguncian data rapor/sumbernya. | database-only/trigger; database/migrations/2026_12_15_000020_lock_report_sources_during_finalization.php | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_legger_data(bigint,bigint)` | function / plpgsql | Menyediakan data legger kelas dan periode. | app/Services/LeggerService.php | tests/Integration/PostgresP7FeatureTest.php | ERROR P0001: Anda tidak berwenang melihat legger. |
| `fn_nilai_ekskul_validasi()` | function / plpgsql | Memvalidasi aturan domain pada operasi database/trigger. | database-only/trigger; database/migrations/2026_12_05_000001_add_assessment_and_import_workflow.php, database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_nomor_dokumen(character varying,integer)` | function / plpgsql | Helper database untuk nomor dokumen. | database-only/trigger; database/migrations/2026_12_11_000001_add_report_signing_and_publication_workflow.php, database/migrations/2026_12_13_000001_add_cards_announcements_and_legger.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Jenis atau tahun dokumen tidak valid. |
| `fn_path_dokumen(character varying)` | function / sql | Helper database untuk path dokumen. | app/Services/RaporPdfService.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_pengumuman_terlihat(bigint)` | function / sql | Helper database untuk pengumuman terlihat. | database-only/trigger; database/migrations/2026_12_13_000001_add_cards_announcements_and_legger.php, database/migrations/2026_12_13_000003_complete_p7_reprint_and_teacher_audience.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_penilaian_validasi()` | function / plpgsql | Memvalidasi aturan domain pada operasi database/trigger. | database-only/trigger; database/migrations/2026_12_05_000001_add_assessment_and_import_workflow.php, database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `fn_persen_kehadiran(bigint)` | function / sql | Helper database untuk persen kehadiran. | app/Http/Controllers/Siswa/PageController.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_persen_konfirmasi_periode(bigint)` | function / sql | Helper database untuk persen konfirmasi periode. | app/Http/Controllers/Tu/PageController.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_predikat_nilai(numeric)` | function / sql | Helper database untuk predikat nilai. | app/Http/Controllers/Siswa/PageController.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_rata_nilai_siswa(bigint)` | function / sql | Helper database untuk rata nilai siswa. | database-only/trigger; database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_record_verifikasi_pendaftaran(bigint,bigint,character varying,text,timestamp with time zone)` | function / plpgsql | Memverifikasi kode atau status dokumen terkait. | app/Http/Controllers/Kesiswaan/AksiFormController.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Konteks petugas tidak tersedia |
| `fn_rekap_kehadiran(bigint,date,date)` | function / sql | Merekap status kehadiran siswa untuk rentang tanggal. | app/Services/AbsensiService.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_semester_aktif()` | function / sql | Helper database untuk semester aktif. | app/Http/Controllers/Concerns/PageControllerSupport.php, app/Services/DashboardService.php | tests/Integration/PostgresReportWorkflowTest.php | OK (NULL typed) |
| `fn_siswa_memiliki_rapor(bigint,bigint)` | function / sql | Helper database untuk siswa memiliki rapor. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_siswa_memiliki_sesi(bigint,bigint)` | function / sql | Helper database untuk siswa memiliki sesi. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_verifikasi_dokumen(character varying)` | function / sql | Memverifikasi kode atau status dokumen terkait. | app/Services/RaporLifecycleService.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_verifikasi_kartu(character varying)` | function / sql | Memverifikasi kode atau status dokumen terkait. | database-only/trigger; database/migrations/2026_12_13_000001_add_cards_announcements_and_legger.php | tests/Integration/PostgresP7FeatureTest.php | OK (NULL typed) |
| `fn_verifikasi_rapor(character varying)` | function / sql | Memverifikasi status/hash rapor melalui kode publik. | app/Services/RaporLifecycleService.php | tests/Integration/PostgresP6ReportLifecycleTest.php | OK (NULL typed) |
| `fn_wali_memiliki_izin(bigint,bigint,date)` | function / sql | Helper database untuk wali memiliki izin. | database-only/trigger; database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_wali_memiliki_rapor(bigint,bigint,bigint)` | function / sql | Helper database untuk wali memiliki rapor. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php, database/migrations/2026_12_11_000001_add_report_signing_and_publication_workflow.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `fn_wali_memiliki_sesi(bigint,bigint)` | function / sql | Helper database untuk wali memiliki sesi. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php, database/migrations/2026_12_04_000001_add_hourly_attendance_workflow.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `sp_koreksi_absensi(bigint,character varying,time without time zone,text)` | function / plpgsql | Mengoreksi detail absensi dengan hak dan alasan. | app/Http/Controllers/AbsensiCorrectionController.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Koreksi absensi memerlukan PKS Kesiswaan, konteks pengguna, dan alasan |
| `sp_simpan_detail_absensi(bigint,bigint,character varying,time without time zone,text)` | function / plpgsql | Menyimpan detail kehadiran per siswa/sesi. | app/Http/Controllers/AbsensiCorrectionController.php, app/Http/Controllers/Guru/AbsensiController.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Penyimpanan absensi memerlukan konteks pengguna |
| `sp_sinkron_role_pengguna(bigint)` | function / plpgsql | Menyinkronkan role database bagi pengguna. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php | tidak ditemukan referensi nama langsung di tests | OK (NULL typed) |
| `sp_sinkron_role_penugasan()` | function / plpgsql | Menyinkronkan role dari perubahan penugasan melalui trigger. | database-only/trigger; database/migrations/2026_12_02_000001_add_multi_role_authorization_and_rls.php | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `sp_terapkan_koreksi_nilai(bigint,bigint)` | function / plpgsql | Menerapkan koreksi nilai yang disetujui. | app/Http/Controllers/Kurikulum/PenilaianController.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Hanya PKS Kurikulum dengan konteks pengguna yang dapat menerapkan koreksi |
| `trg_jadwal_validasi()` | function / plpgsql | Memvalidasi aturan domain pada operasi database/trigger. | database-only/trigger; database/migrations/2026_12_03_000001_add_academic_schedule_model.php | tidak ditemukan referensi nama langsung di tests | ERROR 0A000: trigger functions can only be called as triggers |
| `sp_ajukan_rapor(bigint,bigint,bigint)` | procedure / plpgsql | Mengajukan rapor final untuk pengesahan. | app/Services/RaporLifecycleService.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Tidak ada rapor final yang dapat diajukan. |
| `sp_buat_periode_standar(bigint)` | procedure / plpgsql | Membuat periode penilaian standar untuk semester. | app/Http/Controllers/Kurikulum/PenilaianController.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Hanya PKS Kurikulum yang dapat membuat periode penilaian |
| `sp_buka_kembali_rapor(bigint,bigint,text,bigint)` | procedure / plpgsql | Membuka kembali rapor dengan otorisasi dan alasan. | app/Services/RaporLifecycleService.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Anda tidak berwenang atau alasan membuka kembali rapor tidak valid. |
| `sp_finalisasi_rapor(bigint,bigint,bigint)` | procedure / plpgsql | Memfinalisasi rapor dan membekukan sumber nilainya. | app/Services/RaporLifecycleService.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Periode rapor atau tanggal cutoff belum ditetapkan. |
| `sp_finalisasi_rapor(bigint,character varying)` | procedure / plpgsql | Memfinalisasi rapor dan membekukan sumber nilainya. | app/Http/Controllers/Wali/AksiFormController.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: ID rapor harus diisi |
| `sp_generate_rapor(bigint,bigint)` | procedure / plpgsql | Membangun detail rapor dari data nilai dan absensi. | app/Console/Commands/SeedLargeDemoDataset.php, app/Services/RaporLifecycleService.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Identitas pengguna tidak tersedia. |
| `sp_naik_kelas(bigint,bigint)` | procedure / plpgsql | Helper database untuk naik kelas. | database-only/trigger; database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Parameter kelas dan tahun ajaran harus diisi |
| `sp_proses_mutasi(bigint,bigint,bigint)` | procedure / plpgsql | Helper database untuk proses mutasi. | database-only/trigger; database/sql/dcl/02_privileges.sql | tidak ditemukan referensi nama langsung di tests | ERROR P0001: ID siswa, kelas baru, dan semester baru harus diisi |
| `sp_rilis_rapor(bigint,bigint,bigint)` | procedure / plpgsql | Merilis rapor yang telah disahkan. | app/Services/RaporLifecycleService.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Tidak ada rapor disahkan yang dapat dirilis. |
| `sp_sahkan_rapor(bigint,bigint,bigint)` | procedure / plpgsql | Mengesahkan rapor oleh Kepala Sekolah. | app/Services/RaporLifecycleService.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Identitas Kepala Sekolah aktif tidak ditemukan. |
| `sp_salin_kepribadian(bigint,bigint,bigint)` | procedure / plpgsql | Helper database untuk salin kepribadian. | app/Http/Controllers/Wali/PenilaianController.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Wali kelas tidak berwenang menyalin kepribadian untuk periode ini |
| `sp_setujui_pengajuan(bigint,bigint,text)` | procedure / plpgsql | Menerapkan perubahan data siswa dari pengajuan yang disetujui. | app/Http/Controllers/Concerns/AksiFormControllerSupport.php, app/Http/Controllers/Wali/AksiFormController.php, app/Services/PengajuanPerubahanService.php | tests/Feature/Nomor3PengajuanPerubahanDataSiswaTest.php | ERROR P0001: Pengajuan dengan ID <NULL> tidak ditemukan. |
| `sp_simpan_hash_rapor(bigint,text,bigint)` | procedure / plpgsql | Helper database untuk simpan hash rapor. | app/Services/RaporLifecycleService.php | tidak ditemukan referensi nama langsung di tests | ERROR P0001: Rapor tidak ditemukan atau tidak dapat diberi hash. |
| `sp_terapkan_impor(bigint,boolean)` | procedure / plpgsql | Menerapkan batch impor yang telah divalidasi. | app/Http/Controllers/AssessmentImportController.php, app/Http/Controllers/Guru/GradeImportController.php | tests/Integration/PostgresAssessmentImportTest.php | ERROR P0001: Role aktif tidak diizinkan menerapkan impor |
| `sp_terbitkan_kartu(bigint,bigint)` | procedure / plpgsql | Menerbitkan kartu pelajar untuk siswa aktif. | app/Http/Controllers/KartuPelajarController.php | tests/Integration/PostgresP7FeatureTest.php | ERROR P0001: Siswa tidak ditemukan atau tidak berstatus aktif. |

### Katalog trigger non-internal

Uji individual setiap trigger tidak dilakukan; kolom test menunjukkan referensi nama trigger/fungsinya yang ditemukan langsung, bukan jaminan pemicu trigger diuji oleh tes tersebut.

| Tabel | Trigger | Event | Fungsi | Tujuan | Tes yang menyebut nama secara langsung |
|---|---|---|---|---|---|
| `agama` | `trg_audit_agama` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `alamat_siswa` | `trg_audit_alamat_siswa` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `cetak_dokumen` | `trg_audit_cetak_dokumen_p6` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `detail_absensi` | `audit_detail_absensi_p4` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_absensi_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `detail_absensi` | `trg_absensi_validasi_detail` | BEFORE INSERT OR UPDATE | `fn_absensi_validasi_detail()` | Menegakkan validasi domain sebelum perubahan. | tidak ditemukan referensi nama langsung |
| `detail_rapor` | `trg_00_kunci_sumber_rapor_detail_p9` | BEFORE INSERT OR DELETE OR UPDATE | `fn_kunci_sumber_rapor()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `detail_rapor` | `trg_kunci_detail_rapor_final_p6` | BEFORE INSERT OR DELETE OR UPDATE | `fn_kunci_rapor_final()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `dokumen_siswa` | `trg_audit_dokumen_siswa` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `ekstrakurikuler` | `trg_audit_ekstrakurikuler` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `guru` | `trg_sinkron_role_guru` | AFTER INSERT OR DELETE OR UPDATE | `sp_sinkron_role_penugasan()` | Menyinkronkan role dari perubahan penugasan. | tidak ditemukan referensi nama langsung |
| `impor_batch` | `trg_audit_impor_batch` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `izin_hari_penuh` | `audit_izin_hari_penuh_p4` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_absensi_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `izin_hari_penuh` | `trg_absensi_validasi_izin` | BEFORE INSERT OR UPDATE | `fn_absensi_validasi_izin()` | Menegakkan validasi domain sebelum perubahan. | tidak ditemukan referensi nama langsung |
| `jadwal_pelajaran` | `trg_jadwal_validasi` | BEFORE INSERT OR UPDATE OF id_kelas, id_semester, id_mata_pelajaran, id_guru, id_penugasan_mengajar, hari, jam_ke | `trg_jadwal_validasi()` | Menegakkan validasi domain sebelum perubahan. | tidak ditemukan referensi nama langsung |
| `jenis_dokumen` | `trg_audit_jenis_dokumen` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `kartu_cetak_ulang` | `trg_audit_kartu_cetak_ulang_p7` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `kartu_pelajar` | `trg_audit_kartu_pelajar_p7` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `keanggotaan_kelas` | `trg_audit_keanggotaan_kelas` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `kelas` | `trg_audit_kelas` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `konfirmasi_data` | `trg_audit_konfirmasi_data` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `konfirmasi_data` | `trg_blokir_update_konfirmasi` | BEFORE INSERT OR DELETE OR UPDATE | `fn_konfirmasi_terbuka()` | Menolak perubahan yang dilarang pada log/konfirmasi. | tidak ditemukan referensi nama langsung |
| `koreksi_nilai` | `trg_audit_koreksi_nilai` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `koreksi_nilai` | `trg_koreksi_nilai_validasi` | BEFORE INSERT OR UPDATE | `fn_koreksi_nilai_validasi()` | Menegakkan validasi domain sebelum perubahan. | tidak ditemukan referensi nama langsung |
| `log_audit` | `trg_blokir_update_log_audit` | BEFORE DELETE OR UPDATE | `fn_blokir_ubah_log()` | Menolak perubahan/hapus log append-only. | tidak ditemukan referensi nama langsung |
| `log_login` | `trg_blokir_update_log_login` | BEFORE DELETE OR UPDATE | `fn_blokir_ubah_log()` | Menolak perubahan yang dilarang pada log/konfirmasi. | tidak ditemukan referensi nama langsung |
| `mutasi_siswa` | `trg_audit_mutasi_siswa` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `nilai_ekskul` | `trg_00_kunci_sumber_rapor_ekskul_p9` | BEFORE INSERT OR DELETE OR UPDATE | `fn_kunci_sumber_rapor()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `nilai_ekskul` | `trg_audit_nilai_ekskul` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `nilai_ekskul` | `trg_kunci_ekskul_rapor_p6` | BEFORE INSERT OR DELETE OR UPDATE | `fn_kunci_rapor_final()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `nilai_ekskul` | `trg_nilai_ekskul_kunci_rapor` | BEFORE DELETE OR UPDATE | `fn_kunci_nilai_rapor()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `nilai_ekskul` | `trg_nilai_ekskul_validasi` | BEFORE INSERT OR UPDATE | `fn_nilai_ekskul_validasi()` | Menegakkan validasi domain sebelum perubahan. | tidak ditemukan referensi nama langsung |
| `nilai_siswa` | `trg_audit_nilai_siswa` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `orang_tua_wali` | `trg_audit_orang_tua_wali` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `pekerjaan` | `trg_audit_pekerjaan` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `pendaftaran_ppdb` | `trg_audit_pendaftaran_ppdb` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `pengajuan_perubahan` | `trg_audit_pengajuan_perubahan` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `pengguna` | `trg_audit_pengguna` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `pengumuman` | `trg_audit_pengumuman_p7` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `pengumuman_sasaran_kelas` | `trg_audit_pengumuman_kelas_p7` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `pengumuman_sasaran_role` | `trg_audit_pengumuman_role_p7` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `penilaian_kepribadian` | `trg_00_kunci_sumber_rapor_kepribadian_p9` | BEFORE INSERT OR DELETE OR UPDATE | `fn_kunci_sumber_rapor()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `penilaian_kepribadian` | `trg_audit_penilaian_kepribadian` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `penilaian_kepribadian` | `trg_kunci_kepribadian_rapor_p6` | BEFORE INSERT OR DELETE OR UPDATE | `fn_kunci_rapor_final()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `penilaian_kepribadian` | `trg_penilaian_kepribadian_kunci_rapor` | BEFORE DELETE OR UPDATE | `fn_kunci_nilai_rapor()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `penilaian_kepribadian` | `trg_penilaian_kepribadian_validasi` | BEFORE INSERT OR UPDATE | `fn_kepribadian_validasi()` | Menegakkan validasi domain sebelum perubahan. | tidak ditemukan referensi nama langsung |
| `penilaian_mapel` | `trg_00_kunci_sumber_rapor_mapel_p9` | BEFORE INSERT OR DELETE OR UPDATE | `fn_kunci_sumber_rapor()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `penilaian_mapel` | `trg_audit_penilaian_mapel` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `penilaian_mapel` | `trg_kunci_penilaian_mapel_rapor_p6` | BEFORE INSERT OR DELETE OR UPDATE | `fn_kunci_rapor_final()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `penilaian_mapel` | `trg_penilaian_mapel_kunci_rapor` | BEFORE DELETE OR UPDATE | `fn_kunci_nilai_rapor()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `penilaian_mapel` | `trg_penilaian_mapel_validasi` | BEFORE INSERT OR UPDATE | `fn_penilaian_validasi()` | Menegakkan validasi domain sebelum perubahan. | tidak ditemukan referensi nama langsung |
| `penugasan_wali_kelas` | `trg_audit_penugasan_wali_kelas` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `penugasan_wali_kelas` | `trg_sinkron_role_wali` | AFTER INSERT OR DELETE OR UPDATE | `sp_sinkron_role_penugasan()` | Menyinkronkan role dari perubahan penugasan. | tidak ditemukan referensi nama langsung |
| `periode_update` | `trg_audit_periode_update` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `periode_update` | `trg_konfirmasi_auto` | AFTER INSERT OR UPDATE OF status | `fn_buat_konfirmasi_data()` | Menegakkan aturan database pada perubahan baris. | tidak ditemukan referensi nama langsung |
| `prestasi_siswa` | `trg_audit_prestasi_siswa` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `rapor` | `trg_audit_rapor` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `rapor` | `trg_kunci_rapor_final_p6` | BEFORE INSERT OR DELETE OR UPDATE | `fn_kunci_rapor_final()` | Mengunci atau menolak perubahan sumber/rapor final. | tidak ditemukan referensi nama langsung |
| `ref_alasan_pengembalian` | `trg_audit_ref_alasan_pengembalian` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `ref_field_data` | `trg_audit_ref_field_data` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `sekolah` | `trg_audit_sekolah` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `semester` | `trg_audit_semester` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `semester` | `trg_sinkron_role_semester` | AFTER INSERT OR DELETE OR UPDATE | `sp_sinkron_role_penugasan()` | Menyinkronkan role dari perubahan penugasan. | tidak ditemukan referensi nama langsung |
| `sesi_absensi` | `audit_sesi_absensi_p4` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_absensi_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `sesi_absensi` | `trg_absensi_validasi_sesi` | BEFORE INSERT OR UPDATE | `fn_absensi_validasi_sesi()` | Menegakkan validasi domain sebelum perubahan. | tidak ditemukan referensi nama langsung |
| `siswa` | `trg_audit_siswa` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `status_siswa` | `trg_audit_status_siswa` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `tahun_ajaran` | `trg_audit_tahun_ajaran` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `tanda_tangan_dokumen` | `trg_audit_tanda_tangan_dokumen_p6` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |
| `tanda_tangan_pengguna` | `trg_audit_tanda_tangan_pengguna_p6` | AFTER INSERT OR DELETE OR UPDATE | `fn_audit_trail()` | Mencatat perubahan baris ke audit trail. | tidak ditemukan referensi nama langsung |

### Katalog view dan materialized view

| Jenis | Nama | Tujuan (dari nama objek) | Definisi |
|---|---|---|---|
| materialized view | `mv_rekap_kehadiran_harian` | Menyediakan rekap kehadiran harian. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_anomali_absensi_harian` | Menyediakan anomali absensi harian. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_antrean_verifikasi` | Menyediakan antrean verifikasi. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_dashboard_kepsek` | Menyediakan dashboard kepsek. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_jadwal_kelas_lengkap` | Menyediakan jadwal kelas lengkap. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_kelengkapan_data_kelas` | Menyediakan kelengkapan data kelas. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_log_audit_ringkas` | Menyediakan log audit ringkas. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_nilai_rata_siswa` | Menyediakan nilai rata siswa. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_nomor_urut_kelas` | Menyediakan nomor urut kelas. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_progres_konfirmasi_kelas` | Menyediakan progres konfirmasi kelas. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_progres_nilai` | Menyediakan progres nilai. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_rapor_siap_cetak` | Menyediakan rapor siap cetak. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_rekap_absensi_siswa` | Menyediakan rekap absensi siswa. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_rekap_kehadiran_siswa` | Menyediakan rekap kehadiran siswa. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_rekap_nilai_kelas` | Menyediakan rekap nilai kelas. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_ringkasan_sesi_absensi` | Menyediakan ringkasan sesi absensi. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_riwayat_mutasi` | Menyediakan riwayat mutasi. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_sesi_belum_diabsen` | Menyediakan sesi belum diabsen. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_siswa_belum_konfirmasi` | Menyediakan siswa belum konfirmasi. | `docs/bukti/12-views-inventory-scratch.txt` |
| view | `vw_statistik_ppdb` | Menyediakan statistik ppdb. | `docs/bukti/12-views-inventory-scratch.txt` |


### Bukti inventaris katalog lengkap

Jumlah dan definisi objek serta keluaran perintah katalog: [`01-db-inventory-scratch.txt`](./bukti/01-db-inventory-scratch.txt); hasil eksekusi setiap routine: [`03-routine-execution-scratch.txt`](./bukti/03-routine-execution-scratch.txt); definisi view: [`12-views-inventory-scratch.txt`](./bukti/12-views-inventory-scratch.txt). Pemetaan di atas tidak menggantikan pembacaan hasil individual atau fixture yang diperlukan.

## Pemutakhiran 2026-12-08 — verifikasi scratch Tahap 5–6

Harness baru `msbd_scratch_stage6_full_20261208` selesai dengan exit **0**: SQLite **300/300 tes, 3.618 assertions, 0 skipped**; integrasi PostgreSQL **18/18 tes, 1.153 assertions, 0 skipped**. Log harness: [`49-stage5-stage6-final-harness.txt`](./bukti/49-stage5-stage6-final-harness.txt).

Pemeriksaan yang kini terbukti lewat tes otomatis:

- Dashboard diuji untuk 17 akun demo menggunakan session fixture, dan beberapa route inti juga diuji untuk akun sekunder. Ini bukan uji login kata sandi nyata atau bukti bahwa seluruh halaman GET telah dibuka untuk setiap akun.
- Tiga input pencarian memakai payload SQL injection (`admin.staf`, `tu.siswa`, `tu.reset`) dan tidak mengembalikan data yang tidak semestinya.
- Akses HTTP langsung ke path file tanda tangan dan cap diuji untuk sembilan role; semua harus mendapat 403/404. Siswa ditolak membaca tanda tangan/path cap, PDF siswa ditolak, dan RLS mengisolasi rapor siswa lain.
- Pemeriksaan katalog menguji tabel ber-RLS memiliki policy atau tidak memiliki grant langsung bagi role aplikasi; seluruh role aplikasi tidak superuser dan `BYPASSRLS=false`. `urutan_dokumen` menjadi kasus default-deny: RLS aktif tanpa policy dan tidak diberi grant tabel kepada role aplikasi.
- Assignment guru ke rumpun berbeda ditolak constraint. Impor master guru/siswa diuji termasuk kegagalan baris kedua dan rollback baris pertama; impor ekstrakurikuler end-to-end belum dibuktikan oleh tes tersebut.
- Dua koneksi PostgreSQL menguji advisory lock transaksi; ini bukan uji race bisnis nilai-finalisasi atau pengesahan simultan.
- Lifecycle periode 2 untuk XII.3 diuji di `PostgresZDemoReportLifecycleTest`: nilai lengkap, finalisasi wali dan salin tanda tangan, pengajuan TU, pengesahan Kepsek dan salin tanda tangan, PDF resmi TU yang tercatat, rilis, serta akses siswa sebelum/sesudah rilis. Hasil katalog sesudah alur: status rapor `dirilis`, satu baris cetak, dua tanda tangan dokumen berlaku; lihat [`50-stage6-postworkflow-scratch.txt`](./bukti/50-stage6-postworkflow-scratch.txt).

Kegagalan iterasi pengembangan tidak disamarkan: percobaan awal memakai X MIA 2 gagal karena nilai semester sudah terkunci oleh rapor periode 1 yang dirilis; percobaan berikutnya menemukan fixture cutoff belum diisi; harness pertama lalu menemukan test workflow mengubah state sebelum test lain. Pengujian diperbaiki dengan memakai XII.3, menetapkan cutoff sementara, memulihkan tanggal/status periode, dan menempatkan test alur penuh setelah suite lain. Harness final di atas dijalankan pada scratch baru dan lulus. Batas lain tetap: browser E2E/login nyata belum dijalankan; race bisnis selain advisory lock belum diuji; Tahap 5 belum sepenuhnya ditutup.
