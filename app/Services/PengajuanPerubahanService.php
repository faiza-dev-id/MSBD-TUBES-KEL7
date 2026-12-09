<?php

namespace App\Services;

use App\Models\PengajuanPerubahan;
use App\Support\TahunAjaranStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengajuanPerubahanService
{
    public function waliKelasMenanganiSiswa(int $idPengguna, int $idSiswa): bool
    {
        $semesterId = TahunAjaranStatus::semesterAktifId();

        if ($semesterId === null) {
            return false;
        }

        $idGuru = DB::table('guru')
            ->where('id_pengguna', $idPengguna)
            ->where('is_aktif', true)
            ->value('id_guru');

        if (! $idGuru) {
            return false;
        }

        return DB::table('penugasan_wali_kelas as pw')
            ->join('keanggotaan_kelas as kk', function ($join) use ($semesterId) {
                $join->on('kk.id_kelas', '=', 'pw.id_kelas')
                    ->where('kk.id_semester', '=', $semesterId)
                    ->where('kk.status', '=', 'aktif');
            })
            ->where('pw.id_guru', $idGuru)
            ->where('pw.id_semester', $semesterId)
            ->where('kk.id_siswa', $idSiswa)
            ->exists();
    }

    public function ajukan(int $idSiswa, int $idPeriode, string $alasan, array $detail): PengajuanPerubahan
    {
        if (count($detail) === 0) {
            throw ValidationException::withMessages([
                'detail' => 'Minimal satu detail perubahan harus dikirim.',
            ]);
        }

        return DB::transaction(function () use ($idSiswa, $idPeriode, $alasan, $detail) {
            if (DB::connection()->getDriverName() === 'pgsql') {
                $pengajuan = DB::selectOne(
                    'SELECT app_owner.fn_buat_pengajuan_perubahan(?, ?, ?) AS id_pengajuan',
                    [$idSiswa, $idPeriode, $alasan]
                );

                $p = PengajuanPerubahan::query()->findOrFail((int) $pengajuan->id_pengajuan);
            } else {
                $p = PengajuanPerubahan::create([
                    'id_siswa' => $idSiswa,
                    'id_periode_update' => $idPeriode,
                    'alasan' => $alasan,
                    'status_pengajuan' => 'menunggu',
                    'tgl_pengajuan' => now(),
                ]);
            }

            foreach ($detail as $d) {
                $nama = trim((string) ($d['nama_field'] ?? ''));

                $ref = DB::table('ref_field_data')
                    ->where('nama_kolom', $nama)
                    ->first(['nama_kolom', 'boleh_diubah_siswa']);

                if (! $ref) {
                    $ref = DB::table('ref_field_data')
                        ->whereRaw('lower(label_field) = ?', [mb_strtolower($nama)])
                        ->orderBy('id_field')
                        ->first(['nama_kolom', 'boleh_diubah_siswa']);
                }

                if (! $ref || ! $ref->boleh_diubah_siswa) {
                    throw ValidationException::withMessages(['detail' => 'Field tidak diizinkan']);
                }

                $p->detail()->create([
                    'nama_field' => $ref->nama_kolom,
                    'nilai_lama' => $d['nilai_lama'] ?? null,
                    'nilai_baru' => $d['nilai_baru'] ?? null,
                    'bukti_path' => $d['bukti_path'] ?? null,
                ]);
            }

            return $p->load('detail:id_detail_pengajuan,id_pengajuan,nama_field,nilai_lama,nilai_baru');
        }, 3);
    }

    public function putuskan(int $id, int $petugas, string $keputusan, ?string $catatan = null): void
    {
        if (! in_array($keputusan, ['disetujui', 'ditolak'], true)) {
            throw ValidationException::withMessages(['status' => 'Keputusan tidak valid']);
        }

        DB::transaction(function () use ($id, $petugas, $keputusan, $catatan) {
            $p = PengajuanPerubahan::query()->lockForUpdate()->findOrFail($id);

            $peranPetugas = DB::table('pengguna as p')
                ->join('role as r', 'r.id_role', '=', 'p.id_role')
                ->where('p.id_pengguna', $petugas)
                ->value('r.nama_role');

            if (! in_array($peranPetugas, ['tu', 'wali_kelas'], true)) {
                throw ValidationException::withMessages([
                    'pengajuan' => 'Akun ini tidak memiliki peran untuk memproses pengajuan.',
                ]);
            }

            if ($peranPetugas === 'wali_kelas' && ! $this->waliKelasMenanganiSiswa($petugas, (int) $p->id_siswa)) {
                throw ValidationException::withMessages([
                    'pengajuan' => 'Wali kelas hanya dapat memproses pengajuan siswa di kelas yang diampu pada semester aktif.',
                ]);
            }

            if ($p->status_pengajuan !== 'menunggu') {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses']);
            }

            if ($keputusan === 'disetujui') {
                DB::statement('CALL sp_setujui_pengajuan(?, ?, ?)', [$id, $petugas, $catatan]);

                return;
            }

            $p->update([
                'status_pengajuan' => $keputusan,
                'id_pemeriksa' => $petugas,
                'catatan_pemeriksa' => $catatan,
                'diputuskan_pada' => now(),
            ]);
        }, 3);
    }
}
