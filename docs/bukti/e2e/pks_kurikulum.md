# R3 — PKS Kurikulum

**Status: PARTIAL.** Browser smoke pada klon berhasil; alur tulis dan eksekusi bisnis belum dijalankan.

## Lingkungan dan isolasi

- Database: `msbd_scratch_e2e_rerun_20261208_1510`, koneksi aplikasi `pgsql`.
- Storage: klon pada direktori session-state `files/storage-e2e`.
- Pemeriksaan runtime mencetak `DB_DATABASE=msbd_scratch_e2e_rerun_20261208_1510`, `current_database=msbd_scratch_e2e_rerun_20261208_1510`, dan storage path klon; exit 0.
- Server E2E merespons `GET /masuk` dengan HTTP 200. Password dibaca dari `DEMO_ROLE_PASSWORD` tanpa dicetak.

## Hasil browser

Satu run browser lengkap berakhir **exit 0**. Kredensial tidak valid ditolak dan login `demo_pks_kurikulum` berhasil membuka `/kurikulum`. Transkrip keluaran: [`pks-kurikulum-browser-pass.txt`](./pks-kurikulum-browser-pass.txt).

Semua 13 halaman berikut mengembalikan HTTP 200, berisi konten yang diharapkan, dan tidak menampilkan halaman error aplikasi:

| Area | Route |
|---|---|
| Dashboard | `/kurikulum` |
| Kelas dan wali | `/akademik/kelas` |
| Kenaikan kelas | `/akademik/kenaikan` |
| Konfigurasi | `/akademik/konfigurasi`, `/akademik/konfigurasi/tahun-ajaran`, `/akademik/konfigurasi/semester`, `/akademik/konfigurasi/mapel` |
| Jadwal | `/akademik/jadwal` |
| Penilaian | `/akademik/penilaian` |
| Target PPDB | `/akademik/ppdb-target` |
| Alur rapor | `/akademik/rapor/alur` |
| Legger | `/legger` |
| Pengumuman | `/pengumuman` |

Interaksi tambahan:

- Filter kenaikan kelas memakai query tahun ajaran, tingkat, dan program: **PASS**, dua pilihan tahun tersedia. Eksekusi kenaikan **tidak dilakukan**.
- Pemilih mapel kegiatan non-akademik pada editor jadwal: **PASS**.
- PDF jadwal: HTTP 200, `application/pdf`, signature `%PDF`, **979.879 byte**.
- Form buka kembali rapor menampilkan batas alasan minimal 10 karakter: **PASS**; form tidak dikirim.
- Skrip yang disimpan: [`pks-kurikulum-browser-smoke.cjs`](./pks-kurikulum-browser-smoke.cjs).

## Batas verifikasi

Tidak ada form bisnis yang disubmit; tidak ada kelas, penugasan, nilai, periode, target PPDB, rapor, atau pengumuman yang diubah. Login gagal/berhasil hanya berjalan terhadap database klon. Pengujian ini mengamati DOM dan respons HTTP, bukan pemeriksaan visual screenshot.

Belum diverifikasi: CRUD kelas/wali; bentrok guru/kelas dan simpan jadwal; eksekusi kenaikan; perubahan konfigurasi/periode/nilai/target PPDB; buka kembali rapor; filter/ekspor Legger; CRUD pengumuman; dan validasi alur tulis/database untuk seluruh fitur tersebut.

Percobaan awal memasukkan `/akun/sandi` menghasilkan HTTP 404. Route itu di luar checklist R3, sehingga probe dihapus dan tidak dianggap temuan aplikasi R3. Tiga pengulangan berikutnya gagal menunggu redirect login valid (`page.waitForURL` timeout); penyebabnya belum dikonfirmasi. Keluaran kegagalan terakhir: [`pks-kurikulum-browser-result.txt`](./pks-kurikulum-browser-result.txt). Karena itu hasil R3 tetap parsial dan run sukses pertama tidak dianggap bukti bahwa pengulangan stabil.
