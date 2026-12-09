# R9 — Siswa

- Akun dashboard smoke terbaru: `demo_siswa` dan `demo_siswa_rapor`, route `/siswa` (lulus; bukti agregat `login-smoke-result.txt`).
- Tes negatif terarah `role_siswa` untuk rapor/path siswa lain: 1/1, 13 assertion, pada `msbd_scratch_e2e`.
- Temuan: snapshot rapor historis `demo_siswa_rapor` berisi Fase E; pilihan produk terbaru adalah SPEC XII MIA 7/Fase F. Data final tidak ditulis ulang.
- Smoke browser terarah pada `msbd_scratch_e2e_rerun_20261208_2050`: dua akun tersebut mendapat HTTP 200 pada `/siswa/rapor` dan menampilkan informasi rapor. Halaman kartu juga HTTP 200, tetapi kedua fixture tidak memiliki kartu terbit (tidak ada sisi depan/belakang atau tautan PDF); penerbitan dan unduhan kartu belum teruji. Output: [`siswa-personal-smoke-inline-20261208.txt`](./siswa-personal-smoke-inline-20261208.txt).
- Belum diuji: seluruh navigasi siswa, isi rapor web dan larangan PDF, download PDF kartu sendiri, QR, kartu orang lain, profil/upload, konfirmasi data, dan logout.
- Status: **PARTIAL**; visual tidak diverifikasi.
