<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAbsensiCorrectionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AbsensiCorrectionController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $cutoff = today()->subDays((int) config('absensi.batas_edit_hari', 7))->toDateString();
        $query = DB::table('detail_absensi as da')
            ->join('sesi_absensi as sa', 'sa.id_sesi', '=', 'da.id_sesi')
            ->join('status_kehadiran as sh', 'sh.id_status_hadir', '=', 'da.id_status_hadir')
            ->join('siswa as s', 's.id_siswa', '=', 'da.id_siswa')
            ->join('jadwal_pelajaran as j', 'j.id_jadwal', '=', 'sa.id_jadwal')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
            ->where('sa.tanggal', '<', $cutoff);

        if (isset($filters['tanggal'])) {
            $query->where('sa.tanggal', $filters['tanggal']);
        }

        $rows = $query
            ->orderByDesc('sa.tanggal')
            ->orderBy('j.jam_ke')
            ->orderBy('s.nama_lengkap')
            ->limit(200)
            ->get([
                'da.id_detail_absensi', 'da.id_siswa', 'da.waktu_tiba', 'da.keterangan',
                'sa.tanggal', 'sh.kode', 's.nama_lengkap', 'j.jam_ke',
                'm.nama_mapel', 'sa.id_kelas',
            ]);
        $statusLabels = DB::table('status_kehadiran')->orderBy('id_status_hadir')->get(['kode', 'nama_status']);

        return response()->view('absensi.koreksi', compact('rows', 'statusLabels', 'filters', 'cutoff'));
    }

    public function store(SaveAbsensiCorrectionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($data['status'] === 'T' && empty($data['waktu_tiba'])) {
            throw ValidationException::withMessages([
                'waktu_tiba' => 'Waktu tiba wajib diisi untuk status terlambat.',
            ]);
        }

        $role = $request->attributes->get('role_aktif');
        if ($role === 'pks_kesiswaan') {
            DB::select(
                'SELECT public.sp_koreksi_absensi(?, ?, ?::time, ?)',
                [
                    $data['id_detail_absensi'],
                    $data['status'],
                    $data['status'] === 'T' ? $data['waktu_tiba'] : null,
                    trim($data['keterangan']),
                ]
            );
        } else {
            $detail = DB::table('detail_absensi')
                ->where('id_detail_absensi', $data['id_detail_absensi'])
                ->where('tanggal', $data['tanggal'])
                ->first(['id_sesi', 'id_siswa']);

            abort_unless($detail, 404);

            DB::select(
                'SELECT public.sp_simpan_detail_absensi(?, ?, ?, ?::time, ?)',
                [
                    $detail->id_sesi,
                    $detail->id_siswa,
                    $data['status'],
                    $data['status'] === 'T' ? ($data['waktu_tiba'] ?? null) : null,
                    trim($data['keterangan']),
                ]
            );
        }

        return redirect()
            ->route('absensi.koreksi', ['tanggal' => $data['tanggal']])
            ->with('success', 'Koreksi absensi berhasil disimpan dan dicatat pada audit.');
    }
}
