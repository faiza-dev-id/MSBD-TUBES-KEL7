<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Support\KelasOperasional;
use App\Support\TahunAjaranStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NamaCetakKelasController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'arsip' => ['sometimes', 'boolean'],
        ]);
        $arsip = (bool) ($filters['arsip'] ?? false);
        $statusTahun = $arsip ? TahunAjaranStatus::SELESAI : TahunAjaranStatus::BERJALAN;
        $tahunAjaran = TahunAjaranStatus::batasiQuery(
            DB::table('tahun_ajaran')->select('id_tahun_ajaran'),
            'tahun_ajaran',
            $statusTahun,
        );
        $kelas = DB::table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->whereIn('k.id_tahun_ajaran', $tahunAjaran);
        KelasOperasional::batasi($kelas, 'k');
        $kelas = $kelas->orderBy('ta.nama_tahun_ajaran')
            ->orderBy('k.nama_kelas')
            ->get([
                'k.id_kelas',
                'k.nama_kelas',
                'k.nama_cetak',
                'ta.nama_tahun_ajaran',
            ]);

        return view('tu.kelas-nama-cetak', compact('arsip', 'kelas'));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'nama_cetak' => ['nullable', 'string', 'max:80'],
            'arsip' => ['sometimes', 'boolean'],
        ]);
        $arsip = (bool) ($data['arsip'] ?? false);
        $statusTahun = $arsip ? TahunAjaranStatus::SELESAI : TahunAjaranStatus::BERJALAN;
        $tahunAjaran = TahunAjaranStatus::batasiQuery(
            DB::table('tahun_ajaran')->select('id_tahun_ajaran'),
            'tahun_ajaran',
            $statusTahun,
        );

        $disimpan = DB::transaction(function () use ($id, $data, $tahunAjaran): bool {
            $kelasQuery = DB::table('kelas as k')
                ->where('k.id_kelas', $id)
                ->whereIn('k.id_tahun_ajaran', $tahunAjaran);
            KelasOperasional::batasi($kelasQuery, 'k');
            $kelas = $kelasQuery->lockForUpdate()->first(['k.id_kelas', 'k.nama_kelas']);

            if (! $kelas) {
                return false;
            }

            DB::table('kelas')
                ->where('id_kelas', $id)
                ->update([
                    'nama_cetak' => filled($data['nama_cetak'] ?? null)
                        ? trim((string) $data['nama_cetak'])
                        : $kelas->nama_kelas,
                ]);

            return true;
        });

        if (! $disimpan) {
            throw ValidationException::withMessages([
                'nama_cetak' => 'Kelas tidak ditemukan pada daftar tahun ajaran yang dipilih.',
            ]);
        }

        return redirect()
            ->route('tu.kelas-nama-cetak', ['arsip' => $arsip ? 1 : 0])
            ->with('success', 'Nama cetak kelas berhasil diperbarui.');
    }
}
