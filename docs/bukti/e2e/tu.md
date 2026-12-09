# R6 — Tata Usaha

- Akun dashboard smoke terbaru: `demo_tu`, route `/tu` (lulus; bukti agregat `login-smoke-result.txt`).
- `PostgresRoleWorkflowTest.php` pada scratch standar lulus dengan cakupan sesi menu, verifikasi/pengembalian PPDB, reset sandi, pembaruan data siswa, buka/tutup periode update, pengingat, workflow mutasi lintas TU–PKS 2–Kepsek, dan pemeriksaan akses. `PostgresAssessmentImportTest.php` lulus 1/1, 20 assertions; `PostgresReportWorkflowTest.php` lulus 1/1, 6 assertions.
- Siklus rapor standar teruji dari pengajuan TU, pencetakan PDF/catatan cetak, sampai rilis ke siswa: 1/1, 20 assertions, exit 0.
- Submission PPDB valid dengan empat upload PDF sintetis kini lulus pada scratch; status publik/read-back menunjukkan menunggu verifikasi dan seluruh file ada pada cloned storage. Target 2026/2027 dipilih eksplisit hanya sebagai konfigurasi uji, bukan target resmi. Detail: `ppdb-valid-submit-followup-20261208.txt`.
- Follow-up browser menguji dua keputusan TU pada pendaftaran sintetis: **Terima berkas** menjadikan 4/4 dokumen `valid` dan status `diverifikasi`; **Sahkan & buat akun siswa** menghasilkan status `diterima`, akun siswa aktif, 4/4 dokumen tertaut, dan keanggotaan kelas aktif. Reset sandi sementara melalui UI TU diikuti login siswa berhasil ke `/siswa`; sandi tidak dicatat. Kelas tujuan `X MIA 1` berasal dari konfigurasi uji, bukan target resmi sekolah. Akun TU sementara dinonaktifkan.
- Belum diuji: target tahun ajaran resmi, data induk penuh, antrean rapor UI, penerbitan/cetak kartu satuan/massal, PDF kartu/QR, legger, pengumuman lengkap, serta visual. Pendaftaran/dokumen/siswa fiktif tetap di clone, sehingga clone tidak boleh dipakai sebagai fixture bersih.
- Status: **PARTIAL**; visual tidak diverifikasi.
