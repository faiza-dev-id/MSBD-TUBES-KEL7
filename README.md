<div align="center">

# SIAKAD · SMA Swasta Methodist-2 Medan

**Sistem Informasi Akademik Terpadu Berbasis PostgreSQL Multi-Role & Row-Level Security**

*Tugas Besar Manajemen Sistem Basis Data (MSBD) — Kelompok 7*

[![PHP](https://img.shields.io/badge/PHP-%5E8.3-777BB4?style=for-the-badge&logo=php&logoColor=white)](composer.json)
[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](composer.json)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-18-4169E1?style=for-the-badge&logo=postgresql&logoColor=white)](database/schema/pgsql-schema.sql)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](package.json)
[![Pest](https://img.shields.io/badge/Pest-5.x-F28D1A?style=for-the-badge)](composer.json)

`9 Role & Multi-Role` · `SET ROLE + RLS` · `Stored Procedure & Trigger` · `JSONB Snapshot` · `PDF & QR Verification`

</div>

---

## Ringkasan Sistem

**MSBD-TUBES-KEL7** adalah sistem akademik *end-to-end* untuk **SMA Swasta Methodist-2 Medan** yang dirancang dengan arsitektur **database-first defense-in-depth** di atas **PostgreSQL 18**. Kontrol akses, integritas aturan sekolah, penguncian konkurensi, dan jejak audit tidak hanya dijaga di lapisan aplikasi Laravel, tetapi dipaksa langsung di dalam mesin basis data.

> **Keamanan & Aturan Lingkungan:** Seluruh data contoh dan akun demo bersifat **fiktif**. Tidak ada kredensial, `APP_KEY`, maupun backup data nyata yang disimpan di repositori. Operasi destruktif dan benchmark hanya dijalankan pada database uji berawalan `msbd_scratch_*`.

---

## Arsitektur Keamanan & Eksekusi Database

```mermaid
flowchart LR
    U["Pengguna (Web / Multi-Role)"] --> M["Middleware Laravel<br/>(EnsureRole · CheckPermission · SetAuditContext)"]
    M -->|"SET ROLE role_*"| PG["PostgreSQL 18"]
    M -->|"set_config('app.user_id', 'app.role')"| PG
    PG --> DCL["DCL Granular<br/>GRANT per Tabel & Kolom"]
    PG --> RLS["Row-Level Security (RLS)<br/>24 Tabel · 76 Policy"]
    PG --> PL["PL/pgSQL Routines & Triggers<br/>Validasi · FOR SHARE · Audit Append-Only"]
    PG --> ADV["Fitur Analitik & Snapshot<br/>CTE · Materialized View · JSONB"]
```

### Pilar Rekayasa Basis Data
- **Multi-Role & Switcher Dinamis:** 1 akun dapat memegang beberapa peran sekaligus melalui pivot `pengguna_role` (sinkron otomatis via trigger `sp_sinkron_role_penugasan()` saat penugasan mengajar/wali kelas berubah).
- **Hak Akses Berlapis:** Kombinasi *permission* aplikasi (`hak_akses` & `role_hak_akses`), `SET ROLE` per request pada koneksi PostgreSQL, `GRANT` granular hingga level kolom ([`02_privileges.sql`](database/sql/dcl/02_privileges.sql)), dan **Row-Level Security** tanpa `BYPASSRLS`.
- **Audit Append-Only:** Perubahan tabel kritis dan log login dicatat otomatis oleh trigger; operasi `UPDATE` dan `DELETE` pada `log_audit` ditolak oleh trigger `fn_blokir_ubah_log()`.
- **Konkurensi & Integritas Rapor:** Penguncian sumber nilai dengan `SELECT ... FOR SHARE` mencegah nilai diubah secara paralel ketika rapor sedang difinalisasi, dan snapshot rapor final dikunci dalam format JSONB kanonik (`fn_konten_kanonik_rapor`).
- **Kompatibel Tanpa Ekstensi Contrib:** Seluruh skema, indeks, dan *constraint* berjalan murni dengan bawaan PostgreSQL (`plpgsql`) tanpa ekstensi eksternal seperti `btree_gist` atau `pg_trgm`.

---

## Fitur Utama

| Modul | Kapabilitas Aplikasi | Implementasi PostgreSQL |
|---|---|---|
| **Autentikasi & Role** | 9 role operasional, pengalih role aktif, rate limiting login berbasis cache, reset sandi teraudit | `pengguna_role`, `hak_akses`, `SET ROLE`, `log_login` |
| **Akademik & Jadwal** | Kurikulum Merdeka (pemetaan fase X–XII), 1 guru = 1 rumpun, 8 jam pelajaran/hari (Senin–Jumat), cetak PDF jadwal | Constraint unik bentrok kelas/guru/ruang, trigger validasi rumpun & slot |
| **Absensi Per Jam** | Presensi guru mapel (`H/S/I/A/T`), salin slot berurutan, *prefill* izin/sakit wali kelas, koreksi terlambat beralasan | Fungsi `SECURITY DEFINER`, `fn_rekap_kehadiran` (`S > I > A`), `vw_anomali_absensi_harian`, `mv_rekap_kehadiran_harian` |
| **Penilaian & Impor** | Input Nilai Pengetahuan, Tugas, & Praktikum (Biologi/Kimia/Fisika), deskripsi otomatis, impor massal CSV/XLSX | `fn_deskripsi_capaian`, `skala_deskripsi_capaian`, staging & `sp_terapkan_impor` |
| **Siklus Rapor & QR** | Alur **Draf → Final (Wali + TTD) → Diajukan (TU) → Disahkan (Kepsek + TTD) → Cetak PDF + Cap → Dirilis** (1 lembar Sumatif & 4 lembar UAS) | `sp_generate_rapor`, `sp_finalisasi_rapor`, `sp_ajukan_rapor`, `sp_sahkan_rapor`, `sp_rilis_rapor`, snapshot JSONB, `fn_verifikasi_dokumen` |
| **Kesiswaan, Sarpras & TU** | Kartu pelajar PDF (8/A4) + kartu digital QR, legger PDF/XLSX historis, mutasi berjenjang, kondisi ruang kelas, PPDB 4 langkah, pengumuman bertarget | `sp_terbitkan_kartu`, RLS kartu & pengumuman, audit cetak `cetak_dokumen` |
| **Dashboard Operasional** | Ringkasan real-time per role, statistik database, status migration, dan pembacaan metadata backup terbaru | `fn_dashboard_progres_guru`, `fn_dashboard_progres_wali`, `pg_database_size` |

---

## Sembilan Role Pengguna

| Kode Role | Lingkup Utama |
|---|---|
| `admin` | Manajemen akun pengguna/staf, multi-role, reset sandi staf & siswa, impor master CSV/XLSX, referensi, pengaturan teknis, log login & jejak audit |
| `kepsek` | Pengawasan akademik & audit, tanda tangan digital Kepsek, pengesahan rapor massal, persetujuan mutasi, legger |
| `pks_kurikulum` | Master mapel/kelas/semester/periode, penugasan guru & wali, penyusunan jadwal pelajaran, pembukaan kembali rapor, target PPDB, legger |
| `pks_kesiswaan` | Koreksi absensi terlambat, master ekstrakurikuler & impor nilai ekskul, prestasi siswa, rekomendasi mutasi, persetujuan cetak ulang kartu |
| `pks_sarpras` | Pemantauan kondisi & kapasitas ruang kelas, pemantauan jadwal ruang harian, pengelolaan pengumuman |
| `tu` | Verifikasi PPDB, data induk siswa, pengajuan & pencetakan rapor resmi (PDF bercap), rilis rapor, kartu pelajar, mutasi, reset sandi siswa |
| `wali_kelas` | Validasi pengajuan ubah data siswa, izin/sakit sehari, kepribadian & catatan wali, finalisasi rapor + TTD digital, legger |
| `guru_mapel` | Input absensi per jam sesuai jadwal mengajar, input nilai pengetahuan/tugas/praktikum per periode |
| `siswa` | Jadwal, rekap kehadiran, rapor dirilis (*read-only*), kartu pelajar digital, konfirmasi & pengajuan perubahan data |

---

## Tech Stack

| Lapisan | Teknologi |
|---|---|
| **Backend** | PHP `^8.3`, Laravel Framework `^13.17`, Laravel Sanctum `^4.0` |
| **Database** | PostgreSQL 18 (PL/pgSQL, RLS, Materialized View, JSONB, B-Tree & GiST index) |
| **Frontend** | Blade Templates, Tailwind CSS `v4`, Alpine.js `^3.17`, Vite `v8`, GSAP, Lenis, Motion |
| **Dokumen & Impor** | `barryvdh/laravel-dompdf` `^3.1`, `endroid/qr-code` `6.0`, `phpoffice/phpspreadsheet` `^5.12` |
| **Quality & Testing** | Pest `^5.3`, Laravel Pint `^1.27`, Playwright (E2E browser smoke) |

---

## Instalasi & Menjalankan Secara Lokal (Windows + PowerShell)

### Prasyarat
- **PHP `^8.3`** dan **Composer**
- **PostgreSQL 18** (`psql`, `pg_dump`, `pg_restore` tersedia) dengan role aplikasi sesuai [`database/sql/dcl/02_privileges.sql`](database/sql/dcl/02_privileges.sql)
- **Node.js** dan **npm**

### Langkah Setup

1. **Instal dependensi backend & frontend**
   ```powershell
   composer install
   npm install
   ```

2. **Siapkan konfigurasi `.env` lokal**
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```
   > Lengkapi variabel `DB_HOST_*`, `DB_PORT_*`, `DB_DATABASE_*`, `DB_USERNAME_*`, `DB_PASSWORD_*` pada `.env` lokal serta `DEMO_ROLE_PASSWORD` jika ingin membuat akun demo. Jangan membagikan `.env` atau mencetak kredensial ke log.

3. **Bootstrap database kosong/scratch dari schema snapshot + migration lanjutan + seeder**
   ```powershell
   php artisan migrate:fresh --database=pgsql_owner --schema-path=database/schema/pgsql-schema.sql --seed
   php artisan db:cek-role
   ```
   > ⚠️ **Perhatian:** `migrate:fresh` menghapus seluruh tabel pada database target. Jalankan hanya pada database kosong atau `msbd_scratch_*`. Repositori mendukung bootstrap via snapshot [`database/schema/pgsql-schema.sql`](database/schema/pgsql-schema.sql) (migration 1–28 sudah tercatat di dump) diikuti migration lanjutan.

4. **Build aset dan jalankan server lokal**
   ```powershell
   npm run build
   php artisan serve
   ```

---

## Akun Demo & Dataset Performa

Jalankan seeder demo lokal (hanya untuk environment lokal & data fiktif):

```powershell
php artisan db:seed --database=pgsql_owner
```

<details>
<summary><strong>Daftar 17 Akun Demo Fiktif (Password diambil dari <code>DEMO_ROLE_PASSWORD</code> lokal)</strong></summary>

| Username | Role Utama | Username | Role Utama |
|---|---|---|---|
| `demo_admin` | `admin` | `demo_guru_fisika` | `guru_mapel` |
| `demo_kepsek` | `kepsek` | `demo_guru_inggris` | `guru_mapel` |
| `demo_pks_kurikulum` | `pks_kurikulum` | `demo_guru_mandarin` | `guru_mapel` |
| `demo_pks_kesiswaan` | `pks_kesiswaan` | `demo_guru_informatika` | `guru_mapel` |
| `demo_pks_sarpras` | `pks_sarpras` | `demo_guru_agama` | `guru_mapel` |
| `demo_tu` | `tu` | `demo_guru_pancasila` | `guru_mapel` |
| `demo_wali_kelas` | `wali_kelas` | `demo_siswa` | `siswa` |
| `demo_wali_kelas_2` | `wali_kelas` | `demo_siswa_rapor` | `siswa` |
| `demo_guru_mapel` | `guru_mapel` | | |

</details>

### Dataset Benchmark Skala Besar (Hanya `msbd_scratch_*`)
Command berikut men-seed **2.000 siswa, 60 kelas, 80 guru, 180 hari efektif, ~2,88 juta `detail_absensi`**, serta 6.000 nilai/draf rapor dengan trigger audit tetap aktif:

```powershell
$env:DB_CONNECTION = 'pgsql_maintenance'
$env:DB_DATABASE_MAINTENANCE = 'msbd_scratch_perf'
php artisan demo:seed-besar --confirm
Remove-Item Env:\DB_CONNECTION, Env:\DB_DATABASE_MAINTENANCE
```

---

## Pengujian, Validasi & Generasi Dokumentasi

### 1. Harness Terpadu (SQLite + Live PostgreSQL Scratch)
Membangun ulang database scratch `msbd_scratch_*`, menerapkan schema + migration + seeder + DCL, lalu menjalankan seluruh suite SQLite dan integrasi PostgreSQL:

```powershell
.\scripts\run-all-tests.ps1 -ScratchDatabase msbd_scratch_uji
```

### 2. Pengujian Cepat, Lint & Build
```powershell
$env:DB_CONNECTION = "sqlite"; $env:DB_DATABASE = ":memory:"; $env:DB_URL = ""
php artisan test
php vendor/bin/pint --test
npm run build
php artisan route:list
```

### 3. Generate Ulang ERD, Kamus Data & Matriks Hak Akses dari Katalog DB
```powershell
php artisan db:generate-docs --connection=pgsql_maintenance
```
*(Menolak database yang namanya bukan `msbd_scratch_*`.)*

---

## Backup, Recovery & Demo Konkurensi (TCL)

| Operasi | Perintah | Keterangan |
|---|---|---|
| **Backup tervalidasi** | `.\scripts\backup.ps1` | Membuat dump `pg_dump -Fc`, memvalidasi via `pg_restore --list`, menjaga retensi file, dan memperbarui `storage/app/private/backups/latest.json` untuk Dashboard Admin. |
| **Restore ke scratch** | `.\scripts\restore.ps1 -BackupFile .\backup\<nama>.dump -TargetDatabase msbd_scratch_restore` | Selalu membuat database baru berawalan `msbd_scratch_*`; tidak menimpa target yang sudah ada. |
| **Demo Deadlock 2 Sesi** | `psql -X -U app_owner -d msbd_scratch_uji -v session_a=true -f database/sql/demo/deadlock_demo.sql` | Jalankan hampir bersamaan dengan `-v session_a=false` di terminal kedua untuk mendemonstrasikan deteksi deadlock PostgreSQL (`COMMIT` vs rollback korban). |
| **Benchmark EXPLAIN** | `psql -X -v ON_ERROR_STOP=1 -U app_owner -d msbd_scratch_uji -f database/sql/demo/benchmark_p9.sql` | Mengukur `EXPLAIN (ANALYZE, BUFFERS, VERBOSE)` untuk rekap absensi, progres nilai, jumlah rapor aktif, dan anomali absensi. |

---

## Peta Dokumentasi Proyek

| Dokumen | Isi |
|---|---|
| [`docs/SPEC_ROMBAK_V3.md`](docs/SPEC_ROMBAK_V3.md) | Spesifikasi arsitektur, aturan domain, alur rapor, dan matriks hak akses |
| [`docs/PROGRESS.md`](docs/PROGRESS.md) | Log progres per fase (P0–P9) dan catatan validasi E2E |
| [`docs/ERD_V3.md`](docs/ERD_V3.md) & [`docs/KAMUS_DATA.md`](docs/KAMUS_DATA.md) | Diagram ERD Mermaid dan kamus data otomatis dari katalog PostgreSQL |
| [`docs/MATRIKS_HAK_AKSES.md`](docs/MATRIKS_HAK_AKSES.md) | Pemetaan permission terhadap 9 role |
| [`docs/KEAMANAN.md`](docs/KEAMANAN.md) | Arsitektur `SET ROLE`, RLS, allowlist routine, dan audit append-only |
| [`docs/OPTIMASI.md`](docs/OPTIMASI.md) | Hasil pengukuran `EXPLAIN (ANALYZE, BUFFERS)` sebelum/sesudah indeks |
| [`docs/TCL_DAN_KONKURENSI.md`](docs/TCL_DAN_KONKURENSI.md) | Skenario transaksi, *savepoint*, *row-level lock*, dan deadlock |
| [`docs/BACKUP_RECOVERY.md`](docs/BACKUP_RECOVERY.md) & [`docs/TEKNOLOGI_LANJUTAN.md`](docs/TEKNOLOGI_LANJUTAN.md) | Prosedur backup/restore dan catatan JSONB / Materialized View |
| [`docs/SKRIP_DEMO.md`](docs/SKRIP_DEMO.md) & [`docs/PANDUAN_COBA_RAPOR.md`](docs/PANDUAN_COBA_RAPOR.md) | Panduan demo presentasi 15 menit & simulasi alur rapor lintas role |
| [`docs/AUDIT_RUBRIK.md`](docs/AUDIT_RUBRIK.md) & [`docs/ASUMSI_DAN_KONFIRMASI.md`](docs/ASUMSI_DAN_KONFIRMASI.md) | Audit kesesuaian rubrik, temuan terbuka, dan asumsi sekolah |
