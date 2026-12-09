# Matriks hak akses dari PostgreSQL

**Sumber:** `msbd_scratch_p9final_20261206`, tabel `role`, `hak_akses`, dan `role_hak_akses`; dibuat 2026-12-06T08:24:45+07:00.

Matriks ini merekam permission yang diberikan pada database. Pembatasan route dan kebijakan baris tetap ditegakkan oleh middleware, prosedur, GRANT, dan RLS.

## Admin

| Modul | Kode | Hak akses |
|---|---|---|
| akun | `akun.kelola` | Mengelola akun staf dan role |
| akun | `akun.reset_sandi_siswa` | Mereset sandi siswa |
| akun | `akun.reset_sandi_staf` | Mereset sandi staf |
| audit | `audit.lihat` | Melihat jejak audit |
| hak_akses | `hak_akses.kelola` | Mengelola hak akses |
| impor | `impor.data_master` | Mengimpor data guru dan siswa |
| log_login | `log_login.lihat` | Melihat log login |
| pengaturan | `pengaturan.teknis.kelola` | Mengelola pengaturan teknis aplikasi |
| pengumuman | `pengumuman.lihat` | Melihat pengumuman |

## Guru mapel

| Modul | Kode | Hak akses |
|---|---|---|
| absensi | `absensi.isi_sesi` | Mengisi sesi absensi jadwal sendiri |
| impor | `impor.nilai_mapel` | Mengimpor nilai mata pelajaran |
| jadwal | `jadwal.lihat_sendiri` | Melihat jadwal sendiri |
| nilai | `nilai.input_sendiri` | Menginput nilai mata pelajaran sendiri |
| nilai | `nilai.koreksi_ajukan` | Mengajukan koreksi nilai |
| pengumuman | `pengumuman.lihat` | Melihat pengumuman |
| siswa | `siswa.lihat_kelas_ajar` | Melihat identitas siswa kelas ajar |

## Kepsek

| Modul | Kode | Hak akses |
|---|---|---|
| absensi | `absensi.lihat_semua` | Melihat seluruh absensi |
| audit | `audit.lihat` | Melihat jejak audit |
| jadwal | `jadwal.lihat_semua` | Melihat seluruh jadwal |
| jadwal | `jadwal.sahkan` | Mengesahkan jadwal pelajaran |
| legger | `legger.lihat` | Melihat legger |
| log_login | `log_login.lihat` | Melihat log login |
| mutasi | `mutasi.lihat` | Melihat mutasi siswa |
| mutasi | `mutasi.putuskan` | Memutuskan mutasi siswa |
| nilai | `nilai.lihat_semua` | Melihat seluruh nilai |
| pengumuman | `pengumuman.kelola` | Mengelola pengumuman |
| pengumuman | `pengumuman.lihat` | Melihat pengumuman |
| ppdb | `ppdb.statistik` | Melihat statistik PPDB |
| rapor | `rapor.pratinjau` | Melihat pratinjau rapor |
| rapor | `rapor.sahkan` | Mengesahkan rapor |
| siswa | `siswa.lihat_semua` | Melihat semua data siswa |
| ttd | `ttd.kelola_sendiri` | Mengelola tanda tangan sendiri |

## Pks kesiswaan

| Modul | Kode | Hak akses |
|---|---|---|
| absensi | `absensi.koreksi` | Mengoreksi absensi |
| ekskul | `ekskul.impor_sekolah` | Mengimpor ekstrakurikuler sekolah |
| ekskul | `ekskul.master.kelola` | Mengelola master ekstrakurikuler |
| jadwal | `jadwal.lihat_semua` | Melihat seluruh jadwal |
| kartu | `kartu.kelola` | Menyetujui cetak ulang kartu |
| mutasi | `mutasi.lihat` | Melihat mutasi siswa |
| mutasi | `mutasi.rekomendasi` | Merekomendasikan mutasi siswa |
| pengumuman | `pengumuman.lihat` | Melihat pengumuman |
| ppdb | `ppdb.statistik` | Melihat statistik PPDB |
| prestasi | `prestasi.kelola` | Mengelola prestasi siswa |
| siswa | `siswa.lihat_semua` | Melihat semua data siswa |

## Pks kurikulum

| Modul | Kode | Hak akses |
|---|---|---|
| absensi | `absensi.lihat_semua` | Melihat seluruh absensi |
| akademik | `akademik.master.kelola` | Mengelola master akademik |
| jadwal | `jadwal.kelola` | Mengelola jadwal pelajaran |
| jadwal | `jadwal.lihat_semua` | Melihat seluruh jadwal |
| kelas | `kelas.penempatan_siswa` | Menempatkan siswa ke kelas |
| kenaikan_kelas | `kenaikan_kelas.proses` | Memproses kenaikan kelas |
| legger | `legger.lihat` | Melihat legger |
| mutasi | `mutasi.lihat` | Melihat mutasi siswa |
| nilai | `nilai.koreksi_putuskan` | Memutuskan koreksi nilai |
| nilai | `nilai.lihat_semua` | Melihat seluruh nilai |
| pengumuman | `pengumuman.lihat` | Melihat pengumuman |
| penugasan | `penugasan.kelola` | Mengelola penugasan mengajar dan wali kelas |
| periode_penilaian | `periode_penilaian.kelola` | Mengelola periode penilaian |
| ppdb | `ppdb.target.kelola` | Mengatur tahun ajaran target PPDB |
| rapor | `rapor.buka_kembali` | Membuka kembali rapor |
| rapor | `rapor.pratinjau` | Melihat pratinjau rapor |
| siswa | `siswa.lihat_semua` | Melihat semua data siswa |

## Pks sarpras

| Modul | Kode | Hak akses |
|---|---|---|
| jadwal | `jadwal.lihat_semua` | Melihat seluruh jadwal |
| pengumuman | `pengumuman.kelola` | Mengelola pengumuman |
| pengumuman | `pengumuman.lihat` | Melihat pengumuman |
| kelas | `ruang.kelola` | Mengelola kapasitas, kondisi, dan keterangan fasilitas ruang per kelas aktif |

## Siswa

| Modul | Kode | Hak akses |
|---|---|---|
| absensi | `absensi.lihat_sendiri` | Melihat absensi sendiri |
| jadwal | `jadwal.lihat_sendiri` | Melihat jadwal sendiri |
| kartu | `kartu.lihat_sendiri` | Melihat dan mengunduh PDF dua sisi kartu sendiri yang sudah diterbitkan |
| pengumuman | `pengumuman.lihat` | Melihat pengumuman |
| rapor | `rapor.lihat_sendiri` | Melihat isi rapor sendiri yang dirilis melalui web (tanpa unduh/cetak PDF) |

## Tu

| Modul | Kode | Hak akses |
|---|---|---|
| akun | `akun.reset_sandi_siswa` | Mereset sandi siswa |
| dokumen_siswa | `dokumen_siswa.kelola` | Mengelola dokumen siswa |
| jadwal | `jadwal.lihat_semua` | Melihat seluruh jadwal |
| kartu | `kartu.cetak` | Mencetak kartu pelajar |
| kelas | `kelas.penempatan_siswa` | Menempatkan siswa ke kelas |
| legger | `legger.lihat` | Melihat legger |
| mutasi | `mutasi.ajukan` | Mengajukan mutasi siswa |
| mutasi | `mutasi.lihat` | Melihat mutasi siswa |
| pembaruan_data | `pembaruan_data.periode.kelola` | Mengelola periode pembaruan data |
| pengajuan_perubahan | `pengajuan_perubahan.setujui` | Menyetujui pengajuan perubahan data |
| pengumuman | `pengumuman.lihat` | Melihat pengumuman |
| pengaturan | `pengaturan.kelola` | Mengelola cap, logo, dan identitas dokumen sekolah |
| ppdb | `ppdb.target.kelola` | Mengatur tahun ajaran target PPDB |
| ppdb | `ppdb.statistik` | Melihat statistik PPDB |
| ppdb | `ppdb.verifikasi` | Memverifikasi pendaftaran PPDB |
| rapor | `rapor.ajukan` | Mengajukan rapor |
| rapor | `rapor.cetak` | Mencetak rapor resmi |
| rapor | `rapor.pratinjau` | Melihat pratinjau rapor |
| rapor | `rapor.rilis` | Merilis rapor |
| siswa | `siswa.data_induk.kelola` | Mengelola data induk siswa |
| siswa | `siswa.lihat_semua` | Melihat semua data siswa |

## Wali kelas

| Modul | Kode | Hak akses |
|---|---|---|
| absensi | `absensi.izin_hari_penuh` | Mencatat izin satu hari penuh |
| absensi | `absensi.koreksi` | Mengoreksi absensi |
| absensi | `absensi.lihat_kelas` | Melihat absensi kelas perwalian |
| ekskul | `ekskul.impor_kelas` | Mengimpor ekstrakurikuler kelas |
| jadwal | `jadwal.lihat_sendiri` | Melihat jadwal sendiri |
| kepribadian | `kepribadian.input` | Menginput penilaian kepribadian |
| legger | `legger.lihat` | Melihat legger |
| nilai | `nilai.lihat_kelas` | Melihat nilai seluruh mapel kelas perwalian |
| pengajuan_perubahan | `pengajuan_perubahan.validasi_wali` | Memvalidasi pengajuan perubahan oleh wali |
| pengumuman | `pengumuman.lihat` | Melihat pengumuman |
| rapor | `rapor.finalisasi` | Memfinalisasi rapor |
| rapor | `rapor.pratinjau` | Melihat pratinjau rapor |
| siswa | `siswa.lihat_perwalian` | Melihat siswa kelas perwalian |
| ttd | `ttd.kelola_sendiri` | Mengelola tanda tangan sendiri |
