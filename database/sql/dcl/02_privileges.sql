

-- app_login memakai NOINHERIT; koneksi Laravel harus menjalankan SET ROLE secara eksplisit.
-- Role fungsional tetap NOLOGIN; jangan memberi app_login hak EXECUTE menyeluruh.
-- app_owner adalah pemilik untuk migrasi/administrasi dan sengaja tidak memakai
-- FORCE ROW LEVEL SECURITY agar pemeliharaan skema terkontrol tidak tersaring oleh RLS.
-- Empat principal yang dipakai untuk pengujian lintas role/konkurensi saat ini
-- adalah role_siswa, role_tu, role_kepsek, dan role_wali_kelas; semuanya memerlukan LOGIN.
-- DCL ini mendokumentasikan konfigurasi yang ada dan tidak mengubah atribut role
-- maupun password.
REVOKE EXECUTE ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC;
REVOKE EXECUTE ON ALL PROCEDURES IN SCHEMA public FROM PUBLIC;
ALTER DEFAULT PRIVILEGES FOR ROLE app_owner
    REVOKE EXECUTE ON FUNCTIONS FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION public.sp_sinkron_role_pengguna(bigint),
    public.sp_sinkron_role_penugasan()
    FROM PUBLIC, app_login, role_admin, role_pks_kurikulum, role_pks_kesiswaan,
         role_pks_sarpras, role_guru_mapel, role_siswa, role_tu, role_kepsek,
         role_wali_kelas;

REVOKE ALL ON SCHEMA public FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login;
REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
GRANT USAGE ON SCHEMA public TO
    role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
    role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa,
    app_login, app_owner;
GRANT CREATE ON SCHEMA public TO app_owner;
REVOKE ALL ON SCHEMA app_owner FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
GRANT USAGE ON SCHEMA app_owner TO role_siswa;
GRANT CREATE, USAGE ON SCHEMA app_owner TO app_owner;
REVOKE ALL (id_agama, is_aktif, nama_agama) ON TABLE public.agama FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (alamat, id_siswa, kecamatan, kelurahan, kode_pos, kota, provinsi, rt, rw) ON TABLE public.alamat_siswa FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_sesi, id_siswa, id_status_hadir, keterangan) ON TABLE public.detail_absensi FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_detail_pengajuan, id_pengajuan, nama_field, nilai_baru, nilai_lama) ON TABLE public.detail_pengajuan FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_mapel, id_predikat, id_rapor, nilai_akhir) ON TABLE public.detail_rapor FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (catatan, diunggah_pada, id_pendaftaran, id_siswa, is_aktif, jenis_dokumen, nama_file_asli, status_verifikasi) ON TABLE public.dokumen_siswa FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_guru, id_pengguna, is_aktif, nama_guru, nip, no_telepon) ON TABLE public.guru FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (hari, id_guru, id_kelas, id_mata_pelajaran, id_semester, jam_mulai, jam_selesai, ruang) ON TABLE public.jadwal_pelajaran FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_kelas, id_semester, id_siswa, status, tanggal_mulai, tanggal_selesai) ON TABLE public.keanggotaan_kelas FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_jurusan, id_tahun_ajaran, id_tingkat, is_aktif, kapasitas, nama_kelas, nomor_paralel) ON TABLE public.kelas FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (bobot_persen, id_komponen, nama_komponen) ON TABLE public.komponen_penilaian FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (catatan, dikonfirmasi_pada, id_konfirmasi, id_periode_update, id_siswa, status) ON TABLE public.konfirmasi_data FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_provinsi, nama_kota) ON TABLE public.kota FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_log_login) ON TABLE public.log_login FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_mata_pelajaran, is_aktif, kode_mapel, nama_mapel) ON TABLE public.mata_pelajaran FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (alasan, catatan_keputusan, email_baru, id_kelas_tujuan, id_pengaju, id_penyetuju, id_sekolah_asal, id_sekolah_tujuan, id_siswa, jenis, jenis_kelamin_baru, nama_lampiran, nama_sekolah_tujuan, nama_siswa_baru, nisn_baru, no_telepon_baru, path_lampiran, status, tanggal_efektif, tanggal_lahir_baru, tempat_lahir_baru, tgl_keputusan, tgl_pengajuan) ON TABLE public.mutasi_siswa FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (dibaca, dibuat_pada, id_notifikasi, id_pengguna, judul, pesan) ON TABLE public.notifikasi FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (alamat, email, hubungan, id_orang_tua_wali, id_pekerjaan, id_siswa, nama_lengkap, no_telepon) ON TABLE public.orang_tua_wali FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_pekerjaan, nama_pekerjaan) ON TABLE public.pekerjaan FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (catatan_verifikasi, diajukan_pada, diperiksa_pada, id_kelas_diterima, id_pendaftaran, id_pengguna_pemeriksa, sekolah_asal, status_pendaftaran) ON TABLE public.pendaftaran_ppdb FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_pengajuan, id_periode_update, id_siswa, status_pengajuan) ON TABLE public.pengajuan_perubahan FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (dibuat_pada, diubah_pada, id_pengguna, id_role, is_aktif, password_hash, terakhir_login, username) ON TABLE public.pengguna FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (ditugaskan_pada, id_guru, id_kelas, id_semester) ON TABLE public.penugasan_wali_kelas FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (dibuat_oleh, id_periode_update, id_tahun_ajaran, nama_periode, status, tanggal_mulai, tanggal_selesai) ON TABLE public.periode_update FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_pendaftaran, kota, provinsi) ON TABLE public.ppdb_alamat FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (nama_provinsi) ON TABLE public.provinsi FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (catatan_wali, id_anggota, id_rapor, id_semester, jumlah_alpa, jumlah_izin, jumlah_sakit, rata_rata, status_rapor) ON TABLE public.rapor FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (boleh_diubah_siswa, id_field, label_field, nama_kolom, nama_tabel, perlu_bukti) ON TABLE public.ref_field_data FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_sekolah, is_aktif, nama_sekolah) ON TABLE public.sekolah FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_semester, id_tahun_ajaran, is_aktif, nama_semester, tanggal_mulai, tanggal_selesai) ON TABLE public.semester FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_jadwal, id_sesi, tanggal) ON TABLE public.sesi_absensi FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (dibuat_pada, diubah_pada, email, id_agama, id_pengguna, id_siswa, id_status_siswa, jenis_kelamin, nama_lengkap, nik, nis, nisn, no_telepon, tanggal_lahir, tanggal_masuk, tempat_lahir) ON TABLE public.siswa FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (deskripsi, huruf, id_predikat, nilai_maks, nilai_min) ON TABLE public.skala_predikat FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_pengguna, id_staf, is_aktif, jabatan, nama_staf, no_telepon) ON TABLE public.staf FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_status_siswa, nama_status) ON TABLE public.status_siswa FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (id_tahun_ajaran, is_aktif, nama_tahun_ajaran, tanggal_mulai, tanggal_selesai, dibuat_via_wizard) ON TABLE public.tahun_ajaran FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL (catatan, hasil, id_alasan, id_pendaftaran, id_petugas, tgl_verifikasi) ON TABLE public.verifikasi_pendaftaran FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON FUNCTION public.fn_rata_nilai_siswa(bigint) FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON TABLE public.vw_nilai_rata_siswa FROM PUBLIC, role_siswa;
REVOKE ALL ON FUNCTION public.fn_persen_kehadiran(bigint) FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON FUNCTION public.fn_semester_aktif() FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON FUNCTION public.fn_persen_konfirmasi_periode(bigint) FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
GRANT EXECUTE ON FUNCTION public.fn_persen_konfirmasi_periode(bigint) TO role_tu;
REVOKE ALL ON FUNCTION public.fn_jumlah_siswa_kelas(bigint) FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON FUNCTION app_owner.fn_buat_pengajuan_perubahan(bigint,bigint,text) FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON FUNCTION public.fn_konfirmasi_terbuka() FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON FUNCTION public.fn_blokir_ubah_log() FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON FUNCTION public.fn_cek_penginput_wali_kelas() FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON FUNCTION public.fn_buat_konfirmasi_data() FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON FUNCTION public.fn_audit_trail() FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON FUNCTION public.fn_record_verifikasi_pendaftaran(bigint,bigint,character varying,text,timestamp with time zone) FROM PUBLIC, role_tu, app_login, app_owner;
REVOKE ALL ON PROCEDURE public.sp_setujui_pengajuan(bigint,bigint,text) FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON PROCEDURE public.sp_naik_kelas(bigint,bigint) FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON PROCEDURE public.sp_proses_mutasi(bigint,bigint,bigint) FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
REVOKE ALL ON PROCEDURE public.sp_finalisasi_rapor(bigint,character varying) FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_login, app_owner;
ALTER FUNCTION app_owner.fn_buat_pengajuan_perubahan(bigint,bigint,text) OWNER TO app_owner;
GRANT EXECUTE ON FUNCTION app_owner.fn_buat_pengajuan_perubahan(bigint,bigint,text) TO role_siswa;
ALTER PROCEDURE public.sp_setujui_pengajuan(bigint,bigint,text) OWNER TO app_owner;
GRANT EXECUTE ON PROCEDURE public.sp_setujui_pengajuan(bigint,bigint,text) TO role_wali_kelas;
GRANT SELECT, USAGE ON ALL SEQUENCES IN SCHEMA public TO app_owner;
GRANT USAGE ON SEQUENCE public.dokumen_siswa_id_dokumen_seq TO app_login;
GRANT USAGE ON SEQUENCE public.dokumen_siswa_id_dokumen_seq TO role_tu;
GRANT USAGE ON SEQUENCE public.guru_id_guru_seq TO role_kepsek;
GRANT USAGE ON SEQUENCE public.kota_id_kota_seq TO app_login;
GRANT USAGE ON SEQUENCE public.log_login_id_log_login_seq TO app_login;
GRANT SELECT, USAGE ON SEQUENCE public.migrations_id_seq TO app_login;
GRANT USAGE ON SEQUENCE public.pendaftaran_ppdb_id_pendaftaran_seq TO app_login;
GRANT USAGE ON SEQUENCE public.pengguna_id_pengguna_seq TO app_login;
GRANT USAGE ON SEQUENCE public.pengguna_id_pengguna_seq TO role_kepsek;
GRANT SELECT, USAGE ON SEQUENCE public.personal_access_tokens_id_seq TO app_login;
GRANT USAGE ON SEQUENCE public.ppdb_beasiswa_id_beasiswa_seq TO app_login;
GRANT USAGE ON SEQUENCE public.ppdb_orang_tua_id_orang_tua_seq TO app_login;
GRANT USAGE ON SEQUENCE public.ppdb_prestasi_id_prestasi_seq TO app_login;
GRANT USAGE ON SEQUENCE public.provinsi_id_provinsi_seq TO app_login;
GRANT USAGE ON SEQUENCE public.sekolah_id_sekolah_seq TO app_login;
GRANT USAGE ON SEQUENCE public.staf_id_staf_seq TO role_kepsek;
GRANT SELECT (id_agama, nama_agama, is_aktif) ON TABLE public.agama TO app_login;
GRANT SELECT (id_agama, nama_agama, is_aktif) ON TABLE public.agama TO role_siswa, role_tu;
GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE
    public.agama, public.pekerjaan, public.sekolah, public.status_siswa, public.jenis_dokumen
    TO role_admin;
GRANT SELECT ON TABLE public.provinsi, public.kota TO role_admin;
GRANT USAGE, SELECT ON SEQUENCE
    public.agama_id_agama_seq, public.pekerjaan_id_pekerjaan_seq,
    public.sekolah_id_sekolah_seq, public.status_siswa_id_status_siswa_seq,
    public.jenis_dokumen_id_jenis_dokumen_seq
    TO role_admin;
GRANT SELECT ON TABLE public.agama, public.pekerjaan, public.sekolah,
    public.status_siswa, public.jenis_dokumen TO role_tu;
GRANT INSERT, SELECT, UPDATE ON TABLE public.alamat_siswa TO app_owner;
GRANT SELECT ON TABLE public.alamat_siswa TO role_siswa;
GRANT SELECT ON TABLE public.alamat_siswa TO role_tu;
GRANT INSERT (id_siswa, alamat, rt, rw, kelurahan, kecamatan, kota, provinsi, kode_pos) ON TABLE public.alamat_siswa TO role_tu;
GRANT DELETE, INSERT, SELECT, UPDATE ON TABLE public.cache TO app_login;
GRANT DELETE, INSERT, SELECT, UPDATE ON TABLE public.cache_locks TO app_login;
GRANT INSERT, SELECT, UPDATE ON TABLE public.catatan_wali_kelas TO role_wali_kelas;
GRANT SELECT (id_sesi, id_siswa, id_status_hadir, keterangan) ON TABLE public.detail_absensi TO role_siswa;
GRANT INSERT, SELECT, UPDATE ON TABLE public.detail_absensi TO role_wali_kelas;
GRANT SELECT ON TABLE public.detail_pengajuan TO app_owner;
GRANT INSERT ON TABLE public.detail_pengajuan TO role_siswa;
GRANT SELECT (id_detail_pengajuan, id_pengajuan, nama_field, nilai_lama, nilai_baru) ON TABLE public.detail_pengajuan TO role_siswa;
GRANT SELECT, UPDATE ON TABLE public.detail_pengajuan TO role_wali_kelas;
GRANT SELECT (id_rapor, id_mapel, id_predikat, nilai_akhir) ON TABLE public.detail_rapor TO role_siswa;
GRANT DELETE, INSERT, UPDATE ON TABLE public.detail_rapor TO role_wali_kelas;
GRANT SELECT (id_rapor, id_mapel, nilai_akhir) ON TABLE public.detail_rapor TO role_wali_kelas;
GRANT DELETE, INSERT, SELECT, UPDATE ON TABLE public.dokumen_siswa TO app_login;
GRANT SELECT (id_siswa, id_pendaftaran, jenis_dokumen, nama_file_asli, status_verifikasi, catatan, diunggah_pada, is_aktif) ON TABLE public.dokumen_siswa TO role_siswa;
GRANT SELECT ON TABLE public.dokumen_siswa TO role_tu;
GRANT SELECT (id_siswa, jenis_dokumen, is_aktif, diunggah_pada, path_file) ON TABLE public.dokumen_siswa TO app_owner;
GRANT SELECT (id_pengguna, is_aktif) ON TABLE public.pengguna TO app_owner;
GRANT SELECT (id_pengguna, id_role) ON TABLE public.pengguna_role TO app_owner;
GRANT SELECT (id_role, nama_role) ON TABLE public.role TO app_owner;
GRANT SELECT (id_pengguna, is_aktif, nama_staf) ON TABLE public.staf TO app_owner;
GRANT SELECT (id_pengaju, id_penyetuju) ON TABLE public.kartu_cetak_ulang TO app_owner;
GRANT SELECT (id_pengaju, id_perekomendasi) ON TABLE public.mutasi_siswa TO app_owner;
GRANT SELECT (id_penginput) ON TABLE public.nilai_siswa TO app_owner;
GRANT SELECT (id_pengguna) ON TABLE public.notifikasi TO app_owner;
GRANT SELECT (id_petugas) ON TABLE public.verifikasi_pendaftaran TO app_owner;
GRANT UPDATE (id_pencetak) ON TABLE public.cetak_dokumen TO app_owner;
GRANT UPDATE (id_pengaju, id_penyetuju) ON TABLE public.kartu_cetak_ulang TO app_owner;
GRANT UPDATE (id_pemutus, id_pengaju) ON TABLE public.koreksi_nilai TO app_owner;
GRANT UPDATE (id_pengaju, id_perekomendasi) ON TABLE public.mutasi_siswa TO app_owner;
GRANT UPDATE (id_penginput) ON TABLE public.nilai_siswa TO app_owner;
GRANT UPDATE (id_pengguna) ON TABLE public.notifikasi, public.pengguna_role TO app_owner;
GRANT DELETE ON TABLE public.notifikasi TO app_owner;
GRANT UPDATE (id_pencatat) ON TABLE public.prestasi_siswa TO app_owner;
GRANT UPDATE (id_petugas) ON TABLE public.verifikasi_pendaftaran TO app_owner;
GRANT SELECT (id_pengguna, is_aktif, path_berkas, dibuat_pada)
    ON TABLE public.tanda_tangan_pengguna TO app_owner;
GRANT SELECT (id_kartu, id_siswa, kode_verifikasi, status, berlaku_sampai)
    ON TABLE public.kartu_pelajar TO app_owner;
GRANT SELECT (id_siswa, nama_lengkap) ON TABLE public.siswa TO app_owner;
GRANT SELECT (id_siswa, id_kelas, id_semester, status, id_keanggotaan)
    ON TABLE public.keanggotaan_kelas TO app_owner;
GRANT SELECT (id_kelas, nama_kelas) ON TABLE public.kelas TO app_owner;
GRANT SELECT (id_semester, is_aktif) ON TABLE public.semester TO app_owner;
GRANT INSERT (id_siswa, jenis_dokumen, nama_file_asli, path_file, status_verifikasi, catatan, is_aktif, diunggah_pada) ON TABLE public.dokumen_siswa TO role_tu;
GRANT UPDATE (catatan, id_siswa, is_aktif, status_verifikasi) ON TABLE public.dokumen_siswa TO role_tu;
GRANT SELECT (id_pengguna, nama_guru) ON TABLE public.guru TO app_login;
GRANT SELECT (id_guru, id_pengguna, nama_guru, nip, no_telepon, is_aktif) ON TABLE public.guru TO role_kepsek;
GRANT INSERT (id_pengguna, nama_guru, nip, no_telepon, is_aktif) ON TABLE public.guru TO role_kepsek;
GRANT SELECT (id_guru, nama_guru) ON TABLE public.guru TO role_siswa;
GRANT SELECT (id_guru, id_pengguna, nama_guru, is_aktif) ON TABLE public.guru TO role_tu;
GRANT SELECT (id_guru, id_pengguna, is_aktif, nama_guru) ON TABLE public.guru TO role_wali_kelas;
GRANT SELECT (id_rumpun) ON TABLE public.guru TO role_kepsek;
GRANT INSERT (id_rumpun) ON TABLE public.guru TO role_kepsek, role_admin;
GRANT UPDATE (id_rumpun) ON TABLE public.guru TO role_kepsek, role_admin;
GRANT SELECT ON TABLE public.rumpun_mapel TO role_admin, role_kepsek;
GRANT SELECT ON TABLE public.jadwal_pelajaran TO role_siswa;
GRANT SELECT ON TABLE public.jadwal_pelajaran TO role_tu;
GRANT SELECT ON TABLE public.jadwal_pelajaran TO role_wali_kelas;
GRANT SELECT ON TABLE public.jurusan TO role_tu;
GRANT SELECT ON TABLE public.keanggotaan_kelas TO role_kepsek;
GRANT UPDATE (status, tanggal_selesai) ON TABLE public.keanggotaan_kelas TO role_kepsek;
GRANT SELECT ON TABLE public.keanggotaan_kelas TO role_siswa;
GRANT SELECT ON TABLE public.keanggotaan_kelas TO role_tu;
GRANT INSERT (id_siswa, id_kelas, id_semester, tanggal_mulai, tanggal_selesai, status) ON TABLE public.keanggotaan_kelas TO role_tu;
GRANT UPDATE (id_kelas, tanggal_mulai, tanggal_selesai, status) ON TABLE public.keanggotaan_kelas TO role_tu;
GRANT SELECT ON TABLE public.keanggotaan_kelas TO role_wali_kelas;
GRANT SELECT ON TABLE public.kelas TO app_login;
GRANT SELECT ON TABLE public.kelas TO role_kepsek;
GRANT SELECT ON TABLE public.kelas TO role_siswa;
GRANT SELECT ON TABLE public.kelas TO role_tu;
REVOKE INSERT, UPDATE, DELETE ON TABLE public.kelas FROM role_tu;
REVOKE INSERT (id_tahun_ajaran, id_tingkat, id_jurusan, nama_kelas, kapasitas, is_aktif),
       UPDATE (id_tahun_ajaran, id_tingkat, id_jurusan, nama_kelas, kapasitas)
    ON TABLE public.kelas FROM role_tu;
GRANT SELECT ON TABLE public.kelas TO role_wali_kelas;
GRANT SELECT (id_komponen, nama_komponen, bobot_persen) ON TABLE public.komponen_penilaian TO role_tu;
GRANT SELECT (id_komponen, nama_komponen, bobot_persen) ON TABLE public.komponen_penilaian TO role_wali_kelas;
GRANT SELECT, UPDATE (id_komponen) ON TABLE public.komponen_penilaian TO app_owner;
GRANT SELECT ON TABLE public.konfirmasi_data TO role_kepsek;
GRANT INSERT, SELECT, UPDATE ON TABLE public.konfirmasi_data TO role_siswa;
GRANT SELECT ON TABLE public.konfirmasi_data TO role_tu;
GRANT SELECT (id_konfirmasi, id_periode_update, id_siswa, status, dikonfirmasi_pada, catatan) ON TABLE public.konfirmasi_data TO role_tu;
GRANT INSERT (id_periode_update, id_siswa, status) ON TABLE public.konfirmasi_data TO role_tu;
GRANT SELECT ON TABLE public.konfirmasi_data TO role_wali_kelas;
GRANT SELECT ON TABLE public.kota TO app_login;
GRANT INSERT (id_provinsi, nama_kota) ON TABLE public.kota TO app_login;
GRANT SELECT ON TABLE public.kota TO role_tu;
GRANT INSERT ON TABLE public.log_audit TO app_owner;
GRANT SELECT ON TABLE public.log_audit TO role_kepsek;
GRANT INSERT ON TABLE public.log_login TO app_login;
GRANT SELECT (id_log_login) ON TABLE public.log_login TO app_login;
GRANT SELECT ON TABLE public.log_login TO role_admin, role_kepsek;
GRANT SELECT ON TABLE public.mata_pelajaran TO role_siswa;
GRANT SELECT (id_mata_pelajaran, kode_mapel, nama_mapel, is_aktif) ON TABLE public.mata_pelajaran TO role_tu;
GRANT SELECT ON TABLE public.mata_pelajaran TO role_wali_kelas;
GRANT DELETE, INSERT, SELECT, UPDATE ON TABLE public.migrations TO app_login;
GRANT DELETE, INSERT, SELECT, UPDATE ON TABLE public.migrations TO app_owner;
GRANT SELECT ON TABLE public.mutasi_siswa TO role_kepsek;
GRANT UPDATE (status, id_penyetuju, tgl_keputusan, catatan_keputusan)
    ON TABLE public.mutasi_siswa TO role_kepsek;
GRANT SELECT ON TABLE public.mutasi_siswa TO role_tu;
GRANT SELECT ON TABLE public.mutasi_siswa TO role_pks_kesiswaan;
GRANT UPDATE (id_perekomendasi, status_rekomendasi, catatan_rekomendasi, direkomendasikan_pada, status, tgl_keputusan)
    ON TABLE public.mutasi_siswa TO role_pks_kesiswaan;
GRANT INSERT (id_siswa, id_pengaju, id_penyetuju, id_sekolah_tujuan, jenis, alasan, status, tgl_pengajuan, tgl_keputusan, id_sekolah_asal, id_kelas_tujuan, nisn_baru, nama_siswa_baru, jenis_kelamin_baru, tempat_lahir_baru, tanggal_lahir_baru, email_baru, no_telepon_baru, tanggal_efektif, path_lampiran, nama_lampiran, catatan_keputusan, nama_sekolah_tujuan) ON TABLE public.mutasi_siswa TO role_tu;
GRANT SELECT ON TABLE public.nilai_siswa TO role_kepsek;
GRANT SELECT ON TABLE public.nilai_siswa TO role_siswa;
GRANT SELECT ON TABLE public.komponen_penilaian TO role_siswa;
GRANT SELECT ON TABLE public.nilai_siswa TO role_tu;
GRANT DELETE, INSERT, SELECT, UPDATE ON TABLE public.nilai_siswa TO role_wali_kelas;
GRANT SELECT (id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada) ON TABLE public.notifikasi TO role_kepsek;
GRANT SELECT (id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada) ON TABLE public.notifikasi TO role_guru_mapel;
GRANT UPDATE (dibaca) ON TABLE public.notifikasi TO role_guru_mapel;
GRANT INSERT (id_pengguna, judul, pesan, dibaca, dibuat_pada) ON TABLE public.notifikasi TO role_kepsek;
GRANT UPDATE (dibaca) ON TABLE public.notifikasi TO role_kepsek;
GRANT SELECT (id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada) ON TABLE public.notifikasi TO role_siswa;
GRANT UPDATE (dibaca) ON TABLE public.notifikasi TO role_siswa;
GRANT SELECT (id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada) ON TABLE public.notifikasi TO role_tu;
GRANT INSERT (id_pengguna, judul, pesan, dibaca, dibuat_pada) ON TABLE public.notifikasi TO role_tu;
GRANT UPDATE (dibaca) ON TABLE public.notifikasi TO role_tu;
GRANT SELECT (id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada) ON TABLE public.notifikasi TO role_wali_kelas;
GRANT INSERT (id_pengguna, judul, pesan, dibaca, dibuat_pada) ON TABLE public.notifikasi TO role_wali_kelas;
GRANT UPDATE (dibaca) ON TABLE public.notifikasi TO role_wali_kelas;
GRANT INSERT, SELECT, UPDATE ON TABLE public.orang_tua_wali TO app_owner;
GRANT SELECT (id_orang_tua_wali, id_siswa, hubungan, nama_lengkap, no_telepon, email, alamat) ON TABLE public.orang_tua_wali TO role_siswa;
GRANT SELECT ON TABLE public.orang_tua_wali TO role_tu;
GRANT INSERT (id_siswa, hubungan, nama_lengkap, id_pekerjaan, no_telepon, alamat) ON TABLE public.orang_tua_wali TO role_tu;
GRANT DELETE, INSERT, SELECT, UPDATE ON TABLE public.password_reset_tokens TO app_login;
GRANT SELECT (id_pekerjaan, nama_pekerjaan) ON TABLE public.pekerjaan TO app_login;
GRANT SELECT (id_pekerjaan, nama_pekerjaan) ON TABLE public.pekerjaan TO role_siswa;
GRANT SELECT ON TABLE public.pekerjaan TO role_tu;
GRANT INSERT, SELECT, UPDATE ON TABLE public.pendaftaran_ppdb TO app_login;
GRANT SELECT (id_pendaftaran, status_pendaftaran, diperiksa_pada, diajukan_pada, sekolah_asal) ON TABLE public.pendaftaran_ppdb TO role_kepsek;
GRANT SELECT ON TABLE public.pendaftaran_ppdb TO role_siswa;
GRANT SELECT ON TABLE public.pendaftaran_ppdb TO role_tu;
GRANT UPDATE (catatan_verifikasi, diperiksa_pada, id_kelas_diterima, id_pengguna_pemeriksa, status_pendaftaran) ON TABLE public.pendaftaran_ppdb TO role_tu;
GRANT SELECT, UPDATE ON TABLE public.pendaftaran_ppdb TO app_owner;
GRANT INSERT, SELECT, UPDATE ON TABLE public.pengajuan_perubahan TO app_owner;
GRANT SELECT (id_siswa, id_periode_update, status_pengajuan) ON TABLE public.pengajuan_perubahan TO role_kepsek;
GRANT SELECT, UPDATE ON TABLE public.pengajuan_perubahan TO role_siswa;
GRANT SELECT (id_pengajuan, id_siswa, id_periode_update, status_pengajuan) ON TABLE public.pengajuan_perubahan TO role_tu;
GRANT SELECT, UPDATE ON TABLE public.pengajuan_perubahan TO role_wali_kelas;
REVOKE ALL ON TABLE public.pengaturan_sistem
    FROM PUBLIC, role_admin, role_tu, role_kepsek, role_pks_kurikulum, app_login;
REVOKE ALL (id_pengaturan, kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
    ON TABLE public.pengaturan_sistem
    FROM PUBLIC, role_admin, role_tu, role_kepsek, role_pks_kurikulum, app_login;
GRANT SELECT (kunci, nilai) ON TABLE public.pengaturan_sistem TO app_login;
GRANT SELECT (id_pengaturan, kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
    ON TABLE public.pengaturan_sistem TO role_admin, role_tu;
GRANT INSERT (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
    ON TABLE public.pengaturan_sistem TO role_admin, role_tu;
GRANT UPDATE (nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
    ON TABLE public.pengaturan_sistem TO role_admin, role_tu;
GRANT USAGE, SELECT ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq TO role_admin, role_tu;
REVOKE ALL ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq FROM role_pks_kurikulum;
GRANT SELECT (id_pengaturan, kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
    ON TABLE public.pengaturan_sistem TO role_pks_kurikulum;
GRANT INSERT (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
    ON TABLE public.pengaturan_sistem TO role_pks_kurikulum;
GRANT UPDATE (nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
    ON TABLE public.pengaturan_sistem TO role_pks_kurikulum;
GRANT USAGE, SELECT ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq TO role_pks_kurikulum;
REVOKE SELECT ON TABLE public.tahun_ajaran, public.semester FROM role_admin;
REVOKE UPDATE (is_aktif) ON TABLE public.tahun_ajaran, public.semester FROM role_admin;
GRANT UPDATE (username) ON TABLE public.pengguna TO role_admin;
GRANT SELECT ON TABLE public.pengguna TO app_login;
GRANT INSERT (id_role, username, password_hash, is_aktif, dibuat_pada, diubah_pada) ON TABLE public.pengguna TO app_login;
GRANT UPDATE (password_hash, diubah_pada, terakhir_login, is_aktif) ON TABLE public.pengguna TO app_login;
GRANT SELECT ON TABLE public.pengguna TO app_owner;
GRANT SELECT (id_pengguna, id_role, username, is_aktif, terakhir_login, dibuat_pada, diubah_pada)
    ON TABLE public.pengguna TO role_admin;
GRANT SELECT (id_pengguna, nama_lengkap) ON TABLE public.siswa TO role_admin;
GRANT SELECT ON TABLE public.staf, public.guru TO role_admin;
GRANT SELECT ON TABLE public.log_audit TO role_admin;
GRANT SELECT ON TABLE public.sesi_absensi, public.detail_absensi
    TO role_pks_kurikulum, role_pks_kesiswaan, role_kepsek;
GRANT SELECT (id_pengguna, id_role, username, is_aktif, terakhir_login, dibuat_pada, diubah_pada) ON TABLE public.pengguna TO role_kepsek;
GRANT INSERT (id_role, username, password_hash, is_aktif, dibuat_pada, diubah_pada) ON TABLE public.pengguna TO role_kepsek;
GRANT UPDATE (password_hash, diubah_pada) ON TABLE public.pengguna TO role_kepsek;
GRANT SELECT (id_pengguna, id_role, username, is_aktif, terakhir_login, dibuat_pada, diubah_pada) ON TABLE public.pengguna TO role_siswa;
GRANT UPDATE (password_hash, diubah_pada) ON TABLE public.pengguna TO role_siswa;
GRANT SELECT (id_pengguna, id_role, username, is_aktif, terakhir_login, dibuat_pada, diubah_pada) ON TABLE public.pengguna TO role_tu;
GRANT INSERT (id_role, username, password_hash, is_aktif, dibuat_pada, diubah_pada) ON TABLE public.pengguna TO role_tu;
GRANT UPDATE (is_aktif, password_hash, diubah_pada) ON TABLE public.pengguna TO role_tu;
GRANT SELECT (id_pengguna, id_role, username, is_aktif, terakhir_login, dibuat_pada, diubah_pada) ON TABLE public.pengguna TO role_wali_kelas;
GRANT UPDATE (password_hash, diubah_pada) ON TABLE public.pengguna TO role_wali_kelas;
GRANT SELECT ON TABLE public.penugasan_wali_kelas TO role_tu;
GRANT SELECT ON TABLE public.penugasan_wali_kelas TO role_wali_kelas;
GRANT SELECT, UPDATE ON TABLE public.periode_update TO app_owner;
GRANT SELECT ON TABLE public.periode_update TO role_kepsek;
GRANT SELECT ON TABLE public.periode_update TO role_siswa;
GRANT SELECT ON TABLE public.periode_update TO role_tu;
GRANT SELECT (id_periode_update, id_tahun_ajaran, nama_periode, tanggal_mulai, tanggal_selesai, status, dibuat_oleh) ON TABLE public.periode_update TO role_tu;
GRANT INSERT (id_tahun_ajaran, nama_periode, tanggal_mulai, tanggal_selesai, status, dibuat_oleh) ON TABLE public.periode_update TO role_tu;
GRANT UPDATE (status) ON TABLE public.periode_update TO role_tu;
GRANT SELECT ON TABLE public.periode_update TO role_wali_kelas;
GRANT DELETE, INSERT, SELECT, UPDATE ON TABLE public.personal_access_tokens TO app_login;
REVOKE DELETE, SELECT (tokenable_type, tokenable_id) ON TABLE public.personal_access_tokens FROM role_admin;
REVOKE DELETE ON TABLE public.pengguna FROM role_admin;
GRANT DELETE, SELECT (tokenable_type, tokenable_id) ON TABLE public.personal_access_tokens TO app_owner;
GRANT SELECT (id_pengguna), UPDATE (id_pengguna) ON TABLE public.guru, public.siswa, public.staf TO app_owner;
GRANT SELECT (id_pengguna_pengubah), UPDATE (id_pengguna_pengubah) ON TABLE public.log_audit, public.pengaturan_sistem TO app_owner;
GRANT SELECT (id_pengguna), UPDATE (id_pengguna) ON TABLE public.log_login TO app_owner;
GRANT SELECT (id_penyetuju), UPDATE (id_penyetuju) ON TABLE public.mutasi_siswa TO app_owner;
GRANT SELECT (id_pengguna_pemeriksa), UPDATE (id_pengguna_pemeriksa) ON TABLE public.pendaftaran_ppdb TO app_owner;
GRANT SELECT (id_pemeriksa), UPDATE (id_pemeriksa) ON TABLE public.pengajuan_perubahan TO app_owner;
GRANT SELECT (dibuat_oleh), UPDATE (dibuat_oleh) ON TABLE public.periode_update TO app_owner;
REVOKE ALL ON FUNCTION public.sp_hapus_pengguna(bigint) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.sp_hapus_pengguna(bigint) TO role_admin;
GRANT INSERT, SELECT, UPDATE ON TABLE public.ppdb_alamat TO app_login;
GRANT SELECT (id_pendaftaran, provinsi, kota) ON TABLE public.ppdb_alamat TO role_kepsek;
GRANT SELECT ON TABLE public.ppdb_alamat TO role_siswa;
GRANT SELECT ON TABLE public.ppdb_alamat TO role_tu;
GRANT DELETE, INSERT, SELECT ON TABLE public.ppdb_beasiswa TO app_login;
GRANT SELECT ON TABLE public.ppdb_beasiswa TO role_siswa;
GRANT SELECT ON TABLE public.ppdb_beasiswa TO role_tu;
GRANT INSERT, SELECT, UPDATE ON TABLE public.ppdb_keluar TO app_login;
GRANT SELECT ON TABLE public.ppdb_keluar TO role_siswa;
GRANT SELECT ON TABLE public.ppdb_keluar TO role_tu;
GRANT DELETE, INSERT, SELECT, UPDATE ON TABLE public.ppdb_orang_tua TO app_login;
GRANT SELECT ON TABLE public.ppdb_orang_tua TO role_siswa;
GRANT SELECT ON TABLE public.ppdb_orang_tua TO role_tu;
GRANT INSERT, SELECT, UPDATE ON TABLE public.ppdb_periodik TO app_login;
GRANT SELECT ON TABLE public.ppdb_periodik TO role_siswa;
GRANT SELECT ON TABLE public.ppdb_periodik TO role_tu;
GRANT DELETE, INSERT, SELECT ON TABLE public.ppdb_prestasi TO app_login;
GRANT SELECT ON TABLE public.ppdb_prestasi TO role_siswa;
GRANT SELECT ON TABLE public.ppdb_prestasi TO role_tu;
GRANT SELECT ON TABLE public.provinsi TO app_login;
GRANT INSERT (nama_provinsi) ON TABLE public.provinsi TO app_login;
GRANT SELECT ON TABLE public.provinsi TO role_tu;
GRANT SELECT (id_rapor, id_anggota, id_semester, status_rapor, rata_rata, jumlah_sakit, jumlah_izin, jumlah_alpa, catatan_wali, tgl_dibuat) ON TABLE public.rapor TO role_siswa;
GRANT INSERT, UPDATE ON TABLE public.rapor TO role_wali_kelas;
GRANT SELECT (id_rapor, id_anggota, id_semester, catatan_wali, status_rapor) ON TABLE public.rapor TO role_wali_kelas;
GRANT SELECT ON TABLE public.ref_alasan_pengembalian TO role_tu;
GRANT SELECT ON TABLE public.ref_field_data TO app_owner;
GRANT SELECT (id_field, nama_tabel, nama_kolom, label_field, perlu_bukti, boleh_diubah_siswa) ON TABLE public.ref_field_data TO role_siswa;
GRANT SELECT ON TABLE public.ref_field_data TO role_tu;
GRANT SELECT (boleh_diubah_siswa, label_field, nama_kolom) ON TABLE public.ref_field_data TO role_wali_kelas;
GRANT SELECT ON TABLE public.role, public.pengguna_role TO
    app_login, role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
    role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
GRANT SELECT (id_siswa, id_status_siswa, nama_lengkap, nisn) ON TABLE public.siswa TO role_pks_kesiswaan;
GRANT SELECT (id_status_siswa, kode_status, nama_status) ON TABLE public.status_siswa TO role_pks_kesiswaan;
GRANT SELECT (id_sekolah, nama_sekolah) ON TABLE public.sekolah TO role_pks_kesiswaan;
GRANT SELECT (id_pengguna, username, is_aktif) ON TABLE public.pengguna TO role_pks_kesiswaan;
GRANT SELECT (id_kelas, nama_kelas, is_aktif, id_tahun_ajaran) ON TABLE public.kelas TO role_pks_kesiswaan;
GRANT SELECT (id_sekolah_asal, id_sekolah_tujuan, id_perekomendasi, status_rekomendasi, catatan_rekomendasi, direkomendasikan_pada)
    ON TABLE public.mutasi_siswa TO role_kepsek;
GRANT SELECT (id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada)
    ON TABLE public.notifikasi TO role_pks_kesiswaan, role_pks_kurikulum, role_pks_sarpras, role_admin;
GRANT UPDATE (dibaca) ON TABLE public.notifikasi TO role_pks_kesiswaan, role_pks_kurikulum, role_pks_sarpras, role_admin;
GRANT INSERT (id_pengguna, judul, pesan, dibaca, dibuat_pada) ON TABLE public.notifikasi TO role_pks_kesiswaan;
GRANT SELECT (id_sekolah, nama_sekolah) ON TABLE public.sekolah TO app_login;
GRANT INSERT (nama_sekolah, is_aktif) ON TABLE public.sekolah TO app_login;
GRANT SELECT ON TABLE public.sekolah TO role_kepsek;
GRANT SELECT (id_sekolah, nama_sekolah) ON TABLE public.sekolah TO role_siswa;
GRANT SELECT ON TABLE public.semester TO app_login;
GRANT SELECT ON TABLE public.semester TO role_kepsek;
GRANT SELECT ON TABLE public.semester TO role_siswa;
GRANT SELECT ON TABLE public.semester TO role_tu;
GRANT SELECT (id_semester, id_tahun_ajaran, nama_semester, tanggal_mulai, tanggal_selesai, is_aktif) ON TABLE public.semester TO role_tu;
GRANT SELECT ON TABLE public.semester TO role_wali_kelas;
GRANT SELECT (id_sesi, id_jadwal, tanggal) ON TABLE public.sesi_absensi TO role_siswa;
GRANT INSERT, SELECT, UPDATE ON TABLE public.sesi_absensi TO role_wali_kelas;
GRANT DELETE, INSERT, SELECT, UPDATE ON TABLE public.sessions TO app_login;
GRANT SELECT (id_siswa, id_pengguna, id_status_siswa, nama_lengkap, nisn, nik) ON TABLE public.siswa TO app_login;
GRANT SELECT, UPDATE ON TABLE public.siswa TO app_owner;
GRANT SELECT (id_siswa, nama_lengkap, nisn) ON TABLE public.siswa TO role_kepsek;
GRANT UPDATE (id_status_siswa, diubah_pada) ON TABLE public.siswa TO role_kepsek;
GRANT SELECT ON TABLE public.siswa TO role_siswa;
GRANT SELECT ON TABLE public.siswa TO role_tu;
GRANT INSERT (id_pengguna, id_status_siswa, id_agama, nis, nisn, nik, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, email, no_telepon, tanggal_masuk, dibuat_pada, diubah_pada) ON TABLE public.siswa TO role_tu;
GRANT UPDATE (nama_lengkap, nis, nisn, nik, jenis_kelamin, tempat_lahir, tanggal_lahir, email, no_telepon, diubah_pada) ON TABLE public.siswa TO role_tu;
GRANT SELECT ON TABLE public.siswa TO role_wali_kelas;
GRANT SELECT (id_predikat, huruf) ON TABLE public.skala_predikat TO role_siswa;
GRANT SELECT (id_predikat, huruf, nilai_min, nilai_maks, deskripsi) ON TABLE public.skala_predikat TO role_tu;
GRANT SELECT (id_predikat, nilai_min, nilai_maks) ON TABLE public.skala_predikat TO role_wali_kelas;
GRANT SELECT (id_pengguna, nama_staf) ON TABLE public.staf TO app_login;
GRANT SELECT (id_staf, id_pengguna, nama_staf, jabatan, no_telepon, is_aktif) ON TABLE public.staf TO role_kepsek;
GRANT INSERT (id_pengguna, nama_staf, jabatan, no_telepon, is_aktif) ON TABLE public.staf TO role_kepsek;
GRANT SELECT ON TABLE public.status_kehadiran TO role_siswa;
GRANT SELECT ON TABLE public.status_kehadiran TO role_wali_kelas;
GRANT SELECT (id_status_siswa, nama_status) ON TABLE public.status_siswa TO app_login;
GRANT SELECT ON TABLE public.status_siswa TO role_kepsek;
GRANT SELECT ON TABLE public.status_siswa TO role_siswa;
GRANT SELECT ON TABLE public.status_siswa TO role_tu;
GRANT SELECT ON TABLE public.tahun_ajaran TO app_login;
GRANT SELECT ON TABLE public.tahun_ajaran TO role_kepsek;
GRANT SELECT ON TABLE public.tahun_ajaran TO role_siswa;
GRANT SELECT ON TABLE public.tahun_ajaran TO role_tu;
GRANT SELECT (id_tahun_ajaran, nama_tahun_ajaran, tanggal_mulai, tanggal_selesai, is_aktif) ON TABLE public.tahun_ajaran TO role_tu;
GRANT SELECT ON TABLE public.tahun_ajaran TO role_wali_kelas;
GRANT SELECT ON TABLE public.tingkat TO role_tu;
GRANT INSERT (id_pendaftaran, id_petugas, id_alasan, hasil, catatan, tgl_verifikasi) ON TABLE public.verifikasi_pendaftaran TO role_tu;
GRANT INSERT ON TABLE public.verifikasi_pendaftaran TO app_owner;
GRANT UPDATE ON TABLE public.ref_alasan_pengembalian TO app_owner;
ALTER FUNCTION public.fn_audit_trail() OWNER TO app_owner;
ALTER FUNCTION public.fn_record_verifikasi_pendaftaran(bigint,bigint,character varying,text,timestamp with time zone) OWNER TO app_owner;
GRANT EXECUTE ON FUNCTION public.fn_record_verifikasi_pendaftaran(bigint,bigint,character varying,text,timestamp with time zone) TO role_tu;

-- Reapply migration-owned privileges after the blanket revokes at the top.
GRANT REFERENCES ON TABLE public.pengguna, public.role TO app_owner;
GRANT SELECT ON TABLE public.pengguna TO app_owner;
GRANT UPDATE (id_pengguna) ON TABLE public.pengguna TO app_owner;
GRANT SELECT (id_status_siswa), UPDATE (id_status_siswa) ON TABLE public.status_siswa TO app_owner;
GRANT SELECT, INSERT, UPDATE ON TABLE public.role TO app_owner;

GRANT SELECT (id_guru, id_pengguna, is_aktif) ON TABLE public.guru TO app_owner;
GRANT SELECT (id_siswa, id_pengguna) ON TABLE public.siswa TO app_owner;
GRANT SELECT (id_kelas, id_semester, id_guru) ON TABLE public.penugasan_wali_kelas TO app_owner;
GRANT SELECT (id_semester, is_aktif) ON TABLE public.semester TO app_owner;
GRANT SELECT (id_sesi, id_jadwal, id_kelas, id_semester) ON TABLE public.sesi_absensi TO app_owner;
GRANT SELECT (id_jadwal, id_guru) ON TABLE public.jadwal_pelajaran TO app_owner;
GRANT SELECT (id_sesi, id_siswa) ON TABLE public.detail_absensi TO app_owner;
GRANT SELECT (id_keanggotaan, id_semester, id_kelas, id_siswa) ON TABLE public.keanggotaan_kelas TO app_owner;
GRANT TRIGGER ON TABLE public.guru, public.penugasan_wali_kelas, public.semester TO app_owner;

GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE
    public.mata_pelajaran, public.guru, public.jadwal_pelajaran, public.kelas,
    public.semester, public.tahun_ajaran, public.pengguna, public.penugasan_wali_kelas,
    public.catatan_wali_kelas, public.sesi_absensi,
    public.rumpun_mapel, public.slot_waktu, public.kalender_akademik,
    public.kelas_mapel, public.penugasan_mengajar
    TO app_owner;
GRANT SELECT, UPDATE ON TABLE public.tingkat TO app_owner;
GRANT REFERENCES ON TABLE
    public.mata_pelajaran, public.guru, public.jadwal_pelajaran, public.kelas,
    public.semester, public.tingkat, public.rumpun_mapel,
    public.kelas_mapel, public.penugasan_mengajar
    TO app_owner;
GRANT TRIGGER ON TABLE public.jadwal_pelajaran TO app_owner;
GRANT USAGE, SELECT ON SEQUENCE
    public.mata_pelajaran_id_mata_pelajaran_seq, public.guru_id_guru_seq,
    public.jadwal_pelajaran_id_jadwal_seq, public.kelas_id_kelas_seq,
    public.penugasan_wali_kelas_id_penugasan_wali_kelas_seq,
    public.rumpun_mapel_id_rumpun_seq, public.slot_waktu_id_slot_waktu_seq,
    public.penugasan_mengajar_id_penugasan_mengajar_seq
    TO app_owner;

GRANT SELECT ON TABLE
    public.rumpun_mapel, public.kelas_mapel, public.penugasan_mengajar,
    public.slot_waktu, public.kalender_akademik
    TO app_login;
GRANT SELECT ON public.rumpun_mapel TO role_pks_kurikulum;
GRANT SELECT ON public.tingkat, public.jurusan TO role_pks_kurikulum;
GRANT SELECT, INSERT, UPDATE, DELETE ON
    public.tahun_ajaran, public.semester, public.kelas, public.penugasan_wali_kelas
    TO role_pks_kurikulum;
GRANT SELECT, INSERT, UPDATE, DELETE ON
    public.kelas_mapel, public.penugasan_mengajar, public.kalender_akademik
    TO role_pks_kurikulum;
GRANT SELECT, UPDATE (kapasitas, kondisi_ruang, keterangan_kondisi) ON TABLE public.kelas TO role_pks_sarpras;
GRANT SELECT (id_tahun_ajaran) ON public.kelas TO role_pks_sarpras;
GRANT SELECT (id_kelas) ON public.keanggotaan_kelas, public.penugasan_wali_kelas TO role_pks_sarpras;
GRANT SELECT, INSERT, UPDATE, DELETE ON public.jadwal_pelajaran TO role_pks_kurikulum;
GRANT SELECT ON public.jadwal_pelajaran, public.kelas_mapel, public.penugasan_mengajar,
    public.slot_waktu, public.kalender_akademik
    TO role_kepsek, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras,
       role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
GRANT USAGE, SELECT ON SEQUENCE public.rumpun_mapel_id_rumpun_seq,
    public.slot_waktu_id_slot_waktu_seq, public.penugasan_mengajar_id_penugasan_mengajar_seq
    TO role_pks_kurikulum;
GRANT USAGE, SELECT ON SEQUENCE public.tahun_ajaran_id_tahun_ajaran_seq,
    public.semester_id_semester_seq, public.kelas_id_kelas_seq,
    public.penugasan_wali_kelas_id_penugasan_wali_kelas_seq
    TO role_pks_kurikulum;
GRANT SELECT ON public.guru TO role_pks_kurikulum;
GRANT UPDATE (id_rumpun) ON public.guru TO role_pks_kurikulum;
GRANT SELECT, INSERT, UPDATE, DELETE ON public.mata_pelajaran, public.rumpun_mapel
    TO role_pks_kurikulum;
GRANT USAGE, SELECT ON SEQUENCE public.mata_pelajaran_id_mata_pelajaran_seq
    TO role_pks_kurikulum;

GRANT SELECT ON public.status_kehadiran
    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan,
       role_pks_kurikulum, role_kepsek, role_siswa;
GRANT SELECT (tanggal) ON public.detail_absensi TO role_siswa;
REVOKE INSERT, UPDATE, DELETE ON public.detail_absensi FROM role_guru_mapel, role_wali_kelas;
GRANT EXECUTE ON FUNCTION public.sp_simpan_detail_absensi(bigint, bigint, character varying, time, text)
    TO role_guru_mapel, role_wali_kelas;
GRANT SELECT, INSERT, UPDATE, DELETE ON public.izin_hari_penuh TO role_wali_kelas;
GRANT SELECT ON public.izin_hari_penuh TO role_guru_mapel, role_pks_kesiswaan, role_siswa;
GRANT USAGE, SELECT ON SEQUENCE public.izin_hari_penuh_id_izin_seq TO role_wali_kelas;
GRANT SELECT ON public.vw_rekap_absensi_siswa
    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan,
       role_pks_kurikulum, role_kepsek, role_siswa;
GRANT SELECT ON public.vw_ringkasan_sesi_absensi, public.vw_anomali_absensi_harian,
    public.vw_sesi_belum_diabsen, public.vw_rekap_kehadiran_siswa
    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_pks_kurikulum, role_kepsek;
GRANT SELECT (tanggal, jenis) ON public.kalender_akademik TO role_wali_kelas;
GRANT SELECT, INSERT, UPDATE ON public.detail_absensi TO app_owner;
GRANT SELECT ON public.status_kehadiran TO app_owner;
GRANT UPDATE (id_status_hadir) ON public.status_kehadiran TO app_owner;
GRANT SELECT ON public.keanggotaan_kelas TO app_owner;
GRANT SELECT, INSERT, UPDATE, DELETE, MAINTAIN
    ON TABLE public.mv_rekap_kehadiran_harian TO app_owner;

-- P5 assessment and import privileges.
GRANT REFERENCES ON TABLE public.keanggotaan_kelas, public.siswa TO app_owner;
GRANT INSERT ON TABLE public.siswa TO app_owner;
GRANT SELECT (id_siswa, nis, nisn, nik) ON TABLE public.siswa TO role_admin;
GRANT SELECT ON TABLE public.rapor TO app_owner;
GRANT EXECUTE ON FUNCTION public.fn_audit_trail() TO app_owner;
GRANT SELECT ON TABLE
    public.skala_deskripsi_capaian,
    public.periode_penilaian,
    public.penilaian_mapel,
    public.koreksi_nilai,
    public.penilaian_kepribadian,
    public.ekstrakurikuler,
    public.nilai_ekskul,
    public.prestasi_siswa,
    public.impor_batch,
    public.impor_baris
    TO app_owner;
GRANT INSERT, UPDATE ON public.periode_penilaian, public.penilaian_mapel,
    public.penilaian_kepribadian, public.impor_batch, public.nilai_ekskul
    TO app_owner;
GRANT SELECT (
    id_penugasan_mengajar, id_guru, id_mata_pelajaran, id_kelas, id_semester
) ON public.penugasan_mengajar TO role_guru_mapel;
GRANT SELECT (
    id_mata_pelajaran, nama_mapel, jenis, punya_praktikum, kktp
) ON public.mata_pelajaran TO role_guru_mapel;
GRANT SELECT (id_guru, id_pengguna, nama_guru, is_aktif)
    ON public.guru TO role_guru_mapel;
GRANT SELECT (id_kelas, nama_kelas) ON public.kelas TO role_guru_mapel;
GRANT SELECT (id_semester, is_aktif) ON public.semester TO role_guru_mapel;
GRANT SELECT (id_keanggotaan, id_kelas, id_semester, id_siswa, status, tanggal_mulai, tanggal_selesai)
    ON public.keanggotaan_kelas TO role_guru_mapel;
GRANT SELECT (id_siswa, nama_lengkap, nis, nisn) ON public.siswa TO role_guru_mapel;
GRANT SELECT (
    id_periode_penilaian, id_semester, urutan, jenis, label, judul_rapor,
    templat, tanggal_mulai_input, tanggal_akhir_input, tanggal_cutoff,
    tanggal_rapor, status
) ON public.periode_penilaian TO role_guru_mapel;
GRANT SELECT ON public.penilaian_mapel, public.periode_penilaian
    TO role_pks_kurikulum;
GRANT SELECT (
    id_penugasan_mengajar, id_guru, id_mata_pelajaran, id_kelas, id_semester
) ON public.penugasan_mengajar TO role_pks_kurikulum;
GRANT SELECT (id_pengguna, id_role, is_aktif) ON public.pengguna
    TO role_pks_kurikulum;
GRANT SELECT (id_mata_pelajaran, nama_mapel, punya_praktikum)
    ON public.mata_pelajaran TO role_pks_kurikulum;
GRANT SELECT (id_kelas, nama_kelas, nomor_paralel) ON public.kelas TO role_pks_kurikulum;
GRANT SELECT (id_guru, id_pengguna, nama_guru, is_aktif) ON public.guru
    TO role_pks_kurikulum;
GRANT SELECT (id_keanggotaan, id_kelas, id_semester, id_siswa, status)
    ON public.keanggotaan_kelas TO role_pks_kurikulum;
GRANT SELECT (id_siswa, id_status_siswa, nama_lengkap, nisn) ON public.siswa TO role_pks_kurikulum;
GRANT INSERT (id_siswa, id_kelas, id_semester, tanggal_mulai, tanggal_selesai, status),
    UPDATE (id_kelas, tanggal_mulai, tanggal_selesai, status)
    ON public.keanggotaan_kelas TO role_pks_kurikulum;
GRANT USAGE, SELECT ON SEQUENCE public.keanggotaan_kelas_id_keanggotaan_seq
    TO role_pks_kurikulum;
GRANT SELECT (id_kelas, id_semester, id_guru)
    ON TABLE public.penugasan_wali_kelas TO role_pks_kurikulum;
GRANT SELECT (id_semester, id_tahun_ajaran, nama_semester, is_aktif, tanggal_mulai, tanggal_selesai)
    ON public.semester TO role_pks_kurikulum;
GRANT SELECT (id_tahun_ajaran, nama_tahun_ajaran, is_aktif, tanggal_mulai, tanggal_selesai)
    ON public.tahun_ajaran TO role_pks_kurikulum;
GRANT SELECT (dibuat_via_wizard),
    INSERT (nama_tahun_ajaran, is_aktif, tanggal_mulai, tanggal_selesai, dibuat_via_wizard),
    UPDATE (nama_tahun_ajaran, is_aktif, tanggal_mulai, tanggal_selesai, dibuat_via_wizard)
    ON public.tahun_ajaran TO role_pks_kurikulum;
GRANT SELECT, INSERT, UPDATE, DELETE ON public.komponen_penilaian, public.skala_predikat
    TO role_pks_kurikulum;
GRANT USAGE, SELECT ON SEQUENCE public.komponen_penilaian_id_komponen_seq,
    public.skala_predikat_id_predikat_seq TO role_pks_kurikulum;

GRANT SELECT ON public.skala_deskripsi_capaian
    TO role_pks_kurikulum, role_guru_mapel, role_wali_kelas, role_kepsek;
GRANT INSERT, UPDATE, DELETE ON public.skala_deskripsi_capaian TO role_pks_kurikulum;
GRANT USAGE, SELECT ON SEQUENCE public.skala_deskripsi_capaian_id_skala_seq TO role_pks_kurikulum;

GRANT SELECT ON public.periode_penilaian
    TO role_pks_kurikulum, role_guru_mapel, role_wali_kelas, role_kepsek, role_tu, role_siswa, role_pks_kesiswaan;
GRANT INSERT, UPDATE, DELETE ON public.periode_penilaian TO role_pks_kurikulum;
GRANT USAGE, SELECT ON SEQUENCE public.periode_penilaian_id_periode_penilaian_seq TO role_pks_kurikulum;
GRANT EXECUTE ON PROCEDURE public.sp_buat_periode_standar(bigint) TO role_pks_kurikulum;

GRANT SELECT ON public.penilaian_mapel
    TO role_guru_mapel, role_wali_kelas, role_pks_kurikulum, role_kepsek;
GRANT INSERT (id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian, nilai_pengetahuan, nilai_tugas, nilai_praktikum, id_penginput, diperbarui_pada)
    ON public.penilaian_mapel TO role_guru_mapel;
GRANT UPDATE (nilai_pengetahuan, nilai_tugas, nilai_praktikum, id_penginput, diperbarui_pada)
    ON public.penilaian_mapel TO role_guru_mapel;
GRANT USAGE, SELECT ON SEQUENCE public.penilaian_mapel_id_penilaian_seq TO role_guru_mapel;

GRANT SELECT ON public.koreksi_nilai TO role_guru_mapel, role_pks_kurikulum;
GRANT INSERT (id_penilaian, nilai_lama, nilai_baru, alasan, id_pengaju)
    ON public.koreksi_nilai TO role_guru_mapel;
GRANT UPDATE (status, id_pemutus, catatan_pemutus, diputuskan_pada)
    ON public.koreksi_nilai TO role_pks_kurikulum;
GRANT USAGE, SELECT ON SEQUENCE public.koreksi_nilai_id_koreksi_seq TO role_guru_mapel;
GRANT EXECUTE ON FUNCTION public.sp_terapkan_koreksi_nilai(bigint, bigint) TO role_pks_kurikulum;

GRANT SELECT ON public.penilaian_kepribadian TO role_wali_kelas, role_pks_kurikulum, role_kepsek;
GRANT INSERT (id_keanggotaan, id_periode_penilaian, perilaku, kerajinan, kerapian, kebersihan, id_penginput)
    ON public.penilaian_kepribadian TO role_wali_kelas;
GRANT UPDATE (perilaku, kerajinan, kerapian, kebersihan, id_penginput)
    ON public.penilaian_kepribadian TO role_wali_kelas;
GRANT INSERT (
    predikat_sikap_spiritual, deskripsi_sikap_spiritual,
    predikat_sikap_sosial, deskripsi_sikap_sosial
) ON public.penilaian_kepribadian TO role_wali_kelas;
GRANT UPDATE (
    predikat_sikap_spiritual, deskripsi_sikap_spiritual,
    predikat_sikap_sosial, deskripsi_sikap_sosial
) ON public.penilaian_kepribadian TO role_wali_kelas;
GRANT USAGE, SELECT ON SEQUENCE public.penilaian_kepribadian_id_penilaian_kepribadian_seq TO role_wali_kelas;
GRANT EXECUTE ON PROCEDURE public.sp_salin_kepribadian(bigint, bigint, bigint) TO role_wali_kelas;

GRANT SELECT (
    predikat_sikap_spiritual_snapshot, deskripsi_sikap_spiritual_snapshot,
    predikat_sikap_sosial_snapshot, deskripsi_sikap_sosial_snapshot
) ON public.rapor TO role_wali_kelas, role_tu, role_kepsek, role_pks_kurikulum, role_siswa;

GRANT SELECT ON public.ekstrakurikuler
    TO role_pks_kesiswaan, role_kepsek, role_pks_kurikulum, role_wali_kelas;
GRANT INSERT, UPDATE, DELETE ON public.ekstrakurikuler TO role_pks_kesiswaan;
GRANT USAGE, SELECT ON SEQUENCE public.ekstrakurikuler_id_ekskul_seq TO role_pks_kesiswaan;
GRANT SELECT ON public.nilai_ekskul
    TO role_pks_kesiswaan, role_wali_kelas, role_kepsek, role_pks_kurikulum;
GRANT INSERT, UPDATE ON public.nilai_ekskul TO role_pks_kesiswaan, role_wali_kelas;
GRANT USAGE, SELECT ON SEQUENCE public.nilai_ekskul_id_nilai_ekskul_seq TO role_pks_kesiswaan, role_wali_kelas;
GRANT SELECT ON public.prestasi_siswa
    TO role_pks_kesiswaan, role_wali_kelas, role_kepsek, role_pks_kurikulum;
GRANT INSERT, UPDATE, DELETE ON public.prestasi_siswa TO role_pks_kesiswaan;
GRANT USAGE, SELECT ON SEQUENCE public.prestasi_siswa_id_prestasi_seq TO role_pks_kesiswaan;

GRANT SELECT, INSERT, UPDATE ON public.impor_batch
    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin;
GRANT USAGE, SELECT ON SEQUENCE public.impor_batch_id_impor_batch_seq
    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON public.impor_baris
    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin;
GRANT USAGE, SELECT ON SEQUENCE public.impor_baris_id_impor_baris_seq
    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin;
GRANT EXECUTE ON PROCEDURE public.sp_terapkan_impor(bigint, boolean)
    TO role_admin, role_guru_mapel, role_wali_kelas, role_pks_kesiswaan;

GRANT SELECT ON public.vw_progres_nilai
    TO role_guru_mapel, role_wali_kelas, role_pks_kurikulum, role_kepsek;
GRANT SELECT (id_kelas, id_semester, id_guru)
    ON TABLE public.penugasan_wali_kelas TO role_guru_mapel;
GRANT EXECUTE ON FUNCTION public.fn_deskripsi_capaian(numeric, numeric)
    TO role_guru_mapel, role_wali_kelas, role_pks_kurikulum, role_kepsek, role_tu;

REVOKE ALL ON FUNCTION public.fn_deskripsi_capaian(numeric, numeric) FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION public.fn_deskripsi_capaian(numeric, numeric) FROM role_siswa;
REVOKE ALL ON PROCEDURE public.sp_buat_periode_standar(bigint) FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_penilaian_validasi() FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_koreksi_nilai_validasi() FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_kepribadian_validasi() FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_nilai_ekskul_validasi() FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_kunci_nilai_rapor() FROM PUBLIC;
REVOKE ALL ON FUNCTION public.sp_terapkan_koreksi_nilai(bigint, bigint) FROM PUBLIC;
REVOKE ALL ON PROCEDURE public.sp_salin_kepribadian(bigint, bigint, bigint) FROM PUBLIC;
REVOKE ALL ON PROCEDURE public.sp_terapkan_impor(bigint, boolean) FROM PUBLIC;

REVOKE ALL ON public.tanda_tangan_pengguna
    FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, role_pks_kurikulum, app_login;
REVOKE ALL ON public.tanda_tangan_dokumen
    FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, role_pks_kurikulum, app_login;
REVOKE ALL ON public.cetak_dokumen
    FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, role_pks_kurikulum, app_login;
REVOKE ALL ON public.urutan_dokumen
    FROM PUBLIC, role_siswa, role_tu, role_kepsek, role_wali_kelas, role_pks_kurikulum, app_login;

GRANT SELECT, INSERT, UPDATE ON public.tanda_tangan_pengguna TO role_wali_kelas, role_kepsek;
GRANT USAGE, SELECT ON SEQUENCE public.tanda_tangan_pengguna_id_tanda_tangan_seq TO role_wali_kelas, role_kepsek;
GRANT SELECT, INSERT ON public.tanda_tangan_dokumen TO role_wali_kelas, role_kepsek;
GRANT SELECT ON public.tanda_tangan_dokumen TO role_tu;
GRANT USAGE, SELECT ON SEQUENCE public.tanda_tangan_dokumen_id_seq TO role_wali_kelas, role_kepsek;
GRANT INSERT ON public.cetak_dokumen TO role_tu, role_siswa;
GRANT USAGE, SELECT ON SEQUENCE public.cetak_dokumen_id_cetak_seq TO role_tu, role_siswa;
GRANT SELECT ON public.cetak_dokumen TO role_admin;

GRANT SELECT, INSERT, UPDATE, DELETE ON public.rapor, public.detail_rapor TO app_owner;
GRANT SELECT, INSERT, UPDATE ON public.tanda_tangan_pengguna, public.tanda_tangan_dokumen TO app_owner;
GRANT SELECT, INSERT ON public.cetak_dokumen TO app_owner;
GRANT SELECT, INSERT, UPDATE ON public.urutan_dokumen TO app_owner;
GRANT SELECT ON public.pengaturan_sistem TO app_owner;
GRANT SELECT ON public.vw_nomor_urut_kelas TO app_owner;
GRANT SELECT (id_pengguna, is_aktif, nama_staf) ON public.staf TO app_owner;
GRANT SELECT, INSERT, DELETE ON public.pengguna_role TO app_owner;
GRANT SELECT ON public.jurusan, public.pekerjaan, public.ref_alasan_pengembalian,
    public.agama, public.sekolah, public.status_siswa, public.skala_predikat TO app_owner;
GRANT UPDATE (id_jurusan) ON public.jurusan TO app_owner;
GRANT UPDATE (id_pekerjaan) ON public.pekerjaan TO app_owner;
GRANT UPDATE (id_alasan) ON public.ref_alasan_pengembalian TO app_owner;
GRANT UPDATE (id_agama) ON public.agama TO app_owner;
GRANT UPDATE (id_sekolah) ON public.sekolah TO app_owner;
GRANT UPDATE (id_status_siswa) ON public.status_siswa TO app_owner;
GRANT UPDATE (id_predikat) ON public.skala_predikat TO app_owner;
GRANT UPDATE (id_status_hadir) ON public.status_kehadiran TO app_owner;
GRANT UPDATE (id_ekskul) ON public.ekstrakurikuler TO app_owner;
GRANT TRIGGER ON public.rapor, public.detail_rapor,
    public.penilaian_mapel, public.penilaian_kepribadian, public.nilai_ekskul TO app_owner;
GRANT UPDATE (id_keanggotaan) ON public.keanggotaan_kelas TO app_owner;

GRANT SELECT (
    id_rapor, id_anggota, id_keanggotaan, id_semester,
    id_periode_penilaian, nomor_urut, fase, status,
    jumlah_sakit, jumlah_izin, jumlah_alpa, jumlah_terlambat,
    catatan_wali, id_wali_kelas_snapshot, nama_wali_snapshot,
    nama_kelas_snapshot, nis_snapshot, nisn_snapshot, nama_siswa_snapshot,
    perilaku_snapshot, kerajinan_snapshot, kerapian_snapshot, kebersihan_snapshot,
    ekstrakurikuler_snapshot, prestasi_snapshot, difinalisasi_oleh,
    difinalisasi_pada, diajukan_oleh, diajukan_pada, disahkan_oleh,
    disahkan_pada, dirilis_oleh, dirilis_pada, nomor_dokumen,
    kode_verifikasi, hash_dokumen, status_rapor, draf_diperbarui_pada
) ON public.rapor TO role_wali_kelas, role_pks_kurikulum, role_tu, role_kepsek, role_siswa;
GRANT SELECT (
    id_detail_rapor, id_rapor, id_mapel, id_mata_pelajaran,
    jenis_baris, kelompok, urutan, nama_mapel_snapshot, kktp_snapshot,
    nilai_pengetahuan, nilai_tugas, deskripsi_capaian
) ON public.detail_rapor TO role_wali_kelas, role_pks_kurikulum, role_tu, role_kepsek, role_siswa;

GRANT EXECUTE ON FUNCTION public.fn_cek_kelengkapan_rapor(bigint, bigint)
    TO role_wali_kelas, role_pks_kurikulum, role_tu, role_kepsek;
GRANT EXECUTE ON FUNCTION public.fn_konten_kanonik_rapor(bigint)
    TO role_wali_kelas, role_tu, role_kepsek, role_pks_kurikulum, role_siswa;
REVOKE ALL ON FUNCTION public.fn_path_dokumen(character varying) FROM PUBLIC, role_admin, role_siswa;
GRANT EXECUTE ON FUNCTION public.fn_path_dokumen(character varying)
    TO role_tu, role_wali_kelas, role_kepsek, role_pks_kurikulum, app_owner;
REVOKE ALL ON FUNCTION public.fn_path_foto_kartu_siswa(bigint)
    FROM PUBLIC, role_admin, role_pks_kurikulum, role_pks_kesiswaan,
         role_pks_sarpras, role_guru_mapel, role_kepsek, role_wali_kelas;
GRANT EXECUTE ON FUNCTION public.fn_path_foto_kartu_siswa(bigint) TO role_siswa, role_tu;
REVOKE ALL ON FUNCTION public.fn_data_pengesahan_kartu()
    FROM PUBLIC, role_admin, role_pks_kurikulum, role_pks_kesiswaan,
         role_pks_sarpras, role_guru_mapel, role_kepsek, role_wali_kelas;
GRANT EXECUTE ON FUNCTION public.fn_data_pengesahan_kartu()
    TO role_siswa, role_tu, app_login;
REVOKE ALL ON FUNCTION public.fn_ringkasan_kartu_verifikasi(character varying)
    FROM PUBLIC, role_admin, role_pks_kurikulum, role_pks_kesiswaan,
         role_pks_sarpras, role_guru_mapel, role_kepsek, role_wali_kelas,
         role_tu, role_siswa;
GRANT EXECUTE ON FUNCTION public.fn_ringkasan_kartu_verifikasi(character varying)
    TO app_login;
REVOKE ALL ON FUNCTION public.fn_audit_pengaturan_sistem() FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE public.sp_generate_rapor(bigint, bigint)
    TO role_wali_kelas, role_pks_kurikulum;
GRANT EXECUTE ON PROCEDURE public.sp_tandai_draf_rapor_diperbarui(bigint, bigint, bigint)
    TO role_wali_kelas, role_pks_kurikulum;
GRANT EXECUTE ON PROCEDURE public.sp_finalisasi_rapor(bigint, bigint, bigint) TO role_wali_kelas;
GRANT EXECUTE ON PROCEDURE public.sp_ajukan_rapor(bigint, bigint, bigint) TO role_tu;
-- Pengecualian minimum untuk alur rapor: Kepsek mengesahkan dan mengikat hash dokumen.
-- Kedua procedure SECURITY DEFINER memeriksa identitas serta role aktif dari konteks aplikasi.
GRANT EXECUTE ON PROCEDURE public.sp_sahkan_rapor(bigint, bigint, bigint) TO role_kepsek;
GRANT EXECUTE ON FUNCTION public.fn_id_guru_pengguna(bigint)
    TO role_guru_mapel, role_wali_kelas, role_pks_kurikulum, role_pks_kesiswaan;
GRANT EXECUTE ON PROCEDURE public.sp_rilis_rapor(bigint, bigint, bigint) TO role_tu;
GRANT EXECUTE ON PROCEDURE public.sp_simpan_hash_rapor(bigint, text, bigint)
    TO role_wali_kelas, role_kepsek;
GRANT EXECUTE ON PROCEDURE public.sp_buka_kembali_rapor(bigint, bigint, text, bigint)
    TO role_pks_kurikulum;

REVOKE EXECUTE ON FUNCTION public.fn_verifikasi_dokumen(character varying),
    public.fn_verifikasi_kartu(character varying),
    public.fn_verifikasi_rapor(character varying) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_verifikasi_dokumen(character varying),
    public.fn_verifikasi_kartu(character varying),
    public.fn_verifikasi_rapor(character varying)
    TO app_login, app_owner, role_admin, role_guru_mapel, role_wali_kelas,
       role_tu, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
       role_pks_sarpras, role_siswa;

GRANT EXECUTE ON FUNCTION public.fn_hari_efektif(date)
    TO app_owner, role_guru_mapel, role_wali_kelas, role_pks_kesiswaan,
       role_pks_kurikulum, role_kepsek;
GRANT EXECUTE ON FUNCTION public.fn_rekap_kehadiran(bigint, date, date) TO app_owner;

GRANT EXECUTE ON FUNCTION public.app_user_id(),
    public.app_role_aktif(),
    public.fn_id_guru_pengguna(bigint),
    public.fn_id_siswa_pengguna(bigint),
    public.fn_kelas_perwalian_pengguna(bigint),
    public.fn_guru_memiliki_sesi(bigint, bigint),
    public.fn_wali_memiliki_sesi(bigint, bigint),
    public.fn_siswa_memiliki_sesi(bigint, bigint),
    public.fn_wali_memiliki_rapor(bigint, bigint, bigint),
    public.fn_siswa_memiliki_rapor(bigint, bigint),
    public.fn_guru_memiliki_jadwal(bigint, bigint),
    public.fn_wali_memiliki_izin(bigint, bigint, date),
    public.fn_verifikasi_dokumen(character varying),
    public.fn_verifikasi_kartu(character varying),
    public.fn_verifikasi_rapor(character varying)
    TO PUBLIC;

-- Contoh hibah kolom: berikan hanya kolom yang dipakai oleh alur masing-masing.
-- GRANT SELECT (id_siswa, nama_lengkap, nis) ON public.siswa TO role_guru_mapel;
-- GRANT UPDATE (nilai_pengetahuan, nilai_tugas, nilai_praktikum)
--     ON public.penilaian_mapel TO role_guru_mapel;
--
-- Contoh kebijakan RLS untuk pembacaan rapor milik siswa. Kebijakan aktual
-- ditetapkan oleh migration; jangan jalankan contoh ini bila kebijakan setara sudah ada.
-- CREATE POLICY contoh_rapor_milik_siswa ON public.rapor
--     FOR SELECT TO role_siswa
--     USING (
--         status_rapor = 'dirilis'
--         AND public.fn_siswa_memiliki_rapor(id_anggota, public.app_user_id())
--     );

GRANT SELECT, UPDATE ON public.kartu_pelajar TO role_tu, role_pks_kesiswaan;
GRANT SELECT ON public.kartu_pelajar TO role_siswa;
GRANT SELECT, INSERT, UPDATE ON public.kartu_pelajar TO app_owner;
GRANT USAGE, SELECT ON SEQUENCE public.kartu_pelajar_id_kartu_seq TO role_tu;
GRANT SELECT, INSERT ON public.kartu_cetak_ulang TO role_tu;
GRANT SELECT, UPDATE ON public.kartu_cetak_ulang TO role_pks_kesiswaan;
GRANT USAGE, SELECT ON SEQUENCE public.kartu_cetak_ulang_id_permintaan_seq
    TO role_tu, role_pks_kesiswaan;
GRANT SELECT ON public.pengumuman, public.pengumuman_sasaran_role, public.pengumuman_sasaran_kelas
    TO role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
       role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
GRANT INSERT, UPDATE ON public.pengumuman TO role_kepsek, role_pks_sarpras;
GRANT USAGE, SELECT ON SEQUENCE public.pengumuman_id_pengumuman_seq
    TO role_kepsek, role_pks_sarpras;
GRANT SELECT, INSERT, DELETE ON public.pengumuman_sasaran_role, public.pengumuman_sasaran_kelas
    TO role_kepsek, role_pks_sarpras;
GRANT USAGE, SELECT ON SEQUENCE public.pengumuman_sasaran_role_id_sasaran_role_seq,
    public.pengumuman_sasaran_kelas_id_sasaran_kelas_seq TO role_kepsek, role_pks_sarpras;
GRANT SELECT, UPDATE ON public.pengumuman TO app_owner;
GRANT SELECT ON public.pengumuman_sasaran_role, public.pengumuman_sasaran_kelas TO app_owner;
GRANT INSERT ON public.cetak_dokumen TO
    role_tu, role_siswa, role_kepsek, role_pks_kurikulum, role_wali_kelas;
GRANT USAGE, SELECT ON SEQUENCE public.cetak_dokumen_id_cetak_seq TO
    role_kepsek, role_pks_kurikulum, role_wali_kelas;
GRANT SELECT (id_status_siswa, kode_status) ON public.status_siswa TO app_owner;
GRANT SELECT (id_pengguna, is_aktif) ON public.pengguna TO role_admin;
GRANT SELECT (migration, batch) ON public.migrations TO role_admin;
GRANT USAGE ON SEQUENCE public.hak_akses_id_hak_akses_seq TO role_admin;
GRANT SELECT, UPDATE ON TABLE public.hak_akses TO app_owner;
GRANT SELECT ON TABLE public.hak_akses, public.role_hak_akses
    TO role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
       role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
GRANT EXECUTE ON FUNCTION public.fn_semester_aktif() TO
    role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
    role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
GRANT EXECUTE ON FUNCTION public.fn_semester_aktif() TO app_login;
GRANT SELECT (id_semester, is_aktif, tanggal_mulai, tanggal_selesai) ON TABLE public.semester TO
    role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
    role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
GRANT SELECT (id_semester, nama_semester, id_tahun_ajaran) ON TABLE public.semester TO
    role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
    role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
GRANT SELECT (id_tahun_ajaran, nama_tahun_ajaran) ON TABLE public.tahun_ajaran TO
    role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
    role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
GRANT UPDATE (is_aktif) ON TABLE public.semester TO role_pks_kurikulum;
GRANT SELECT (id_semester, is_aktif, tanggal_mulai) ON public.semester TO role_pks_sarpras;
GRANT EXECUTE ON FUNCTION public.fn_dashboard_progres_wali(bigint) TO role_wali_kelas;
GRANT EXECUTE ON FUNCTION public.fn_dashboard_progres_guru(bigint) TO role_guru_mapel;
GRANT SELECT ON public.vw_progres_nilai TO app_owner;
GRANT SELECT (id_semester, nama_semester, id_tahun_ajaran, is_aktif, tanggal_mulai)
    ON public.semester TO role_admin, role_pks_kesiswaan, role_guru_mapel;
GRANT SELECT (nama_semester, id_tahun_ajaran) ON public.semester TO role_pks_sarpras;
GRANT SELECT (id_tahun_ajaran, nama_tahun_ajaran)
    ON public.tahun_ajaran TO role_admin, role_pks_kesiswaan, role_pks_sarpras, role_guru_mapel;
GRANT SELECT (tanggal_mulai, tanggal_selesai)
    ON public.tahun_ajaran TO role_pks_sarpras;
GRANT SELECT (id_status_siswa) ON public.siswa TO role_kepsek;
GRANT SELECT ON public.vw_statistik_ppdb TO role_tu;
GRANT EXECUTE ON FUNCTION public.fn_persen_kehadiran(bigint) TO role_siswa;
GRANT SELECT (id_tingkat, nama_tingkat) ON public.tingkat TO role_kepsek;
GRANT SELECT (id_penugasan_mengajar, id_guru, id_mata_pelajaran, id_kelas, id_semester) ON public.penugasan_mengajar TO role_kepsek;
GRANT SELECT (id_mata_pelajaran, nama_mapel, punya_praktikum) ON public.mata_pelajaran TO role_kepsek;
GRANT SELECT (id_kelas, id_semester, id_guru) ON public.penugasan_wali_kelas TO role_kepsek;
GRANT SELECT (id_siswa, tanggal, id_status_hadir) ON public.detail_absensi TO role_kepsek;

GRANT SELECT, INSERT, UPDATE, DELETE ON
    public.tahun_ajaran, public.semester, public.kelas, public.penugasan_wali_kelas
    TO role_pks_kurikulum;
GRANT USAGE, SELECT ON SEQUENCE
    public.tahun_ajaran_id_tahun_ajaran_seq, public.semester_id_semester_seq,
    public.kelas_id_kelas_seq, public.penugasan_wali_kelas_id_penugasan_wali_kelas_seq
    TO role_pks_kurikulum;
GRANT SELECT ON public.tingkat, public.jurusan TO role_pks_kurikulum;
GRANT SELECT (id_pengguna, id_role, is_aktif) ON public.pengguna
    TO role_pks_kurikulum;
GRANT SELECT (id_pengguna, id_role) ON public.pengguna_role
    TO role_pks_kurikulum;
GRANT SELECT (id_role, nama_role) ON public.role TO role_pks_kurikulum;
GRANT SELECT (id_keanggotaan, id_kelas, id_semester, id_siswa, status, tanggal_mulai, tanggal_selesai),
    INSERT (id_siswa, id_kelas, id_semester, tanggal_mulai, tanggal_selesai, status),
    UPDATE (id_kelas, tanggal_mulai, tanggal_selesai, status)
    ON public.keanggotaan_kelas TO role_pks_kurikulum;
GRANT USAGE, SELECT ON SEQUENCE public.keanggotaan_kelas_id_keanggotaan_seq
    TO role_pks_kurikulum;
GRANT SELECT (id_siswa, id_status_siswa, nama_lengkap, nis, nisn) ON public.siswa
    TO role_pks_kurikulum;
GRANT UPDATE (id_status_siswa, diubah_pada) ON public.siswa TO role_pks_kurikulum;
GRANT SELECT (id_status_siswa, kode_status) ON public.status_siswa TO role_pks_kurikulum;
GRANT SELECT (id_agama, id_status_siswa, id_sekolah_asal) ON public.siswa
    TO role_admin;
GRANT SELECT (id_pekerjaan) ON public.orang_tua_wali TO role_admin;
GRANT SELECT (id_sekolah_asal, id_sekolah_tujuan) ON public.mutasi_siswa
    TO role_admin;
GRANT SELECT (id_pengaju) ON public.mutasi_siswa TO role_admin;
GRANT SELECT (id_penginput) ON public.nilai_siswa TO role_admin;
GRANT SELECT (id_penyusun) ON public.rapor TO role_admin;
GRANT SELECT (id_petugas) ON public.verifikasi_pendaftaran TO role_admin;
GRANT SELECT (id_jenis_dokumen_bukti) ON public.ref_field_data TO role_admin;
GRANT SELECT (id_mata_pelajaran, nama_mapel) ON public.mata_pelajaran
    TO role_pks_kesiswaan;
GRANT SELECT (id_keanggotaan, id_siswa, id_kelas, id_semester, status)
    ON public.keanggotaan_kelas TO role_pks_kesiswaan;
GRANT SELECT (nis) ON public.siswa TO role_pks_kesiswaan;
