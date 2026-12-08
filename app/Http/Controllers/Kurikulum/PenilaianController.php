<?php

namespace App\Http\Controllers\Kurikulum;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kurikulum\DecideGradeCorrectionRequest;
use App\Http\Requests\Kurikulum\UpdateAssessmentPeriodRequest;
use App\Support\TahunAjaranStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class PenilaianController extends Controller
{
    public function index(): Response
    {
        $semesterId = TahunAjaranStatus::semesterAktifId();
        $semester = $semesterId
            ? DB::table('semester')->where('id_semester', $semesterId)->first(['id_semester', 'nama_semester'])
            : null;

        if (! $semester) {
            return response()->view('kurikulum.penilaian', [
                'semester' => null,
                'periods' => collect(),
                'progress' => collect(),
                'corrections' => collect(),
            ]);
        }

        $periods = DB::table('periode_penilaian')
            ->where('id_semester', $semester->id_semester)
            ->whereIn('jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->orderBy('urutan')
            ->get();

        $progressPeriod = $periods->firstWhere('status', 'dibuka') ?? $periods->first();
        $progress = $progressPeriod
            ? DB::table('vw_progres_nilai')
                ->where('id_periode_penilaian', $progressPeriod->id_periode_penilaian)
                ->orderBy('nama_kelas')
                ->orderBy('nama_mapel')
                ->get()
            : collect();

        $corrections = DB::table('koreksi_nilai as kn')
            ->join('penilaian_mapel as n', 'n.id_penilaian', '=', 'kn.id_penilaian')
            ->join('penugasan_mengajar as pm', 'pm.id_penugasan_mengajar', '=', 'n.id_penugasan_mengajar')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
            ->join('kelas as k', 'k.id_kelas', '=', 'pm.id_kelas')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'n.id_keanggotaan')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->join('guru as g', 'g.id_guru', '=', 'pm.id_guru')
            ->join('periode_penilaian as pp', 'pp.id_periode_penilaian', '=', 'n.id_periode_penilaian')
            ->where('kn.status', 'menunggu')
            ->whereIn('pp.jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->where('pp.id_semester', $semester->id_semester)
            ->orderBy('kn.diajukan_pada')
            ->get([
                'kn.id_koreksi',
                'kn.alasan',
                'kn.diajukan_pada',
                'kn.nilai_lama',
                'kn.nilai_baru',
                'n.id_penilaian',
                'k.nama_kelas',
                'm.nama_mapel',
                's.nama_lengkap',
                'g.nama_guru',
                'pp.label',
            ]);

        return response()->view('kurikulum.penilaian', [
            'semester' => $semester,
            'periods' => $periods,
            'progress' => $progress,
            'corrections' => $corrections,
        ]);
    }

    public function createStandardPeriods(): RedirectResponse
    {
        $semesterId = TahunAjaranStatus::semesterAktifId();
        abort_unless($semesterId, 404);

        DB::statement('CALL public.sp_buat_periode_standar(?)', [$semesterId]);

        return redirect()->route('akademik.penilaian.index')->with('success', 'Tiga periode standar tersedia untuk semester aktif.');
    }

    public function updatePeriod(UpdateAssessmentPeriodRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $period = DB::table('periode_penilaian')
            ->where('id_periode_penilaian', $data['id_periode_penilaian'])
            ->whereIn('jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->first(['id_periode_penilaian', 'id_semester', 'jenis']);
        abort_unless($period, 404);

        if (TahunAjaranStatus::semesterAktifId() !== (int) $period->id_semester) {
            throw ValidationException::withMessages([
                'id_periode_penilaian' => 'Periode hanya dapat diubah pada semester aktif.',
            ]);
        }

        DB::table('periode_penilaian')
            ->where('id_periode_penilaian', $period->id_periode_penilaian)
            ->update([
                'judul_rapor' => $data['judul_rapor'],
                'templat' => $period->jenis === 'uas' ? 'lengkap' : 'ringkas',
                'status' => $data['status'],
                'tanggal_mulai_input' => $data['tanggal_mulai_input'] ?? null,
                'tanggal_akhir_input' => $data['tanggal_akhir_input'] ?? null,
                'tanggal_cutoff' => $data['tanggal_cutoff'] ?? null,
                'tanggal_rapor' => $data['tanggal_rapor'] ?? null,
            ]);

        return redirect()->route('akademik.penilaian.index')->with('success', 'Pengaturan periode penilaian berhasil disimpan.');
    }

    public function decideCorrection(DecideGradeCorrectionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $userId = (int) $request->user()->id_pengguna;

        DB::transaction(function () use ($data, $userId): void {
            $correction = DB::table('koreksi_nilai')
                ->where('id_koreksi', $data['id_koreksi'])
                ->lockForUpdate()
                ->first(['id_koreksi', 'status']);

            abort_unless($correction && $correction->status === 'menunggu', 404);

            DB::table('koreksi_nilai')
                ->where('id_koreksi', $correction->id_koreksi)
                ->update([
                    'status' => $data['keputusan'],
                    'id_pemutus' => $userId,
                    'catatan_pemutus' => $data['catatan_pemutus'] ?? null,
                    'diputuskan_pada' => now(),
                ]);

            if ($data['keputusan'] === 'disetujui') {
                DB::select('SELECT public.sp_terapkan_koreksi_nilai(?, ?)', [
                    $correction->id_koreksi,
                    $userId,
                ]);
            }
        });

        return redirect()->route('akademik.penilaian.index')->with('success', 'Keputusan koreksi berhasil disimpan.');
    }
}
