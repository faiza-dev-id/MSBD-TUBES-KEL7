<?php

namespace App\Http\Controllers\Kesiswaan;

use App\Http\Controllers\Controller;
use App\Support\TahunAjaranStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class PenilaianController extends Controller
{
    public function extracurriculars(): Response
    {
        $semesterId = TahunAjaranStatus::semesterAktifId();
        $semester = $semesterId
            ? DB::table('semester')->where('id_semester', $semesterId)->first(['id_semester', 'nama_semester'])
            : null;
        $activities = DB::table('ekstrakurikuler')->orderBy('nama')->get();

        return response()->view('kesiswaan.ekstrakurikuler', [
            'semester' => $semester,
            'activities' => $activities,
        ]);
    }

    public function storeExtracurricular(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120', 'unique:ekstrakurikuler,nama'],
        ]);

        DB::table('ekstrakurikuler')->insert([
            'nama' => trim($data['nama']),
            'is_aktif' => true,
        ]);

        return redirect()->route('kesiswaan.ekstrakurikuler')->with('success', 'Ekstrakurikuler berhasil ditambahkan.');
    }

    public function updateExtracurricular(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:120',
                Rule::unique('ekstrakurikuler', 'nama')->ignore($id, 'id_ekskul'),
            ],
        ]);

        $updated = DB::table('ekstrakurikuler')
            ->where('id_ekskul', $id)
            ->update(['nama' => trim($data['nama'])]);
        abort_unless($updated, 404);

        return redirect()->route('kesiswaan.ekstrakurikuler')->with('success', 'Nama ekstrakurikuler berhasil diperbarui.');
    }

    public function toggleExtracurricular(int $id): RedirectResponse
    {
        $activity = DB::table('ekstrakurikuler')->where('id_ekskul', $id)->first(['id_ekskul', 'is_aktif']);
        abort_unless($activity, 404);
        DB::table('ekstrakurikuler')
            ->where('id_ekskul', $id)
            ->update(['is_aktif' => ! $activity->is_aktif]);

        return redirect()->route('kesiswaan.ekstrakurikuler')->with('success', 'Status ekstrakurikuler berhasil diperbarui.');
    }

    public function achievements(): Response
    {
        $semesterId = TahunAjaranStatus::semesterAktifId();
        $semester = $semesterId
            ? DB::table('semester')->where('id_semester', $semesterId)->first(['id_semester', 'nama_semester'])
            : null;
        $students = $semester
            ? DB::table('keanggotaan_kelas as kk')
                ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
                ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
                ->where('kk.id_semester', $semester->id_semester)
                ->where('kk.status', 'aktif')
                ->orderBy('k.nama_kelas')
                ->orderBy('s.nama_lengkap')
                ->get(['s.id_siswa', 's.nis', 's.nisn', 's.nama_lengkap', 'k.nama_kelas'])
            : collect();
        $achievements = $semester
            ? DB::table('prestasi_siswa as p')
                ->join('siswa as s', 's.id_siswa', '=', 'p.id_siswa')
                ->leftJoin('keanggotaan_kelas as kk', function ($join) use ($semester): void {
                    $join->on('kk.id_siswa', '=', 's.id_siswa')
                        ->where('kk.id_semester', '=', $semester->id_semester)
                        ->where('kk.status', '=', 'aktif');
                })
                ->leftJoin('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
                ->where('p.id_semester', $semester->id_semester)
                ->orderBy('s.nama_lengkap')
                ->orderBy('p.jenis_kegiatan')
                ->get([
                    'p.id_prestasi',
                    'p.id_siswa',
                    'p.jenis_kegiatan',
                    'p.keterangan',
                    's.nama_lengkap',
                    's.nis',
                    's.nisn',
                    'k.nama_kelas',
                ])
            : collect();

        return response()->view('kesiswaan.prestasi', [
            'semester' => $semester,
            'students' => $students,
            'achievements' => $achievements,
        ]);
    }

    public function storeAchievement(Request $request): RedirectResponse
    {
        $semesterId = TahunAjaranStatus::semesterAktifId();
        abort_unless($semesterId, 404);
        $data = $request->validate([
            'id_siswa' => ['required', 'integer', 'min:1'],
            'jenis_kegiatan' => ['required', 'string', 'max:150'],
            'keterangan' => ['required', 'string', 'max:5000'],
        ]);
        $idKeanggotaan = DB::table('keanggotaan_kelas')
            ->where('id_siswa', $data['id_siswa'])
            ->where('id_semester', $semesterId)
            ->where('status', 'aktif')
            ->value('id_keanggotaan');
        abort_unless($idKeanggotaan !== null, 404);

        DB::table('prestasi_siswa')->insert([
            'id_siswa' => $data['id_siswa'],
            'id_semester' => $semesterId,
            'jenis_kegiatan' => trim($data['jenis_kegiatan']),
            'keterangan' => trim($data['keterangan']),
            'id_pencatat' => $request->user()->id_pengguna,
        ]);

        return redirect()->route('kesiswaan.prestasi')->with('success', 'Prestasi siswa berhasil dicatat.');
    }

    public function updateAchievement(Request $request, int $id): RedirectResponse
    {
        $semesterId = TahunAjaranStatus::semesterAktifId();
        abort_unless($semesterId, 404);
        $data = $request->validate([
            'jenis_kegiatan' => ['required', 'string', 'max:150'],
            'keterangan' => ['required', 'string', 'max:5000'],
        ]);
        $updated = DB::table('prestasi_siswa')
            ->where('id_prestasi', $id)
            ->where('id_semester', $semesterId)
            ->update([
                'jenis_kegiatan' => trim($data['jenis_kegiatan']),
                'keterangan' => trim($data['keterangan']),
            ]);
        abort_unless($updated, 404);

        return redirect()->route('kesiswaan.prestasi')->with('success', 'Prestasi siswa berhasil diperbarui.');
    }

    public function deleteAchievement(int $id): RedirectResponse
    {
        $semesterId = TahunAjaranStatus::semesterAktifId();
        abort_unless($semesterId, 404);
        $deleted = DB::table('prestasi_siswa')
            ->where('id_prestasi', $id)
            ->where('id_semester', $semesterId)
            ->delete();
        abort_unless($deleted, 404);

        return redirect()->route('kesiswaan.prestasi')->with('success', 'Prestasi siswa berhasil dihapus.');
    }
}
