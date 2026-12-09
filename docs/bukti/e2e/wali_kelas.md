# R7 — Wali Kelas

- Akun dashboard smoke terbaru: `demo_wali_kelas` dan `demo_wali_kelas_2`, route `/wali` (lulus; bukti agregat `login-smoke-result.txt`).
- Rerun pada clone standar terverifikasi: `PostgresRoleWorkflowTest.php` 1/1, 397 assertions, exit 0; mencakup menu, persetujuan perubahan data siswa, catatan wali, absensi per jam, periode update, notifikasi, mutasi bersama TU/PKS/Kepsek, dan pemeriksaan akses.
- `PostgresDraftReportPreviewTest.php` lulus 1/1, 12 assertions, exit 0 untuk pratinjau PDF berdasarkan kepribadian/kehadiran; siklus rapor periode standar lulus 1/1, 20 assertions sampai tampilan siswa setelah rilis.
- Tes P8 juga memverifikasi perubahan nilai Guru Mapel menandai draf wali untuk diperbarui, legger terfilter, dan ekspor XLSX.
- Belum diuji: aspek kepribadian lengkap melalui form UI, jumlah halaman seluruh templat, finalisasi melalui kanvas, serta seluruh larangan akses.
- Status: **PARTIAL**; visual tidak diverifikasi.
