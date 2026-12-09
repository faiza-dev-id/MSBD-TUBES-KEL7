<?php

namespace App\Http\Controllers;

use App\Support\TahunAjaranStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SarprasController extends Controller
{
    public function kondisiKelas(Request $request): View
    {
        $filters = $request->validate([
            'kelas' => ['nullable', 'integer', 'min:1'],
        ]);

        $kelasAktifQuery = DB::table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->where('k.is_aktif', true);
        TahunAjaranStatus::batasiQuery($kelasAktifQuery, 'ta', TahunAjaranStatus::BERJALAN);
        $kelasAktif = $kelasAktifQuery
            ->orderBy('ta.nama_tahun_ajaran')
            ->orderBy('k.nama_kelas')
            ->get([
                'k.id_kelas',
                'k.nama_kelas',
                'k.kapasitas',
                'k.kondisi_ruang',
                'k.keterangan_kondisi',
                'ta.nama_tahun_ajaran',
            ]);
        $filterKelas = isset($filters['kelas']) ? (int) $filters['kelas'] : null;

        return view('sarpras.kondisi-kelas', [
            'kelasAktif' => $kelasAktif,
            'kelasTampil' => $filterKelas === null
                ? $kelasAktif
                : $kelasAktif->where('id_kelas', $filterKelas)->values(),
            'filterKelas' => $filterKelas,
        ]);
    }

    public function updateClassCondition(Request $request, int $idKelas): RedirectResponse
    {
        $data = $request->validate([
            'kapasitas' => ['required', 'integer', 'min:1', 'max:100'],
            'kondisi_ruang' => [
                'required',
                Rule::in(['baik', 'kerusakan', 'penambahan_fasilitas', 'perbaikan', 'kebersihan']),
            ],
            'keterangan_kondisi' => ['nullable', 'string', 'max:2000'],
        ]);
        $filterKelas = $request->validate([
            'kelas' => ['nullable', 'integer', 'min:1'],
        ])['kelas'] ?? null;

        if ($data['kondisi_ruang'] !== 'baik' && blank($data['keterangan_kondisi'] ?? null)) {
            throw ValidationException::withMessages([
                'keterangan_kondisi' => 'Keterangan wajib diisi untuk kondisi selain normal / baik.',
            ]);
        }

        $kelasAktifQuery = DB::table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->where('k.id_kelas', $idKelas)
            ->where('k.is_aktif', true);
        TahunAjaranStatus::batasiQuery($kelasAktifQuery, 'ta', TahunAjaranStatus::BERJALAN);
        $kelasAktifQuery->select('k.id_kelas');

        abort_unless($kelasAktifQuery->exists(), 404);

        DB::table('kelas')
            ->where('id_kelas', $idKelas)
            ->update($data);

        return redirect()
            ->route('sarpras.kondisi-kelas', array_filter(['kelas' => $filterKelas]))
            ->with('success', 'Kondisi dan kapasitas kelas berhasil disimpan.');
    }
}
