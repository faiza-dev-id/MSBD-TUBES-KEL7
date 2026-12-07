<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tahun_ajaran')
            ->where('nama_tahun_ajaran', '<>', '2026/2027')
            ->update(['is_aktif' => false]);
        DB::table('semester')->update(['is_aktif' => false]);

        $tahunAktif = DB::table('tahun_ajaran')
            ->where('nama_tahun_ajaran', '2026/2027')
            ->first(['id_tahun_ajaran']);

        if ($tahunAktif === null) {
            $idTahunAktif = DB::table('tahun_ajaran')->insertGetId([
                'nama_tahun_ajaran' => '2026/2027',
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '2027-06-30',
                'is_aktif' => true,
            ], 'id_tahun_ajaran');
        } else {
            $idTahunAktif = (int) $tahunAktif->id_tahun_ajaran;
            DB::table('tahun_ajaran')
                ->where('id_tahun_ajaran', $idTahunAktif)
                ->update([
                    'tanggal_mulai' => '2026-07-01',
                    'tanggal_selesai' => '2027-06-30',
                    'is_aktif' => true,
                ]);
        }

        $tahunBerikutnya = DB::table('tahun_ajaran')
            ->where('nama_tahun_ajaran', '2027/2028')
            ->first(['id_tahun_ajaran']);

        if ($tahunBerikutnya === null) {
            $idTahunBerikutnya = DB::table('tahun_ajaran')->insertGetId([
                'nama_tahun_ajaran' => '2027/2028',
                'tanggal_mulai' => '2027-07-01',
                'tanggal_selesai' => '2028-06-30',
                'is_aktif' => false,
            ], 'id_tahun_ajaran');
        } else {
            $idTahunBerikutnya = (int) $tahunBerikutnya->id_tahun_ajaran;
            DB::table('tahun_ajaran')
                ->where('id_tahun_ajaran', $idTahunBerikutnya)
                ->update([
                    'tanggal_mulai' => '2027-07-01',
                    'tanggal_selesai' => '2028-06-30',
                    'is_aktif' => false,
                ]);
        }

        $this->simpanSemester($idTahunAktif, 'Ganjil', '2026-07-01', '2026-12-31', true);
        $idGenapAktif = $this->simpanSemester($idTahunAktif, 'Genap', '2027-01-01', '2027-06-30', false);
        $this->simpanSemester($idTahunBerikutnya, 'Ganjil', '2027-07-01', '2027-12-31', false);
        $this->simpanSemester($idTahunBerikutnya, 'Genap', '2028-01-01', '2028-06-30', false);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CALL public.sp_buat_periode_standar(?)', [$idGenapAktif]);
        }
    }

    public function down(): void
    {
        // Keep academic records intact; reverting these dates could invalidate semester-linked data.
    }

    private function simpanSemester(int $idTahunAjaran, string $nama, string $mulai, string $selesai, bool $aktif): int
    {
        $semester = DB::table('semester')
            ->where('id_tahun_ajaran', $idTahunAjaran)
            ->where('nama_semester', $nama)
            ->first(['id_semester']);

        $data = [
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'is_aktif' => $aktif,
        ];

        if ($semester === null) {
            return (int) DB::table('semester')->insertGetId(
                $data + ['id_tahun_ajaran' => $idTahunAjaran, 'nama_semester' => $nama],
                'id_semester',
            );
        }

        DB::table('semester')
            ->where('id_semester', $semester->id_semester)
            ->update($data);

        return (int) $semester->id_semester;
    }
};
