# R8 — Guru Mata Pelajaran

- Akun dashboard smoke terbaru: tujuh akun guru demo menuju `/guru` (lulus; bukti agregat `login-smoke-result.txt`).
- `PostgresP8DashboardTest.php` pada fresh scratch lulus 10/10, 501 assertions, exit 0; selain dashboard role, tes mengirim nilai pengetahuan/tugas dan nilai praktikum sesuai penugasan, lalu memverifikasi workflow rapor wali berubah menjadi perlu diperbarui.
- Tes role workflow juga memverifikasi penyimpanan absensi sesi, tetapi memakai akun role Wali Kelas, bukan Guru Mapel.
- Belum diuji: absensi sesi Guru Mapel sendiri, batas edit/salin blok, impor/ekspor nilai melalui UI, koreksi setelah tutup periode, serta penolakan akses ke kelas/mapel lain di browser.
- Status: **PARTIAL**; visual tidak diverifikasi.
