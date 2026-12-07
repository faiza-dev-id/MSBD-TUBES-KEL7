# ERD V3

**Sumber:** katalog PostgreSQL pada `msbd_scratch_p9final_20261206`; dibuat 2026-12-06T08:24:45+07:00.

Diagram berikut dikelompokkan per area. Setiap entitas menampilkan kolom kunci; rincian lengkap tipe, default, komentar, dan constraint tersedia di [Kamus Data](./KAMUS_DATA.md).

## PPDB dan siswa

```mermaid
erDiagram
    agama {
        bigint id_agama PK
    }
    dokumen_siswa {
        bigint id_dokumen
        bigint id_siswa
        bigint id_pendaftaran
    }
    orang_tua_wali {
        bigint id_orang_tua_wali PK
        bigint id_siswa
        bigint id_pekerjaan
    }
    pendaftaran_ppdb {
        bigint id_pendaftaran
        bigint id_pengguna_pemeriksa
        bigint id_agama
        bigint id_kelas_diterima
    }
    ppdb_beasiswa {
        bigint id_beasiswa
        bigint id_pendaftaran
    }
    ppdb_orang_tua {
        bigint id_orang_tua
        bigint id_pendaftaran
        bigint id_pekerjaan
    }
    ppdb_prestasi {
        bigint id_prestasi
        bigint id_pendaftaran
    }
    ref_field_data {
        bigint id_field
        bigint id_jenis_dokumen_bukti
    }
    siswa {
        bigint id_siswa PK
        bigint id_pengguna
        bigint id_status_siswa
        bigint id_agama
        bigint id_sekolah_asal
    }
    status_siswa {
        bigint id_status_siswa PK
    }
    verifikasi_pendaftaran {
        bigint id_verifikasi
        bigint id_pendaftaran
        bigint id_petugas
        bigint id_alasan
    }
    pendaftaran_ppdb o|--o{ dokumen_siswa : "dokumen_siswa_id_pendaftaran_fkey"
    siswa o|--o{ dokumen_siswa : "dokumen_siswa_id_siswa_fkey"
    siswa ||--o{ orang_tua_wali : "orang_tua_wali_id_siswa_fkey"
    agama o|--o{ pendaftaran_ppdb : "pendaftaran_ppdb_id_agama_foreign"
    pendaftaran_ppdb ||--o{ ppdb_beasiswa : "ppdb_beasiswa_id_pendaftaran_foreign"
    pendaftaran_ppdb ||--o{ ppdb_orang_tua : "ppdb_orang_tua_id_pendaftaran_foreign"
    pendaftaran_ppdb ||--o{ ppdb_prestasi : "ppdb_prestasi_id_pendaftaran_foreign"
    agama o|--o{ siswa : "siswa_id_agama_fkey"
    status_siswa o|--o{ siswa : "siswa_id_status_siswa_fkey"
    pendaftaran_ppdb ||--o{ verifikasi_pendaftaran : "verifikasi_pendaftaran_id_pendaftaran_fkey"
```

## Lainnya

```mermaid
erDiagram
    alamat_siswa {
        bigint id_alamat
        bigint id_siswa
    }
    cache {
    }
    cache_locks {
    }
    detail_pengajuan {
        bigint id_detail_pengajuan PK
        bigint id_pengajuan
    }
    jenis_dokumen {
        bigint id_jenis_dokumen PK
    }
    jenjang {
        bigint id_jenjang PK
    }
    keanggotaan_kelas {
        bigint id_keanggotaan
        bigint id_siswa
        bigint id_kelas
        bigint id_semester
    }
    kecamatan {
        bigint id_kecamatan PK
        bigint id_kota
    }
    kelurahan {
        bigint id_kelurahan PK
        bigint id_kecamatan
    }
    komponen_penilaian {
        bigint id_komponen
    }
    kota {
        bigint id_kota PK
        bigint id_provinsi
    }
    migrations {
    }
    nilai_siswa {
        bigint id_nilai
        bigint id_anggota
        bigint id_mapel
        bigint id_semester
        bigint id_komponen
        bigint id_penginput
    }
    password_reset_tokens {
    }
    pekerjaan {
        bigint id_pekerjaan PK
    }
    pengumuman_sasaran_kelas {
        bigint id_sasaran_kelas
        bigint id_pengumuman
        bigint id_kelas
    }
    pengumuman_sasaran_role {
        bigint id_sasaran_role
        bigint id_pengumuman
        bigint id_role
    }
    periode_update {
        bigint id_periode_update PK
        bigint id_tahun_ajaran
    }
    personal_access_tokens {
    }
    ppdb_alamat {
        bigint id_pendaftaran
    }
    ppdb_keluar {
        bigint id_pendaftaran
    }
    ppdb_periodik {
        bigint id_pendaftaran
    }
    provinsi {
        bigint id_provinsi PK
    }
    ref_alasan_pengembalian {
        bigint id_alasan
    }
    sekolah {
        bigint id_sekolah PK
    }
    sessions {
    }
    skala_deskripsi_capaian {
        bigint id_skala
    }
    skala_predikat {
        bigint id_predikat
    }
    kota ||--o{ kecamatan : "kecamatan_id_kota_fkey"
    kecamatan ||--o{ kelurahan : "kelurahan_id_kecamatan_fkey"
    provinsi ||--o{ kota : "kota_id_provinsi_fkey"
    keanggotaan_kelas ||--o{ nilai_siswa : "nilai_siswa_id_anggota_fkey"
    komponen_penilaian ||--o{ nilai_siswa : "nilai_siswa_id_komponen_fkey"
```

## Operasional dan audit

```mermaid
erDiagram
    catatan_wali_kelas {
        bigint id_catatan
        bigint id_siswa
        bigint id_guru
        bigint id_tahun_ajaran
    }
    konfirmasi_data {
        bigint id_konfirmasi
        bigint id_periode_update
        bigint id_siswa
    }
    log_audit {
        bigint id_log
        text id_data
        bigint id_pengguna_pengubah
    }
    log_login {
        bigint id_log_login PK
        bigint id_pengguna
    }
    mutasi_siswa {
        bigint id_mutasi
        bigint id_siswa
        bigint id_pengaju
        bigint id_penyetuju
        bigint id_sekolah_tujuan
        bigint id_sekolah_asal
        bigint id_kelas_tujuan
        bigint id_perekomendasi
    }
    notifikasi {
        bigint id_notifikasi PK
        bigint id_pengguna
    }
    pengajuan_perubahan {
        bigint id_pengajuan
        bigint id_siswa
        bigint id_periode_update
        bigint id_pemeriksa
        bigint id_alasan_pengembalian
    }
    pengaturan_sistem {
        bigint id_pengaturan
        bigint id_pengguna_pengubah
    }
    pengumuman {
        bigint id_pengumuman PK
        bigint id_pembuat
    }
```

## Rapor dan dokumen

```mermaid
erDiagram
    cetak_dokumen {
        bigint id_cetak
        bigint id_dokumen
        bigint id_pencetak
    }
    detail_rapor {
        bigint id_detail_rapor PK
        bigint id_rapor
        bigint id_mapel
        bigint id_predikat
        bigint id_mata_pelajaran
    }
    kartu_cetak_ulang {
        bigint id_permintaan
        bigint id_kartu
        bigint id_pengaju
        bigint id_penyetuju
    }
    kartu_pelajar {
        bigint id_kartu
        bigint id_siswa
        bigint id_penyetuju_cetak_ulang
    }
    rapor {
        bigint id_rapor PK
        bigint id_anggota
        bigint id_semester
        bigint id_penyusun
        bigint id_keanggotaan
        bigint id_periode_penilaian
        bigint id_wali_kelas_snapshot
        char predikat_sikap_spiritual_snapshot
        text deskripsi_sikap_spiritual_snapshot
        char predikat_sikap_sosial_snapshot
        text deskripsi_sikap_sosial_snapshot
    }
    tanda_tangan_dokumen {
        bigint id_dokumen
        bigint id_pengguna
    }
    tanda_tangan_pengguna {
        bigint id_tanda_tangan
        bigint id_pengguna
    }
    urutan_dokumen {
    }
    rapor ||--o{ detail_rapor : "detail_rapor_id_rapor_fkey"
    kartu_pelajar ||--o{ kartu_cetak_ulang : "kartu_cetak_ulang_id_kartu_fkey"
```

## Absensi

```mermaid
erDiagram
    detail_absensi {
        bigint id_detail_absensi PK
        bigint id_sesi
        bigint id_siswa
        bigint id_status_hadir
    }
    izin_hari_penuh {
        bigint id_izin
        bigint id_siswa
        bigint id_pencatat
    }
    sesi_absensi {
        bigint id_sesi
        bigint id_jadwal
        bigint id_guru_pencatat
        bigint id_kelas
        bigint id_semester
    }
    status_kehadiran {
        bigint id_status_hadir
    }
    sesi_absensi ||--o{ detail_absensi : "detail_absensi_id_sesi_fkey"
    status_kehadiran ||--o{ detail_absensi : "detail_absensi_id_status_hadir_fkey"
```

## Penilaian dan impor

```mermaid
erDiagram
    ekstrakurikuler {
        bigint id_ekskul
    }
    impor_baris {
        bigint id_impor_baris PK
        bigint id_impor_batch
    }
    impor_batch {
        bigint id_impor_batch PK
        bigint id_pengunggah
    }
    koreksi_nilai {
        bigint id_koreksi
        bigint id_penilaian
        bigint id_pengaju
        bigint id_pemutus
    }
    nilai_ekskul {
        bigint id_nilai_ekskul PK
        bigint id_siswa
        bigint id_ekskul
        bigint id_semester
        bigint id_penginput
        bigint id_impor_batch
    }
    penilaian_kepribadian {
        bigint id_penilaian_kepribadian PK
        bigint id_keanggotaan
        bigint id_periode_penilaian
        bigint id_penginput
        char predikat_sikap_spiritual
        text deskripsi_sikap_spiritual
        char predikat_sikap_sosial
        text deskripsi_sikap_sosial
    }
    penilaian_mapel {
        bigint id_penilaian
        bigint id_keanggotaan
        bigint id_penugasan_mengajar
        bigint id_periode_penilaian
        bigint id_penginput
    }
    prestasi_siswa {
        bigint id_prestasi
        bigint id_siswa
        bigint id_semester
        bigint id_pencatat
    }
    impor_batch ||--o{ impor_baris : "impor_baris_id_impor_batch_fkey"
    penilaian_mapel ||--o{ koreksi_nilai : "koreksi_nilai_id_penilaian_fkey"
    ekstrakurikuler ||--o{ nilai_ekskul : "nilai_ekskul_id_ekskul_fkey"
    impor_batch o|--o{ nilai_ekskul : "nilai_ekskul_id_impor_batch_fkey"
```

## Identitas dan hak akses

```mermaid
erDiagram
    guru {
        bigint id_guru PK
        bigint id_pengguna
        bigint id_rumpun
    }
    hak_akses {
        bigint id_hak_akses PK
    }
    pengguna {
        bigint id_pengguna PK
        bigint id_role
    }
    pengguna_role {
        bigint id_pengguna
        bigint id_role
    }
    role {
        bigint id_role PK
    }
    role_hak_akses {
        bigint id_role
        bigint id_hak_akses
    }
    staf {
        bigint id_staf PK
        bigint id_pengguna
    }
    pengguna o|--o{ guru : "guru_id_pengguna_fkey"
    role ||--o{ pengguna : "pengguna_id_role_fkey"
    pengguna ||--o{ pengguna_role : "pengguna_role_id_pengguna_foreign"
    role ||--o{ pengguna_role : "pengguna_role_id_role_foreign"
    hak_akses ||--o{ role_hak_akses : "role_hak_akses_id_hak_akses_foreign"
    role ||--o{ role_hak_akses : "role_hak_akses_id_role_foreign"
    pengguna o|--o{ staf : "staf_id_pengguna_fkey"
```

## Akademik dan jadwal

```mermaid
erDiagram
    jadwal_pelajaran {
        bigint id_jadwal
        bigint id_kelas
        bigint id_semester
        bigint id_mata_pelajaran
        bigint id_guru
        bigint id_penugasan_mengajar
        bigint id_ruang
    }
    jurusan {
        bigint id_jurusan PK
    }
    kalender_akademik {
    }
    kelas {
        bigint id_kelas PK
        bigint id_tingkat
        bigint id_tahun_ajaran
        bigint id_jurusan
        smallint nomor_paralel
    }
    kelas_mapel {
        bigint id_kelas
        bigint id_mata_pelajaran
    }
    mata_pelajaran {
        bigint id_mata_pelajaran PK
        bigint id_rumpun
    }
    penugasan_mengajar {
        bigint id_penugasan_mengajar PK
        bigint id_guru
        bigint id_rumpun
        bigint id_mata_pelajaran
        bigint id_kelas
        bigint id_semester
    }
    penugasan_wali_kelas {
        bigint id_penugasan_wali_kelas PK
        bigint id_kelas
        bigint id_guru
        bigint id_semester
    }
    periode_penilaian {
        bigint id_periode_penilaian PK
        bigint id_semester
    }
    ruang {
        bigint id_ruang PK
    }
    rumpun_mapel {
        bigint id_rumpun
    }
    semester {
        bigint id_semester PK
        bigint id_tahun_ajaran
    }
    slot_waktu {
        bigint id_slot_waktu PK
    }
    tahun_ajaran {
        bigint id_tahun_ajaran PK
        boolean dibuat_via_wizard
    }
    tingkat {
        bigint id_tingkat PK
        bigint id_jenjang
    }
    ruang o|--o{ jadwal_pelajaran : "jadwal_id_ruang_fk"
    kelas ||--o{ jadwal_pelajaran : "jadwal_pelajaran_id_kelas_fkey"
    mata_pelajaran ||--o{ jadwal_pelajaran : "jadwal_pelajaran_id_mata_pelajaran_fkey"
    semester ||--o{ jadwal_pelajaran : "jadwal_pelajaran_id_semester_fkey"
    penugasan_mengajar o|--o{ jadwal_pelajaran : "jadwal_penugasan_mengajar_fk"
    tahun_ajaran o|--o{ kelas : "fk_kelas_tahun_ajaran"
    jurusan o|--o{ kelas : "kelas_id_jurusan_foreign"
    tingkat o|--o{ kelas : "kelas_id_tingkat_fkey"
    kelas ||--o{ kelas_mapel : "kelas_mapel_id_kelas_foreign"
    mata_pelajaran ||--o{ kelas_mapel : "kelas_mapel_id_mata_pelajaran_foreign"
    rumpun_mapel o|--o{ mata_pelajaran : "mata_pelajaran_id_rumpun_fk"
    semester ||--o{ penugasan_mengajar : "penugasan_mengajar_id_semester_foreign"
    kelas_mapel ||--o{ penugasan_mengajar : "penugasan_mengajar_kelas_mapel_fk"
    kelas_mapel ||--o{ penugasan_mengajar : "penugasan_mengajar_kelas_mapel_fk"
    mata_pelajaran ||--o{ penugasan_mengajar : "penugasan_mengajar_mapel_rumpun_fk"
    mata_pelajaran ||--o{ penugasan_mengajar : "penugasan_mengajar_mapel_rumpun_fk"
    kelas ||--o{ penugasan_wali_kelas : "penugasan_wali_kelas_id_kelas_fkey"
    semester ||--o{ penugasan_wali_kelas : "penugasan_wali_kelas_id_semester_fkey"
    semester ||--o{ periode_penilaian : "periode_penilaian_id_semester_fkey"
    tahun_ajaran ||--o{ semester : "semester_id_tahun_ajaran_fkey"
```

## Relasi lintas klaster

| Parent | Child | Constraint |
|---|---|---|
| `siswa.id_siswa` | `alamat_siswa.id_siswa` | `alamat_siswa_id_siswa_fkey` |
| `guru.id_guru` | `catatan_wali_kelas.id_guru` | `catatan_wali_kelas_id_guru_fkey` |
| `siswa.id_siswa` | `catatan_wali_kelas.id_siswa` | `catatan_wali_kelas_id_siswa_fkey` |
| `tahun_ajaran.id_tahun_ajaran` | `catatan_wali_kelas.id_tahun_ajaran` | `catatan_wali_kelas_id_tahun_ajaran_fkey` |
| `pengguna.id_pengguna` | `cetak_dokumen.id_pencetak` | `cetak_dokumen_id_pencetak_fkey` |
| `siswa.id_siswa` | `detail_absensi.id_siswa` | `detail_absensi_id_siswa_fkey` |
| `pengajuan_perubahan.id_pengajuan` | `detail_pengajuan.id_pengajuan` | `detail_pengajuan_id_pengajuan_fkey` |
| `mata_pelajaran.id_mata_pelajaran` | `detail_rapor.id_mapel` | `detail_rapor_id_mapel_fkey` |
| `mata_pelajaran.id_mata_pelajaran` | `detail_rapor.id_mata_pelajaran` | `detail_rapor_id_mata_pelajaran_p6_fkey` |
| `skala_predikat.id_predikat` | `detail_rapor.id_predikat` | `detail_rapor_id_predikat_fkey` |
| `rumpun_mapel.id_rumpun` | `guru.id_rumpun` | `guru_id_rumpun_fk` |
| `pengguna.id_pengguna` | `impor_batch.id_pengunggah` | `impor_batch_id_pengunggah_fkey` |
| `guru.id_guru` | `izin_hari_penuh.id_pencatat` | `izin_hari_penuh_id_pencatat_fkey` |
| `siswa.id_siswa` | `izin_hari_penuh.id_siswa` | `izin_hari_penuh_id_siswa_fkey` |
| `guru.id_guru` | `jadwal_pelajaran.id_guru` | `jadwal_pelajaran_id_guru_fkey` |
| `pengguna.id_pengguna` | `kartu_cetak_ulang.id_pengaju` | `kartu_cetak_ulang_id_pengaju_fkey` |
| `pengguna.id_pengguna` | `kartu_cetak_ulang.id_penyetuju` | `kartu_cetak_ulang_id_penyetuju_fkey` |
| `pengguna.id_pengguna` | `kartu_pelajar.dicetak_oleh` | `kartu_pelajar_dicetak_oleh_fkey` |
| `pengguna.id_pengguna` | `kartu_pelajar.id_penyetuju_cetak_ulang` | `kartu_pelajar_id_penyetuju_cetak_ulang_fkey` |
| `siswa.id_siswa` | `kartu_pelajar.id_siswa` | `kartu_pelajar_id_siswa_fkey` |
| `kelas.id_kelas` | `keanggotaan_kelas.id_kelas` | `keanggotaan_kelas_id_kelas_fkey` |
| `semester.id_semester` | `keanggotaan_kelas.id_semester` | `keanggotaan_kelas_id_semester_fkey` |
| `siswa.id_siswa` | `keanggotaan_kelas.id_siswa` | `keanggotaan_kelas_id_siswa_fkey` |
| `periode_update.id_periode_update` | `konfirmasi_data.id_periode_update` | `konfirmasi_data_id_periode_update_fkey` |
| `siswa.id_siswa` | `konfirmasi_data.id_siswa` | `konfirmasi_data_id_siswa_fkey` |
| `pengguna.id_pengguna` | `koreksi_nilai.id_pemutus` | `koreksi_nilai_id_pemutus_fkey` |
| `pengguna.id_pengguna` | `koreksi_nilai.id_pengaju` | `koreksi_nilai_id_pengaju_fkey` |
| `pengguna.id_pengguna` | `log_audit.id_pengguna_pengubah` | `log_audit_id_pengguna_pengubah_fkey` |
| `pengguna.id_pengguna` | `log_login.id_pengguna` | `log_login_id_pengguna_fkey` |
| `pengguna.id_pengguna` | `mutasi_siswa.id_pengaju` | `mutasi_siswa_id_pengaju_fkey` |
| `pengguna.id_pengguna` | `mutasi_siswa.id_penyetuju` | `mutasi_siswa_id_penyetuju_fkey` |
| `pengguna.id_pengguna` | `mutasi_siswa.id_perekomendasi` | `mutasi_siswa_id_perekomendasi_fkey` |
| `sekolah.id_sekolah` | `mutasi_siswa.id_sekolah_tujuan` | `mutasi_siswa_id_sekolah_tujuan_fkey` |
| `siswa.id_siswa` | `mutasi_siswa.id_siswa` | `mutasi_siswa_id_siswa_fkey` |
| `pengguna.id_pengguna` | `nilai_ekskul.id_penginput` | `nilai_ekskul_id_penginput_fkey` |
| `semester.id_semester` | `nilai_ekskul.id_semester` | `nilai_ekskul_id_semester_fkey` |
| `siswa.id_siswa` | `nilai_ekskul.id_siswa` | `nilai_ekskul_id_siswa_fkey` |
| `mata_pelajaran.id_mata_pelajaran` | `nilai_siswa.id_mapel` | `nilai_siswa_id_mapel_fkey` |
| `pengguna.id_pengguna` | `nilai_siswa.id_penginput` | `nilai_siswa_id_penginput_fkey` |
| `semester.id_semester` | `nilai_siswa.id_semester` | `nilai_siswa_id_semester_fkey` |
| `pengguna.id_pengguna` | `notifikasi.id_pengguna` | `notifikasi_id_pengguna_fkey` |
| `pekerjaan.id_pekerjaan` | `orang_tua_wali.id_pekerjaan` | `orang_tua_wali_id_pekerjaan_fkey` |
| `kelas.id_kelas` | `pendaftaran_ppdb.id_kelas_diterima` | `pendaftaran_ppdb_id_kelas_diterima_foreign` |
| `pengguna.id_pengguna` | `pendaftaran_ppdb.id_pengguna_pemeriksa` | `pendaftaran_ppdb_id_pengguna_pemeriksa_fkey` |
| `ref_alasan_pengembalian.id_alasan` | `pengajuan_perubahan.id_alasan_pengembalian` | `pengajuan_perubahan_id_alasan_pengembalian_foreign` |
| `pengguna.id_pengguna` | `pengajuan_perubahan.id_pemeriksa` | `pengajuan_perubahan_id_pemeriksa_fkey` |
| `periode_update.id_periode_update` | `pengajuan_perubahan.id_periode_update` | `pengajuan_perubahan_id_periode_update_fkey` |
| `siswa.id_siswa` | `pengajuan_perubahan.id_siswa` | `pengajuan_perubahan_id_siswa_fkey` |
| `pengguna.id_pengguna` | `pengaturan_sistem.id_pengguna_pengubah` | `pengaturan_sistem_id_pengguna_pengubah_fkey` |
| `pengguna.id_pengguna` | `pengumuman.id_pembuat` | `pengumuman_id_pembuat_fkey` |
| `kelas.id_kelas` | `pengumuman_sasaran_kelas.id_kelas` | `pengumuman_sasaran_kelas_id_kelas_fkey` |
| `pengumuman.id_pengumuman` | `pengumuman_sasaran_kelas.id_pengumuman` | `pengumuman_sasaran_kelas_id_pengumuman_fkey` |
| `pengumuman.id_pengumuman` | `pengumuman_sasaran_role.id_pengumuman` | `pengumuman_sasaran_role_id_pengumuman_fkey` |
| `role.id_role` | `pengumuman_sasaran_role.id_role` | `pengumuman_sasaran_role_id_role_fkey` |
| `keanggotaan_kelas.id_keanggotaan` | `penilaian_kepribadian.id_keanggotaan` | `penilaian_kepribadian_id_keanggotaan_fkey` |
| `pengguna.id_pengguna` | `penilaian_kepribadian.id_penginput` | `penilaian_kepribadian_id_penginput_fkey` |
| `periode_penilaian.id_periode_penilaian` | `penilaian_kepribadian.id_periode_penilaian` | `penilaian_kepribadian_id_periode_penilaian_fkey` |
| `keanggotaan_kelas.id_keanggotaan` | `penilaian_mapel.id_keanggotaan` | `penilaian_mapel_id_keanggotaan_fkey` |
| `pengguna.id_pengguna` | `penilaian_mapel.id_penginput` | `penilaian_mapel_id_penginput_fkey` |
| `penugasan_mengajar.id_penugasan_mengajar` | `penilaian_mapel.id_penugasan_mengajar` | `penilaian_mapel_id_penugasan_mengajar_fkey` |
| `periode_penilaian.id_periode_penilaian` | `penilaian_mapel.id_periode_penilaian` | `penilaian_mapel_id_periode_penilaian_fkey` |
| `guru.id_guru` | `penugasan_mengajar.id_guru` | `penugasan_mengajar_guru_rumpun_fk` |
| `guru.id_rumpun` | `penugasan_mengajar.id_rumpun` | `penugasan_mengajar_guru_rumpun_fk` |
| `guru.id_guru` | `penugasan_wali_kelas.id_guru` | `penugasan_wali_kelas_id_guru_fkey` |
| `pengguna.id_pengguna` | `periode_update.dibuat_oleh` | `periode_update_dibuat_oleh_fkey` |
| `tahun_ajaran.id_tahun_ajaran` | `periode_update.id_tahun_ajaran` | `periode_update_id_tahun_ajaran_fkey` |
| `pendaftaran_ppdb.id_pendaftaran` | `ppdb_alamat.id_pendaftaran` | `ppdb_alamat_id_pendaftaran_foreign` |
| `pendaftaran_ppdb.id_pendaftaran` | `ppdb_keluar.id_pendaftaran` | `ppdb_keluar_id_pendaftaran_foreign` |
| `pekerjaan.id_pekerjaan` | `ppdb_orang_tua.id_pekerjaan` | `ppdb_orang_tua_id_pekerjaan_foreign` |
| `pendaftaran_ppdb.id_pendaftaran` | `ppdb_periodik.id_pendaftaran` | `ppdb_periodik_id_pendaftaran_foreign` |
| `pengguna.id_pengguna` | `prestasi_siswa.id_pencatat` | `prestasi_siswa_id_pencatat_fkey` |
| `semester.id_semester` | `prestasi_siswa.id_semester` | `prestasi_siswa_id_semester_fkey` |
| `siswa.id_siswa` | `prestasi_siswa.id_siswa` | `prestasi_siswa_id_siswa_fkey` |
| `keanggotaan_kelas.id_keanggotaan` | `rapor.id_anggota` | `rapor_id_anggota_fkey` |
| `pengguna.id_pengguna` | `rapor.id_penyusun` | `rapor_id_penyusun_fkey` |
| `periode_penilaian.id_periode_penilaian` | `rapor.id_periode_penilaian` | `rapor_id_periode_penilaian_fkey` |
| `semester.id_semester` | `rapor.id_semester` | `rapor_id_semester_fkey` |
| `jenis_dokumen.id_jenis_dokumen` | `ref_field_data.id_jenis_dokumen_bukti` | `ref_field_data_id_jenis_dokumen_bukti_fkey` |
| `guru.id_guru` | `sesi_absensi.id_guru_pencatat` | `sesi_absensi_id_guru_pencatat_fkey` |
| `jadwal_pelajaran.id_jadwal` | `sesi_absensi.id_jadwal` | `sesi_absensi_id_jadwal_fkey` |
| `kelas.id_kelas` | `sesi_absensi.id_kelas` | `sesi_absensi_id_kelas_foreign` |
| `semester.id_semester` | `sesi_absensi.id_semester` | `sesi_absensi_id_semester_foreign` |
| `pengguna.id_pengguna` | `siswa.id_pengguna` | `siswa_id_pengguna_fkey` |
| `sekolah.id_sekolah` | `siswa.id_sekolah_asal` | `siswa_id_sekolah_asal_fkey` |
| `pengguna.id_pengguna` | `tanda_tangan_dokumen.dibatalkan_oleh` | `tanda_tangan_dokumen_dibatalkan_oleh_fkey` |
| `pengguna.id_pengguna` | `tanda_tangan_dokumen.id_pengguna` | `tanda_tangan_dokumen_id_pengguna_fkey` |
| `pengguna.id_pengguna` | `tanda_tangan_pengguna.id_pengguna` | `tanda_tangan_pengguna_id_pengguna_fkey` |
| `jenjang.id_jenjang` | `tingkat.id_jenjang` | `fk_tingkat_jenjang` |
| `ref_alasan_pengembalian.id_alasan` | `verifikasi_pendaftaran.id_alasan` | `verifikasi_pendaftaran_id_alasan_fkey` |
| `pengguna.id_pengguna` | `verifikasi_pendaftaran.id_petugas` | `verifikasi_pendaftaran_id_petugas_fkey` |
