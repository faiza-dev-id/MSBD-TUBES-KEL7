<?php

namespace App\Http\Controllers;

use App\Services\LeggerService;
use App\Support\KelasOperasional;
use App\Support\TahunAjaranStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class LeggerController extends Controller
{
    public function index(Request $request, LeggerService $service)
    {
        $role = (string) session('role_aktif', session('role', ''));
        $arsip = $request->boolean('arsip');
        $periodQuery = DB::table('periode_penilaian as pp')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'sm.id_tahun_ajaran')
            ->whereIn('pp.jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->orderByDesc('sm.tanggal_mulai')
            ->orderBy('pp.urutan');
        TahunAjaranStatus::batasiQuery(
            $periodQuery,
            'ta',
            $arsip ? TahunAjaranStatus::SELESAI : TahunAjaranStatus::BERJALAN,
        );
        $periods = $periodQuery->get([
            'pp.id_periode_penilaian',
            'pp.judul_rapor',
            'pp.id_semester',
            'sm.nama_semester',
            'ta.nama_tahun_ajaran',
        ]);

        $periodId = $request->integer('id_periode') ?: (int) ($periods->first()->id_periode_penilaian ?? 0);
        $period = $periods->firstWhere('id_periode_penilaian', $periodId);
        $periodId = (int) ($period->id_periode_penilaian ?? 0);
        $classesQuery = $period
            ? DB::table('kelas as k')
                ->join('keanggotaan_kelas as kk', 'kk.id_kelas', '=', 'k.id_kelas')
                ->where('kk.id_semester', $period->id_semester)
                ->when($role === 'wali_kelas', function ($query) use ($period): void {
                    $query->whereExists(function ($subquery) use ($period): void {
                        $subquery->selectRaw('1')
                            ->from('penugasan_wali_kelas as pw')
                            ->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
                            ->whereColumn('pw.id_kelas', 'k.id_kelas')
                            ->where('pw.id_semester', $period->id_semester)
                            ->where('g.id_pengguna', (int) session('id_pengguna'))
                            ->where('g.is_aktif', true);
                    });
                })
                ->distinct()
                ->orderBy('k.nama_kelas')
            : null;
        if ($classesQuery) {
            KelasOperasional::batasi($classesQuery, 'k');
        }
        $classes = $classesQuery?->get(['k.id_kelas', 'k.nama_kelas']) ?? collect();
        $classId = $role === 'wali_kelas'
            ? (int) ($classes->first()->id_kelas ?? 0)
            : $request->integer('id_kelas', (int) ($classes->first()->id_kelas ?? 0));
        $subjectId = $request->integer('id_mapel') ?: null;

        $data = $classId > 0 && $periodId > 0
            ? $service->data($classId, $periodId, $subjectId)
            : null;
        $availableSubjects = $data['available_subjects'] ?? [];
        $selectedSubject = $data['selected_subject'] ?? null;

        return view('legger.index', compact(
            'classes',
            'periods',
            'classId',
            'periodId',
            'data',
            'role',
            'availableSubjects',
            'subjectId',
            'selectedSubject',
            'arsip',
        ));
    }

    public function pdf(Request $request, LeggerService $service): Response
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
            'id_periode' => ['required', 'integer', 'exists:periode_penilaian,id_periode_penilaian'],
            'id_mapel' => ['nullable', 'integer', 'min:1'],
        ]);

        return $service->pdf(
            (int) $data['id_kelas'],
            (int) $data['id_periode'],
            $request,
            isset($data['id_mapel']) ? (int) $data['id_mapel'] : null,
        );
    }

    public function xlsx(Request $request, LeggerService $service): Response
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
            'id_periode' => ['required', 'integer', 'exists:periode_penilaian,id_periode_penilaian'],
            'id_mapel' => ['nullable', 'integer', 'min:1'],
        ]);

        return $service->xlsx(
            (int) $data['id_kelas'],
            (int) $data['id_periode'],
            $request,
            isset($data['id_mapel']) ? (int) $data['id_mapel'] : null,
        );
    }
}
