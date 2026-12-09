# Bukti E2E — percobaan ulang submit PPDB (2026-12-09)

## Lingkungan dan isolasi

- Database uji baru: `msbd_scratch_ppdb_submit_20261209_1030`, owner `app_owner`; dibuat dari scratch yang telah tervalidasi. Clone storage terpisah berisi 459 file saat baseline.
- Preflight sebelum startup: **13/13 koneksi PostgreSQL** menuju database uji dan `LARAVEL_STORAGE_PATH` cocok dengan clone.
- Server PHP pada `127.0.0.1:8096`: `/up` HTTP 200; proses PID 21224 dihentikan setelah percobaan dan port diverifikasi tertutup.
- Tidak mengubah `.env`, database utama, storage utama, atau source produksi. Password demo tidak dicatat.

## Hasil browser

Runner [`ppdb-valid-submit-browser-smoke.cjs`](./ppdb-valid-submit-browser-smoke.cjs) mengatur target sementara lewat UI PKS Kurikulum, mengisi empat langkah dengan data fiktif, memilih kelas, melewati validasi browser, dan memilih empat PDF sintetis.

Pada percobaan akhir, login operator, halaman target yang awalnya kosong, penyimpanan target `3`, halaman PPDB, 120 opsi kelas, pilihan provinsi/kota, validasi langkah, empat file, halaman pemeriksaan, serta persetujuan orang tua teramati PASS. Saat tombol **Kirim pendaftaran** ditekan, `POST /ppdb` membalas HTTP 302 tetapi browser kembali ke `/ppdb`, bukan `/ppdb/status`. Runner berakhir **exit code 1**; bukti keluaran mentah: [`ppdb-valid-submit-browser-smoke-final-20261209.txt`](./ppdb-valid-submit-browser-smoke-final-20261209.txt).

Percobaan harness sebelumnya juga dicatat. Awalnya provinsi dipilih dua kali sehingga lookup kota dependen mengosongkan nilai kota; runner diperbaiki untuk menunggu respons lookup dan menghindari pemilihan ganda. Percobaan berikutnya menemukan nilai RT/RW generik melebihi batas server; nilainya diperbaiki menjadi `001`/`002`. Meskipun demikian, percobaan akhir tetap menerima redirect kembali ke formulir. Penyebab validasi sisi server yang tersisa belum teridentifikasi; tidak ada dasar untuk menyimpulkan bahwa source aplikasi rusak atau menyatakan submit lulus.

## Read-back dan cleanup

- Read-back maintenance pada scratch sesudah percobaan akhir: **0 pendaftaran**, **0 akun calon siswa**, **0 dokumen terkait**. Penyimpanan target sementara bernilai `3` hanya pada scratch uji.
- Perbandingan storage clone terhadap baseline: 459 file sebelum dan sesudah, **0 path baru**.
- Database scratch uji dihapus setelah memastikan tidak ada koneksi aktif; read-back memastikan database tidak ada. Folder storage clone spesifik dan 10 log server sementara dihapus. Server/port tidak tertinggal.
- Percobaan valid submit/TU/siswa terdahulu pada clone berbeda tetap tercatat di [`ppdb-valid-submit-followup-20261208.txt`](./ppdb-valid-submit-followup-20261208.txt), tetapi log tersebut tidak menyertakan exit code runner. Karena itu, percobaan ulang ini tidak menggantikannya menjadi PASS dengan bukti exit-code baru.

## Verdict

```text
environment:
  docker: UNAVAILABLE — `Get-Command docker` tidak menemukan CLI.
  node: AVAILABLE — `node --version` menghasilkan `v25.6.1`.
  playwright: AVAILABLE — Playwright 1.65.2 dengan Chromium headless.
  infra-tier: PRIMARY(local PostgreSQL scratch).
  browser-tier: PRIMARY(Playwright).
startup: PASS — exit_code: 0; server siap, /up HTTP 200, dihentikan dengan PID yang diverifikasi.
integration: UNVERIFIED — exit_code: N/A; tidak ada suite integrasi dijalankan untuk percobaan ini.
e2e: FAIL — exit_code: 1; validasi browser sampai pemeriksaan dicapai, tetapi POST /ppdb 302 kembali ke formulir; tidak ada baris persistensi.
overall: PARTIAL/FAIL — sebab validasi server belum terdiagnosis; cakupan R0–R9 dan matriks route-role penuh masih terbuka.
```

## Diagnosis dan rerun final (2026-12-09)

- Run diagnostik berikutnya mempertahankan database dan storage clone terisolasi, memverifikasi 13/13 koneksi aplikasi, serta memastikan `/up` dan `/ppdb` memberi HTTP 200.
- Akar redirect ditemukan pada runner, bukan pada aplikasi: helper pengisian hanya memilih input dengan atribut `data-wajib`, sementara jenis kelamin adalah radio wajib tanpa atribut tersebut. Server menyimpan error validasi `jenis_kelamin`; FormData yang dikirim tidak memuat field itu.
- Runner diperbaiki secara sempit dengan memilih radio `P` untuk data fiktif dan menambahkan assertion bahwa `jenis_kelamin` ada di FormData. Tidak ada validasi atau ekspektasi aplikasi yang dilemahkan, dan tidak ada source produksi yang diubah.
- Rerun final mencapai halaman status dengan status “Menunggu verifikasi”: **17/17 checks, 0 gagal, exit code 0**. Server-side read-back mencatat `POST /ppdb` HTTP 302 menuju `/ppdb/status` tanpa error validasi. Bukti mentah: [`ppdb-submit-validation-diagnostic-20261209-0846.txt`](./ppdb-submit-validation-diagnostic-20261209-0846.txt); screenshot: [`ppdb-submit-status-20261209-0846.png`](./ppdb-submit-status-20261209-0846.png).
- Read-back scratch menunjukkan 2 pendaftaran total, termasuk 1 pendaftaran baru berstatus `menunggu`; test data seluruhnya fiktif. Database scratch khusus dihapus setelah memastikan tidak ada koneksi aktif; cloned storage khusus sebanyak 13.611 file dihapus; port 8097 dan 8098 tertutup. `.env`, database utama, storage utama, dan source produksi tidak berubah.
- Screenshot status memperlihatkan logo publik tidak termuat. Temuan aset/branding ini tetap terbuka untuk ditangani terpisah; keberhasilan submit tidak menyatakan seluruh tampilan PPDB lulus.
- Dengan demikian, percobaan gagal yang dicatat pada verdict historis di atas telah disupersede oleh rerun sukses untuk submit/persistensi saja. Verifikasi pemrosesan oleh TU, login siswa setelah validasi, serta cakupan R0–R9 dan matriks penuh tetap belum lengkap; E2E keseluruhan **PARTIAL/FAIL**.
