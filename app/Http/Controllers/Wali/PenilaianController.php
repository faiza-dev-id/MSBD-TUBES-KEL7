<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wali\CopyPersonalityGradesRequest;
use App\Http\Requests\Wali\SavePersonalityGradesRequest;
use App\Support\TahunAjaranStatus;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PenilaianController extends Controller
{
    public function index(Request $request): Response
    {
        $guruId = DB::table('guru')
            ->where('id_pengguna', $request->user()->id_pengguna)
            ->where('is_aktif', true)
            ->value('id_guru');
        abort_unless($guruId, 404);

        $semesterAktifId = TahunAjaranStatus::semesterAktifId();
        $classes = DB::table('penugasan_wali_kelas as pw')
            ->join('semester as sm', 'sm.id_semester', '=', 'pw.id_semester')
            ->join('kelas as k', 'k.id_kelas', '=', 'pw.id_kelas')
            ->where('pw.id_guru', $guruId)
            ->where('sm.id_semester', $semesterAktifId)
            ->orderBy('k.nama_kelas')
            ->get(['pw.id_kelas', 'pw.id_semester', 'k.nama_kelas']);

        if ($classes->isEmpty()) {
            return response()->view('wali.penilaian-kepribadian', [
                'classes' => $classes,
                'class' => null,
                'periods' => collect(),
                'period' => null,
                'students' => collect(),
                'periodOpen' => false,
            ]);
        }

        $classId = (int) $request->query('id_kelas', $classes->first()->id_kelas);
        $class = $classes->firstWhere('id_kelas', $classId);
        abort_unless($class, 404);

        $periods = DB::table('periode_penilaian')
            ->where('id_semester', $class->id_semester)
            ->whereIn('jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->orderBy('urutan')
            ->get();
        $period = $periods->firstWhere('status', 'dibuka') ?? $periods->first();

        if (! $period) {
            return response()->view('wali.penilaian-kepribadian', [
                'classes' => $classes,
                'class' => $class,
                'periods' => $periods,
                'period' => null,
                'students' => collect(),
                'periodOpen' => false,
            ]);
        }

        $periodId = (int) $request->query('id_periode_penilaian', $period->id_periode_penilaian);
        $period = $periods->firstWhere('id_periode_penilaian', $periodId);
        abort_unless($period, 404);

        $students = DB::table('keanggotaan_kelas as kk')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->leftJoin('penilaian_kepribadian as pk', function ($join) use ($period): void {
                $join->on('pk.id_keanggotaan', '=', 'kk.id_keanggotaan')
                    ->where('pk.id_periode_penilaian', '=', $period->id_periode_penilaian);
            })
            ->where('kk.id_kelas', $class->id_kelas)
            ->where('kk.id_semester', $class->id_semester)
            ->where('kk.status', 'aktif')
            ->orderBy('s.nama_lengkap')
            ->get([
                'kk.id_keanggotaan',
                's.nama_lengkap',
                's.nis',
                's.nisn',
                'pk.perilaku',
                'pk.kerajinan',
                'pk.kerapian',
                'pk.kebersihan',
                'pk.predikat_sikap_spiritual',
                'pk.deskripsi_sikap_spiritual',
                'pk.predikat_sikap_sosial',
                'pk.deskripsi_sikap_sosial',
            ]);

        return response()->view('wali.penilaian-kepribadian', [
            'classes' => $classes,
            'class' => $class,
            'periods' => $periods,
            'period' => $period,
            'students' => $students,
            'periodOpen' => $this->periodOpen($period),
        ]);
    }

    public function store(SavePersonalityGradesRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $userId = (int) $request->user()->id_pengguna;
        $class = $this->assignedClass($userId, (int) $data['id_kelas']);
        abort_unless($class, 404);

        $period = DB::table('periode_penilaian')
            ->where('id_periode_penilaian', $data['id_periode_penilaian'])
            ->where('id_semester', $class->id_semester)
            ->whereIn('jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->first();
        abort_unless($period, 404);

        if (! $this->periodOpen($period)) {
            throw ValidationException::withMessages([
                'id_periode_penilaian' => 'Periode kepribadian tidak sedang terbuka untuk input.',
            ]);
        }

        $expectedIds = DB::table('keanggotaan_kelas')
            ->where('id_kelas', $class->id_kelas)
            ->where('id_semester', $class->id_semester)
            ->where('status', 'aktif')
            ->orderBy('id_keanggotaan')
            ->pluck('id_keanggotaan')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $submittedIds = array_map('intval', array_keys($data['nilai']));
        sort($expectedIds);
        sort($submittedIds);

        if ($expectedIds === [] || $expectedIds !== $submittedIds) {
            throw ValidationException::withMessages([
                'nilai' => 'Penilaian harus diisi tepat untuk semua siswa aktif di kelas.',
            ]);
        }

        $completeTemplate = $period->jenis === 'uas';
        $rows = [];
        foreach ($data['nilai'] as $membershipId => $scores) {
            $row = [
                'id_keanggotaan' => (int) $membershipId,
                'id_periode_penilaian' => (int) $period->id_periode_penilaian,
                'perilaku' => $scores['perilaku'] ?? null,
                'kerajinan' => $scores['kerajinan'] ?? null,
                'kerapian' => $scores['kerapian'] ?? null,
                'kebersihan' => $scores['kebersihan'] ?? null,
                'id_penginput' => $userId,
            ];

            if ($completeTemplate) {
                foreach ([
                    'predikat_sikap_spiritual',
                    'deskripsi_sikap_spiritual',
                    'predikat_sikap_sosial',
                    'deskripsi_sikap_sosial',
                ] as $field) {
                    if (! isset($scores[$field]) || trim((string) $scores[$field]) === '') {
                        throw ValidationException::withMessages([
                            'nilai.'.$membershipId.'.'.$field => 'Predikat dan deskripsi sikap spiritual serta sosial wajib diisi untuk UAS.',
                        ]);
                    }

                    $row[$field] = trim((string) $scores[$field]);
                }
            }

            $rows[] = $row;
        }

        try {
            DB::transaction(function () use ($rows, $completeTemplate): void {
                $updateColumns = ['perilaku', 'kerajinan', 'kerapian', 'kebersihan', 'id_penginput'];
                if ($completeTemplate) {
                    $updateColumns = array_merge($updateColumns, [
                        'predikat_sikap_spiritual',
                        'deskripsi_sikap_spiritual',
                        'predikat_sikap_sosial',
                        'deskripsi_sikap_sosial',
                    ]);
                }

                DB::table('penilaian_kepribadian')->upsert(
                    $rows,
                    ['id_keanggotaan', 'id_periode_penilaian'],
                    $updateColumns,
                );
            });
        } catch (RuntimeException|QueryException $exception) {
            throw ValidationException::withMessages([
                'nilai' => $this->pesanKesalahanNilai($exception),
            ]);
        }

        return redirect()
            ->route('wali.penilaian-kepribadian', [
                'id_kelas' => $class->id_kelas,
                'id_periode_penilaian' => $period->id_periode_penilaian,
            ])
            ->with('success', 'Penilaian kepribadian berhasil disimpan.');
    }

    public function copy(CopyPersonalityGradesRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $userId = (int) $request->user()->id_pengguna;
        $class = $this->assignedClass($userId, (int) $data['id_kelas']);
        abort_unless($class, 404);

        $periods = DB::table('periode_penilaian')
            ->whereIn('id_periode_penilaian', [
                $data['id_periode_sumber'],
                $data['id_periode_tujuan'],
            ])
            ->where('id_semester', $class->id_semester)
            ->whereIn('jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->count();
        abort_unless($periods === 2, 404);

        try {
            DB::statement('CALL public.sp_salin_kepribadian(?, ?, ?)', [
                $class->id_kelas,
                $data['id_periode_sumber'],
                $data['id_periode_tujuan'],
            ]);
        } catch (RuntimeException|QueryException $exception) {
            throw ValidationException::withMessages([
                'id_periode_tujuan' => $this->pesanKesalahanNilai($exception),
            ]);
        }

        return redirect()
            ->route('wali.penilaian-kepribadian', [
                'id_kelas' => $class->id_kelas,
                'id_periode_penilaian' => $data['id_periode_tujuan'],
            ])
            ->with('success', 'Nilai kepribadian sebelumnya disalin. Nilai yang sudah ada tidak ditimpa.');
    }

    private function assignedClass(int $userId, int $classId): ?object
    {
        return DB::table('guru as g')
            ->join('penugasan_wali_kelas as pw', 'pw.id_guru', '=', 'g.id_guru')
            ->join('semester as sm', 'sm.id_semester', '=', 'pw.id_semester')
            ->where('g.id_pengguna', $userId)
            ->where('g.is_aktif', true)
            ->where('pw.id_kelas', $classId)
            ->where('sm.id_semester', TahunAjaranStatus::semesterAktifId())
            ->first(['pw.id_kelas', 'pw.id_semester']);
    }

    private function periodOpen(object $period): bool
    {
        $today = today()->toDateString();

        return $period->status === 'dibuka'
            && (! $period->tanggal_mulai_input || $period->tanggal_mulai_input <= $today)
            && (! $period->tanggal_akhir_input || $period->tanggal_akhir_input >= $today);
    }

    private function pesanKesalahanNilai(Throwable $exception): string
    {
        $message = $exception instanceof QueryException
            ? (string) ($exception->errorInfo[2] ?? $exception->getMessage())
            : $exception->getMessage();
        $message = preg_split('/(?:\r?\n|CONTEXT:)/', $message)[0] ?? $message;
        $message = preg_replace('/^ERROR:\s*/', '', trim($message));

        return $message !== ''
            ? $message
            : 'Penilaian kepribadian tidak dapat disimpan. Silakan periksa periode atau hak akses.';
    }
}
