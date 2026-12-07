# TCL dan konkurensi PostgreSQL

Seluruh contoh berikut hanya untuk database scratch (`msbd_scratch_*`). Gunakan dua jendela `psql` yang terhubung ke database scratch yang sama, sebagai `app_owner` atau operator maintenance. Jangan jalankan contoh pada database utama.

## Dua sesi saat input nilai dan finalisasi wali kelas

Siapkan satu rapor draf yang lengkap, tanda tangan wali aktif, satu nilai yang boleh dikoreksi, serta ID guru/wali yang memiliki penugasan untuk kelas tersebut. Jalankan sesi A lebih dahulu; setelah `UPDATE` selesai dan `pg_sleep` mulai, jalankan sesi B. Trigger sumber rapor mengunci baris rapor terkait sebelum validasi P6; untuk `UPDATE`, ia mengunci relasi lama dan baru dalam urutan ID serta menolak perubahan yang memengaruhi rapor lama yang telah difinalisasi.

```powershell
psql -h 127.0.0.1 -p 5432 -U app_owner -d msbd_scratch_test `
  -v session_a=true -v id_penilaian=... -v guru_pengguna_id=... -v nilai_tugas=82 `
  -v id_kelas=... -v id_periode=... -v wali_pengguna_id=... `
  -f database/sql/demo/konkurensi_finalisasi_vs_input.sql
```

Jalankan kembali perintah tersebut di jendela kedua dengan `-v session_a=false` dan parameter fixture yang sama. Hasil yang benar: jika input mendapat kunci lebih dahulu, finalisasi menunggu input commit lalu melanjutkan; jika finalisasi mendapat kunci lebih dahulu, input menunggu lalu ditolak trigger setelah rapor final. Tidak boleh ada nilai yang berubah setelah rapor berstatus final.

## Dua pengesahan rapor

Prasyarat: rapor berstatus `diajukan`, akun Kepsek aktif beserta tanda tangan aktif, salinan tanda tangan Kepsek yang berlaku untuk rapor tersebut, dan hash SHA-256 heksadesimal 64 karakter. Jalankan script yang sama di dua jendela, pada waktu hampir bersamaan, dengan ID kelas/periode/rapor yang sama.

```powershell
psql -h 127.0.0.1 -p 5432 -U app_owner -d msbd_scratch_test `
  -v id_kelas=... -v id_periode=... -v id_rapor=... `
  -v kepsek_pengguna_id=... -v hash_rapor=... `
  -f database/sql/demo/konkurensi_pengesahan_rapor.sql
```

Satu sesi seharusnya mengesahkan rapor dan memperoleh nomor dokumen; sesi lain menunggu kunci baris lalu tidak menemukan rapor berstatus `diajukan`. Verifikasi setelah kedua sesi selesai:

```sql
SELECT status, nomor_dokumen
FROM public.rapor
WHERE id_rapor = :id_rapor;

SELECT count(*) = count(DISTINCT nomor_dokumen) AS nomor_unik
FROM public.rapor
WHERE nomor_dokumen IS NOT NULL;
```

## Dua penerbitan kartu

Prasyarat: siswa aktif tanpa kartu aktif/antrean serta akun TU aktif. Jalankan `database/sql/demo/konkurensi_penerbitan_kartu.sql` pada dua jendela dengan `id_siswa` dan `tu_pengguna_id` sama. Kunci baris siswa membuat hanya satu sesi yang dapat menerbitkan kartu; sesi kedua ditolak setelah kartu pertama dibuat. Nomor dokumen harus unik.

## Deadlock terkontrol tanpa perubahan data

Di dua jendela scratch, jalankan file `database/sql/demo/deadlock_demo.sql`; beri `-v session_a=true` pada sesi pertama dan `-v session_a=false` pada sesi kedua. Masing-masing transaksi mengambil advisory lock dalam urutan terbalik. PostgreSQL mendeteksi deadlock dan membatalkan salah satu transaksi; tidak ada tabel atau data aplikasi yang disentuh. Koneksi yang dibatalkan akan ditutup oleh `psql` dan transaksi yang belum commit di-rollback.

## Rollback impor

Siapkan batch impor pratinjau yang valid pada scratch, lalu jalankan `database/sql/demo/rollback_impor.sql` dengan `admin_pengguna_id` dan `id_batch` tersebut. Script menerapkan prosedur dalam transaksi lalu sengaja melakukan `ROLLBACK`. Periksa dari sesi lain bahwa status batch dan perubahan nilai/data masih seperti sebelum script.

## Hasil aktual P9

Semua hasil di bawah berasal dari scratch dan data demo fiktif:

- Sebelum perbaikan, pada `msbd_scratch_p9before` sesi finalisasi selesai dalam 0,07 detik saat transaksi input sedang tidur 5 detik. Kedua transaksi kemudian commit; status rapor menjadi `final`, sementara nilai berubah menjadi `82,00` setelah finalisasi. Ini mereproduksi race yang membolehkan perubahan nilai setelah rapor final.
- Migration `2026_12_15_000020_lock_report_sources_during_finalization` menambahkan kunci `FOR SHARE` pada rapor sumber di trigger sebelum validasi P6. Pada `msbd_scratch_p9race_20261206`, sesi input memegang kunci lalu tidur 5 detik; finalisasi menunggu 5,03 detik, kemudian kedua sesi menampilkan `COMMIT`. Pemeriksaan akhir menunjukkan status `final`, nilai `84,00`, dan satu salinan tanda tangan wali aktif.
- Skrip finalisasi/pengesahan yang diuji sebelumnya menghasilkan satu pengesahan berhasil dan satu penolakan karena rapor tidak lagi berstatus diajukan. Hasil akhirnya satu rapor berstatus `disahkan`.
- Uji penerbitan kartu menghasilkan satu kartu; sesi pesaing ditolak karena kartu sudah antre/aktif.
- Uji deadlock terkontrol membatalkan satu transaksi dengan deadlock PostgreSQL dan membiarkan transaksi lain commit. Pesan server berbahasa Indonesia mendeteksi deadlock; exit code korban adalah 3 dan transaksi pemenang 0.

Script di atas adalah template; placeholder `...` harus diisi dari fixture scratch yang valid, tidak boleh dari data sekolah riil.
