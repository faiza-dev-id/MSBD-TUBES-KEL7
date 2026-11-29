<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pembersihan aman untuk 11 tabel yang tidak dipakai aplikasi.
     *
     * Urutan drop mengikuti ketergantungan foreign key:
     * detail_verifikasi -> ref_checklist_item dan role_hak_akses -> hak_akses.
     *
     * Tabel operasional aktif dan tabel inti Laravel (sessions, cache, cache_locks,
     * password_reset_tokens, personal_access_tokens, migrations) sengaja tidak disentuh.
     */
    public function up(): void
    {
        $tabel = [
            'users',
            'hak_akses',
            'role_hak_akses',
            'detail_verifikasi',
            'ref_checklist_item',
            'cetak_rapor',
            'ekspor_laporan',
            'izin_siswa',
            'jobs',
            'job_batches',
            'failed_jobs',
        ];

        // DROP memerlukan kepemilikan tabel. Gunakan koneksi owner/superuser sekali pakai
        // lewat environment variable pada perintah migrate, tanpa mengubah isi .env.
        $pengguna = (string) DB::selectOne('SELECT current_user AS nama')->nama;
        $bukanPemilik = [];

        foreach ($tabel as $nama) {
            $baris = DB::selectOne(
                "SELECT pg_get_userbyid(c.relowner) AS pemilik
                 FROM pg_class c
                 JOIN pg_namespace n ON n.oid = c.relnamespace
                 WHERE n.nspname = 'public' AND c.relname = ? AND c.relkind = 'r'",
                [$nama]
            );

            if ($baris && (string) $baris->pemilik !== $pengguna) {
                $bukanPemilik[] = $nama.' (pemilik: '.$baris->pemilik.')';
            }
        }

        if ($bukanPemilik !== []) {
            throw new RuntimeException(
                'Pembersihan hanya dapat dijalankan oleh pemilik tabel. '
                .'Jalankan php artisan migrate dengan kredensial owner/superuser. '
                .'Tabel yang belum bisa dihapus: '.implode(', ', $bukanPemilik).'.'
            );
        }

        // 1. Hapus tabel anak sebelum tabel induknya.
        Schema::dropIfExists('detail_verifikasi');
        Schema::dropIfExists('ref_checklist_item');

        Schema::dropIfExists('role_hak_akses');
        Schema::dropIfExists('hak_akses');

        // 2. Hapus tabel domain yang tidak terpakai.
        Schema::dropIfExists('cetak_rapor');
        Schema::dropIfExists('ekspor_laporan');
        Schema::dropIfExists('izin_siswa');
        Schema::dropIfExists('users');

        // 3. Hapus tabel queue Laravel yang tidak terpakai (antrean sudah sync).
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
    }

    public function down(): void
    {
        // Pembersihan ini sengaja tidak dibalik: membuat ulang tabel kosong yang sudah
        // dinyatakan tidak terpakai berisiko menimbulkan skema ganda dan data semu.
    }
};
