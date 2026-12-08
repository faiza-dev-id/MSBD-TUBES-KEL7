# Panduan Mencoba Alur Rapor

## Batas keselamatan

- Jalankan aplikasi dan perintah demo hanya terhadap database lokal bernama `msbd_scratch_*` yang sudah dimigrasikan, di-seed, dan diberi DCL.
- Jangan arahkan langkah ini ke `msbd_tubes_kel7`. Jangan mengubah `.env`; pastikan koneksi proses aplikasi memang menunjuk ke scratch sebelum login.
- Perintah pengisian nilai hanya berjalan pada `APP_ENV=local`, koneksi PostgreSQL owner/maintenance, dan database `msbd_scratch_*`. Semua nilai yang dibuatnya bersifat fiktif.
- Akun demo memakai kata sandi lokal yang telah disiapkan untuk instalasi. Jangan menaruh kata sandi, `APP_KEY`, atau nilai rahasia lain di dokumen, tangkapan layar, atau log.
- Harness penuh menguji siklus periode 2 dan meninggalkan rapor rilis di database scratch yang dibangunnya. Untuk mengulang langkah secara manual dari status awal, gunakan scratch baru yang sudah di-seed tetapi belum menjalankan siklus tersebut.

## 1. Melihat rapor yang sudah dirilis sebagai siswa

Fixture rapor periode 1 untuk `demo_siswa_rapor` berada di kelas **XII MIA 7**, Fase E, semester Ganjil 2026/2027.

1. Pastikan server lokal memakai database scratch yang dimaksud.
2. Masuk sebagai `demo_siswa_rapor`.
3. Buka **Rapor Saya** (`/siswa/rapor`).
4. Pilih semester **Ganjil 2026/2027**, lalu pilih periode pertama yang berstatus dirilis.
5. Periksa identitas snapshot, nilai mata pelajaran, praktikum, kepribadian, dan ketidakhadiran.

Halaman siswa hanya-baca. Unduh/cetak PDF tidak tersedia bagi siswa; catatan halaman menjelaskan bahwa rapor resmi diterima langsung dari wali kelas.

> **Catatan data acuan:** data demo yang mereplikasi Lampiran B ditempatkan di XII MIA 7/Fase E (XII + Ganjil). Dokumen memakai nama kelas kanonis; sekolah perlu mengonfirmasi apakah format tersebut cocok dengan dokumen resminya.

## 2. Mencetak rapor resmi sebagai Tata Usaha

1. Masuk sebagai `demo_tu`.
2. Buka **Rapor dan Finalisasi** (`/tu/rapor/alur`).
3. Pilih semester Ganjil 2026/2027, kelas XII MIA 7, dan periode pertama.
4. Pastikan status rapor sudah **Disahkan** atau **Dirilis**.
5. Gunakan aksi PDF resmi pada baris rapor. PDF resmi hanya tersedia untuk Tata Usaha dan dicatat pada `cetak_dokumen`.
6. Setelah PDF berhasil dibuka/diunduh, periksa bahwa dokumen resmi memuat tanda tangan wali/Kepsek dan cap yang dirender server.
7. Untuk UAS, periksa PDF terdiri dari empat lembar lengkap; Laporan Sumatif 1 dan 2 memakai PDF ringkas satu lembar.

Jangan membuka path berkas cap atau tanda tangan secara langsung. Berkas disimpan privat dan bukan URL publik.

## 3. Menjalankan alur periode 2 pada scratch

Gunakan **XII MIA 3** dan akun siswa `demo_siswa`. Akun `demo_siswa_rapor` di XII MIA 7 sudah memiliki rapor periode 1 yang dirilis; penilaian semester kelas itu terkunci dan tidak cocok untuk menguji input periode 2.

### Persiapan periode dan nilai

1. Masuk sebagai `demo_pks_kurikulum`, buka **Penilaian Akademik** (`/akademik/penilaian`), lalu cari periode kedua pada semester aktif Ganjil 2026/2027.
2. Atur **Status** menjadi **Dibuka**. Isi tanggal mulai input, akhir input, dan cutoff kehadiran sesuai tanggal pengujian. Simpan periode. Perubahan ini hanya untuk scratch.
3. Dari PowerShell di root repository, pastikan proses mengarah ke scratch lokal dan jalankan:

   ```powershell
   php artisan demo:lengkapi-nilai --kelas="XII MIA 3" --periode=2
   ```

4. Perintah mengisi nilai mapel dan praktikum deterministik pada rentang 70–100 serta kepribadian A. Nilai yang sudah ada dipertahankan. Bila perintah gagal, baca alasan yang ditampilkan; jangan mengulang pada database utama.

### Tanda tangan dan cap

5. Masuk sebagai `demo_wali_kelas`, buka **Tanda Tangan** (`/wali/tanda-tangan`), lalu unggah tanda tangan PNG/JPEG milik pengguna. Wali kelas harus mempunyai tanda tangan aktif sebelum finalisasi.
6. Masuk sebagai `demo_kepsek`, buka **Tanda Tangan** (`/kepsek/tanda-tangan`), lalu pastikan ada tanda tangan aktif. Bila belum, unggah berkas tanda tangan yang sah.
7. Masuk sebagai `demo_tu`, buka **Cap dan Identitas Dokumen** (`/tu/identitas-dokumen`). Pada scratch saja, unggah cap/logo fiktif dan periksa pratinjau. Perubahan cap tercatat dan menimbulkan notifikasi kepada Kepsek.

### Draf, finalisasi, pengesahan, cetak, dan rilis

8. Sebagai `demo_wali_kelas`, buka **Rapor dan Finalisasi** (`/wali/rapor/alur`), pilih kelas XII MIA 3 dan periode kedua, lalu buat/perbarui draf. Periksa ringkasan kelengkapan sebelum finalisasi.
9. Jika seluruh mapel dan kepribadian lengkap, finalisasi draf. Status menjadi **Final** dan sistem menyimpan tanda tangan wali pada rapor.
10. Sebagai `demo_tu`, buka `/tu/rapor/alur`, pilih kelas/periode yang sama, lalu ajukan rapor ke Kepala Sekolah. Status menjadi **Diajukan**.
11. Sebagai `demo_kepsek`, buka **Pengesahan Rapor** (`/kepsek/rapor/alur`), pilih periode/kelas, lalu sahkan. Konfirmasi kata sandi tidak diminta; sesi dan hak akses Kepsek tetap diwajibkan.
12. Sebagai `demo_tu`, buka kembali `/tu/rapor/alur`. Setelah status **Disahkan**, cetak PDF resmi. Pastikan PDF valid dan menampilkan kedua tanda tangan serta cap.
13. Dari halaman yang sama, lakukan aksi **Rilis**. Rilis berlaku langsung, tanpa jadwal.
14. Masuk sebagai `demo_siswa`, buka `/siswa/rapor`, lalu pilih semester dan periode kedua. Rapor baru dapat dilihat setelah statusnya **Dirilis**. Siswa tetap tidak dapat mengunduh PDF resmi.

Untuk tautan langsung ke periode, aplikasi menerima `semester=<id_semester>` dan `periode=<id_periode>`; gunakan ID dari pilihan pada halaman, jangan menebaknya.

## Batas verifikasi

Harness scratch menguji alur penuh secara otomatis, termasuk finalisasi wali, pengajuan TU, pengesahan Kepsek, render dan pencatatan PDF resmi, rilis TU, dan akses siswa sebelum/sesudah rilis. Login kata sandi interaktif seluruh akun demo dan pengujian visual browser bukan bagian dari bukti tersebut; jangan mengklaim keduanya sudah diuji hanya dari session fixture Laravel.
