# R4 — PKS Kesiswaan

**Status: PARTIAL / FAIL.** Browser create/read-back, update/read-back, dan delete prestasi kini lulus pada scratch. Alur R4 lainnya masih belum lengkap.

## Lingkungan dan isolasi

- Database target: `msbd_scratch_e2e_rerun_20261208_1510`; `e2e-runtime-check.php` mengonfirmasi `current_database` sama dengan target dan `storage_path` mengarah ke cloned storage.
- Server PHP 8.4.12 berjalan pada `127.0.0.1:8081`; semua browser request menggunakan database dan storage klon.
- GET `/masuk` awalnya memberi HTTP 503 karena file maintenance tersalin pada cloned storage. Hanya `framework/maintenance.php` dan `framework/down` di cloned storage yang dihapus; setelah itu GET `/masuk` memberi HTTP 200. Storage utama tidak disentuh.
- Playwright 1.65.2 dijalankan dari direktori sementara session-state; tidak mengubah manifest proyek.
- Satu probe runtime awal keliru memakai `pgsql_maintenance` ke `msbd_tubes_kel7` karena `DB_DATABASE_MAINTENANCE` tidak dioverride. Probe hanya menjalankan `SELECT current_database()`; tidak ada write/DDL. Server dihentikan, lalu probe berikutnya mencetak dan memverifikasi seluruh nama koneksi scratch.

## Browser dan route smoke

Satu run baca-saja berakhir **exit 0**: login `demo_pks_kesiswaan` mendapat redirect 302 ke `/kesiswaan`; dashboard, koreksi absensi, ekstrakurikuler, prestasi, mutasi, kartu, dan pengumuman semuanya HTTP 200 dengan penanda konten yang sesuai. Templat impor nilai ekskul menghasilkan HTTP 200 `text/csv`.

- Koreksi absensi menampilkan 1 form data; tidak disimpan agar tidak menambah perubahan/audit tanpa perlu.
- Form prestasi memiliki 33 pilihan siswa aktif.
- Rekomendasi mutasi dan keputusan cetak ulang masing-masing memiliki 0 pengajuan menunggu, jadi alur keputusan tidak dapat diuji.
- Run route smoke: [`pks-kesiswaan-browser-pass.txt`](./pks-kesiswaan-browser-pass.txt).

## Kegagalan simpan prestasi

Run sebelum perbaikan gagal: **exit 1, HTTP 500, SQLSTATE `42501`**, `permission denied for table keanggotaan_kelas`. Bukti privilege menunjukkan role hanya memiliki SELECT kolom. Bukti: [`pks-kesiswaan-browser-result.txt`](./pks-kesiswaan-browser-result.txt), [`pks-kesiswaan-membership-privilege.txt`](./pks-kesiswaan-membership-privilege.txt).

Akar masalah: `storeAchievement()` memakai Query Builder `exists()`, yang menghasilkan `SELECT *` dan memerlukan SELECT tingkat tabel. Perbaikan lokal kini membaca hanya `id_keanggotaan` dengan `value('id_keanggotaan')`; tidak ada grant yang diperlebar. Tes regresi PostgreSQL pada klon mengonfirmasi table SELECT tetap false, column SELECT true, POST berhasil, dan GET read-back menampilkan marker dengan konteks database/role/pengguna yang benar: **1/1 lulus, 15 assertion, exit 0**. Transaksi uji di-rollback.

Browser smoke lama gagal karena harness memeriksa pesan toast segera sesudah redirect. POST telah menyimpan record; pemeriksaan GET browser baru kemudian menampilkan record tersebut. Harness diperbaiki untuk memvalidasi payload toast dan menunggu toast tampak sebelum memeriksa read-back. Rerun final berhasil membuat, membaca, memperbarui, membaca kembali, dan menghapus record fiktif (**exit 0**). Query pascates memastikan 0 record uji tersisa; tidak ada grant baru. Bukti: [`pks-kesiswaan-browser-smoke-final-20261209.txt`](./pks-kesiswaan-browser-smoke-final-20261209.txt).

## Belum terverifikasi

Belum diuji: simpan koreksi absensi; tambah/ubah/nonaktifkan kegiatan; impor selain unduh templat; keputusan rekomendasi mutasi dan cetak ulang (tidak ada antrean); serta CRUD pengumuman. Visual/screenshot tidak diverifikasi. Tidak ada perubahan pada `.env`, password, grant, database utama, atau storage utama.

## Rerun fresh scratch V2 — 2026-12-09

- `msbd_scratch_e2e_v2_role_20261209_1705` dibangun ulang penuh. Login dan tujuh route utama HTTP 200.
- Koreksi absensi dibaca sebagai lima form, tidak disimpan.
- Templat impor ekstrakurikuler HTTP 200 `text/csv`.
- CRUD prestasi uji dibuat, diperbarui, dibaca kembali, dan dihapus; query cleanup memastikan fixture nol.
- Antrean mutasi dan keputusan cetak ulang kosong. Cakupan R4 masih tidak lengkap untuk tindakan nyata pada antrean tersebut.
- Bukti: `pks-kesiswaan-v2-fresh-scratch-20261209.txt`.
