<?php

namespace App\Http\Controllers;

use App\Services\RaporLifecycleService;
use App\Services\RaporPdfService;
use App\Support\FaseRapor;
use App\Support\KelasOperasional;
use App\Support\TahunAjaranStatus;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class RaporLifecycleController extends Controller
{
    public function index(Request $request)
    {
        $role = (string) session('role_aktif', session('role', ''));
        $arsip = $request->boolean('arsip');
        $periodQuery = DB::table('periode_penilaian as pp')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'sm.id_tahun_ajaran')
            ->whereIn('pp.jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->orderBy('sm.tanggal_mulai', 'desc')
            ->orderBy('pp.urutan');
        TahunAjaranStatus::batasiQuery(
            $periodQuery,
            'ta',
            $arsip ? TahunAjaranStatus::SELESAI : TahunAjaranStatus::BERJALAN,
        );
        $periods = $periodQuery->get([
            'pp.id_periode_penilaian',
            'pp.judul_rapor',
            'pp.templat',
            'pp.jenis',
            'pp.status',
            'pp.id_semester',
            'sm.nama_semester',
            'sm.id_tahun_ajaran',
            'sm.is_aktif',
        ]);

        $requestedPeriodId = $request->integer('id_periode');
        $selectedPeriod = $requestedPeriodId > 0
            ? $periods->firstWhere('id_periode_penilaian', $requestedPeriodId)
            : ($periods->firstWhere('is_aktif', true) ?? $periods->first());
        $periodId = $selectedPeriod ? (int) $selectedPeriod->id_periode_penilaian : 0;
        $requestedClassId = $request->integer('id_kelas');
        $selectionError = $requestedPeriodId > 0 && ! $selectedPeriod
            ? 'Periode rapor tidak ditemukan.'
            : null;

        $classesQuery = DB::table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->when($selectedPeriod, function ($query) use ($selectedPeriod): void {
                $query->where('k.id_tahun_ajaran', $selectedPeriod->id_tahun_ajaran);
            })
            ->when($role === 'wali_kelas', function ($query) use ($selectedPeriod): void {
                $query->join('penugasan_wali_kelas as pw', 'pw.id_kelas', '=', 'k.id_kelas')
                    ->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
                    ->where('g.id_pengguna', (int) session('id_pengguna'))
                    ->where('g.is_aktif', true);

                if ($selectedPeriod) {
                    $query->where('pw.id_semester', $selectedPeriod->id_semester);
                }
            })
            ->orderBy('ta.tanggal_mulai', 'desc')
            ->orderBy('k.nama_kelas')
            ->distinct();
        KelasOperasional::batasi($classesQuery, 'k');
        $classes = $classesQuery->get(['k.id_kelas', 'k.nama_kelas', 'ta.nama_tahun_ajaran', 'ta.tanggal_mulai']);

        $classId = $requestedClassId;
        if ($classId > 0 && $selectedPeriod && ! $classes->contains(
            static fn ($class): bool => (int) $class->id_kelas === $classId
        )) {
            $selectionError = 'Kelas tidak tersedia pada tahun ajaran periode yang dipilih. Pilih kelas yang sesuai dengan periode rapor.';
            $classId = 0;
        }

        $reports = collect();
        $approvalClasses = collect();
        $completeStudents = 0;
        $subjectCount = 0;
        $teachersPending = collect();
        $lastDraftUpdatedAt = null;
        $draftNeedsUpdate = false;

        if ($classId > 0 && $periodId > 0 && $selectedPeriod) {
            $reports = DB::table('keanggotaan_kelas as kk')
                ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
                ->leftJoin('rapor as r', function ($join) use ($periodId): void {
                    $join->on('r.id_keanggotaan', '=', 'kk.id_keanggotaan')
                        ->where('r.id_periode_penilaian', '=', $periodId);
                })
                ->where('kk.id_kelas', $classId)
                ->where('kk.id_semester', $selectedPeriod->id_semester)
                ->where('kk.status', 'aktif')
                ->orderBy('s.nama_lengkap')
                ->get([
                    'kk.id_keanggotaan',
                    's.id_siswa',
                    's.nama_lengkap',
                    'r.id_rapor',
                    'r.status',
                    'r.nomor_dokumen',
                    'r.nama_siswa_snapshot',
                    'r.draf_diperbarui_pada',
                ]);

            if ($role === 'wali_kelas') {
                $subjectRows = DB::table('kelas_mapel as cm')
                    ->join('mata_pelajaran as mp', 'mp.id_mata_pelajaran', '=', 'cm.id_mata_pelajaran')
                    ->where('cm.id_kelas', $classId)
                    ->orderBy('mp.urutan_tampil')
                    ->orderBy('mp.nama_mapel')
                    ->get(['mp.id_mata_pelajaran', 'mp.nama_mapel', 'mp.punya_praktikum']);
                $subjectCount = $subjectRows->count();

                $missingByStudent = $this->missingReportItems(
                    $classId,
                    $periodId,
                    (int) $selectedPeriod->id_semester,
                    $reports,
                    $subjectRows,
                    $selectedPeriod
                );

                foreach ($reports as $report) {
                    $missingItems = $missingByStudent[(int) $report->id_siswa] ?? [];
                    $missingSubjects = [];

                    foreach ($subjectRows as $subject) {
                        $item = 'Nilai '.$subject->nama_mapel.' belum lengkap';
                        if (in_array($item, $missingItems, true)) {
                            $missingSubjects[] = [
                                'id' => (int) $subject->id_mata_pelajaran,
                                'nama' => (string) $subject->nama_mapel,
                            ];
                        }
                    }

                    $report->missing_subjects = $missingSubjects;
                    $report->personality_missing = in_array('Kepribadian belum lengkap', $missingItems, true);
                    $report->subjects_filled = max(0, $subjectCount - count($missingSubjects));
                    $report->subjects_total = $subjectCount;
                    $report->is_complete = $missingItems === [];
                    $report->completeness_tone = $report->is_complete
                        ? 'green'
                        : ($report->subjects_filled === 0 || $report->subjects_filled < $subjectCount / 2 ? 'red' : 'yellow');
                }

                $completeStudents = $reports->where('is_complete', true)->count();
                $lastDraftUpdatedAt = $reports
                    ->pluck('draf_diperbarui_pada')
                    ->filter()
                    ->map(fn ($value) => Carbon::parse($value))
                    ->sortDesc()
                    ->first();

                $draftNeedsUpdate = $this->draftHasNewAssessmentData(
                    $classId,
                    $periodId,
                    $reports
                );

                if (DB::getDriverName() === 'pgsql') {
                    $teachersPending = collect(DB::select(
                        'SELECT nama_mapel, nama_guru, terisi, jumlah_siswa
                         FROM public.fn_dashboard_progres_wali(?)
                         WHERE id_kelas = ?
                           AND id_periode_penilaian = ?
                           AND terisi < jumlah_siswa
                         ORDER BY nama_mapel, nama_guru',
                        [(int) session('id_pengguna'), $classId, $periodId]
                    ));
                }
            }
        }

        if ($role === 'kepsek' && $selectedPeriod) {
            $approvalClasses = $this->kelasDenganRaporDiajukan($periodId);
        }

        $selectedClass = $classes->firstWhere('id_kelas', $classId);
        $fase = $selectedPeriod && $selectedClass
            ? FaseRapor::label($selectedClass->nama_kelas, $selectedPeriod->nama_semester)
            : null;

        return view('rapor.workflow', [
            'role' => $role,
            'classes' => $classes,
            'periods' => $periods,
            'reports' => $reports,
            'approvalClasses' => $approvalClasses,
            'completeStudents' => $completeStudents,
            'subjectCount' => $subjectCount,
            'teachersPending' => $teachersPending,
            'lastDraftUpdatedAt' => $lastDraftUpdatedAt,
            'draftNeedsUpdate' => $draftNeedsUpdate,
            'selectedClass' => $classId,
            'selectedPeriod' => $periodId,
            'fase' => $fase,
            'selectionError' => $selectionError,
            'approvalResults' => session('approval_results', []),
            'arsip' => $arsip,
        ]);
    }

    public function generate(Request $request, RaporLifecycleService $service)
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'min:1'],
            'id_periode' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $service->generate(
                (int) $data['id_kelas'],
                (int) $data['id_periode'],
                (int) session('id_pengguna')
            );
        } catch (RuntimeException|QueryException $exception) {
            return $this->workflowError($exception);
        }

        return $this->backToWorkflow($request)->with('success', 'Draf rapor berhasil dibuat atau diperbarui.');
    }

    public function finalize(Request $request, RaporLifecycleService $service)
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'min:1'],
            'id_periode' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $count = $service->finalize(
                (int) $data['id_kelas'],
                (int) $data['id_periode'],
                (int) session('id_pengguna')
            );
        } catch (RuntimeException|QueryException $exception) {
            return $this->workflowError($exception);
        }

        return $this->backToWorkflow($request)->with('success', "{$count} rapor berhasil difinalisasi.");
    }

    public function submit(Request $request, RaporLifecycleService $service)
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'min:1'],
            'id_periode' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $service->submit(
                (int) $data['id_kelas'],
                (int) $data['id_periode'],
                (int) session('id_pengguna')
            );
        } catch (RuntimeException|QueryException $exception) {
            return $this->workflowError($exception);
        }

        return $this->backToWorkflow($request)->with('success', 'Rapor final berhasil diajukan ke Kepala Sekolah.');
    }

    public function approve(Request $request, RaporLifecycleService $service)
    {
        $rules = [
            'id_periode' => ['required', 'integer', 'min:1'],
            'sahkan_semua' => ['sometimes', 'boolean'],
        ];

        if (! $request->boolean('sahkan_semua')) {
            $rules['id_kelas'] = ['required', 'array', 'min:1'];
            $rules['id_kelas.*'] = ['required', 'integer', 'min:1', 'distinct'];
        }

        $data = $request->validate($rules);

        $classIds = $request->boolean('sahkan_semua')
            ? $this->kelasDenganRaporDiajukan((int) $data['id_periode'])->pluck('id_kelas')->all()
            : $data['id_kelas'];

        if ($classIds === []) {
            return $this->backToWorkflow($request)->withErrors([
                'rapor' => 'Tidak ada kelas dengan rapor yang menunggu pengesahan pada periode ini.',
            ]);
        }

        try {
            $batchResults = $service->approveBatch(
                array_map('intval', $classIds),
                (int) $data['id_periode'],
                (int) session('id_pengguna')
            );
        } catch (Throwable $exception) {
            report($exception);
            $batchResults = array_map(
                static fn ($classId): array => [
                    'class_id' => (int) $classId,
                    'success' => false,
                    'count' => 0,
                    'exception' => $exception,
                ],
                $classIds
            );
        }

        $results = [];
        foreach ($batchResults as $batchResult) {
            $exception = $batchResult['exception'] ?? null;
            if ($exception instanceof Throwable) {
                report($exception);
            }

            $results[] = [
                'class_id' => $batchResult['class_id'],
                'success' => $batchResult['success'],
                'message' => $batchResult['success']
                    ? "{$batchResult['count']} rapor disahkan."
                    : ($exception instanceof Throwable
                        ? $this->exceptionMessage($exception)
                        : 'Pengesahan kelas gagal.'),
            ];
        }

        return $this->backToWorkflow($request)->with('approval_results', $results);
    }

    public function release(Request $request, RaporLifecycleService $service)
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'min:1'],
            'id_periode' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $service->release(
                (int) $data['id_kelas'],
                (int) $data['id_periode'],
                (int) session('id_pengguna')
            );
        } catch (RuntimeException|QueryException $exception) {
            return $this->workflowError($exception);
        }

        return $this->backToWorkflow($request)->with('success', 'Rapor yang disahkan berhasil dirilis kepada siswa.');
    }

    public function reopen(Request $request, RaporLifecycleService $service)
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'min:1'],
            'id_periode' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $service->reopen(
                (int) $data['id_kelas'],
                (int) $data['id_periode'],
                $data['alasan'],
                (int) session('id_pengguna')
            );
        } catch (RuntimeException|QueryException $exception) {
            return $this->workflowError($exception);
        }

        return $this->backToWorkflow($request)->with('success', 'Rapor dibuka kembali dan tanda tangan dokumen dibatalkan.');
    }

    public function pdf(int $idRapor, Request $request, RaporPdfService $service)
    {
        return $service->response($idRapor, $request);
    }

    public function verify(string $kode, RaporLifecycleService $service)
    {
        abort_unless(preg_match('/^[a-f0-9]{32}$/', $kode) === 1, 404);

        $result = $service->verifyDocument($kode);

        return view('rapor.verifikasi', [
            'status' => $result['status'],
            'jenisDokumen' => $result['jenis'],
            'kartu' => $result['kartu'] ?? null,
        ]);
    }

    private function workflowError(RuntimeException|QueryException $exception)
    {
        report($exception);

        return back()->withErrors(['rapor' => $this->exceptionMessage($exception)]);
    }

    private function exceptionMessage(Throwable $exception): string
    {
        $message = $exception instanceof QueryException
            ? (string) ($exception->errorInfo[2] ?? $exception->getMessage())
            : $exception->getMessage();
        $message = preg_split('/(?:\r?\n|CONTEXT:)/', $message)[0] ?? $message;
        $message = preg_replace('/^ERROR:\s*/', '', trim($message));

        return $message !== '' ? $message : 'Proses rapor gagal. Silakan coba kembali atau hubungi administrator.';
    }

    private function backToWorkflow(Request $request)
    {
        // Pengesahan Kepala Sekolah mengirim banyak kelas sekaligus, jadi nilai
        // id_kelas berupa array dan tidak boleh dipakai sebagai filter halaman.
        $classId = $request->input('id_kelas');

        return redirect()->route($this->workflowRoute(), array_filter([
            'id_kelas' => is_array($classId) ? null : ($request->integer('id_kelas') ?: null),
            'id_periode' => $request->integer('id_periode') ?: null,
            'arsip' => $request->boolean('arsip') ? 1 : null,
        ]));
    }

    private function workflowRoute(): string
    {
        return match (session('role_aktif', session('role'))) {
            'wali_kelas' => 'wali.rapor.alur',
            'tu' => 'tu.rapor.alur',
            'kepsek' => 'kepsek.rapor.alur',
            'pks_kurikulum' => 'akademik.rapor.alur',
            default => 'role.dashboard',
        };
    }

    private function missingReportItems(
        int $classId,
        int $periodId,
        int $semesterId,
        $reports,
        $subjectRows,
        object $period
    ): array {
        if (DB::getDriverName() === 'pgsql') {
            $missing = DB::select(
                'SELECT id_siswa, item_kurang
                 FROM public.fn_cek_kelengkapan_rapor(?, ?)',
                [$classId, $periodId]
            );

            return collect($missing)
                ->mapWithKeys(fn (object $row): array => [
                    (int) $row->id_siswa => explode('; ', (string) $row->item_kurang),
                ])
                ->all();
        }

        $assignments = DB::table('penugasan_mengajar as pm')
            ->join('mata_pelajaran as mp', 'mp.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
            ->where('pm.id_kelas', $classId)
            ->where('pm.id_semester', $semesterId)
            ->orderBy('pm.id_penugasan_mengajar')
            ->get([
                'pm.id_penugasan_mengajar',
                'pm.id_mata_pelajaran',
                'mp.nama_mapel',
                'mp.punya_praktikum',
            ])
            ->unique('id_mata_pelajaran')
            ->keyBy('id_mata_pelajaran');

        $grades = DB::table('penilaian_mapel')
            ->where('id_periode_penilaian', $periodId)
            ->whereIn('id_keanggotaan', $reports->pluck('id_keanggotaan'))
            ->get([
                'id_keanggotaan',
                'id_penugasan_mengajar',
                'nilai_pengetahuan',
                'nilai_tugas',
                'nilai_praktikum',
            ])
            ->keyBy(fn (object $grade): string => $grade->id_keanggotaan.':'.$grade->id_penugasan_mengajar);

        $personalities = DB::table('penilaian_kepribadian')
            ->where('id_periode_penilaian', $periodId)
            ->whereIn('id_keanggotaan', $reports->pluck('id_keanggotaan'))
            ->get([
                'id_keanggotaan',
                'perilaku',
                'kerajinan',
                'kerapian',
                'kebersihan',
                'predikat_sikap_spiritual',
                'deskripsi_sikap_spiritual',
                'predikat_sikap_sosial',
                'deskripsi_sikap_sosial',
            ])
            ->keyBy('id_keanggotaan');

        $missingByStudent = [];
        foreach ($reports as $report) {
            $items = [];
            foreach ($subjectRows as $subject) {
                $assignment = $assignments->get($subject->id_mata_pelajaran);
                $grade = $assignment
                    ? $grades->get($report->id_keanggotaan.':'.$assignment->id_penugasan_mengajar)
                    : null;

                if (! $grade
                    || $grade->nilai_pengetahuan === null
                    || $grade->nilai_tugas === null
                    || ((bool) $subject->punya_praktikum && $grade->nilai_praktikum === null)) {
                    $items[] = 'Nilai '.$subject->nama_mapel.' belum lengkap';
                }
            }

            $personality = $personalities->get($report->id_keanggotaan);
            if (! $personality
                || $personality->perilaku === null
                || $personality->kerajinan === null
                || $personality->kerapian === null
                || $personality->kebersihan === null) {
                $items[] = 'Kepribadian belum lengkap';
            }

            if ($period->templat === 'lengkap'
                && (! $personality
                   || $personality->predikat_sikap_spiritual === null
                   || $personality->deskripsi_sikap_spiritual === null
                   || $personality->predikat_sikap_sosial === null
                   || $personality->deskripsi_sikap_sosial === null)) {
                $items[] = 'Sikap spiritual dan sosial belum lengkap';
            }

            if ($items !== []) {
                $missingByStudent[(int) $report->id_siswa] = $items;
            }
        }

        return $missingByStudent;
    }

    private function kelasDenganRaporDiajukan(int $periodId): Collection
    {
        return DB::table('rapor as r')
            ->join('periode_penilaian as pp', 'pp.id_periode_penilaian', '=', 'r.id_periode_penilaian')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->join('keanggotaan_kelas as kk', function ($join): void {
                $join->on('kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                    ->on('kk.id_semester', '=', 'pp.id_semester');
            })
            ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->whereColumn('k.id_tahun_ajaran', 'sm.id_tahun_ajaran')
            ->where('r.id_periode_penilaian', $periodId)
            ->where('r.status', 'diajukan')
            ->select([
                'k.id_kelas',
                'k.nama_kelas',
                'ta.nama_tahun_ajaran',
            ])
            ->selectRaw('COUNT(DISTINCT r.id_rapor) AS jumlah_rapor')
            ->groupBy('k.id_kelas', 'k.nama_kelas', 'ta.nama_tahun_ajaran')
            ->orderBy('k.nama_kelas')
            ->get();
    }

    private function draftHasNewAssessmentData(int $classId, int $periodId, $reports): bool
    {
        $drafts = $reports->keyBy('id_keanggotaan');
        if ($drafts->whereNotNull('draf_diperbarui_pada')->isEmpty()) {
            return false;
        }

        $sourceUpdates = DB::table('penilaian_mapel as n')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'n.id_keanggotaan')
            ->where('kk.id_kelas', $classId)
            ->where('kk.status', 'aktif')
            ->where('n.id_periode_penilaian', $periodId)
            ->get(['n.id_keanggotaan', 'n.diperbarui_pada']);

        $personalityUpdates = DB::table('penilaian_kepribadian as pk')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'pk.id_keanggotaan')
            ->where('kk.id_kelas', $classId)
            ->where('kk.status', 'aktif')
            ->where('pk.id_periode_penilaian', $periodId)
            ->get(['pk.id_keanggotaan', 'pk.diperbarui_pada']);

        foreach ($sourceUpdates->concat($personalityUpdates) as $update) {
            $draft = $drafts->get($update->id_keanggotaan);
            if ($draft?->draf_diperbarui_pada
                && Carbon::parse($update->diperbarui_pada)->gt(Carbon::parse($draft->draf_diperbarui_pada))) {
                return true;
            }
        }

        return false;
    }
}
