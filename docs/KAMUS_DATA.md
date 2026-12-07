# Kamus data

**Sumber:** `information_schema` dan katalog PostgreSQL pada `msbd_scratch_p9final_20261206`; dibuat 2026-12-06T08:24:45+07:00.

## `agama`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_agama` | `bigint` | Tidak | — | — |
| `nama_agama` | `character varying(80)` | Tidak | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |

**Constraint:**
- `agama_id_agama_not_null` (n): `NOT NULL id_agama`
- `agama_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `agama_nama_agama_key` (u): `UNIQUE (nama_agama)`
- `agama_nama_agama_not_null` (n): `NOT NULL nama_agama`
- `agama_pkey` (p): `PRIMARY KEY (id_agama)`

## `alamat_siswa`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_alamat` | `bigint` | Tidak | — | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `alamat` | `text` | Tidak | — | — |
| `rt` | `character varying(5)` | Ya | — | — |
| `rw` | `character varying(5)` | Ya | — | — |
| `kelurahan` | `character varying(100)` | Ya | — | — |
| `kecamatan` | `character varying(100)` | Ya | — | — |
| `kota` | `character varying(100)` | Ya | — | — |
| `provinsi` | `character varying(100)` | Ya | — | — |
| `kode_pos` | `character varying(10)` | Ya | — | — |

**Constraint:**
- `alamat_siswa_alamat_not_null` (n): `NOT NULL alamat`
- `alamat_siswa_id_alamat_not_null` (n): `NOT NULL id_alamat`
- `alamat_siswa_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE`
- `alamat_siswa_id_siswa_key` (u): `UNIQUE (id_siswa)`
- `alamat_siswa_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `alamat_siswa_pkey` (p): `PRIMARY KEY (id_alamat)`

## `cache`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `key` | `character varying(255)` | Tidak | — | — |
| `value` | `text` | Tidak | — | — |
| `expiration` | `bigint` | Tidak | — | — |

**Constraint:**
- `cache_expiration_not_null` (n): `NOT NULL expiration`
- `cache_key_not_null` (n): `NOT NULL key`
- `cache_key_unique` (u): `UNIQUE (key)`
- `cache_pkey` (p): `PRIMARY KEY (key)`
- `cache_value_not_null` (n): `NOT NULL value`

## `cache_locks`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `key` | `character varying(255)` | Tidak | — | — |
| `owner` | `character varying(255)` | Tidak | — | — |
| `expiration` | `bigint` | Tidak | — | — |

**Constraint:**
- `cache_locks_expiration_not_null` (n): `NOT NULL expiration`
- `cache_locks_key_not_null` (n): `NOT NULL key`
- `cache_locks_key_unique` (u): `UNIQUE (key)`
- `cache_locks_owner_not_null` (n): `NOT NULL owner`
- `cache_locks_pkey` (p): `PRIMARY KEY (key)`

## `catatan_wali_kelas`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_catatan` | `bigint` | Tidak | — | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `id_guru` | `bigint` | Tidak | — | — |
| `id_tahun_ajaran` | `bigint` | Tidak | — | — |
| `isi_catatan` | `text` | Tidak | — | — |
| `tgl_dibuat` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `catatan_wali_kelas_id_catatan_not_null` (n): `NOT NULL id_catatan`
- `catatan_wali_kelas_id_guru_fkey` (f): `FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE RESTRICT`
- `catatan_wali_kelas_id_guru_not_null` (n): `NOT NULL id_guru`
- `catatan_wali_kelas_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT`
- `catatan_wali_kelas_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `catatan_wali_kelas_id_tahun_ajaran_fkey` (f): `FOREIGN KEY (id_tahun_ajaran) REFERENCES tahun_ajaran(id_tahun_ajaran) ON DELETE RESTRICT`
- `catatan_wali_kelas_id_tahun_ajaran_not_null` (n): `NOT NULL id_tahun_ajaran`
- `catatan_wali_kelas_isi_catatan_not_null` (n): `NOT NULL isi_catatan`
- `catatan_wali_kelas_pkey` (p): `PRIMARY KEY (id_catatan)`
- `catatan_wali_kelas_tgl_dibuat_not_null` (n): `NOT NULL tgl_dibuat`

## `cetak_dokumen`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_cetak` | `bigint` | Tidak | `nextval('cetak_dokumen_id_cetak_seq'::regclass)` | — |
| `jenis_dokumen` | `character varying(20)` | Tidak | — | — |
| `id_dokumen` | `bigint` | Tidak | — | — |
| `id_pencetak` | `bigint` | Tidak | — | — |
| `role_saat_cetak` | `character varying(32)` | Tidak | — | — |
| `dicetak_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `jumlah_lembar` | `smallint` | Tidak | `1` | — |
| `ip` | `inet` | Ya | — | — |
| `hash_dokumen` | `character(64)` | Ya | — | — |

**Constraint:**
- `cetak_dokumen_dicetak_pada_not_null` (n): `NOT NULL dicetak_pada`
- `cetak_dokumen_hash_dokumen_check` (c): `CHECK (((hash_dokumen IS NULL) OR (hash_dokumen ~ '^[0-9a-f]{64}$'::text)))`
- `cetak_dokumen_id_cetak_not_null` (n): `NOT NULL id_cetak`
- `cetak_dokumen_id_dokumen_not_null` (n): `NOT NULL id_dokumen`
- `cetak_dokumen_id_pencetak_fkey` (f): `FOREIGN KEY (id_pencetak) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `cetak_dokumen_id_pencetak_not_null` (n): `NOT NULL id_pencetak`
- `cetak_dokumen_jenis_dokumen_check` (c): `CHECK (((jenis_dokumen)::text = ANY ((ARRAY['rapor'::character varying, 'kartu_pelajar'::character varying, 'jadwal'::character varying, 'legger'::character varying])::text[])))`
- `cetak_dokumen_jenis_dokumen_not_null` (n): `NOT NULL jenis_dokumen`
- `cetak_dokumen_jumlah_lembar_check` (c): `CHECK ((jumlah_lembar > 0))`
- `cetak_dokumen_jumlah_lembar_not_null` (n): `NOT NULL jumlah_lembar`
- `cetak_dokumen_pkey` (p): `PRIMARY KEY (id_cetak)`
- `cetak_dokumen_role_saat_cetak_not_null` (n): `NOT NULL role_saat_cetak`

## `detail_absensi`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_detail_absensi` | `bigint` | Tidak | — | — |
| `id_sesi` | `bigint` | Tidak | — | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `id_status_hadir` | `bigint` | Tidak | — | — |
| `keterangan` | `text` | Ya | — | — |
| `waktu_dicatat` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `waktu_tiba` | `time without time zone` | Ya | — | — |
| `tanggal` | `date` | Tidak | — | — |

**Constraint:**
- `detail_absensi_id_detail_absensi_not_null` (n): `NOT NULL id_detail_absensi`
- `detail_absensi_id_sesi_fkey` (f): `FOREIGN KEY (id_sesi) REFERENCES sesi_absensi(id_sesi) ON DELETE CASCADE`
- `detail_absensi_id_sesi_id_siswa_key` (u): `UNIQUE (id_sesi, id_siswa)`
- `detail_absensi_id_sesi_not_null` (n): `NOT NULL id_sesi`
- `detail_absensi_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT`
- `detail_absensi_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `detail_absensi_id_status_hadir_fkey` (f): `FOREIGN KEY (id_status_hadir) REFERENCES status_kehadiran(id_status_hadir) ON DELETE RESTRICT`
- `detail_absensi_id_status_hadir_not_null` (n): `NOT NULL id_status_hadir`
- `detail_absensi_pkey` (p): `PRIMARY KEY (id_detail_absensi)`
- `detail_absensi_tanggal_not_null` (n): `NOT NULL tanggal`
- `detail_absensi_waktu_dicatat_not_null` (n): `NOT NULL waktu_dicatat`

## `detail_pengajuan`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_detail_pengajuan` | `bigint` | Tidak | — | — |
| `id_pengajuan` | `bigint` | Tidak | — | — |
| `nama_field` | `character varying(100)` | Tidak | — | — |
| `nilai_lama` | `jsonb` | Ya | — | — |
| `nilai_baru` | `jsonb` | Ya | — | — |
| `bukti_path` | `character varying(500)` | Ya | — | — |

**Constraint:**
- `detail_pengajuan_id_detail_pengajuan_not_null` (n): `NOT NULL id_detail_pengajuan`
- `detail_pengajuan_id_pengajuan_fkey` (f): `FOREIGN KEY (id_pengajuan) REFERENCES pengajuan_perubahan(id_pengajuan) ON DELETE CASCADE`
- `detail_pengajuan_id_pengajuan_nama_field_key` (u): `UNIQUE (id_pengajuan, nama_field)`
- `detail_pengajuan_id_pengajuan_not_null` (n): `NOT NULL id_pengajuan`
- `detail_pengajuan_nama_field_not_null` (n): `NOT NULL nama_field`
- `detail_pengajuan_pkey` (p): `PRIMARY KEY (id_detail_pengajuan)`

## `detail_rapor`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_detail_rapor` | `bigint` | Tidak | — | — |
| `id_rapor` | `bigint` | Tidak | — | — |
| `id_mapel` | `bigint` | Tidak | — | — |
| `id_predikat` | `bigint` | Ya | — | — |
| `nilai_akhir` | `numeric(5,2)` | Tidak | — | — |
| `jenis_baris` | `character varying(12)` | Tidak | `'mapel'::character varying` | — |
| `kelompok` | `character varying(32)` | Tidak | `'wajib'::character varying` | — |
| `urutan` | `smallint` | Tidak | `1` | — |
| `id_mata_pelajaran` | `bigint` | Ya | `id_mapel` | — |
| `nama_mapel_snapshot` | `character varying(180)` | Ya | — | — |
| `kktp_snapshot` | `numeric(5,2)` | Ya | — | — |
| `nilai_pengetahuan` | `numeric(5,2)` | Ya | — | — |
| `nilai_tugas` | `numeric(5,2)` | Ya | — | — |
| `deskripsi_capaian` | `text` | Ya | — | — |

**Constraint:**
- `detail_rapor_id_detail_rapor_not_null` (n): `NOT NULL id_detail_rapor`
- `detail_rapor_id_mapel_fkey` (f): `FOREIGN KEY (id_mapel) REFERENCES mata_pelajaran(id_mata_pelajaran) ON DELETE RESTRICT`
- `detail_rapor_id_mapel_not_null` (n): `NOT NULL id_mapel`
- `detail_rapor_id_mata_pelajaran_p6_fkey` (f): `FOREIGN KEY (id_mata_pelajaran) REFERENCES mata_pelajaran(id_mata_pelajaran) ON DELETE RESTRICT`
- `detail_rapor_id_predikat_fkey` (f): `FOREIGN KEY (id_predikat) REFERENCES skala_predikat(id_predikat) ON DELETE SET NULL`
- `detail_rapor_id_rapor_fkey` (f): `FOREIGN KEY (id_rapor) REFERENCES rapor(id_rapor) ON DELETE CASCADE`
- `detail_rapor_id_rapor_id_mapel_jenis_baris_key` (u): `UNIQUE (id_rapor, id_mapel, jenis_baris)`
- `detail_rapor_id_rapor_not_null` (n): `NOT NULL id_rapor`
- `detail_rapor_jenis_baris_not_null` (n): `NOT NULL jenis_baris`
- `detail_rapor_jenis_baris_p6_ck` (c): `CHECK (((jenis_baris)::text = ANY ((ARRAY['mapel'::character varying, 'praktikum'::character varying])::text[])))`
- `detail_rapor_kelompok_not_null` (n): `NOT NULL kelompok`
- `detail_rapor_kktp_p6_ck` (c): `CHECK (((kktp_snapshot IS NULL) OR ((kktp_snapshot >= (0)::numeric) AND (kktp_snapshot <= (100)::numeric))))`
- `detail_rapor_nilai_akhir_check` (c): `CHECK (((nilai_akhir >= (0)::numeric) AND (nilai_akhir <= (100)::numeric)))`
- `detail_rapor_nilai_akhir_not_null` (n): `NOT NULL nilai_akhir`
- `detail_rapor_nilai_pengetahuan_p6_ck` (c): `CHECK (((nilai_pengetahuan IS NULL) OR ((nilai_pengetahuan >= (0)::numeric) AND (nilai_pengetahuan <= (100)::numeric))))`
- `detail_rapor_nilai_tugas_p6_ck` (c): `CHECK (((nilai_tugas IS NULL) OR ((nilai_tugas >= (0)::numeric) AND (nilai_tugas <= (100)::numeric))))`
- `detail_rapor_pkey` (p): `PRIMARY KEY (id_detail_rapor)`
- `detail_rapor_urutan_not_null` (n): `NOT NULL urutan`

## `dokumen_siswa`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_dokumen` | `bigint` | Tidak | — | — |
| `id_siswa` | `bigint` | Ya | — | — |
| `id_pendaftaran` | `bigint` | Ya | — | — |
| `jenis_dokumen` | `character varying(80)` | Tidak | — | — |
| `nama_file_asli` | `character varying(255)` | Tidak | — | — |
| `path_file` | `character varying(500)` | Tidak | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |
| `status_verifikasi` | `character varying(30)` | Tidak | `'menunggu'::character varying` | — |
| `catatan` | `text` | Ya | — | — |
| `diunggah_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `dokumen_siswa_check` (c): `CHECK (((id_siswa IS NOT NULL) OR (id_pendaftaran IS NOT NULL)))`
- `dokumen_siswa_diunggah_pada_not_null` (n): `NOT NULL diunggah_pada`
- `dokumen_siswa_id_dokumen_not_null` (n): `NOT NULL id_dokumen`
- `dokumen_siswa_id_pendaftaran_fkey` (f): `FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran_ppdb(id_pendaftaran) ON DELETE CASCADE`
- `dokumen_siswa_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE`
- `dokumen_siswa_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `dokumen_siswa_jenis_dokumen_not_null` (n): `NOT NULL jenis_dokumen`
- `dokumen_siswa_nama_file_asli_not_null` (n): `NOT NULL nama_file_asli`
- `dokumen_siswa_path_file_not_null` (n): `NOT NULL path_file`
- `dokumen_siswa_pkey` (p): `PRIMARY KEY (id_dokumen)`
- `dokumen_siswa_status_verifikasi_check` (c): `CHECK (((status_verifikasi)::text = ANY (ARRAY[('menunggu'::character varying)::text, ('valid'::character varying)::text, ('ditolak'::character varying)::text, ('perlu_perbaikan'::character varying)::text])))`
- `dokumen_siswa_status_verifikasi_not_null` (n): `NOT NULL status_verifikasi`

## `ekstrakurikuler`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_ekskul` | `bigint` | Tidak | `nextval('ekstrakurikuler_id_ekskul_seq'::regclass)` | — |
| `nama` | `character varying(120)` | Tidak | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |

**Constraint:**
- `ekstrakurikuler_id_ekskul_not_null` (n): `NOT NULL id_ekskul`
- `ekstrakurikuler_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `ekstrakurikuler_nama_key` (u): `UNIQUE (nama)`
- `ekstrakurikuler_nama_not_null` (n): `NOT NULL nama`
- `ekstrakurikuler_pkey` (p): `PRIMARY KEY (id_ekskul)`

## `guru`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_guru` | `bigint` | Tidak | — | — |
| `id_pengguna` | `bigint` | Ya | — | — |
| `nip` | `character varying(40)` | Ya | — | — |
| `nama_guru` | `character varying(150)` | Tidak | — | — |
| `email` | `character varying(255)` | Ya | — | — |
| `no_telepon` | `character varying(30)` | Ya | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |
| `id_rumpun` | `bigint` | Tidak | — | — |

**Constraint:**
- `guru_id_guru_not_null` (n): `NOT NULL id_guru`
- `guru_id_id_rumpun_uq` (u): `UNIQUE (id_guru, id_rumpun)`
- `guru_id_pengguna_fkey` (f): `FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL`
- `guru_id_pengguna_key` (u): `UNIQUE (id_pengguna)`
- `guru_id_rumpun_fk` (f): `FOREIGN KEY (id_rumpun) REFERENCES rumpun_mapel(id_rumpun) ON DELETE RESTRICT`
- `guru_id_rumpun_not_null` (n): `NOT NULL id_rumpun`
- `guru_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `guru_nama_guru_not_null` (n): `NOT NULL nama_guru`
- `guru_nip_key` (u): `UNIQUE (nip)`
- `guru_pkey` (p): `PRIMARY KEY (id_guru)`

## `hak_akses`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_hak_akses` | `bigint` | Tidak | `nextval('hak_akses_id_hak_akses_seq'::regclass)` | — |
| `kode` | `character varying(120)` | Tidak | — | — |
| `nama` | `character varying(180)` | Tidak | — | — |
| `modul` | `character varying(80)` | Tidak | — | — |

**Constraint:**
- `hak_akses_id_hak_akses_not_null` (n): `NOT NULL id_hak_akses`
- `hak_akses_kode_not_null` (n): `NOT NULL kode`
- `hak_akses_kode_unique` (u): `UNIQUE (kode)`
- `hak_akses_modul_not_null` (n): `NOT NULL modul`
- `hak_akses_nama_not_null` (n): `NOT NULL nama`
- `hak_akses_pkey` (p): `PRIMARY KEY (id_hak_akses)`

## `impor_baris`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_impor_baris` | `bigint` | Tidak | `nextval('impor_baris_id_impor_baris_seq'::regclass)` | — |
| `id_impor_batch` | `bigint` | Tidak | — | — |
| `nomor_baris` | `integer` | Tidak | — | — |
| `data` | `jsonb` | Tidak | — | — |
| `status` | `character varying(10)` | Tidak | — | — |
| `pesan` | `text` | Ya | — | — |

**Constraint:**
- `impor_baris_batch_nomor_uq` (u): `UNIQUE (id_impor_batch, nomor_baris)`
- `impor_baris_data_check` (c): `CHECK ((jsonb_typeof(data) = 'object'::text))`
- `impor_baris_data_not_null` (n): `NOT NULL data`
- `impor_baris_id_impor_baris_not_null` (n): `NOT NULL id_impor_baris`
- `impor_baris_id_impor_batch_fkey` (f): `FOREIGN KEY (id_impor_batch) REFERENCES impor_batch(id_impor_batch) ON DELETE CASCADE`
- `impor_baris_id_impor_batch_not_null` (n): `NOT NULL id_impor_batch`
- `impor_baris_nomor_baris_check` (c): `CHECK ((nomor_baris > 0))`
- `impor_baris_nomor_baris_not_null` (n): `NOT NULL nomor_baris`
- `impor_baris_pkey` (p): `PRIMARY KEY (id_impor_baris)`
- `impor_baris_status_check` (c): `CHECK (((status)::text = ANY ((ARRAY['valid'::character varying, 'gagal'::character varying, 'dilewati'::character varying])::text[])))`
- `impor_baris_status_not_null` (n): `NOT NULL status`

## `impor_batch`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_impor_batch` | `bigint` | Tidak | `nextval('impor_batch_id_impor_batch_seq'::regclass)` | — |
| `jenis` | `character varying(20)` | Tidak | — | — |
| `id_pengunggah` | `bigint` | Tidak | — | — |
| `role_saat_unggah` | `character varying(32)` | Tidak | — | — |
| `nama_file` | `character varying(255)` | Tidak | — | — |
| `sha256` | `character(64)` | Tidak | — | — |
| `total_baris` | `integer` | Tidak | `0` | — |
| `baris_valid` | `integer` | Tidak | `0` | — |
| `baris_gagal` | `integer` | Tidak | `0` | — |
| `status` | `character varying(12)` | Tidak | `'pratinjau'::character varying` | — |
| `konteks` | `jsonb` | Tidak | `'{}'::jsonb` | — |
| `dibuat_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `diterapkan_pada` | `timestamp with time zone` | Ya | — | — |

**Constraint:**
- `impor_batch_baris_gagal_check` (c): `CHECK ((baris_gagal >= 0))`
- `impor_batch_baris_gagal_not_null` (n): `NOT NULL baris_gagal`
- `impor_batch_baris_valid_check` (c): `CHECK ((baris_valid >= 0))`
- `impor_batch_baris_valid_not_null` (n): `NOT NULL baris_valid`
- `impor_batch_dibuat_pada_not_null` (n): `NOT NULL dibuat_pada`
- `impor_batch_id_impor_batch_not_null` (n): `NOT NULL id_impor_batch`
- `impor_batch_id_pengunggah_fkey` (f): `FOREIGN KEY (id_pengunggah) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `impor_batch_id_pengunggah_not_null` (n): `NOT NULL id_pengunggah`
- `impor_batch_jenis_check` (c): `CHECK (((jenis)::text = ANY ((ARRAY['nilai_mapel'::character varying, 'nilai_ekskul'::character varying, 'kepribadian'::character varying, 'data_guru'::character varying, 'data_siswa'::character varying])::text[])))`
- `impor_batch_jenis_not_null` (n): `NOT NULL jenis`
- `impor_batch_jumlah_ck` (c): `CHECK (((baris_valid + baris_gagal) <= total_baris))`
- `impor_batch_konteks_check` (c): `CHECK ((jsonb_typeof(konteks) = 'object'::text))`
- `impor_batch_konteks_not_null` (n): `NOT NULL konteks`
- `impor_batch_nama_file_not_null` (n): `NOT NULL nama_file`
- `impor_batch_pkey` (p): `PRIMARY KEY (id_impor_batch)`
- `impor_batch_role_saat_unggah_not_null` (n): `NOT NULL role_saat_unggah`
- `impor_batch_sha256_check` (c): `CHECK ((sha256 ~ '^[0-9a-f]{64}$'::text))`
- `impor_batch_sha256_not_null` (n): `NOT NULL sha256`
- `impor_batch_status_check` (c): `CHECK (((status)::text = ANY ((ARRAY['pratinjau'::character varying, 'diterapkan'::character varying, 'dibatalkan'::character varying, 'gagal'::character varying])::text[])))`
- `impor_batch_status_not_null` (n): `NOT NULL status`
- `impor_batch_total_baris_check` (c): `CHECK ((total_baris >= 0))`
- `impor_batch_total_baris_not_null` (n): `NOT NULL total_baris`

## `izin_hari_penuh`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_izin` | `bigint` | Tidak | `nextval('izin_hari_penuh_id_izin_seq'::regclass)` | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `tanggal` | `date` | Tidak | — | — |
| `status` | `character varying(1)` | Tidak | — | — |
| `keterangan` | `text` | Tidak | — | — |
| `id_pencatat` | `bigint` | Tidak | — | — |

**Constraint:**
- `izin_hari_penuh_id_izin_not_null` (n): `NOT NULL id_izin`
- `izin_hari_penuh_id_pencatat_fkey` (f): `FOREIGN KEY (id_pencatat) REFERENCES guru(id_guru) ON DELETE RESTRICT`
- `izin_hari_penuh_id_pencatat_not_null` (n): `NOT NULL id_pencatat`
- `izin_hari_penuh_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT`
- `izin_hari_penuh_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `izin_hari_penuh_keterangan_check` (c): `CHECK ((length(btrim(keterangan)) > 0))`
- `izin_hari_penuh_keterangan_not_null` (n): `NOT NULL keterangan`
- `izin_hari_penuh_pkey` (p): `PRIMARY KEY (id_izin)`
- `izin_hari_penuh_siswa_tanggal_uq` (u): `UNIQUE (id_siswa, tanggal)`
- `izin_hari_penuh_status_check` (c): `CHECK (((status)::text = ANY ((ARRAY['S'::character varying, 'I'::character varying])::text[])))`
- `izin_hari_penuh_status_not_null` (n): `NOT NULL status`
- `izin_hari_penuh_tanggal_not_null` (n): `NOT NULL tanggal`

## `jadwal_pelajaran`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_jadwal` | `bigint` | Tidak | — | — |
| `id_kelas` | `bigint` | Tidak | — | — |
| `id_semester` | `bigint` | Tidak | — | — |
| `id_mata_pelajaran` | `bigint` | Tidak | — | — |
| `id_guru` | `bigint` | Ya | — | — |
| `hari` | `smallint` | Tidak | — | — |
| `jam_mulai` | `time without time zone` | Tidak | — | — |
| `jam_selesai` | `time without time zone` | Tidak | — | — |
| `ruang` | `character varying(50)` | Ya | — | — |
| `id_penugasan_mengajar` | `bigint` | Ya | — | — |
| `jam_ke` | `smallint` | Tidak | — | — |

**Constraint:**
- `jadwal_hari_p3_ck` (c): `CHECK (((hari >= 1) AND (hari <= 5)))`
- `jadwal_jam_ke_p3_ck` (c): `CHECK (((jam_ke >= 1) AND (jam_ke <= 8)))`
- `jadwal_pelajaran_check` (c): `CHECK ((jam_selesai > jam_mulai))`
- `jadwal_pelajaran_hari_check` (c): `CHECK (((hari >= 1) AND (hari <= 7)))`
- `jadwal_pelajaran_hari_not_null` (n): `NOT NULL hari`
- `jadwal_pelajaran_id_guru_fkey` (f): `FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE RESTRICT`
- `jadwal_pelajaran_id_jadwal_not_null` (n): `NOT NULL id_jadwal`
- `jadwal_pelajaran_id_kelas_fkey` (f): `FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE RESTRICT`
- `jadwal_pelajaran_id_kelas_not_null` (n): `NOT NULL id_kelas`
- `jadwal_pelajaran_id_mata_pelajaran_fkey` (f): `FOREIGN KEY (id_mata_pelajaran) REFERENCES mata_pelajaran(id_mata_pelajaran) ON DELETE RESTRICT`
- `jadwal_pelajaran_id_mata_pelajaran_not_null` (n): `NOT NULL id_mata_pelajaran`
- `jadwal_pelajaran_id_semester_fkey` (f): `FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE RESTRICT`
- `jadwal_pelajaran_id_semester_not_null` (n): `NOT NULL id_semester`
- `jadwal_pelajaran_jam_ke_not_null` (n): `NOT NULL jam_ke`
- `jadwal_pelajaran_jam_mulai_not_null` (n): `NOT NULL jam_mulai`
- `jadwal_pelajaran_jam_selesai_not_null` (n): `NOT NULL jam_selesai`
- `jadwal_pelajaran_pkey` (p): `PRIMARY KEY (id_jadwal)`
- `jadwal_penugasan_mengajar_fk` (f): `FOREIGN KEY (id_penugasan_mengajar) REFERENCES penugasan_mengajar(id_penugasan_mengajar) ON DELETE RESTRICT`

## `jenis_dokumen`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_jenis_dokumen` | `bigint` | Tidak | — | — |
| `nama_dokumen` | `character varying(120)` | Tidak | — | — |

**Constraint:**
- `jenis_dokumen_id_jenis_dokumen_not_null` (n): `NOT NULL id_jenis_dokumen`
- `jenis_dokumen_nama_dokumen_key` (u): `UNIQUE (nama_dokumen)`
- `jenis_dokumen_nama_dokumen_not_null` (n): `NOT NULL nama_dokumen`
- `jenis_dokumen_pkey` (p): `PRIMARY KEY (id_jenis_dokumen)`

## `jenjang`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_jenjang` | `bigint` | Tidak | — | — |
| `nama_jenjang` | `character varying(80)` | Tidak | — | — |

**Constraint:**
- `jenjang_id_jenjang_not_null` (n): `NOT NULL id_jenjang`
- `jenjang_nama_jenjang_key` (u): `UNIQUE (nama_jenjang)`
- `jenjang_nama_jenjang_not_null` (n): `NOT NULL nama_jenjang`
- `jenjang_pkey` (p): `PRIMARY KEY (id_jenjang)`

## `jurusan`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_jurusan` | `bigint` | Tidak | `nextval('jurusan_id_jurusan_seq'::regclass)` | — |
| `kode_jurusan` | `character varying(20)` | Tidak | — | — |
| `nama_jurusan` | `character varying(120)` | Tidak | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |

**Constraint:**
- `jurusan_id_jurusan_not_null` (n): `NOT NULL id_jurusan`
- `jurusan_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `jurusan_kode_jurusan_not_null` (n): `NOT NULL kode_jurusan`
- `jurusan_kode_jurusan_unique` (u): `UNIQUE (kode_jurusan)`
- `jurusan_nama_jurusan_not_null` (n): `NOT NULL nama_jurusan`
- `jurusan_pkey` (p): `PRIMARY KEY (id_jurusan)`

## `kalender_akademik`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `tanggal` | `date` | Tidak | — | — |
| `jenis` | `character varying(12)` | Tidak | — | — |
| `keterangan` | `character varying(255)` | Ya | — | — |

**Constraint:**
- `kalender_akademik_jenis_ck` (c): `CHECK (((jenis)::text = ANY ((ARRAY['efektif'::character varying, 'libur'::character varying, 'ujian'::character varying])::text[])))`
- `kalender_akademik_jenis_not_null` (n): `NOT NULL jenis`
- `kalender_akademik_pkey` (p): `PRIMARY KEY (tanggal)`
- `kalender_akademik_tanggal_not_null` (n): `NOT NULL tanggal`

## `kartu_cetak_ulang`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_permintaan` | `bigint` | Tidak | `nextval('kartu_cetak_ulang_id_permintaan_seq'::regclass)` | — |
| `id_kartu` | `bigint` | Tidak | — | — |
| `id_pengaju` | `bigint` | Tidak | — | — |
| `id_penyetuju` | `bigint` | Ya | — | — |
| `kondisi` | `character varying(20)` | Tidak | `'rusak'::character varying` | — |
| `alasan` | `text` | Tidak | — | — |
| `status` | `character varying(12)` | Tidak | `'menunggu'::character varying` | — |
| `catatan_keputusan` | `text` | Ya | — | — |
| `diajukan_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `diputuskan_pada` | `timestamp with time zone` | Ya | — | — |

**Constraint:**
- `kartu_cetak_ulang_alasan_check` (c): `CHECK ((length(btrim(alasan)) > 0))`
- `kartu_cetak_ulang_alasan_not_null` (n): `NOT NULL alasan`
- `kartu_cetak_ulang_diajukan_pada_not_null` (n): `NOT NULL diajukan_pada`
- `kartu_cetak_ulang_id_kartu_fkey` (f): `FOREIGN KEY (id_kartu) REFERENCES kartu_pelajar(id_kartu) ON DELETE RESTRICT`
- `kartu_cetak_ulang_id_kartu_not_null` (n): `NOT NULL id_kartu`
- `kartu_cetak_ulang_id_pengaju_fkey` (f): `FOREIGN KEY (id_pengaju) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `kartu_cetak_ulang_id_pengaju_not_null` (n): `NOT NULL id_pengaju`
- `kartu_cetak_ulang_id_penyetuju_fkey` (f): `FOREIGN KEY (id_penyetuju) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `kartu_cetak_ulang_id_permintaan_not_null` (n): `NOT NULL id_permintaan`
- `kartu_cetak_ulang_kondisi_check` (c): `CHECK (((kondisi)::text = ANY ((ARRAY['hilang'::character varying, 'rusak'::character varying, 'perubahan_data'::character varying])::text[])))`
- `kartu_cetak_ulang_kondisi_not_null` (n): `NOT NULL kondisi`
- `kartu_cetak_ulang_pkey` (p): `PRIMARY KEY (id_permintaan)`
- `kartu_cetak_ulang_status_check` (c): `CHECK (((status)::text = ANY ((ARRAY['menunggu'::character varying, 'disetujui'::character varying, 'ditolak'::character varying])::text[])))`
- `kartu_cetak_ulang_status_not_null` (n): `NOT NULL status`

## `kartu_pelajar`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_kartu` | `bigint` | Tidak | `nextval('kartu_pelajar_id_kartu_seq'::regclass)` | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `nomor_kartu` | `character varying(32)` | Tidak | — | — |
| `tahun_terbit` | `integer` | Tidak | — | — |
| `berlaku_sampai` | `date` | Ya | — | — |
| `status` | `character varying(12)` | Tidak | `'antrean'::character varying` | — |
| `kode_verifikasi` | `character varying(32)` | Tidak | `fn_kode_verifikasi()` | — |
| `jumlah_cetak` | `integer` | Tidak | `0` | — |
| `alasan_cetak_ulang` | `text` | Ya | — | — |
| `id_penyetuju_cetak_ulang` | `bigint` | Ya | — | — |
| `dicetak_oleh` | `bigint` | Ya | — | — |
| `dicetak_pada` | `timestamp with time zone` | Ya | — | — |
| `dibuat_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `kartu_pelajar_dibuat_pada_not_null` (n): `NOT NULL dibuat_pada`
- `kartu_pelajar_dicetak_oleh_fkey` (f): `FOREIGN KEY (dicetak_oleh) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `kartu_pelajar_id_kartu_not_null` (n): `NOT NULL id_kartu`
- `kartu_pelajar_id_penyetuju_cetak_ulang_fkey` (f): `FOREIGN KEY (id_penyetuju_cetak_ulang) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `kartu_pelajar_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT`
- `kartu_pelajar_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `kartu_pelajar_jumlah_cetak_check` (c): `CHECK ((jumlah_cetak >= 0))`
- `kartu_pelajar_jumlah_cetak_not_null` (n): `NOT NULL jumlah_cetak`
- `kartu_pelajar_kode_verifikasi_key` (u): `UNIQUE (kode_verifikasi)`
- `kartu_pelajar_kode_verifikasi_not_null` (n): `NOT NULL kode_verifikasi`
- `kartu_pelajar_nomor_kartu_key` (u): `UNIQUE (nomor_kartu)`
- `kartu_pelajar_nomor_kartu_not_null` (n): `NOT NULL nomor_kartu`
- `kartu_pelajar_pkey` (p): `PRIMARY KEY (id_kartu)`
- `kartu_pelajar_status_check` (c): `CHECK (((status)::text = ANY ((ARRAY['antrean'::character varying, 'tercetak'::character varying, 'aktif'::character varying, 'hilang'::character varying, 'dicabut'::character varying])::text[])))`
- `kartu_pelajar_status_not_null` (n): `NOT NULL status`
- `kartu_pelajar_tahun_terbit_check` (c): `CHECK (((tahun_terbit >= 2000) AND (tahun_terbit <= 9999)))`
- `kartu_pelajar_tahun_terbit_not_null` (n): `NOT NULL tahun_terbit`

## `keanggotaan_kelas`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_keanggotaan` | `bigint` | Tidak | — | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `id_kelas` | `bigint` | Tidak | — | — |
| `id_semester` | `bigint` | Tidak | — | — |
| `tanggal_mulai` | `date` | Tidak | `CURRENT_DATE` | — |
| `tanggal_selesai` | `date` | Ya | — | — |
| `status` | `character varying(30)` | Tidak | `'aktif'::character varying` | — |

**Constraint:**
- `keanggotaan_kelas_check` (c): `CHECK (((tanggal_selesai IS NULL) OR (tanggal_selesai >= tanggal_mulai)))`
- `keanggotaan_kelas_id_keanggotaan_not_null` (n): `NOT NULL id_keanggotaan`
- `keanggotaan_kelas_id_kelas_fkey` (f): `FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE RESTRICT`
- `keanggotaan_kelas_id_kelas_not_null` (n): `NOT NULL id_kelas`
- `keanggotaan_kelas_id_semester_fkey` (f): `FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE RESTRICT`
- `keanggotaan_kelas_id_semester_not_null` (n): `NOT NULL id_semester`
- `keanggotaan_kelas_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT`
- `keanggotaan_kelas_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `keanggotaan_kelas_pkey` (p): `PRIMARY KEY (id_keanggotaan)`
- `keanggotaan_kelas_status_check` (c): `CHECK (((status)::text = ANY (ARRAY[('aktif'::character varying)::text, ('pindah'::character varying)::text, ('naik_kelas'::character varying)::text, ('tidak_naik_kelas'::character varying)::text, ('lulus'::character varying)::text, ('keluar'::character varying)::text])))`
- `keanggotaan_kelas_status_not_null` (n): `NOT NULL status`
- `keanggotaan_kelas_tanggal_mulai_not_null` (n): `NOT NULL tanggal_mulai`

## `kecamatan`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_kecamatan` | `bigint` | Tidak | — | — |
| `id_kota` | `bigint` | Tidak | — | — |
| `nama_kecamatan` | `character varying(120)` | Tidak | — | — |

**Constraint:**
- `kecamatan_id_kecamatan_not_null` (n): `NOT NULL id_kecamatan`
- `kecamatan_id_kota_fkey` (f): `FOREIGN KEY (id_kota) REFERENCES kota(id_kota) ON DELETE RESTRICT`
- `kecamatan_id_kota_nama_kecamatan_key` (u): `UNIQUE (id_kota, nama_kecamatan)`
- `kecamatan_id_kota_not_null` (n): `NOT NULL id_kota`
- `kecamatan_nama_kecamatan_not_null` (n): `NOT NULL nama_kecamatan`
- `kecamatan_pkey` (p): `PRIMARY KEY (id_kecamatan)`

## `kelas`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_kelas` | `bigint` | Tidak | — | — |
| `id_tingkat` | `bigint` | Ya | — | — |
| `nama_kelas` | `character varying(80)` | Tidak | — | — |
| `nomor_paralel` | `smallint` | Ya | — | Nomor paralel terstruktur; diisi untuk nama kelas kanonis. |
| `kapasitas` | `integer` | Ya | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |
| `id_tahun_ajaran` | `bigint` | Ya | — | — |
| `id_jurusan` | `bigint` | Ya | — | — |
| `id_ruang` | `bigint` | Ya | — | Ruang tetap kelas untuk seluruh jadwal. |

**Constraint:**
- `fk_kelas_tahun_ajaran` (f): `FOREIGN KEY (id_tahun_ajaran) REFERENCES tahun_ajaran(id_tahun_ajaran) ON DELETE SET NULL`
- `kelas_id_jurusan_foreign` (f): `FOREIGN KEY (id_jurusan) REFERENCES jurusan(id_jurusan) ON DELETE SET NULL`
- `kelas_id_ruang_fk` (f): `FOREIGN KEY (id_ruang) REFERENCES ruang(id_ruang) ON DELETE SET NULL`
- `kelas_id_kelas_not_null` (n): `NOT NULL id_kelas`
- `kelas_nomor_paralel_positif` (c): `CHECK (nomor_paralel IS NULL OR nomor_paralel > 0)`
- `kelas_id_tingkat_fkey` (f): `FOREIGN KEY (id_tingkat) REFERENCES tingkat(id_tingkat) ON DELETE RESTRICT`
- `kelas_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `kelas_id_ruang_fk` (f): `FOREIGN KEY (id_ruang) REFERENCES ruang(id_ruang) ON DELETE SET NULL`
- `kelas_kapasitas_check` (c): `CHECK (((kapasitas IS NULL) OR (kapasitas > 0)))`
- `kelas_nama_kelas_not_null` (n): `NOT NULL nama_kelas`
- `kelas_tahun_tingkat_jurusan_nomor_unique` (u): `UNIQUE (id_tahun_ajaran, id_tingkat, id_jurusan, nomor_paralel)`
- `kelas_ruang_tahun_aktif_uq` (u): `UNIQUE (id_tahun_ajaran, id_ruang) WHERE is_aktif AND id_tahun_ajaran IS NOT NULL AND id_ruang IS NOT NULL`
- `kelas_ruang_tanpa_tahun_aktif_uq` (u): `UNIQUE (id_ruang) WHERE is_aktif AND id_tahun_ajaran IS NULL AND id_ruang IS NOT NULL`
- `kelas_pkey` (p): `PRIMARY KEY (id_kelas)`

## `kelas_mapel`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_kelas` | `bigint` | Tidak | — | — |
| `id_mata_pelajaran` | `bigint` | Tidak | — | — |

**Constraint:**
- `kelas_mapel_id_kelas_foreign` (f): `FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE RESTRICT`
- `kelas_mapel_id_kelas_not_null` (n): `NOT NULL id_kelas`
- `kelas_mapel_id_mata_pelajaran_foreign` (f): `FOREIGN KEY (id_mata_pelajaran) REFERENCES mata_pelajaran(id_mata_pelajaran) ON DELETE RESTRICT`
- `kelas_mapel_id_mata_pelajaran_not_null` (n): `NOT NULL id_mata_pelajaran`
- `kelas_mapel_pkey` (p): `PRIMARY KEY (id_kelas, id_mata_pelajaran)`

## `kelurahan`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_kelurahan` | `bigint` | Tidak | — | — |
| `id_kecamatan` | `bigint` | Tidak | — | — |
| `nama_kelurahan` | `character varying(120)` | Tidak | — | — |
| `kode_pos` | `character varying(10)` | Ya | — | — |

**Constraint:**
- `kelurahan_id_kecamatan_fkey` (f): `FOREIGN KEY (id_kecamatan) REFERENCES kecamatan(id_kecamatan) ON DELETE RESTRICT`
- `kelurahan_id_kecamatan_nama_kelurahan_key` (u): `UNIQUE (id_kecamatan, nama_kelurahan)`
- `kelurahan_id_kecamatan_not_null` (n): `NOT NULL id_kecamatan`
- `kelurahan_id_kelurahan_not_null` (n): `NOT NULL id_kelurahan`
- `kelurahan_nama_kelurahan_not_null` (n): `NOT NULL nama_kelurahan`
- `kelurahan_pkey` (p): `PRIMARY KEY (id_kelurahan)`

## `komponen_penilaian`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_komponen` | `bigint` | Tidak | — | — |
| `nama_komponen` | `character varying(120)` | Tidak | — | — |
| `bobot_persen` | `numeric(5,2)` | Tidak | — | — |

**Constraint:**
- `komponen_penilaian_bobot_persen_check` (c): `CHECK (((bobot_persen >= (0)::numeric) AND (bobot_persen <= (100)::numeric)))`
- `komponen_penilaian_bobot_persen_not_null` (n): `NOT NULL bobot_persen`
- `komponen_penilaian_id_komponen_not_null` (n): `NOT NULL id_komponen`
- `komponen_penilaian_nama_komponen_key` (u): `UNIQUE (nama_komponen)`
- `komponen_penilaian_nama_komponen_not_null` (n): `NOT NULL nama_komponen`
- `komponen_penilaian_pkey` (p): `PRIMARY KEY (id_komponen)`

## `konfirmasi_data`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_konfirmasi` | `bigint` | Tidak | — | — |
| `id_periode_update` | `bigint` | Tidak | — | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `status` | `character varying(30)` | Tidak | `'belum'::character varying` | — |
| `dikonfirmasi_pada` | `timestamp with time zone` | Ya | — | — |
| `catatan` | `text` | Ya | — | — |

**Constraint:**
- `konfirmasi_data_id_konfirmasi_not_null` (n): `NOT NULL id_konfirmasi`
- `konfirmasi_data_id_periode_update_fkey` (f): `FOREIGN KEY (id_periode_update) REFERENCES periode_update(id_periode_update) ON DELETE RESTRICT`
- `konfirmasi_data_id_periode_update_id_siswa_key` (u): `UNIQUE (id_periode_update, id_siswa)`
- `konfirmasi_data_id_periode_update_not_null` (n): `NOT NULL id_periode_update`
- `konfirmasi_data_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT`
- `konfirmasi_data_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `konfirmasi_data_pkey` (p): `PRIMARY KEY (id_konfirmasi)`
- `konfirmasi_data_status_check` (c): `CHECK (((status)::text = ANY (ARRAY[('belum'::character varying)::text, ('dikonfirmasi'::character varying)::text, ('perlu_perubahan'::character varying)::text])))`
- `konfirmasi_data_status_not_null` (n): `NOT NULL status`

## `koreksi_nilai`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_koreksi` | `bigint` | Tidak | `nextval('koreksi_nilai_id_koreksi_seq'::regclass)` | — |
| `id_penilaian` | `bigint` | Tidak | — | — |
| `nilai_lama` | `jsonb` | Tidak | — | — |
| `nilai_baru` | `jsonb` | Tidak | — | — |
| `alasan` | `text` | Tidak | — | — |
| `id_pengaju` | `bigint` | Tidak | — | — |
| `status` | `character varying(12)` | Tidak | `'menunggu'::character varying` | — |
| `id_pemutus` | `bigint` | Ya | — | — |
| `catatan_pemutus` | `text` | Ya | — | — |
| `diajukan_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `diputuskan_pada` | `timestamp with time zone` | Ya | — | — |

**Constraint:**
- `koreksi_nilai_alasan_check` (c): `CHECK ((length(btrim(alasan)) > 0))`
- `koreksi_nilai_alasan_not_null` (n): `NOT NULL alasan`
- `koreksi_nilai_diajukan_pada_not_null` (n): `NOT NULL diajukan_pada`
- `koreksi_nilai_id_koreksi_not_null` (n): `NOT NULL id_koreksi`
- `koreksi_nilai_id_pemutus_fkey` (f): `FOREIGN KEY (id_pemutus) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `koreksi_nilai_id_pengaju_fkey` (f): `FOREIGN KEY (id_pengaju) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `koreksi_nilai_id_pengaju_not_null` (n): `NOT NULL id_pengaju`
- `koreksi_nilai_id_penilaian_fkey` (f): `FOREIGN KEY (id_penilaian) REFERENCES penilaian_mapel(id_penilaian) ON DELETE RESTRICT`
- `koreksi_nilai_id_penilaian_not_null` (n): `NOT NULL id_penilaian`
- `koreksi_nilai_keputusan_ck` (c): `CHECK (((((status)::text = 'menunggu'::text) AND (id_pemutus IS NULL) AND (diputuskan_pada IS NULL)) OR (((status)::text <> 'menunggu'::text) AND (id_pemutus IS NOT NULL) AND (diputuskan_pada IS NOT NULL))))`
- `koreksi_nilai_nilai_baru_check` (c): `CHECK ((jsonb_typeof(nilai_baru) = 'object'::text))`
- `koreksi_nilai_nilai_baru_not_null` (n): `NOT NULL nilai_baru`
- `koreksi_nilai_nilai_lama_check` (c): `CHECK ((jsonb_typeof(nilai_lama) = 'object'::text))`
- `koreksi_nilai_nilai_lama_not_null` (n): `NOT NULL nilai_lama`
- `koreksi_nilai_pkey` (p): `PRIMARY KEY (id_koreksi)`
- `koreksi_nilai_status_check` (c): `CHECK (((status)::text = ANY ((ARRAY['menunggu'::character varying, 'disetujui'::character varying, 'ditolak'::character varying])::text[])))`
- `koreksi_nilai_status_not_null` (n): `NOT NULL status`

## `kota`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_kota` | `bigint` | Tidak | — | — |
| `id_provinsi` | `bigint` | Tidak | — | — |
| `nama_kota` | `character varying(120)` | Tidak | — | — |

**Constraint:**
- `kota_id_kota_not_null` (n): `NOT NULL id_kota`
- `kota_id_provinsi_fkey` (f): `FOREIGN KEY (id_provinsi) REFERENCES provinsi(id_provinsi) ON DELETE RESTRICT`
- `kota_id_provinsi_nama_kota_key` (u): `UNIQUE (id_provinsi, nama_kota)`
- `kota_id_provinsi_not_null` (n): `NOT NULL id_provinsi`
- `kota_nama_kota_not_null` (n): `NOT NULL nama_kota`
- `kota_pkey` (p): `PRIMARY KEY (id_kota)`

## `log_audit`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_log` | `bigint` | Tidak | — | — |
| `nama_tabel` | `character varying(100)` | Tidak | — | — |
| `operasi` | `character varying(10)` | Tidak | — | — |
| `id_data` | `text` | Ya | — | — |
| `nilai_lama` | `jsonb` | Ya | — | — |
| `nilai_baru` | `jsonb` | Ya | — | — |
| `id_pengguna_pengubah` | `bigint` | Ya | — | — |
| `username_pengubah` | `text` | Ya | — | — |
| `waktu` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `log_audit_id_log_not_null` (n): `NOT NULL id_log`
- `log_audit_id_pengguna_pengubah_fkey` (f): `FOREIGN KEY (id_pengguna_pengubah) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL`
- `log_audit_nama_tabel_not_null` (n): `NOT NULL nama_tabel`
- `log_audit_operasi_check` (c): `CHECK (((operasi)::text = ANY (ARRAY[('INSERT'::character varying)::text, ('UPDATE'::character varying)::text, ('DELETE'::character varying)::text])))`
- `log_audit_operasi_not_null` (n): `NOT NULL operasi`
- `log_audit_pkey` (p): `PRIMARY KEY (id_log)`
- `log_audit_waktu_not_null` (n): `NOT NULL waktu`

## `log_login`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_log_login` | `bigint` | Tidak | — | — |
| `id_pengguna` | `bigint` | Ya | — | — |
| `username_dicoba` | `character varying(100)` | Tidak | — | — |
| `berhasil` | `boolean` | Tidak | — | — |
| `ip_address` | `character varying(45)` | Ya | — | — |
| `user_agent` | `character varying(255)` | Ya | — | — |
| `waktu` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `log_login_berhasil_not_null` (n): `NOT NULL berhasil`
- `log_login_id_log_login_not_null` (n): `NOT NULL id_log_login`
- `log_login_id_pengguna_fkey` (f): `FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL`
- `log_login_pkey` (p): `PRIMARY KEY (id_log_login)`
- `log_login_username_dicoba_not_null` (n): `NOT NULL username_dicoba`
- `log_login_waktu_not_null` (n): `NOT NULL waktu`

## `mata_pelajaran`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_mata_pelajaran` | `bigint` | Tidak | — | — |
| `kode_mapel` | `character varying(30)` | Ya | — | — |
| `nama_mapel` | `character varying(150)` | Tidak | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |
| `id_rumpun` | `bigint` | Ya | — | — |
| `jenis` | `character varying(12)` | Tidak | `'akademik'::character varying` | — |
| `kelompok` | `character varying(20)` | Ya | — | — |
| `urutan_tampil` | `smallint` | Ya | — | — |
| `kktp` | `smallint` | Tidak | `'75'::smallint` | — |
| `punya_praktikum` | `boolean` | Tidak | `false` | — |
| `nama_singkat` | `character varying(30)` | Ya | — | — |

**Constraint:**
- `mata_pelajaran_id_id_rumpun_uq` (u): `UNIQUE (id_mata_pelajaran, id_rumpun)`
- `mata_pelajaran_id_mata_pelajaran_not_null` (n): `NOT NULL id_mata_pelajaran`
- `mata_pelajaran_id_rumpun_fk` (f): `FOREIGN KEY (id_rumpun) REFERENCES rumpun_mapel(id_rumpun) ON DELETE RESTRICT`
- `mata_pelajaran_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `mata_pelajaran_jenis_ck` (c): `CHECK (((jenis)::text = ANY ((ARRAY['akademik'::character varying, 'kegiatan'::character varying])::text[])))`
- `mata_pelajaran_jenis_not_null` (n): `NOT NULL jenis`
- `mata_pelajaran_kelompok_ck` (c): `CHECK (((kelompok IS NULL) OR ((kelompok)::text = ANY ((ARRAY['wajib'::character varying, 'pilihan'::character varying, 'muatan_lokal'::character varying])::text[]))))`
- `mata_pelajaran_kktp_ck` (c): `CHECK (((kktp >= 0) AND (kktp <= 100)))`
- `mata_pelajaran_kktp_not_null` (n): `NOT NULL kktp`
- `mata_pelajaran_kode_mapel_key` (u): `UNIQUE (kode_mapel)`
- `mata_pelajaran_nama_mapel_key` (u): `UNIQUE (nama_mapel)`
- `mata_pelajaran_nama_mapel_not_null` (n): `NOT NULL nama_mapel`
- `mata_pelajaran_pkey` (p): `PRIMARY KEY (id_mata_pelajaran)`
- `mata_pelajaran_punya_praktikum_not_null` (n): `NOT NULL punya_praktikum`
- `mata_pelajaran_rumpun_jenis_ck` (c): `CHECK (((((jenis)::text = 'kegiatan'::text) AND (id_rumpun IS NULL) AND (kelompok IS NULL)) OR (((jenis)::text = 'akademik'::text) AND (id_rumpun IS NOT NULL) AND (kelompok IS NOT NULL))))`

## `migrations`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | `integer` | Tidak | `nextval('migrations_id_seq'::regclass)` | — |
| `migration` | `character varying(255)` | Tidak | — | — |
| `batch` | `integer` | Tidak | — | — |

**Constraint:**
- `migrations_batch_not_null` (n): `NOT NULL batch`
- `migrations_id_not_null` (n): `NOT NULL id`
- `migrations_migration_not_null` (n): `NOT NULL migration`
- `migrations_pkey` (p): `PRIMARY KEY (id)`

## `mutasi_siswa`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_mutasi` | `bigint` | Tidak | — | — |
| `id_siswa` | `bigint` | Ya | — | — |
| `id_pengaju` | `bigint` | Tidak | — | — |
| `id_penyetuju` | `bigint` | Ya | — | — |
| `id_sekolah_tujuan` | `bigint` | Ya | — | — |
| `jenis` | `character varying(40)` | Tidak | — | — |
| `alasan` | `text` | Ya | — | — |
| `status` | `character varying(30)` | Tidak | `'menunggu'::character varying` | — |
| `tgl_pengajuan` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `tgl_keputusan` | `timestamp with time zone` | Ya | — | — |
| `id_sekolah_asal` | `bigint` | Ya | — | — |
| `id_kelas_tujuan` | `bigint` | Ya | — | — |
| `nisn_baru` | `character varying(20)` | Ya | — | — |
| `nama_siswa_baru` | `character varying(150)` | Ya | — | — |
| `jenis_kelamin_baru` | `character(1)` | Ya | — | — |
| `tempat_lahir_baru` | `character varying(100)` | Ya | — | — |
| `tanggal_lahir_baru` | `date` | Ya | — | — |
| `email_baru` | `character varying(255)` | Ya | — | — |
| `no_telepon_baru` | `character varying(30)` | Ya | — | — |
| `tanggal_efektif` | `date` | Ya | — | — |
| `path_lampiran` | `character varying(500)` | Ya | — | — |
| `nama_lampiran` | `character varying(255)` | Ya | — | — |
| `catatan_keputusan` | `text` | Ya | — | — |
| `nama_sekolah_tujuan` | `character varying(255)` | Ya | — | — |
| `id_perekomendasi` | `bigint` | Ya | — | — |
| `status_rekomendasi` | `character varying(20)` | Tidak | `'menunggu'::character varying` | — |
| `catatan_rekomendasi` | `text` | Ya | — | — |
| `direkomendasikan_pada` | `timestamp with time zone` | Ya | — | — |

**Constraint:**
- `mutasi_siswa_id_mutasi_not_null` (n): `NOT NULL id_mutasi`
- `mutasi_siswa_id_pengaju_fkey` (f): `FOREIGN KEY (id_pengaju) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `mutasi_siswa_id_pengaju_not_null` (n): `NOT NULL id_pengaju`
- `mutasi_siswa_id_penyetuju_fkey` (f): `FOREIGN KEY (id_penyetuju) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL`
- `mutasi_siswa_id_perekomendasi_fkey` (f): `FOREIGN KEY (id_perekomendasi) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `mutasi_siswa_id_sekolah_tujuan_fkey` (f): `FOREIGN KEY (id_sekolah_tujuan) REFERENCES sekolah(id_sekolah) ON DELETE SET NULL`
- `mutasi_siswa_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT`
- `mutasi_siswa_jenis_not_null` (n): `NOT NULL jenis`
- `mutasi_siswa_pkey` (p): `PRIMARY KEY (id_mutasi)`
- `mutasi_siswa_status_not_null` (n): `NOT NULL status`
- `mutasi_siswa_status_rekomendasi_check` (c): `CHECK (((status_rekomendasi)::text = ANY ((ARRAY['menunggu'::character varying, 'direkomendasikan'::character varying, 'ditolak'::character varying])::text[])))`
- `mutasi_siswa_status_rekomendasi_not_null` (n): `NOT NULL status_rekomendasi`
- `mutasi_siswa_tgl_pengajuan_not_null` (n): `NOT NULL tgl_pengajuan`

## `nilai_ekskul`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_nilai_ekskul` | `bigint` | Tidak | `nextval('nilai_ekskul_id_nilai_ekskul_seq'::regclass)` | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `id_ekskul` | `bigint` | Tidak | — | — |
| `id_semester` | `bigint` | Tidak | — | — |
| `nilai` | `character(1)` | Tidak | — | — |
| `keterangan` | `text` | Ya | — | — |
| `id_penginput` | `bigint` | Tidak | — | — |
| `id_impor_batch` | `bigint` | Ya | — | — |

**Constraint:**
- `nilai_ekskul_id_ekskul_fkey` (f): `FOREIGN KEY (id_ekskul) REFERENCES ekstrakurikuler(id_ekskul) ON DELETE RESTRICT`
- `nilai_ekskul_id_ekskul_not_null` (n): `NOT NULL id_ekskul`
- `nilai_ekskul_id_impor_batch_fkey` (f): `FOREIGN KEY (id_impor_batch) REFERENCES impor_batch(id_impor_batch) ON DELETE SET NULL`
- `nilai_ekskul_id_nilai_ekskul_not_null` (n): `NOT NULL id_nilai_ekskul`
- `nilai_ekskul_id_penginput_fkey` (f): `FOREIGN KEY (id_penginput) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `nilai_ekskul_id_penginput_not_null` (n): `NOT NULL id_penginput`
- `nilai_ekskul_id_semester_fkey` (f): `FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE RESTRICT`
- `nilai_ekskul_id_semester_not_null` (n): `NOT NULL id_semester`
- `nilai_ekskul_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT`
- `nilai_ekskul_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `nilai_ekskul_kunci_uq` (u): `UNIQUE (id_siswa, id_ekskul, id_semester)`
- `nilai_ekskul_nilai_check` (c): `CHECK ((nilai = ANY (ARRAY['A'::bpchar, 'B'::bpchar, 'C'::bpchar, 'D'::bpchar])))`
- `nilai_ekskul_nilai_not_null` (n): `NOT NULL nilai`
- `nilai_ekskul_pkey` (p): `PRIMARY KEY (id_nilai_ekskul)`

## `nilai_siswa`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_nilai` | `bigint` | Tidak | — | — |
| `id_anggota` | `bigint` | Tidak | — | — |
| `id_mapel` | `bigint` | Tidak | — | — |
| `id_semester` | `bigint` | Tidak | — | — |
| `id_komponen` | `bigint` | Tidak | — | — |
| `id_penginput` | `bigint` | Tidak | — | — |
| `nilai` | `numeric(5,2)` | Tidak | — | — |
| `tgl_input` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `nilai_siswa_id_anggota_fkey` (f): `FOREIGN KEY (id_anggota) REFERENCES keanggotaan_kelas(id_keanggotaan) ON DELETE RESTRICT`
- `nilai_siswa_id_anggota_id_mapel_id_semester_id_komponen_key` (u): `UNIQUE (id_anggota, id_mapel, id_semester, id_komponen)`
- `nilai_siswa_id_anggota_not_null` (n): `NOT NULL id_anggota`
- `nilai_siswa_id_komponen_fkey` (f): `FOREIGN KEY (id_komponen) REFERENCES komponen_penilaian(id_komponen) ON DELETE RESTRICT`
- `nilai_siswa_id_komponen_not_null` (n): `NOT NULL id_komponen`
- `nilai_siswa_id_mapel_fkey` (f): `FOREIGN KEY (id_mapel) REFERENCES mata_pelajaran(id_mata_pelajaran) ON DELETE RESTRICT`
- `nilai_siswa_id_mapel_not_null` (n): `NOT NULL id_mapel`
- `nilai_siswa_id_nilai_not_null` (n): `NOT NULL id_nilai`
- `nilai_siswa_id_penginput_fkey` (f): `FOREIGN KEY (id_penginput) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `nilai_siswa_id_penginput_not_null` (n): `NOT NULL id_penginput`
- `nilai_siswa_id_semester_fkey` (f): `FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE RESTRICT`
- `nilai_siswa_id_semester_not_null` (n): `NOT NULL id_semester`
- `nilai_siswa_nilai_check` (c): `CHECK (((nilai >= (0)::numeric) AND (nilai <= (100)::numeric)))`
- `nilai_siswa_nilai_not_null` (n): `NOT NULL nilai`
- `nilai_siswa_pkey` (p): `PRIMARY KEY (id_nilai)`
- `nilai_siswa_tgl_input_not_null` (n): `NOT NULL tgl_input`

## `notifikasi`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_notifikasi` | `bigint` | Tidak | — | — |
| `id_pengguna` | `bigint` | Tidak | — | — |
| `judul` | `character varying(150)` | Tidak | — | — |
| `pesan` | `text` | Tidak | — | — |
| `dibaca` | `boolean` | Tidak | `false` | — |
| `dibuat_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `notifikasi_dibaca_not_null` (n): `NOT NULL dibaca`
- `notifikasi_dibuat_pada_not_null` (n): `NOT NULL dibuat_pada`
- `notifikasi_id_notifikasi_not_null` (n): `NOT NULL id_notifikasi`
- `notifikasi_id_pengguna_fkey` (f): `FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE`
- `notifikasi_id_pengguna_not_null` (n): `NOT NULL id_pengguna`
- `notifikasi_judul_not_null` (n): `NOT NULL judul`
- `notifikasi_pesan_not_null` (n): `NOT NULL pesan`
- `notifikasi_pkey` (p): `PRIMARY KEY (id_notifikasi)`

## `orang_tua_wali`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_orang_tua_wali` | `bigint` | Tidak | — | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `hubungan` | `character varying(30)` | Tidak | — | — |
| `nama_lengkap` | `character varying(150)` | Tidak | — | — |
| `id_pekerjaan` | `bigint` | Ya | — | — |
| `no_telepon` | `character varying(30)` | Ya | — | — |
| `email` | `character varying(255)` | Ya | — | — |
| `alamat` | `text` | Ya | — | — |

**Constraint:**
- `orang_tua_wali_hubungan_check` (c): `CHECK (((hubungan)::text = ANY (ARRAY[('ayah'::character varying)::text, ('ibu'::character varying)::text, ('wali'::character varying)::text])))`
- `orang_tua_wali_hubungan_not_null` (n): `NOT NULL hubungan`
- `orang_tua_wali_id_orang_tua_wali_not_null` (n): `NOT NULL id_orang_tua_wali`
- `orang_tua_wali_id_pekerjaan_fkey` (f): `FOREIGN KEY (id_pekerjaan) REFERENCES pekerjaan(id_pekerjaan) ON DELETE SET NULL`
- `orang_tua_wali_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE`
- `orang_tua_wali_id_siswa_hubungan_key` (u): `UNIQUE (id_siswa, hubungan)`
- `orang_tua_wali_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `orang_tua_wali_nama_lengkap_not_null` (n): `NOT NULL nama_lengkap`
- `orang_tua_wali_pkey` (p): `PRIMARY KEY (id_orang_tua_wali)`

## `password_reset_tokens`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `email` | `character varying(255)` | Tidak | — | — |
| `token` | `character varying(255)` | Tidak | — | — |
| `created_at` | `timestamp(0) without time zone` | Ya | — | — |

**Constraint:**
- `password_reset_tokens_email_not_null` (n): `NOT NULL email`
- `password_reset_tokens_pkey` (p): `PRIMARY KEY (email)`
- `password_reset_tokens_token_not_null` (n): `NOT NULL token`

## `pekerjaan`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_pekerjaan` | `bigint` | Tidak | — | — |
| `nama_pekerjaan` | `character varying(120)` | Tidak | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |

**Constraint:**
- `pekerjaan_id_pekerjaan_not_null` (n): `NOT NULL id_pekerjaan`
- `pekerjaan_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `pekerjaan_nama_pekerjaan_key` (u): `UNIQUE (nama_pekerjaan)`
- `pekerjaan_nama_pekerjaan_not_null` (n): `NOT NULL nama_pekerjaan`
- `pekerjaan_pkey` (p): `PRIMARY KEY (id_pekerjaan)`

## `pendaftaran_ppdb`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_pendaftaran` | `bigint` | Tidak | — | — |
| `nomor_pendaftaran` | `character varying(40)` | Tidak | — | — |
| `nama_calon_siswa` | `character varying(150)` | Tidak | — | — |
| `nisn` | `character varying(20)` | Ya | — | — |
| `tanggal_lahir` | `date` | Ya | — | — |
| `sekolah_asal` | `character varying(200)` | Ya | — | — |
| `alamat` | `text` | Ya | — | — |
| `no_telepon` | `character varying(30)` | Ya | — | — |
| `status_pendaftaran` | `character varying(30)` | Tidak | `'menunggu'::character varying` | — |
| `catatan_verifikasi` | `text` | Ya | — | — |
| `id_pengguna_pemeriksa` | `bigint` | Ya | — | — |
| `diajukan_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `diperiksa_pada` | `timestamp with time zone` | Ya | — | — |
| `token_draf` | `character varying(64)` | Ya | — | — |
| `langkah_terakhir` | `smallint` | Tidak | `'0'::smallint` | — |
| `jenis_kelamin` | `character(1)` | Ya | — | — |
| `nik` | `character varying(16)` | Ya | — | — |
| `no_kk` | `character varying(16)` | Ya | — | — |
| `tempat_lahir` | `character varying(80)` | Ya | — | — |
| `email` | `character varying(120)` | Ya | — | — |
| `id_agama` | `bigint` | Ya | — | — |
| `jenjang_tujuan` | `character varying(10)` | Ya | — | — |
| `kelas_tujuan` | `character varying(80)` | Ya | — | — |
| `tahun_pelajaran` | `character varying(20)` | Ya | — | — |
| `nis` | `character varying(30)` | Ya | — | — |
| `nama_ortu_wali` | `character varying(120)` | Ya | — | — |
| `persetujuan_ortu` | `boolean` | Tidak | `false` | — |
| `pernyataan` | `boolean` | Tidak | `false` | — |
| `id_kelas_diterima` | `bigint` | Ya | — | — |
| `pendaftaran_untuk` | `character varying(30)` | Ya | — | — |
| `no_seri_skhun` | `character varying(50)` | Ya | — | — |
| `tahun_skhun` | `character varying(4)` | Ya | — | — |
| `no_seri_ijazah` | `character varying(50)` | Ya | — | — |
| `tahun_ijazah` | `character varying(4)` | Ya | — | — |
| `no_peserta_ujian` | `character varying(50)` | Ya | — | — |
| `hobi` | `character varying(10)` | Ya | — | — |
| `cita_cita` | `character varying(10)` | Ya | — | — |
| `anak_ke` | `smallint` | Ya | — | — |
| `status_keluarga` | `character varying(50)` | Ya | — | — |
| `berkebutuhan_khusus` | `character varying(10)` | Ya | — | — |
| `tempat_tinggal` | `character varying(10)` | Ya | — | — |
| `moda_transportasi` | `character varying(10)` | Ya | — | — |
| `penerima_kps` | `character varying(10)` | Ya | — | — |
| `no_kps` | `character varying(50)` | Ya | — | — |
| `kewarganegaraan` | `character varying(5)` | Ya | — | — |
| `negara` | `character varying(80)` | Ya | — | — |
| `layak_pip` | `character varying(10)` | Ya | — | — |
| `alasan_pip` | `character varying(10)` | Ya | — | — |

**Constraint:**
- `pendaftaran_ppdb_diajukan_pada_not_null` (n): `NOT NULL diajukan_pada`
- `pendaftaran_ppdb_id_agama_foreign` (f): `FOREIGN KEY (id_agama) REFERENCES agama(id_agama) ON DELETE SET NULL`
- `pendaftaran_ppdb_id_kelas_diterima_foreign` (f): `FOREIGN KEY (id_kelas_diterima) REFERENCES kelas(id_kelas) ON DELETE SET NULL`
- `pendaftaran_ppdb_id_pendaftaran_not_null` (n): `NOT NULL id_pendaftaran`
- `pendaftaran_ppdb_id_pengguna_pemeriksa_fkey` (f): `FOREIGN KEY (id_pengguna_pemeriksa) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL`
- `pendaftaran_ppdb_langkah_terakhir_not_null` (n): `NOT NULL langkah_terakhir`
- `pendaftaran_ppdb_nama_calon_siswa_not_null` (n): `NOT NULL nama_calon_siswa`
- `pendaftaran_ppdb_nomor_pendaftaran_key` (u): `UNIQUE (nomor_pendaftaran)`
- `pendaftaran_ppdb_nomor_pendaftaran_not_null` (n): `NOT NULL nomor_pendaftaran`
- `pendaftaran_ppdb_pernyataan_not_null` (n): `NOT NULL pernyataan`
- `pendaftaran_ppdb_persetujuan_ortu_not_null` (n): `NOT NULL persetujuan_ortu`
- `pendaftaran_ppdb_pkey` (p): `PRIMARY KEY (id_pendaftaran)`
- `pendaftaran_ppdb_status_pendaftaran_check` (c): `CHECK (((status_pendaftaran)::text = ANY (ARRAY[('draf'::character varying)::text, ('menunggu'::character varying)::text, ('diverifikasi'::character varying)::text, ('diterima'::character varying)::text, ('ditolak'::character varying)::text, ('perlu_perbaikan'::character varying)::text])))`
- `pendaftaran_ppdb_status_pendaftaran_not_null` (n): `NOT NULL status_pendaftaran`
- `pendaftaran_ppdb_token_draf_unique` (u): `UNIQUE (token_draf)`

## `pengajuan_perubahan`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_pengajuan` | `bigint` | Tidak | — | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `id_periode_update` | `bigint` | Ya | — | — |
| `tgl_pengajuan` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `status_pengajuan` | `character varying(30)` | Tidak | `'menunggu'::character varying` | — |
| `alasan` | `text` | Ya | — | — |
| `catatan_pemeriksa` | `text` | Ya | — | — |
| `id_pemeriksa` | `bigint` | Ya | — | — |
| `diputuskan_pada` | `timestamp with time zone` | Ya | — | — |
| `id_alasan_pengembalian` | `bigint` | Ya | — | — |

**Constraint:**
- `pengajuan_perubahan_id_alasan_pengembalian_foreign` (f): `FOREIGN KEY (id_alasan_pengembalian) REFERENCES ref_alasan_pengembalian(id_alasan) ON DELETE SET NULL`
- `pengajuan_perubahan_id_pemeriksa_fkey` (f): `FOREIGN KEY (id_pemeriksa) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL`
- `pengajuan_perubahan_id_pengajuan_not_null` (n): `NOT NULL id_pengajuan`
- `pengajuan_perubahan_id_periode_update_fkey` (f): `FOREIGN KEY (id_periode_update) REFERENCES periode_update(id_periode_update) ON DELETE RESTRICT`
- `pengajuan_perubahan_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT`
- `pengajuan_perubahan_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `pengajuan_perubahan_pkey` (p): `PRIMARY KEY (id_pengajuan)`
- `pengajuan_perubahan_status_pengajuan_check` (c): `CHECK (((status_pengajuan)::text = ANY (ARRAY[('menunggu'::character varying)::text, ('disetujui'::character varying)::text, ('ditolak'::character varying)::text, ('perlu_perbaikan'::character varying)::text])))`
- `pengajuan_perubahan_status_pengajuan_not_null` (n): `NOT NULL status_pengajuan`
- `pengajuan_perubahan_tgl_pengajuan_not_null` (n): `NOT NULL tgl_pengajuan`

## `pengaturan_sistem`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_pengaturan` | `bigint` | Tidak | — | — |
| `id_pengguna_pengubah` | `bigint` | Ya | — | — |
| `kunci` | `character varying(120)` | Tidak | — | — |
| `nilai` | `text` | Ya | — | — |
| `deskripsi` | `text` | Ya | — | — |
| `tgl_diubah` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

Catatan: kunci `ppdb.tahun_ajaran_target` menyimpan ID tahun ajaran tujuan PPDB. Nilainya tidak boleh fallback ke tahun aktif; tanpa nilai valid, PpdbService mengembalikan kelas tujuan kosong.

**Constraint:**
- `pengaturan_sistem_id_pengaturan_not_null` (n): `NOT NULL id_pengaturan`
- `pengaturan_sistem_id_pengguna_pengubah_fkey` (f): `FOREIGN KEY (id_pengguna_pengubah) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL`
- `pengaturan_sistem_kunci_key` (u): `UNIQUE (kunci)`
- `pengaturan_sistem_kunci_not_null` (n): `NOT NULL kunci`
- `pengaturan_sistem_pkey` (p): `PRIMARY KEY (id_pengaturan)`
- `pengaturan_sistem_tgl_diubah_not_null` (n): `NOT NULL tgl_diubah`

## `pengguna`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_pengguna` | `bigint` | Tidak | — | — |
| `id_role` | `bigint` | Tidak | — | — |
| `username` | `character varying(100)` | Tidak | — | — |
| `password_hash` | `character varying(255)` | Tidak | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |
| `terakhir_login` | `timestamp with time zone` | Ya | — | — |
| `dibuat_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `diubah_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `pengguna_dibuat_pada_not_null` (n): `NOT NULL dibuat_pada`
- `pengguna_diubah_pada_not_null` (n): `NOT NULL diubah_pada`
- `pengguna_id_pengguna_not_null` (n): `NOT NULL id_pengguna`
- `pengguna_id_role_fkey` (f): `FOREIGN KEY (id_role) REFERENCES role(id_role) ON DELETE RESTRICT`
- `pengguna_id_role_not_null` (n): `NOT NULL id_role`
- `pengguna_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `pengguna_password_hash_not_null` (n): `NOT NULL password_hash`
- `pengguna_pkey` (p): `PRIMARY KEY (id_pengguna)`
- `pengguna_username_key` (u): `UNIQUE (username)`
- `pengguna_username_not_null` (n): `NOT NULL username`

## `pengguna_role`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_pengguna` | `bigint` | Tidak | — | — |
| `id_role` | `bigint` | Tidak | — | — |
| `sumber` | `character varying(255)` | Tidak | — | — |
| `dibuat_pada` | `timestamp(0) with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `pengguna_role_dibuat_pada_not_null` (n): `NOT NULL dibuat_pada`
- `pengguna_role_id_pengguna_foreign` (f): `FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE`
- `pengguna_role_id_pengguna_not_null` (n): `NOT NULL id_pengguna`
- `pengguna_role_id_role_foreign` (f): `FOREIGN KEY (id_role) REFERENCES role(id_role) ON DELETE RESTRICT`
- `pengguna_role_id_role_not_null` (n): `NOT NULL id_role`
- `pengguna_role_pkey` (p): `PRIMARY KEY (id_pengguna, id_role)`
- `pengguna_role_sumber_check` (c): `CHECK (((sumber)::text = ANY ((ARRAY['manual'::character varying, 'penugasan'::character varying])::text[])))`
- `pengguna_role_sumber_not_null` (n): `NOT NULL sumber`

## `pengumuman`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_pengumuman` | `bigint` | Tidak | `nextval('pengumuman_id_pengumuman_seq'::regclass)` | — |
| `judul` | `character varying(180)` | Tidak | — | — |
| `isi` | `text` | Tidak | — | — |
| `id_pembuat` | `bigint` | Tidak | — | — |
| `status` | `character varying(12)` | Tidak | `'draf'::character varying` | — |
| `target_semua` | `boolean` | Tidak | `false` | — |
| `mulai_tayang` | `timestamp with time zone` | Tidak | — | — |
| `akhir_tayang` | `timestamp with time zone` | Ya | — | — |
| `dibuat_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `diubah_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `pengumuman_dibuat_pada_not_null` (n): `NOT NULL dibuat_pada`
- `pengumuman_diubah_pada_not_null` (n): `NOT NULL diubah_pada`
- `pengumuman_id_pembuat_fkey` (f): `FOREIGN KEY (id_pembuat) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `pengumuman_id_pembuat_not_null` (n): `NOT NULL id_pembuat`
- `pengumuman_id_pengumuman_not_null` (n): `NOT NULL id_pengumuman`
- `pengumuman_isi_check` (c): `CHECK ((length(btrim(isi)) > 0))`
- `pengumuman_isi_not_null` (n): `NOT NULL isi`
- `pengumuman_judul_check` (c): `CHECK ((length(btrim((judul)::text)) > 0))`
- `pengumuman_judul_not_null` (n): `NOT NULL judul`
- `pengumuman_masa_tayang_ck` (c): `CHECK (((akhir_tayang IS NULL) OR (akhir_tayang > mulai_tayang)))`
- `pengumuman_mulai_tayang_not_null` (n): `NOT NULL mulai_tayang`
- `pengumuman_pkey` (p): `PRIMARY KEY (id_pengumuman)`
- `pengumuman_status_check` (c): `CHECK (((status)::text = ANY ((ARRAY['draf'::character varying, 'tayang'::character varying, 'arsip'::character varying])::text[])))`
- `pengumuman_status_not_null` (n): `NOT NULL status`
- `pengumuman_target_semua_not_null` (n): `NOT NULL target_semua`

## `pengumuman_sasaran_kelas`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_sasaran_kelas` | `bigint` | Tidak | `nextval('pengumuman_sasaran_kelas_id_sasaran_kelas_seq'::regclass)` | — |
| `id_pengumuman` | `bigint` | Tidak | — | — |
| `id_kelas` | `bigint` | Tidak | — | — |

**Constraint:**
- `pengumuman_sasaran_kelas_id_kelas_fkey` (f): `FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE RESTRICT`
- `pengumuman_sasaran_kelas_id_kelas_not_null` (n): `NOT NULL id_kelas`
- `pengumuman_sasaran_kelas_id_pengumuman_fkey` (f): `FOREIGN KEY (id_pengumuman) REFERENCES pengumuman(id_pengumuman) ON DELETE CASCADE`
- `pengumuman_sasaran_kelas_id_pengumuman_id_kelas_key` (u): `UNIQUE (id_pengumuman, id_kelas)`
- `pengumuman_sasaran_kelas_id_pengumuman_not_null` (n): `NOT NULL id_pengumuman`
- `pengumuman_sasaran_kelas_id_sasaran_kelas_not_null` (n): `NOT NULL id_sasaran_kelas`
- `pengumuman_sasaran_kelas_pkey` (p): `PRIMARY KEY (id_sasaran_kelas)`

## `pengumuman_sasaran_role`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_sasaran_role` | `bigint` | Tidak | `nextval('pengumuman_sasaran_role_id_sasaran_role_seq'::regclass)` | — |
| `id_pengumuman` | `bigint` | Tidak | — | — |
| `id_role` | `bigint` | Tidak | — | — |

**Constraint:**
- `pengumuman_sasaran_role_id_pengumuman_fkey` (f): `FOREIGN KEY (id_pengumuman) REFERENCES pengumuman(id_pengumuman) ON DELETE CASCADE`
- `pengumuman_sasaran_role_id_pengumuman_id_role_key` (u): `UNIQUE (id_pengumuman, id_role)`
- `pengumuman_sasaran_role_id_pengumuman_not_null` (n): `NOT NULL id_pengumuman`
- `pengumuman_sasaran_role_id_role_fkey` (f): `FOREIGN KEY (id_role) REFERENCES role(id_role) ON DELETE RESTRICT`
- `pengumuman_sasaran_role_id_role_not_null` (n): `NOT NULL id_role`
- `pengumuman_sasaran_role_id_sasaran_role_not_null` (n): `NOT NULL id_sasaran_role`
- `pengumuman_sasaran_role_pkey` (p): `PRIMARY KEY (id_sasaran_role)`

## `penilaian_kepribadian`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_penilaian_kepribadian` | `bigint` | Tidak | `nextval('penilaian_kepribadian_id_penilaian_kepribadian_seq'::regclass)` | — |
| `id_keanggotaan` | `bigint` | Tidak | — | — |
| `id_periode_penilaian` | `bigint` | Tidak | — | — |
| `perilaku` | `character(1)` | Ya | — | — |
| `kerajinan` | `character(1)` | Ya | — | — |
| `kerapian` | `character(1)` | Ya | — | — |
| `kebersihan` | `character(1)` | Ya | — | — |
| `predikat_sikap_spiritual` | `character(1)` | Ya | — | Predikat sikap spiritual untuk periode lengkap. |
| `deskripsi_sikap_spiritual` | `text` | Ya | — | Uraian sikap spiritual untuk periode lengkap. |
| `predikat_sikap_sosial` | `character(1)` | Ya | — | Predikat sikap sosial untuk periode lengkap. |
| `deskripsi_sikap_sosial` | `text` | Ya | — | Uraian sikap sosial untuk periode lengkap. |
| `id_penginput` | `bigint` | Tidak | — | — |

**Constraint:**
- `penilaian_kepribadian_id_keanggotaan_fkey` (f): `FOREIGN KEY (id_keanggotaan) REFERENCES keanggotaan_kelas(id_keanggotaan) ON DELETE RESTRICT`
- `penilaian_kepribadian_id_keanggotaan_not_null` (n): `NOT NULL id_keanggotaan`
- `penilaian_kepribadian_id_penginput_fkey` (f): `FOREIGN KEY (id_penginput) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `penilaian_kepribadian_id_penginput_not_null` (n): `NOT NULL id_penginput`
- `penilaian_kepribadian_id_penilaian_kepribadian_not_null` (n): `NOT NULL id_penilaian_kepribadian`
- `penilaian_kepribadian_id_periode_penilaian_fkey` (f): `FOREIGN KEY (id_periode_penilaian) REFERENCES periode_penilaian(id_periode_penilaian) ON DELETE RESTRICT`
- `penilaian_kepribadian_id_periode_penilaian_not_null` (n): `NOT NULL id_periode_penilaian`
- `penilaian_kepribadian_kebersihan_check` (c): `CHECK ((kebersihan = ANY (ARRAY['A'::bpchar, 'B'::bpchar, 'C'::bpchar, 'D'::bpchar])))`
- `penilaian_kepribadian_kerajinan_check` (c): `CHECK ((kerajinan = ANY (ARRAY['A'::bpchar, 'B'::bpchar, 'C'::bpchar, 'D'::bpchar])))`
- `penilaian_kepribadian_kerapian_check` (c): `CHECK ((kerapian = ANY (ARRAY['A'::bpchar, 'B'::bpchar, 'C'::bpchar, 'D'::bpchar])))`
- `penilaian_kepribadian_kunci_uq` (u): `UNIQUE (id_keanggotaan, id_periode_penilaian)`
- `penilaian_kepribadian_perilaku_check` (c): `CHECK ((perilaku = ANY (ARRAY['A'::bpchar, 'B'::bpchar, 'C'::bpchar, 'D'::bpchar])))`
- `penilaian_kepribadian_sikap_spiritual_ck` (c): Predikat sikap spiritual harus A, B, C, atau D bila diisi.
- `penilaian_kepribadian_sikap_sosial_ck` (c): Predikat sikap sosial harus A, B, C, atau D bila diisi.
- `penilaian_kepribadian_sikap_deskripsi_ck` (c): Deskripsi sikap spiritual/sosial harus kosong atau berisi teks nonkosong.
- `penilaian_kepribadian_pkey` (p): `PRIMARY KEY (id_penilaian_kepribadian)`

## `penilaian_mapel`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_penilaian` | `bigint` | Tidak | `nextval('penilaian_mapel_id_penilaian_seq'::regclass)` | — |
| `id_keanggotaan` | `bigint` | Tidak | — | — |
| `id_penugasan_mengajar` | `bigint` | Tidak | — | — |
| `id_periode_penilaian` | `bigint` | Tidak | — | — |
| `nilai_pengetahuan` | `numeric(5,2)` | Ya | — | — |
| `nilai_tugas` | `numeric(5,2)` | Ya | — | — |
| `nilai_praktikum` | `numeric(5,2)` | Ya | — | — |
| `id_penginput` | `bigint` | Tidak | — | — |
| `diperbarui_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `penilaian_mapel_diperbarui_pada_not_null` (n): `NOT NULL diperbarui_pada`
- `penilaian_mapel_id_keanggotaan_fkey` (f): `FOREIGN KEY (id_keanggotaan) REFERENCES keanggotaan_kelas(id_keanggotaan) ON DELETE RESTRICT`
- `penilaian_mapel_id_keanggotaan_not_null` (n): `NOT NULL id_keanggotaan`
- `penilaian_mapel_id_penginput_fkey` (f): `FOREIGN KEY (id_penginput) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `penilaian_mapel_id_penginput_not_null` (n): `NOT NULL id_penginput`
- `penilaian_mapel_id_penilaian_not_null` (n): `NOT NULL id_penilaian`
- `penilaian_mapel_id_penugasan_mengajar_fkey` (f): `FOREIGN KEY (id_penugasan_mengajar) REFERENCES penugasan_mengajar(id_penugasan_mengajar) ON DELETE RESTRICT`
- `penilaian_mapel_id_penugasan_mengajar_not_null` (n): `NOT NULL id_penugasan_mengajar`
- `penilaian_mapel_id_periode_penilaian_fkey` (f): `FOREIGN KEY (id_periode_penilaian) REFERENCES periode_penilaian(id_periode_penilaian) ON DELETE RESTRICT`
- `penilaian_mapel_id_periode_penilaian_not_null` (n): `NOT NULL id_periode_penilaian`
- `penilaian_mapel_kunci_uq` (u): `UNIQUE (id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian)`
- `penilaian_mapel_nilai_pengetahuan_check` (c): `CHECK (((nilai_pengetahuan >= (0)::numeric) AND (nilai_pengetahuan <= (100)::numeric)))`
- `penilaian_mapel_nilai_praktikum_check` (c): `CHECK (((nilai_praktikum >= (0)::numeric) AND (nilai_praktikum <= (100)::numeric)))`
- `penilaian_mapel_nilai_tugas_check` (c): `CHECK (((nilai_tugas >= (0)::numeric) AND (nilai_tugas <= (100)::numeric)))`
- `penilaian_mapel_pkey` (p): `PRIMARY KEY (id_penilaian)`

## `penugasan_mengajar`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_penugasan_mengajar` | `bigint` | Tidak | `nextval('penugasan_mengajar_id_penugasan_mengajar_seq'::regclass)` | — |
| `id_guru` | `bigint` | Tidak | — | — |
| `id_rumpun` | `bigint` | Tidak | — | — |
| `id_mata_pelajaran` | `bigint` | Tidak | — | — |
| `id_kelas` | `bigint` | Tidak | — | — |
| `id_semester` | `bigint` | Tidak | — | — |
| `jam_per_minggu` | `smallint` | Tidak | — | — |

**Constraint:**
- `penugasan_mengajar_guru_rumpun_fk` (f): `FOREIGN KEY (id_guru, id_rumpun) REFERENCES guru(id_guru, id_rumpun) ON DELETE RESTRICT`
- `penugasan_mengajar_id_guru_not_null` (n): `NOT NULL id_guru`
- `penugasan_mengajar_id_kelas_not_null` (n): `NOT NULL id_kelas`
- `penugasan_mengajar_id_mata_pelajaran_not_null` (n): `NOT NULL id_mata_pelajaran`
- `penugasan_mengajar_id_penugasan_mengajar_not_null` (n): `NOT NULL id_penugasan_mengajar`
- `penugasan_mengajar_id_rumpun_not_null` (n): `NOT NULL id_rumpun`
- `penugasan_mengajar_id_semester_foreign` (f): `FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE RESTRICT`
- `penugasan_mengajar_id_semester_not_null` (n): `NOT NULL id_semester`
- `penugasan_mengajar_jam_per_minggu_not_null` (n): `NOT NULL jam_per_minggu`
- `penugasan_mengajar_kelas_mapel_fk` (f): `FOREIGN KEY (id_kelas, id_mata_pelajaran) REFERENCES kelas_mapel(id_kelas, id_mata_pelajaran) ON DELETE RESTRICT`
- `penugasan_mengajar_kelas_mapel_semester_uq` (u): `UNIQUE (id_kelas, id_mata_pelajaran, id_semester)`
- `penugasan_mengajar_mapel_rumpun_fk` (f): `FOREIGN KEY (id_mata_pelajaran, id_rumpun) REFERENCES mata_pelajaran(id_mata_pelajaran, id_rumpun) ON DELETE RESTRICT`
- `penugasan_mengajar_pkey` (p): `PRIMARY KEY (id_penugasan_mengajar)`

## `penugasan_wali_kelas`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_penugasan_wali_kelas` | `bigint` | Tidak | — | — |
| `id_kelas` | `bigint` | Tidak | — | — |
| `id_guru` | `bigint` | Tidak | — | — |
| `id_semester` | `bigint` | Tidak | — | — |
| `ditugaskan_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `penugasan_wali_kelas_ditugaskan_pada_not_null` (n): `NOT NULL ditugaskan_pada`
- `penugasan_wali_kelas_id_guru_fkey` (f): `FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE RESTRICT`
- `penugasan_wali_kelas_id_guru_not_null` (n): `NOT NULL id_guru`
- `penugasan_wali_kelas_id_kelas_fkey` (f): `FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE RESTRICT`
- `penugasan_wali_kelas_id_kelas_id_semester_key` (u): `UNIQUE (id_kelas, id_semester)`
- `penugasan_wali_kelas_id_kelas_not_null` (n): `NOT NULL id_kelas`
- `penugasan_wali_kelas_id_penugasan_wali_kelas_not_null` (n): `NOT NULL id_penugasan_wali_kelas`
- `penugasan_wali_kelas_id_semester_fkey` (f): `FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE RESTRICT`
- `penugasan_wali_kelas_id_semester_not_null` (n): `NOT NULL id_semester`
- `penugasan_wali_kelas_pkey` (p): `PRIMARY KEY (id_penugasan_wali_kelas)`

## `periode_penilaian`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_periode_penilaian` | `bigint` | Tidak | `nextval('periode_penilaian_id_periode_penilaian_seq'::regclass)` | — |
| `id_semester` | `bigint` | Tidak | — | — |
| `urutan` | `smallint` | Tidak | — | — |
| `jenis` | `character varying(10)` | Tidak | — | — |
| `paruh` | `smallint` | Tidak | — | — |
| `label` | `character varying(60)` | Tidak | — | — |
| `judul_rapor` | `character varying(120)` | Tidak | — | — |
| `templat` | `character varying(10)` | Tidak | — | — |
| `tanggal_mulai_input` | `date` | Ya | — | — |
| `tanggal_akhir_input` | `date` | Ya | — | — |
| `tanggal_cutoff` | `date` | Ya | — | — |
| `tanggal_rapor` | `date` | Ya | — | — |
| `status` | `character varying(20)` | Tidak | `'belum_dibuka'::character varying` | — |

**Constraint:**
- `periode_penilaian_id_periode_penilaian_not_null` (n): `NOT NULL id_periode_penilaian`
- `periode_penilaian_id_semester_fkey` (f): `FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE RESTRICT`
- `periode_penilaian_id_semester_not_null` (n): `NOT NULL id_semester`
- `periode_penilaian_jenis_check` (c): `CHECK (((jenis)::text = ANY ((ARRAY['harian'::character varying, 'uts'::character varying, 'uas'::character varying])::text[])))`
- `periode_penilaian_jenis_not_null` (n): `NOT NULL jenis`
- `periode_penilaian_judul_rapor_not_null` (n): `NOT NULL judul_rapor`
- `periode_penilaian_label_not_null` (n): `NOT NULL label`
- `periode_penilaian_paruh_check` (c): `CHECK ((paruh = ANY (ARRAY[1, 2])))`
- `periode_penilaian_paruh_not_null` (n): `NOT NULL paruh`
- `periode_penilaian_pkey` (p): `PRIMARY KEY (id_periode_penilaian)`
- `periode_penilaian_status_check` (c): `CHECK (((status)::text = ANY ((ARRAY['belum_dibuka'::character varying, 'dibuka'::character varying, 'ditutup'::character varying])::text[])))`
- `periode_penilaian_status_not_null` (n): `NOT NULL status`
- `periode_penilaian_tanggal_input_ck` (c): `CHECK (((tanggal_mulai_input IS NULL) OR (tanggal_akhir_input IS NULL) OR (tanggal_mulai_input <= tanggal_akhir_input)))`
- `periode_penilaian_templat_check` (c): `CHECK (((templat)::text = ANY ((ARRAY['ringkas'::character varying, 'lengkap'::character varying])::text[])))`
- `periode_penilaian_templat_not_null` (n): `NOT NULL templat`
- `periode_penilaian_urutan_check` (c): `CHECK (((urutan >= 1) AND (urutan <= 6)))`
- `periode_penilaian_urutan_not_null` (n): `NOT NULL urutan`
- `periode_penilaian_urutan_uq` (u): `UNIQUE (id_semester, urutan)`

## `periode_update`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_periode_update` | `bigint` | Tidak | — | — |
| `id_tahun_ajaran` | `bigint` | Tidak | — | — |
| `nama_periode` | `character varying(150)` | Tidak | — | — |
| `tanggal_mulai` | `date` | Tidak | — | — |
| `tanggal_selesai` | `date` | Tidak | — | — |
| `status` | `character varying(30)` | Tidak | `'draft'::character varying` | — |
| `dibuat_oleh` | `bigint` | Ya | — | — |

**Constraint:**
- `periode_update_check` (c): `CHECK ((tanggal_selesai >= tanggal_mulai))`
- `periode_update_dibuat_oleh_fkey` (f): `FOREIGN KEY (dibuat_oleh) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL`
- `periode_update_id_periode_update_not_null` (n): `NOT NULL id_periode_update`
- `periode_update_id_tahun_ajaran_fkey` (f): `FOREIGN KEY (id_tahun_ajaran) REFERENCES tahun_ajaran(id_tahun_ajaran) ON DELETE RESTRICT`
- `periode_update_id_tahun_ajaran_not_null` (n): `NOT NULL id_tahun_ajaran`
- `periode_update_nama_periode_not_null` (n): `NOT NULL nama_periode`
- `periode_update_pkey` (p): `PRIMARY KEY (id_periode_update)`
- `periode_update_status_check` (c): `CHECK (((status)::text = ANY (ARRAY[('draft'::character varying)::text, ('aktif'::character varying)::text, ('ditutup'::character varying)::text])))`
- `periode_update_status_not_null` (n): `NOT NULL status`
- `periode_update_tanggal_mulai_not_null` (n): `NOT NULL tanggal_mulai`
- `periode_update_tanggal_selesai_not_null` (n): `NOT NULL tanggal_selesai`

## `personal_access_tokens`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | `bigint` | Tidak | `nextval('personal_access_tokens_id_seq'::regclass)` | — |
| `tokenable_type` | `character varying(255)` | Tidak | — | — |
| `tokenable_id` | `bigint` | Tidak | — | — |
| `name` | `text` | Tidak | — | — |
| `token` | `character varying(64)` | Tidak | — | — |
| `abilities` | `text` | Ya | — | — |
| `last_used_at` | `timestamp(0) without time zone` | Ya | — | — |
| `expires_at` | `timestamp(0) without time zone` | Ya | — | — |
| `created_at` | `timestamp(0) without time zone` | Ya | — | — |
| `updated_at` | `timestamp(0) without time zone` | Ya | — | — |

**Constraint:**
- `personal_access_tokens_id_not_null` (n): `NOT NULL id`
- `personal_access_tokens_name_not_null` (n): `NOT NULL name`
- `personal_access_tokens_pkey` (p): `PRIMARY KEY (id)`
- `personal_access_tokens_token_not_null` (n): `NOT NULL token`
- `personal_access_tokens_token_unique` (u): `UNIQUE (token)`
- `personal_access_tokens_tokenable_id_not_null` (n): `NOT NULL tokenable_id`
- `personal_access_tokens_tokenable_type_not_null` (n): `NOT NULL tokenable_type`

## `ppdb_alamat`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_pendaftaran` | `bigint` | Tidak | — | — |
| `jalan` | `text` | Ya | — | — |
| `rt` | `character varying(5)` | Ya | — | — |
| `rw` | `character varying(5)` | Ya | — | — |
| `kelurahan` | `character varying(80)` | Ya | — | — |
| `kecamatan` | `character varying(80)` | Ya | — | — |
| `kota` | `character varying(80)` | Ya | — | — |
| `provinsi` | `character varying(80)` | Ya | — | — |
| `dusun` | `character varying(80)` | Ya | — | — |
| `kode_pos` | `character varying(10)` | Ya | — | — |
| `telp` | `character varying(30)` | Ya | — | — |
| `no_hp` | `character varying(30)` | Ya | — | — |

**Constraint:**
- `ppdb_alamat_id_pendaftaran_foreign` (f): `FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran_ppdb(id_pendaftaran) ON DELETE CASCADE`
- `ppdb_alamat_id_pendaftaran_not_null` (n): `NOT NULL id_pendaftaran`
- `ppdb_alamat_pkey` (p): `PRIMARY KEY (id_pendaftaran)`

## `ppdb_beasiswa`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_beasiswa` | `bigint` | Tidak | `nextval('ppdb_beasiswa_id_beasiswa_seq'::regclass)` | — |
| `id_pendaftaran` | `bigint` | Tidak | — | — |
| `jenis` | `character varying(10)` | Ya | — | — |
| `keterangan` | `text` | Ya | — | — |
| `tahun_mulai` | `character varying(4)` | Ya | — | — |
| `tahun_selesai` | `character varying(4)` | Ya | — | — |

**Constraint:**
- `ppdb_beasiswa_id_beasiswa_not_null` (n): `NOT NULL id_beasiswa`
- `ppdb_beasiswa_id_pendaftaran_foreign` (f): `FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran_ppdb(id_pendaftaran) ON DELETE CASCADE`
- `ppdb_beasiswa_id_pendaftaran_not_null` (n): `NOT NULL id_pendaftaran`
- `ppdb_beasiswa_pkey` (p): `PRIMARY KEY (id_beasiswa)`

## `ppdb_keluar`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_pendaftaran` | `bigint` | Tidak | — | — |
| `keluar_karena` | `character varying(10)` | Ya | — | — |
| `tanggal_keluar` | `date` | Ya | — | — |
| `alasan` | `text` | Ya | — | — |

**Constraint:**
- `ppdb_keluar_id_pendaftaran_foreign` (f): `FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran_ppdb(id_pendaftaran) ON DELETE CASCADE`
- `ppdb_keluar_id_pendaftaran_not_null` (n): `NOT NULL id_pendaftaran`
- `ppdb_keluar_pkey` (p): `PRIMARY KEY (id_pendaftaran)`

## `ppdb_orang_tua`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_orang_tua` | `bigint` | Tidak | `nextval('ppdb_orang_tua_id_orang_tua_seq'::regclass)` | — |
| `id_pendaftaran` | `bigint` | Tidak | — | — |
| `hubungan` | `character varying(10)` | Tidak | — | — |
| `nama_lengkap` | `character varying(120)` | Ya | — | — |
| `nik` | `character varying(16)` | Ya | — | — |
| `tempat_lahir` | `character varying(80)` | Ya | — | — |
| `tanggal_lahir` | `date` | Ya | — | — |
| `pendidikan` | `character varying(10)` | Ya | — | — |
| `id_pekerjaan` | `bigint` | Ya | — | — |
| `penghasilan` | `character varying(10)` | Ya | — | — |
| `berkebutuhan_khusus` | `character varying(10)` | Ya | — | — |
| `no_telepon` | `character varying(30)` | Ya | — | — |
| `alamat` | `text` | Ya | — | — |

**Constraint:**
- `ppdb_orang_tua_hubungan_not_null` (n): `NOT NULL hubungan`
- `ppdb_orang_tua_id_orang_tua_not_null` (n): `NOT NULL id_orang_tua`
- `ppdb_orang_tua_id_pekerjaan_foreign` (f): `FOREIGN KEY (id_pekerjaan) REFERENCES pekerjaan(id_pekerjaan) ON DELETE SET NULL`
- `ppdb_orang_tua_id_pendaftaran_foreign` (f): `FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran_ppdb(id_pendaftaran) ON DELETE CASCADE`
- `ppdb_orang_tua_id_pendaftaran_hubungan_unique` (u): `UNIQUE (id_pendaftaran, hubungan)`
- `ppdb_orang_tua_id_pendaftaran_not_null` (n): `NOT NULL id_pendaftaran`
- `ppdb_orang_tua_pkey` (p): `PRIMARY KEY (id_orang_tua)`

## `ppdb_periodik`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_pendaftaran` | `bigint` | Tidak | — | — |
| `tinggi_badan` | `smallint` | Ya | — | — |
| `berat_badan` | `smallint` | Ya | — | — |
| `gol_darah` | `character varying(3)` | Ya | — | — |
| `jarak` | `character varying(5)` | Ya | — | — |
| `jarak_km` | `numeric(5,2)` | Ya | — | — |
| `waktu_tempuh_jam` | `smallint` | Ya | — | — |
| `waktu_tempuh_menit` | `smallint` | Ya | — | — |
| `jumlah_saudara` | `smallint` | Ya | — | — |

**Constraint:**
- `ppdb_periodik_id_pendaftaran_foreign` (f): `FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran_ppdb(id_pendaftaran) ON DELETE CASCADE`
- `ppdb_periodik_id_pendaftaran_not_null` (n): `NOT NULL id_pendaftaran`
- `ppdb_periodik_pkey` (p): `PRIMARY KEY (id_pendaftaran)`

## `ppdb_prestasi`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_prestasi` | `bigint` | Tidak | `nextval('ppdb_prestasi_id_prestasi_seq'::regclass)` | — |
| `id_pendaftaran` | `bigint` | Tidak | — | — |
| `jenis` | `character varying(10)` | Ya | — | — |
| `tingkat` | `character varying(10)` | Ya | — | — |
| `nama_prestasi` | `character varying(150)` | Ya | — | — |
| `tahun` | `character varying(4)` | Ya | — | — |
| `penyelenggara` | `character varying(150)` | Ya | — | — |

**Constraint:**
- `ppdb_prestasi_id_pendaftaran_foreign` (f): `FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran_ppdb(id_pendaftaran) ON DELETE CASCADE`
- `ppdb_prestasi_id_pendaftaran_not_null` (n): `NOT NULL id_pendaftaran`
- `ppdb_prestasi_id_prestasi_not_null` (n): `NOT NULL id_prestasi`
- `ppdb_prestasi_pkey` (p): `PRIMARY KEY (id_prestasi)`

## `prestasi_siswa`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_prestasi` | `bigint` | Tidak | `nextval('prestasi_siswa_id_prestasi_seq'::regclass)` | — |
| `id_siswa` | `bigint` | Tidak | — | — |
| `id_semester` | `bigint` | Tidak | — | — |
| `jenis_kegiatan` | `character varying(120)` | Tidak | — | — |
| `keterangan` | `text` | Tidak | — | — |
| `id_pencatat` | `bigint` | Tidak | — | — |
| `dibuat_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `prestasi_siswa_dibuat_pada_not_null` (n): `NOT NULL dibuat_pada`
- `prestasi_siswa_id_pencatat_fkey` (f): `FOREIGN KEY (id_pencatat) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `prestasi_siswa_id_pencatat_not_null` (n): `NOT NULL id_pencatat`
- `prestasi_siswa_id_prestasi_not_null` (n): `NOT NULL id_prestasi`
- `prestasi_siswa_id_semester_fkey` (f): `FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE RESTRICT`
- `prestasi_siswa_id_semester_not_null` (n): `NOT NULL id_semester`
- `prestasi_siswa_id_siswa_fkey` (f): `FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE RESTRICT`
- `prestasi_siswa_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `prestasi_siswa_jenis_kegiatan_not_null` (n): `NOT NULL jenis_kegiatan`
- `prestasi_siswa_keterangan_not_null` (n): `NOT NULL keterangan`
- `prestasi_siswa_pkey` (p): `PRIMARY KEY (id_prestasi)`

## `provinsi`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_provinsi` | `bigint` | Tidak | — | — |
| `nama_provinsi` | `character varying(120)` | Tidak | — | — |
| `kode_provinsi` | `character varying(5)` | Ya | — | — |

**Constraint:**
- `provinsi_id_provinsi_not_null` (n): `NOT NULL id_provinsi`
- `provinsi_kode_provinsi_unique` (u): `UNIQUE (kode_provinsi)`
- `provinsi_nama_provinsi_key` (u): `UNIQUE (nama_provinsi)`
- `provinsi_nama_provinsi_not_null` (n): `NOT NULL nama_provinsi`
- `provinsi_pkey` (p): `PRIMARY KEY (id_provinsi)`

## `rapor`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_rapor` | `bigint` | Tidak | — | — |
| `id_anggota` | `bigint` | Tidak | — | — |
| `id_semester` | `bigint` | Tidak | — | — |
| `id_penyusun` | `bigint` | Tidak | — | — |
| `rata_rata` | `numeric(5,2)` | Ya | — | — |
| `peringkat` | `integer` | Ya | — | — |
| `jumlah_sakit` | `integer` | Tidak | `0` | — |
| `jumlah_izin` | `integer` | Tidak | `0` | — |
| `jumlah_alpa` | `integer` | Tidak | `0` | — |
| `catatan_wali` | `text` | Ya | — | — |
| `status_rapor` | `character varying(30)` | Tidak | `'draft'::character varying` | — |
| `tgl_dibuat` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `id_keanggotaan` | `bigint` | Ya | `id_anggota` | — |
| `id_periode_penilaian` | `bigint` | Ya | — | — |
| `nomor_urut` | `smallint` | Ya | — | — |
| `fase` | `character(1)` | Ya | — | — |
| `status` | `character varying(12)` | Tidak | `'draf'::character varying` | — |
| `jumlah_terlambat` | `smallint` | Tidak | `0` | — |
| `id_wali_kelas_snapshot` | `bigint` | Ya | — | — |
| `nama_wali_snapshot` | `character varying(180)` | Ya | — | — |
| `nama_kelas_snapshot` | `character varying(120)` | Ya | — | — |
| `nis_snapshot` | `character varying(30)` | Ya | — | — |
| `nisn_snapshot` | `character varying(30)` | Ya | — | — |
| `nama_siswa_snapshot` | `character varying(180)` | Ya | — | — |
| `perilaku_snapshot` | `character(1)` | Ya | — | — |
| `kerajinan_snapshot` | `character(1)` | Ya | — | — |
| `kerapian_snapshot` | `character(1)` | Ya | — | — |
| `kebersihan_snapshot` | `character(1)` | Ya | — | — |
| `predikat_sikap_spiritual_snapshot` | `character(1)` | Ya | — | Salinan predikat sikap spiritual saat finalisasi rapor. |
| `deskripsi_sikap_spiritual_snapshot` | `text` | Ya | — | Salinan uraian sikap spiritual saat finalisasi rapor. |
| `predikat_sikap_sosial_snapshot` | `character(1)` | Ya | — | Salinan predikat sikap sosial saat finalisasi rapor. |
| `deskripsi_sikap_sosial_snapshot` | `text` | Ya | — | Salinan uraian sikap sosial saat finalisasi rapor. |
| `ekstrakurikuler_snapshot` | `jsonb` | Tidak | `'[]'::jsonb` | — |
| `prestasi_snapshot` | `jsonb` | Tidak | `'[]'::jsonb` | — |
| `difinalisasi_oleh` | `bigint` | Ya | — | — |
| `difinalisasi_pada` | `timestamp with time zone` | Ya | — | — |
| `diajukan_oleh` | `bigint` | Ya | — | — |
| `diajukan_pada` | `timestamp with time zone` | Ya | — | — |
| `disahkan_oleh` | `bigint` | Ya | — | — |
| `disahkan_pada` | `timestamp with time zone` | Ya | — | — |
| `dirilis_oleh` | `bigint` | Ya | — | — |
| `dirilis_pada` | `timestamp with time zone` | Ya | — | — |
| `nomor_dokumen` | `character varying(60)` | Ya | — | — |
| `kode_verifikasi` | `character varying(32)` | Ya | — | — |
| `hash_dokumen` | `character(64)` | Ya | — | — |

**Constraint:**
- `rapor_check` (c): `CHECK (((jumlah_sakit >= 0) AND (jumlah_izin >= 0) AND (jumlah_alpa >= 0)))`
- `rapor_ekstrakurikuler_snapshot_not_null` (n): `NOT NULL ekstrakurikuler_snapshot`
- `rapor_fase_p6_ck` (c): `CHECK (((fase IS NULL) OR (fase = ANY (ARRAY['E'::bpchar, 'F'::bpchar]))))`
- `rapor_hash_dokumen_p6_ck` (c): `CHECK (((hash_dokumen IS NULL) OR (hash_dokumen ~ '^[0-9a-f]{64}$'::text)))`
- `rapor_id_anggota_fkey` (f): `FOREIGN KEY (id_anggota) REFERENCES keanggotaan_kelas(id_keanggotaan) ON DELETE RESTRICT`
- `rapor_id_anggota_not_null` (n): `NOT NULL id_anggota`
- `rapor_id_penyusun_fkey` (f): `FOREIGN KEY (id_penyusun) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `rapor_id_penyusun_not_null` (n): `NOT NULL id_penyusun`
- `rapor_id_periode_penilaian_fkey` (f): `FOREIGN KEY (id_periode_penilaian) REFERENCES periode_penilaian(id_periode_penilaian) ON DELETE RESTRICT`
- `rapor_id_rapor_not_null` (n): `NOT NULL id_rapor`
- `rapor_id_semester_fkey` (f): `FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE RESTRICT`
- `rapor_id_semester_not_null` (n): `NOT NULL id_semester`
- `rapor_jumlah_alpa_not_null` (n): `NOT NULL jumlah_alpa`
- `rapor_jumlah_izin_not_null` (n): `NOT NULL jumlah_izin`
- `rapor_jumlah_sakit_not_null` (n): `NOT NULL jumlah_sakit`
- `rapor_jumlah_terlambat_not_null` (n): `NOT NULL jumlah_terlambat`
- `rapor_jumlah_terlambat_p6_ck` (c): `CHECK ((jumlah_terlambat >= 0))`
- `rapor_nomor_urut_p6_ck` (c): `CHECK (((nomor_urut IS NULL) OR (nomor_urut > 0)))`
- `rapor_peringkat_check` (c): `CHECK (((peringkat IS NULL) OR (peringkat > 0)))`
- `rapor_pkey` (p): `PRIMARY KEY (id_rapor)`
- `rapor_prestasi_snapshot_not_null` (n): `NOT NULL prestasi_snapshot`
- `rapor_sikap_spiritual_snapshot_ck` (c): Predikat snapshot spiritual harus A, B, C, atau D bila diisi.
- `rapor_sikap_sosial_snapshot_ck` (c): Predikat snapshot sosial harus A, B, C, atau D bila diisi.
- `rapor_status_not_null` (n): `NOT NULL status`
- `rapor_status_p6_ck` (c): `CHECK (((status)::text = ANY ((ARRAY['draf'::character varying, 'final'::character varying, 'diajukan'::character varying, 'disahkan'::character varying, 'dirilis'::character varying])::text[])))`
- `rapor_status_rapor_not_null` (n): `NOT NULL status_rapor`
- `rapor_tgl_dibuat_not_null` (n): `NOT NULL tgl_dibuat`

## `ref_alasan_pengembalian`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_alasan` | `bigint` | Tidak | — | — |
| `nama_alasan` | `character varying(180)` | Tidak | — | — |

**Constraint:**
- `ref_alasan_pengembalian_id_alasan_not_null` (n): `NOT NULL id_alasan`
- `ref_alasan_pengembalian_nama_alasan_key` (u): `UNIQUE (nama_alasan)`
- `ref_alasan_pengembalian_nama_alasan_not_null` (n): `NOT NULL nama_alasan`
- `ref_alasan_pengembalian_pkey` (p): `PRIMARY KEY (id_alasan)`

## `ref_field_data`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_field` | `bigint` | Tidak | — | — |
| `id_jenis_dokumen_bukti` | `bigint` | Ya | — | — |
| `nama_tabel` | `character varying(100)` | Tidak | — | — |
| `nama_kolom` | `character varying(100)` | Tidak | — | — |
| `label_field` | `character varying(180)` | Tidak | — | — |
| `boleh_diubah_siswa` | `boolean` | Tidak | `false` | — |
| `perlu_bukti` | `boolean` | Tidak | `false` | — |

**Constraint:**
- `ref_field_data_boleh_diubah_siswa_not_null` (n): `NOT NULL boleh_diubah_siswa`
- `ref_field_data_id_field_not_null` (n): `NOT NULL id_field`
- `ref_field_data_id_jenis_dokumen_bukti_fkey` (f): `FOREIGN KEY (id_jenis_dokumen_bukti) REFERENCES jenis_dokumen(id_jenis_dokumen) ON DELETE SET NULL`
- `ref_field_data_label_field_not_null` (n): `NOT NULL label_field`
- `ref_field_data_nama_kolom_not_null` (n): `NOT NULL nama_kolom`
- `ref_field_data_nama_tabel_nama_kolom_key` (u): `UNIQUE (nama_tabel, nama_kolom)`
- `ref_field_data_nama_tabel_not_null` (n): `NOT NULL nama_tabel`
- `ref_field_data_perlu_bukti_not_null` (n): `NOT NULL perlu_bukti`
- `ref_field_data_pkey` (p): `PRIMARY KEY (id_field)`

## `role`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_role` | `bigint` | Tidak | — | — |
| `nama_role` | `character varying(50)` | Tidak | — | — |
| `deskripsi` | `text` | Ya | — | — |

**Constraint:**
- `role_id_role_not_null` (n): `NOT NULL id_role`
- `role_nama_role_key` (u): `UNIQUE (nama_role)`
- `role_nama_role_not_null` (n): `NOT NULL nama_role`
- `role_pkey` (p): `PRIMARY KEY (id_role)`

## `role_hak_akses`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_role` | `bigint` | Tidak | — | — |
| `id_hak_akses` | `bigint` | Tidak | — | — |

**Constraint:**
- `role_hak_akses_id_hak_akses_foreign` (f): `FOREIGN KEY (id_hak_akses) REFERENCES hak_akses(id_hak_akses) ON DELETE CASCADE`
- `role_hak_akses_id_hak_akses_not_null` (n): `NOT NULL id_hak_akses`
- `role_hak_akses_id_role_foreign` (f): `FOREIGN KEY (id_role) REFERENCES role(id_role) ON DELETE CASCADE`
- `role_hak_akses_id_role_not_null` (n): `NOT NULL id_role`
- `role_hak_akses_pkey` (p): `PRIMARY KEY (id_role, id_hak_akses)`

## `ruang`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_ruang` | `bigint` | Tidak | `nextval('ruang_id_ruang_seq'::regclass)` | — |
| `kode` | `character varying(40)` | Tidak | — | — |
| `nama` | `character varying(120)` | Tidak | — | — |
| `jenis` | `character varying(20)` | Tidak | `'kelas'::character varying` | — |
| `kapasitas` | `integer` | Ya | — | — |
| `kondisi` | `character varying(20)` | Tidak | `'baik'::character varying` | — |
| `keterangan_kondisi` | `text` | Ya | — | Catatan kendala atau kondisi ruang. |
| `is_aktif` | `boolean` | Tidak | `true` | — |

**Constraint:**
- `ruang_id_ruang_not_null` (n): `NOT NULL id_ruang`
- `ruang_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `ruang_jenis_ck` (c): `CHECK (((jenis)::text = ANY ((ARRAY['kelas'::character varying, 'lab'::character varying, 'aula'::character varying, 'lainnya'::character varying])::text[])))`
- `ruang_jenis_not_null` (n): `NOT NULL jenis`
- `ruang_kode_not_null` (n): `NOT NULL kode`
- `ruang_kode_unique` (u): `UNIQUE (kode)`
- `ruang_kondisi_ck` (c): `CHECK (kondisi IN ('baik', 'perlu_perhatian', 'perbaikan'))`
- `ruang_kondisi_not_null` (n): `NOT NULL kondisi`
- `ruang_nama_not_null` (n): `NOT NULL nama`
- `ruang_pkey` (p): `PRIMARY KEY (id_ruang)`

## `rumpun_mapel`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_rumpun` | `bigint` | Tidak | `nextval('rumpun_mapel_id_rumpun_seq'::regclass)` | — |
| `nama` | `character varying(100)` | Tidak | — | — |

**Constraint:**
- `rumpun_mapel_id_rumpun_not_null` (n): `NOT NULL id_rumpun`
- `rumpun_mapel_nama_not_null` (n): `NOT NULL nama`
- `rumpun_mapel_nama_unique` (u): `UNIQUE (nama)`
- `rumpun_mapel_pkey` (p): `PRIMARY KEY (id_rumpun)`

## `sekolah`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_sekolah` | `bigint` | Tidak | — | — |
| `nama_sekolah` | `character varying(200)` | Tidak | — | — |
| `npsn` | `character varying(20)` | Ya | — | — |
| `alamat` | `text` | Ya | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |

**Constraint:**
- `sekolah_id_sekolah_not_null` (n): `NOT NULL id_sekolah`
- `sekolah_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `sekolah_nama_sekolah_not_null` (n): `NOT NULL nama_sekolah`
- `sekolah_pkey` (p): `PRIMARY KEY (id_sekolah)`
- `uq_sekolah_npsn` (u): `UNIQUE (npsn)`

## `semester`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_semester` | `bigint` | Tidak | — | — |
| `id_tahun_ajaran` | `bigint` | Tidak | — | — |
| `nama_semester` | `character varying(30)` | Tidak | — | — |
| `tanggal_mulai` | `date` | Ya | — | — |
| `tanggal_selesai` | `date` | Ya | — | — |
| `is_aktif` | `boolean` | Tidak | `false` | — |

**Constraint:**
- `semester_check` (c): `CHECK (((tanggal_selesai IS NULL) OR (tanggal_mulai IS NULL) OR (tanggal_selesai > tanggal_mulai)))`
- `semester_id_semester_not_null` (n): `NOT NULL id_semester`
- `semester_id_semester_unique` (u): `UNIQUE (id_semester)`
- `semester_id_tahun_ajaran_fkey` (f): `FOREIGN KEY (id_tahun_ajaran) REFERENCES tahun_ajaran(id_tahun_ajaran) ON DELETE RESTRICT`
- `semester_id_tahun_ajaran_nama_semester_key` (u): `UNIQUE (id_tahun_ajaran, nama_semester)`
- `semester_id_tahun_ajaran_not_null` (n): `NOT NULL id_tahun_ajaran`
- `semester_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `semester_nama_semester_not_null` (n): `NOT NULL nama_semester`
- `semester_pkey` (p): `PRIMARY KEY (id_semester)`

## `sesi_absensi`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_sesi` | `bigint` | Tidak | — | — |
| `id_jadwal` | `bigint` | Ya | — | — |
| `id_guru_pencatat` | `bigint` | Tidak | — | — |
| `tanggal` | `date` | Tidak | — | — |
| `topik_materi` | `text` | Ya | — | — |
| `jam_dibuka` | `time without time zone` | Ya | — | — |
| `jam_ditutup` | `time without time zone` | Ya | — | — |
| `status_sesi` | `character varying(20)` | Tidak | `'dibuka'::character varying` | — |
| `id_kelas` | `bigint` | Tidak | — | — |
| `id_semester` | `bigint` | Tidak | — | — |

**Constraint:**
- `sesi_absensi_id_guru_pencatat_fkey` (f): `FOREIGN KEY (id_guru_pencatat) REFERENCES guru(id_guru) ON DELETE RESTRICT`
- `sesi_absensi_id_guru_pencatat_not_null` (n): `NOT NULL id_guru_pencatat`
- `sesi_absensi_id_jadwal_fkey` (f): `FOREIGN KEY (id_jadwal) REFERENCES jadwal_pelajaran(id_jadwal) ON DELETE RESTRICT`
- `sesi_absensi_id_jadwal_tanggal_key` (u): `UNIQUE (id_jadwal, tanggal)`
- `sesi_absensi_id_kelas_foreign` (f): `FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE RESTRICT`
- `sesi_absensi_id_kelas_not_null` (n): `NOT NULL id_kelas`
- `sesi_absensi_id_semester_foreign` (f): `FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE RESTRICT`
- `sesi_absensi_id_semester_not_null` (n): `NOT NULL id_semester`
- `sesi_absensi_id_sesi_not_null` (n): `NOT NULL id_sesi`
- `sesi_absensi_pkey` (p): `PRIMARY KEY (id_sesi)`
- `sesi_absensi_status_p4_ck` (c): `CHECK (((status_sesi)::text = ANY ((ARRAY['dibuka'::character varying, 'selesai'::character varying])::text[])))`
- `sesi_absensi_status_sesi_not_null` (n): `NOT NULL status_sesi`
- `sesi_absensi_tanggal_not_null` (n): `NOT NULL tanggal`

## `sessions`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | `character varying(255)` | Tidak | — | — |
| `user_id` | `bigint` | Ya | — | — |
| `ip_address` | `character varying(45)` | Ya | — | — |
| `user_agent` | `text` | Ya | — | — |
| `payload` | `text` | Tidak | — | — |
| `last_activity` | `integer` | Tidak | — | — |

**Constraint:**
- `sessions_id_not_null` (n): `NOT NULL id`
- `sessions_last_activity_not_null` (n): `NOT NULL last_activity`
- `sessions_payload_not_null` (n): `NOT NULL payload`
- `sessions_pkey` (p): `PRIMARY KEY (id)`

## `siswa`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_siswa` | `bigint` | Tidak | — | — |
| `id_pengguna` | `bigint` | Ya | — | — |
| `id_status_siswa` | `bigint` | Ya | — | — |
| `id_agama` | `bigint` | Ya | — | — |
| `id_sekolah_asal` | `bigint` | Ya | — | — |
| `nis` | `character varying(30)` | Ya | — | — |
| `nisn` | `character varying(20)` | Ya | — | — |
| `nik` | `character varying(30)` | Ya | — | — |
| `nama_lengkap` | `character varying(150)` | Tidak | — | — |
| `jenis_kelamin` | `character(1)` | Ya | — | — |
| `tempat_lahir` | `character varying(100)` | Ya | — | — |
| `tanggal_lahir` | `date` | Ya | — | — |
| `email` | `character varying(255)` | Ya | — | — |
| `no_telepon` | `character varying(30)` | Ya | — | — |
| `tanggal_masuk` | `date` | Ya | — | — |
| `dibuat_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `diubah_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `siswa_dibuat_pada_not_null` (n): `NOT NULL dibuat_pada`
- `siswa_diubah_pada_not_null` (n): `NOT NULL diubah_pada`
- `siswa_id_agama_fkey` (f): `FOREIGN KEY (id_agama) REFERENCES agama(id_agama) ON DELETE SET NULL`
- `siswa_id_pengguna_fkey` (f): `FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL`
- `siswa_id_pengguna_key` (u): `UNIQUE (id_pengguna)`
- `siswa_id_sekolah_asal_fkey` (f): `FOREIGN KEY (id_sekolah_asal) REFERENCES sekolah(id_sekolah) ON DELETE SET NULL`
- `siswa_id_siswa_not_null` (n): `NOT NULL id_siswa`
- `siswa_id_status_siswa_fkey` (f): `FOREIGN KEY (id_status_siswa) REFERENCES status_siswa(id_status_siswa) ON DELETE RESTRICT`
- `siswa_jenis_kelamin_check` (c): `CHECK ((jenis_kelamin = ANY (ARRAY['L'::bpchar, 'P'::bpchar])))`
- `siswa_nama_lengkap_not_null` (n): `NOT NULL nama_lengkap`
- `siswa_nik_key` (u): `UNIQUE (nik)`
- `siswa_nis_key` (u): `UNIQUE (nis)`
- `siswa_nisn_key` (u): `UNIQUE (nisn)`
- `siswa_pkey` (p): `PRIMARY KEY (id_siswa)`

## `skala_deskripsi_capaian`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_skala` | `bigint` | Tidak | `nextval('skala_deskripsi_capaian_id_skala_seq'::regclass)` | — |
| `nilai_min` | `numeric(5,2)` | Tidak | — | — |
| `nilai_maks_eksklusif` | `numeric(5,2)` | Tidak | — | — |
| `deskripsi` | `text` | Tidak | — | — |

**Constraint:**
- `skala_deskripsi_capaian_deskripsi_check` (c): `CHECK ((length(btrim(deskripsi)) > 0))`
- `skala_deskripsi_capaian_deskripsi_not_null` (n): `NOT NULL deskripsi`
- `skala_deskripsi_capaian_id_skala_not_null` (n): `NOT NULL id_skala`
- `skala_deskripsi_capaian_min_uq` (u): `UNIQUE (nilai_min)`
- `skala_deskripsi_capaian_nilai_maks_eksklusif_not_null` (n): `NOT NULL nilai_maks_eksklusif`
- `skala_deskripsi_capaian_nilai_min_not_null` (n): `NOT NULL nilai_min`
- `skala_deskripsi_capaian_pkey` (p): `PRIMARY KEY (id_skala)`
- `skala_deskripsi_capaian_rentang_ck` (c): `CHECK (((nilai_min >= (0)::numeric) AND (nilai_maks_eksklusif <= 100.01) AND (nilai_min < nilai_maks_eksklusif)))`
- `skala_deskripsi_capaian_tidak_tumpang_tindih` (x): `EXCLUDE USING gist (numrange(nilai_min, nilai_maks_eksklusif, '[)'::text) WITH &&)`

## `skala_predikat`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_predikat` | `bigint` | Tidak | — | — |
| `huruf` | `character varying(5)` | Tidak | — | — |
| `nilai_min` | `numeric(5,2)` | Tidak | — | — |
| `nilai_maks` | `numeric(5,2)` | Tidak | — | — |
| `deskripsi` | `character varying(255)` | Ya | — | — |

**Constraint:**
- `ex_skala_predikat_tidak_tumpang_tindih` (x): `EXCLUDE USING gist (numrange(nilai_min, nilai_maks, '[]'::text) WITH &&)`
- `skala_predikat_check` (c): `CHECK ((nilai_min <= nilai_maks))`
- `skala_predikat_huruf_key` (u): `UNIQUE (huruf)`
- `skala_predikat_huruf_not_null` (n): `NOT NULL huruf`
- `skala_predikat_id_predikat_not_null` (n): `NOT NULL id_predikat`
- `skala_predikat_nilai_maks_not_null` (n): `NOT NULL nilai_maks`
- `skala_predikat_nilai_min_not_null` (n): `NOT NULL nilai_min`
- `skala_predikat_pkey` (p): `PRIMARY KEY (id_predikat)`

## `slot_waktu`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_slot_waktu` | `bigint` | Tidak | `nextval('slot_waktu_id_slot_waktu_seq'::regclass)` | — |
| `urutan` | `smallint` | Tidak | — | — |
| `jenis` | `character varying(20)` | Tidak | `'pelajaran'::character varying` | — |
| `jam_ke` | `smallint` | Tidak | — | — |
| `mulai` | `time(0) without time zone` | Tidak | — | — |
| `selesai` | `time(0) without time zone` | Tidak | — | — |
| `label` | `character varying(40)` | Tidak | — | — |

**Constraint:**
- `slot_waktu_id_slot_waktu_not_null` (n): `NOT NULL id_slot_waktu`
- `slot_waktu_jam_ke_not_null` (n): `NOT NULL jam_ke`
- `slot_waktu_jam_ke_unique` (u): `UNIQUE (jam_ke)`
- `slot_waktu_jenis_not_null` (n): `NOT NULL jenis`
- `slot_waktu_label_not_null` (n): `NOT NULL label`
- `slot_waktu_mulai_not_null` (n): `NOT NULL mulai`
- `slot_waktu_pkey` (p): `PRIMARY KEY (id_slot_waktu)`
- `slot_waktu_selesai_not_null` (n): `NOT NULL selesai`
- `slot_waktu_urutan_not_null` (n): `NOT NULL urutan`
- `slot_waktu_urutan_unique` (u): `UNIQUE (urutan)`

## `staf`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_staf` | `bigint` | Tidak | — | — |
| `id_pengguna` | `bigint` | Ya | — | — |
| `nama_staf` | `character varying(150)` | Tidak | — | — |
| `jabatan` | `character varying(100)` | Ya | — | — |
| `email` | `character varying(255)` | Ya | — | — |
| `no_telepon` | `character varying(30)` | Ya | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |

**Constraint:**
- `staf_id_pengguna_fkey` (f): `FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL`
- `staf_id_pengguna_key` (u): `UNIQUE (id_pengguna)`
- `staf_id_staf_not_null` (n): `NOT NULL id_staf`
- `staf_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `staf_nama_staf_not_null` (n): `NOT NULL nama_staf`
- `staf_pkey` (p): `PRIMARY KEY (id_staf)`

## `status_kehadiran`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_status_hadir` | `bigint` | Tidak | — | — |
| `kode` | `character varying(10)` | Tidak | — | — |
| `nama_status` | `character varying(60)` | Tidak | — | — |
| `dihitung_hadir` | `boolean` | Tidak | `false` | — |

**Constraint:**
- `status_kehadiran_dihitung_hadir_ck` (c): `CHECK ((dihitung_hadir = ((kode)::text = ANY ((ARRAY['H'::character varying, 'T'::character varying])::text[]))))`
- `status_kehadiran_dihitung_hadir_not_null` (n): `NOT NULL dihitung_hadir`
- `status_kehadiran_id_status_hadir_not_null` (n): `NOT NULL id_status_hadir`
- `status_kehadiran_kode_key` (u): `UNIQUE (kode)`
- `status_kehadiran_kode_not_null` (n): `NOT NULL kode`
- `status_kehadiran_nama_status_not_null` (n): `NOT NULL nama_status`
- `status_kehadiran_pkey` (p): `PRIMARY KEY (id_status_hadir)`

## `status_siswa`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_status_siswa` | `bigint` | Tidak | — | — |
| `kode_status` | `character varying(40)` | Tidak | — | — |
| `nama_status` | `character varying(80)` | Tidak | — | — |
| `boleh_diubah_siswa` | `boolean` | Tidak | `false` | — |

**Constraint:**
- `status_siswa_boleh_diubah_siswa_not_null` (n): `NOT NULL boleh_diubah_siswa`
- `status_siswa_id_status_siswa_not_null` (n): `NOT NULL id_status_siswa`
- `status_siswa_kode_status_key` (u): `UNIQUE (kode_status)`
- `status_siswa_kode_status_not_null` (n): `NOT NULL kode_status`
- `status_siswa_nama_status_key` (u): `UNIQUE (nama_status)`
- `status_siswa_nama_status_not_null` (n): `NOT NULL nama_status`
- `status_siswa_pkey` (p): `PRIMARY KEY (id_status_siswa)`

## `tahun_ajaran`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_tahun_ajaran` | `bigint` | Tidak | — | — |
| `nama_tahun_ajaran` | `character varying(20)` | Tidak | — | — |
| `tanggal_mulai` | `date` | Tidak | — | — |
| `tanggal_selesai` | `date` | Tidak | — | — |
| `is_aktif` | `boolean` | Tidak | `false` | — |
| `dibuat_via_wizard` | `boolean` | Tidak | `false` | Penanda tahun ajaran dibuat lewat wizard PKS 1. |

**Constraint:**
- `ex_tahun_ajaran_tidak_tumpang_tindih` (x): `EXCLUDE USING gist (daterange(tanggal_mulai, tanggal_selesai, '[]'::text) WITH &&)`
- `tahun_ajaran_check` (c): `CHECK ((tanggal_selesai > tanggal_mulai))`
- `tahun_ajaran_id_tahun_ajaran_not_null` (n): `NOT NULL id_tahun_ajaran`
- `tahun_ajaran_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `tahun_ajaran_nama_tahun_ajaran_key` (u): `UNIQUE (nama_tahun_ajaran)`
- `tahun_ajaran_nama_tahun_ajaran_not_null` (n): `NOT NULL nama_tahun_ajaran`
- `tahun_ajaran_pkey` (p): `PRIMARY KEY (id_tahun_ajaran)`
- `tahun_ajaran_tanggal_mulai_not_null` (n): `NOT NULL tanggal_mulai`
- `tahun_ajaran_tanggal_selesai_not_null` (n): `NOT NULL tanggal_selesai`

## `tanda_tangan_dokumen`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | `bigint` | Tidak | `nextval('tanda_tangan_dokumen_id_seq'::regclass)` | — |
| `jenis_dokumen` | `character varying(20)` | Tidak | — | — |
| `id_dokumen` | `bigint` | Tidak | — | — |
| `peran` | `character varying(12)` | Tidak | — | — |
| `id_pengguna` | `bigint` | Tidak | — | — |
| `nama_snapshot` | `character varying(180)` | Tidak | — | — |
| `jabatan_snapshot` | `character varying(120)` | Tidak | — | — |
| `path_berkas_salinan` | `character varying(255)` | Tidak | — | — |
| `ditandatangani_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `hash_dokumen` | `character(64)` | Ya | — | — |
| `status` | `character varying(12)` | Tidak | `'berlaku'::character varying` | — |
| `alasan_batal` | `text` | Ya | — | — |
| `dibatalkan_pada` | `timestamp with time zone` | Ya | — | — |
| `dibatalkan_oleh` | `bigint` | Ya | — | — |
| `kode_verifikasi_snapshot` | `character varying(32)` | Ya | — | — |
| `nomor_dokumen_snapshot` | `character varying(60)` | Ya | — | — |

**Constraint:**
- `tanda_tangan_dokumen_dibatalkan_oleh_fkey` (f): `FOREIGN KEY (dibatalkan_oleh) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `tanda_tangan_dokumen_ditandatangani_pada_not_null` (n): `NOT NULL ditandatangani_pada`
- `tanda_tangan_dokumen_hash_p6_ck` (c): `CHECK (((hash_dokumen IS NULL) OR (hash_dokumen ~ '^[0-9a-f]{64}$'::text)))`
- `tanda_tangan_dokumen_id_dokumen_not_null` (n): `NOT NULL id_dokumen`
- `tanda_tangan_dokumen_id_not_null` (n): `NOT NULL id`
- `tanda_tangan_dokumen_id_pengguna_fkey` (f): `FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `tanda_tangan_dokumen_id_pengguna_not_null` (n): `NOT NULL id_pengguna`
- `tanda_tangan_dokumen_jabatan_snapshot_not_null` (n): `NOT NULL jabatan_snapshot`
- `tanda_tangan_dokumen_jenis_dokumen_check` (c): `CHECK (((jenis_dokumen)::text = ANY ((ARRAY['rapor'::character varying, 'jadwal'::character varying, 'kartu_pelajar'::character varying])::text[])))`
- `tanda_tangan_dokumen_jenis_dokumen_not_null` (n): `NOT NULL jenis_dokumen`
- `tanda_tangan_dokumen_nama_snapshot_not_null` (n): `NOT NULL nama_snapshot`
- `tanda_tangan_dokumen_path_berkas_salinan_key` (u): `UNIQUE (path_berkas_salinan)`
- `tanda_tangan_dokumen_path_berkas_salinan_not_null` (n): `NOT NULL path_berkas_salinan`
- `tanda_tangan_dokumen_pembatalan_p6_ck` (c): `CHECK (((((status)::text = 'berlaku'::text) AND (dibatalkan_pada IS NULL) AND (dibatalkan_oleh IS NULL)) OR (((status)::text = 'dibatalkan'::text) AND (dibatalkan_pada IS NOT NULL) AND (dibatalkan_oleh IS NOT NULL))))`
- `tanda_tangan_dokumen_peran_check` (c): `CHECK (((peran)::text = ANY ((ARRAY['wali_kelas'::character varying, 'kepsek'::character varying])::text[])))`
- `tanda_tangan_dokumen_peran_not_null` (n): `NOT NULL peran`
- `tanda_tangan_dokumen_pkey` (p): `PRIMARY KEY (id)`
- `tanda_tangan_dokumen_status_check` (c): `CHECK (((status)::text = ANY ((ARRAY['berlaku'::character varying, 'dibatalkan'::character varying])::text[])))`
- `tanda_tangan_dokumen_status_not_null` (n): `NOT NULL status`

## `tanda_tangan_pengguna`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_tanda_tangan` | `bigint` | Tidak | `nextval('tanda_tangan_pengguna_id_tanda_tangan_seq'::regclass)` | — |
| `id_pengguna` | `bigint` | Tidak | — | — |
| `metode` | `character varying(10)` | Tidak | — | — |
| `path_berkas` | `character varying(255)` | Tidak | — | — |
| `mime` | `character varying(80)` | Tidak | — | — |
| `ukuran` | `integer` | Tidak | — | — |
| `sha256` | `character(64)` | Tidak | — | — |
| `is_aktif` | `boolean` | Tidak | `true` | — |
| `dibuat_pada` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |
| `dicabut_pada` | `timestamp with time zone` | Ya | — | — |

**Constraint:**
- `tanda_tangan_pengguna_dibuat_pada_not_null` (n): `NOT NULL dibuat_pada`
- `tanda_tangan_pengguna_id_pengguna_fkey` (f): `FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `tanda_tangan_pengguna_id_pengguna_not_null` (n): `NOT NULL id_pengguna`
- `tanda_tangan_pengguna_id_tanda_tangan_not_null` (n): `NOT NULL id_tanda_tangan`
- `tanda_tangan_pengguna_is_aktif_not_null` (n): `NOT NULL is_aktif`
- `tanda_tangan_pengguna_metode_check` (c): `CHECK (((metode)::text = ANY ((ARRAY['gambar'::character varying, 'unggah'::character varying])::text[])))`
- `tanda_tangan_pengguna_metode_not_null` (n): `NOT NULL metode`
- `tanda_tangan_pengguna_mime_check` (c): `CHECK (((mime)::text = 'image/png'::text))`
- `tanda_tangan_pengguna_mime_not_null` (n): `NOT NULL mime`
- `tanda_tangan_pengguna_path_berkas_key` (u): `UNIQUE (path_berkas)`
- `tanda_tangan_pengguna_path_berkas_not_null` (n): `NOT NULL path_berkas`
- `tanda_tangan_pengguna_pkey` (p): `PRIMARY KEY (id_tanda_tangan)`
- `tanda_tangan_pengguna_sha256_check` (c): `CHECK ((sha256 ~ '^[0-9a-f]{64}$'::text))`
- `tanda_tangan_pengguna_sha256_not_null` (n): `NOT NULL sha256`
- `tanda_tangan_pengguna_ukuran_check` (c): `CHECK (((ukuran >= 1) AND (ukuran <= 2097152)))`
- `tanda_tangan_pengguna_ukuran_not_null` (n): `NOT NULL ukuran`

## `tingkat`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_tingkat` | `bigint` | Tidak | — | — |
| `nama_tingkat` | `character varying(50)` | Tidak | — | — |
| `urutan` | `smallint` | Tidak | — | — |
| `id_jenjang` | `bigint` | Ya | — | — |

**Constraint:**
- `fk_tingkat_jenjang` (f): `FOREIGN KEY (id_jenjang) REFERENCES jenjang(id_jenjang) ON DELETE SET NULL`
- `tingkat_id_tingkat_not_null` (n): `NOT NULL id_tingkat`
- `tingkat_nama_tingkat_key` (u): `UNIQUE (nama_tingkat)`
- `tingkat_nama_tingkat_not_null` (n): `NOT NULL nama_tingkat`
- `tingkat_pkey` (p): `PRIMARY KEY (id_tingkat)`
- `tingkat_urutan_check` (c): `CHECK ((urutan > 0))`
- `tingkat_urutan_key` (u): `UNIQUE (urutan)`
- `tingkat_urutan_not_null` (n): `NOT NULL urutan`

## `urutan_dokumen`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `jenis` | `character varying(20)` | Tidak | — | — |
| `tahun` | `integer` | Tidak | — | — |
| `terakhir` | `integer` | Tidak | `0` | — |

**Constraint:**
- `urutan_dokumen_jenis_check` (c): `CHECK (((jenis)::text = ANY ((ARRAY['rapor'::character varying, 'jadwal'::character varying, 'kartu_pelajar'::character varying, 'legger'::character varying])::text[])))`
- `urutan_dokumen_jenis_not_null` (n): `NOT NULL jenis`
- `urutan_dokumen_pkey` (p): `PRIMARY KEY (jenis, tahun)`
- `urutan_dokumen_tahun_check` (c): `CHECK (((tahun >= 2000) AND (tahun <= 9999)))`
- `urutan_dokumen_tahun_not_null` (n): `NOT NULL tahun`
- `urutan_dokumen_terakhir_check` (c): `CHECK ((terakhir >= 0))`
- `urutan_dokumen_terakhir_not_null` (n): `NOT NULL terakhir`

## `verifikasi_pendaftaran`

| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |
|---|---|---|---|---|
| `id_verifikasi` | `bigint` | Tidak | — | — |
| `id_pendaftaran` | `bigint` | Tidak | — | — |
| `id_petugas` | `bigint` | Tidak | — | — |
| `id_alasan` | `bigint` | Ya | — | — |
| `hasil` | `character varying(30)` | Tidak | — | — |
| `catatan` | `text` | Ya | — | — |
| `tgl_verifikasi` | `timestamp with time zone` | Tidak | `CURRENT_TIMESTAMP` | — |

**Constraint:**
- `verifikasi_pendaftaran_hasil_not_null` (n): `NOT NULL hasil`
- `verifikasi_pendaftaran_id_alasan_fkey` (f): `FOREIGN KEY (id_alasan) REFERENCES ref_alasan_pengembalian(id_alasan) ON DELETE SET NULL`
- `verifikasi_pendaftaran_id_pendaftaran_fkey` (f): `FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran_ppdb(id_pendaftaran) ON DELETE CASCADE`
- `verifikasi_pendaftaran_id_pendaftaran_not_null` (n): `NOT NULL id_pendaftaran`
- `verifikasi_pendaftaran_id_petugas_fkey` (f): `FOREIGN KEY (id_petugas) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT`
- `verifikasi_pendaftaran_id_petugas_not_null` (n): `NOT NULL id_petugas`
- `verifikasi_pendaftaran_id_verifikasi_not_null` (n): `NOT NULL id_verifikasi`
- `verifikasi_pendaftaran_pkey` (p): `PRIMARY KEY (id_verifikasi)`
- `verifikasi_pendaftaran_tgl_verifikasi_not_null` (n): `NOT NULL tgl_verifikasi`
