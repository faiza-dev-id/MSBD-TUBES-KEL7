<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\SaveSubjectGradesRequest;
use App\Http\Requests\Guru\SubmitGradeCorrectionRequest;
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
        $semesterId = TahunAjaranStatus::semesterAktifId();
        $guruId = DB::table('guru')
            ->where('id_pengguna', $request->user()->id_pengguna)
            ->where('is_aktif', true)
            ->value('id_guru');

        abort_unless($semesterId && $guruId, 404);

        $assignments = DB::table('penugasan_mengajar as pm')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
            ->join('kelas as k', 'k.id_kelas', '=', 'pm.id_kelas')
            ->where('pm.id_guru', $guruId)
            ->where('pm.id_semester', $semesterId)
            ->orderBy('k.nama_kelas')
            ->orderBy('m.nama_mapel')
            ->get([
                'pm.id_penugasan_mengajar',
                'pm.id_kelas',
                'pm.id_semester',
                'pm.id_mata_pelajaran',
                'm.nama_mapel',
                'm.punya_praktikum',
                'm.kktp',
                'k.nama_kelas',
            ]);

        if ($assignments->isEmpty()) {
            return response()->view('guru.nilai', [
                'assignments' => $assignments,
                'assignment' => null,
                'periods' => collect(),
                'period' => null,
                'students' => collect(),
                'periodeDibuka' => false,
            ]);
        }

        $assignmentId = (int) $request->query(
            'id_penugasan_mengajar',
            $assignments->first()->id_penugasan_mengajar ?? 0
        );
        $assignment = $assignments->firstWhere('id_penugasan_mengajar', $assignmentId);
        abort_unless($assignment, 404);

        $periods = DB::table('periode_penilaian')
            ->where('id_semester', $semesterId)
            ->whereIn('jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->orderBy('urutan')
            ->get();

        if ($periods->isEmpty()) {
            return response()->view('guru.nilai', [
                'assignments' => $assignments,
                'assignment' => $assignment,
                'periods' => $periods,
                'period' => null,
                'students' => collect(),
                'periodeDibuka' => false,
            ]);
        }

        $defaultPeriod = $periods->firstWhere('status', 'dibuka') ?? $periods->first();
        $periodId = (int) $request->query(
            'id_periode_penilaian',
            $defaultPeriod->id_periode_penilaian
        );
        $period = $periods->firstWhere('id_periode_penilaian', $periodId);
        abort_unless($period, 404);

        $students = DB::table('keanggotaan_kelas as kk')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->where('kk.id_kelas', $assignment->id_kelas)
            ->where('kk.id_semester', $assignment->id_semester)
            ->where('kk.status', 'aktif')
            ->orderBy('s.nama_lengkap')
            ->get([
                'kk.id_keanggotaan',
                's.nama_lengkap',
                's.nis',
                's.nisn',
            ]);

        $grades = DB::table('penilaian_mapel')
            ->where('id_penugasan_mengajar', $assignment->id_penugasan_mengajar)
            ->where('id_periode_penilaian', $period->id_periode_penilaian)
            ->get()
            ->keyBy('id_keanggotaan');

        $pendingCorrections = $grades->isEmpty()
            ? collect()
            : DB::table('koreksi_nilai')
                ->whereIn('id_penilaian', $grades->pluck('id_penilaian'))
                ->where('status', 'menunggu')
                ->get()
                ->keyBy('id_penilaian');

        $students = $students->map(static function (object $student) use ($grades, $pendingCorrections): object {
            $grade = $grades->get($student->id_keanggotaan);

            $student->id_penilaian = $grade?->id_penilaian;
            $student->nilai_pengetahuan = $grade?->nilai_pengetahuan;
            $student->nilai_tugas = $grade?->nilai_tugas;
            $student->nilai_praktikum = $grade?->nilai_praktikum;
            $student->koreksi_menunggu = $grade
                ? $pendingCorrections->has($grade->id_penilaian)
                : false;

            return $student;
        });

        $progress = DB::table('vw_progres_nilai')
            ->where('id_guru', $guruId)
            ->where('id_periode_penilaian', $period->id_periode_penilaian)
            ->orderBy('nama_kelas')
            ->orderBy('nama_mapel')
            ->get();

        return response()->view('guru.nilai', [
            'assignments' => $assignments,
            'assignment' => $assignment,
            'periods' => $periods,
            'period' => $period,
            'students' => $students,
            'progress' => $progress,
            'periodeDibuka' => $this->periodeDibuka($period),
            'periodeDitutup' => $period->status === 'ditutup',
        ]);
    }

    public function store(SaveSubjectGradesRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $userId = (int) $request->user()->id_pengguna;
        $guruId = DB::table('guru')
            ->where('id_pengguna', $userId)
            ->where('is_aktif', true)
            ->value('id_guru');

        abort_unless($guruId, 404);

        $assignment = DB::table('penugasan_mengajar as pm')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
            ->where('pm.id_penugasan_mengajar', $data['id_penugasan_mengajar'])
            ->where('pm.id_guru', $guruId)
            ->first([
                'pm.id_penugasan_mengajar',
                'pm.id_kelas',
                'pm.id_semester',
                'm.punya_praktikum',
            ]);
        abort_unless($assignment, 404);

        $period = DB::table('periode_penilaian')
            ->where('id_periode_penilaian', $data['id_periode_penilaian'])
            ->whereIn('jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->where('id_semester', $assignment->id_semester)
            ->first();
        abort_unless($period, 404);

        if (! $this->periodeDibuka($period)) {
            throw ValidationException::withMessages([
                'id_periode_penilaian' => 'Periode penilaian tidak sedang terbuka untuk input.',
            ]);
        }

        $students = DB::table('keanggotaan_kelas')
            ->where('id_kelas', $assignment->id_kelas)
            ->where('id_semester', $assignment->id_semester)
            ->where('status', 'aktif')
            ->orderBy('id_keanggotaan')
            ->pluck('id_keanggotaan')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $submittedIds = array_map('intval', array_keys($data['nilai']));
        sort($submittedIds);
        $expectedIds = $students;
        sort($expectedIds);

        if ($students === [] || $submittedIds !== $expectedIds) {
            throw ValidationException::withMessages([
                'nilai' => 'Nilai harus diisi tepat untuk semua siswa aktif di kelas.',
            ]);
        }

        $rows = [];
        foreach ($data['nilai'] as $idKeanggotaan => $scores) {
            if (! $assignment->punya_praktikum && ($scores['nilai_praktikum'] ?? null) !== null) {
                throw ValidationException::withMessages([
                    "nilai.{$idKeanggotaan}.nilai_praktikum" => 'Mata pelajaran ini tidak menggunakan nilai praktikum.',
                ]);
            }

            $rows[] = [
                'id_keanggotaan' => (int) $idKeanggotaan,
                'id_penugasan_mengajar' => (int) $assignment->id_penugasan_mengajar,
                'id_periode_penilaian' => (int) $period->id_periode_penilaian,
                'nilai_pengetahuan' => $scores['nilai_pengetahuan'] ?? null,
                'nilai_tugas' => $scores['nilai_tugas'] ?? null,
                'nilai_praktikum' => $scores['nilai_praktikum'] ?? null,
                'id_penginput' => $userId,
                'diperbarui_pada' => now(),
            ];
        }

        try {
            DB::transaction(function () use ($rows): void {
                DB::table('penilaian_mapel')->upsert(
                    $rows,
                    ['id_keanggotaan', 'id_penugasan_mengajar', 'id_periode_penilaian'],
                    ['nilai_pengetahuan', 'nilai_tugas', 'nilai_praktikum', 'id_penginput', 'diperbarui_pada'],
                );
            });
        } catch (RuntimeException|QueryException $exception) {
            throw ValidationException::withMessages([
                'nilai' => $this->pesanKesalahanNilai($exception),
            ]);
        }

        return redirect()
            ->route('guru.nilai', [
                'id_penugasan_mengajar' => $assignment->id_penugasan_mengajar,
                'id_periode_penilaian' => $period->id_periode_penilaian,
            ])
            ->with('success', 'Nilai berhasil disimpan.');
    }

    public function submitCorrection(SubmitGradeCorrectionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $userId = (int) $request->user()->id_pengguna;
        $guruId = DB::table('guru')
            ->where('id_pengguna', $userId)
            ->where('is_aktif', true)
            ->value('id_guru');

        abort_unless($guruId, 404);

        $grade = DB::table('penilaian_mapel as n')
            ->join('penugasan_mengajar as pm', 'pm.id_penugasan_mengajar', '=', 'n.id_penugasan_mengajar')
            ->join('periode_penilaian as pp', 'pp.id_periode_penilaian', '=', 'n.id_periode_penilaian')
            ->where('n.id_penilaian', $data['id_penilaian'])
            ->where('pm.id_guru', $guruId)
            ->first([
                'n.id_penilaian',
                'n.id_keanggotaan',
                'n.id_penugasan_mengajar',
                'n.id_periode_penilaian',
                'n.nilai_pengetahuan',
                'n.nilai_tugas',
                'n.nilai_praktikum',
                'pp.id_semester',
                'pp.status as status_periode',
            ]);
        abort_unless($grade, 404);

        $raporTerkunci = DB::table('rapor')
            ->where('id_anggota', $grade->id_keanggotaan)
            ->where('id_semester', $grade->id_semester)
            ->whereIn('status_rapor', ['final', 'diajukan', 'disahkan', 'dirilis', 'disetujui', 'siap_cetak'])
            ->exists();
        if ($grade->status_periode !== 'ditutup' && ! $raporTerkunci) {
            throw ValidationException::withMessages([
                'id_penilaian' => 'Koreksi hanya dapat diajukan setelah periode ditutup atau rapor dikunci.',
            ]);
        }

        if (DB::table('koreksi_nilai')
            ->where('id_penilaian', $grade->id_penilaian)
            ->where('status', 'menunggu')
            ->exists()) {
            throw ValidationException::withMessages([
                'id_penilaian' => 'Koreksi untuk nilai ini masih menunggu keputusan.',
            ]);
        }

        $nilaiLama = [
            'nilai_pengetahuan' => $this->jsonNumber($grade->nilai_pengetahuan),
            'nilai_tugas' => $this->jsonNumber($grade->nilai_tugas),
            'nilai_praktikum' => $this->jsonNumber($grade->nilai_praktikum),
        ];
        $nilaiBaru = [
            'nilai_pengetahuan' => $this->jsonNumber($data['nilai_pengetahuan']),
            'nilai_tugas' => $this->jsonNumber($data['nilai_tugas']),
            'nilai_praktikum' => $this->jsonNumber($data['nilai_praktikum']),
        ];

        try {
            DB::table('koreksi_nilai')->insert([
                'id_penilaian' => $grade->id_penilaian,
                'nilai_lama' => json_encode($nilaiLama, JSON_THROW_ON_ERROR),
                'nilai_baru' => json_encode($nilaiBaru, JSON_THROW_ON_ERROR),
                'alasan' => trim($data['alasan']),
                'id_pengaju' => $userId,
            ]);
        } catch (RuntimeException|QueryException $exception) {
            throw ValidationException::withMessages([
                'id_penilaian' => $this->pesanKesalahanNilai($exception),
            ]);
        }

        return redirect()
            ->route('guru.nilai', [
                'id_penugasan_mengajar' => $grade->id_penugasan_mengajar,
                'id_periode_penilaian' => $grade->id_periode_penilaian,
            ])
            ->with('success', 'Permintaan koreksi nilai berhasil diajukan.');
    }

    private function periodeDibuka(object $period): bool
    {
        $today = today()->toDateString();

        return $period->status === 'dibuka'
            && (! $period->tanggal_mulai_input || $period->tanggal_mulai_input <= $today)
            && (! $period->tanggal_akhir_input || $period->tanggal_akhir_input >= $today);
    }

    private function jsonNumber(mixed $value): float|int|null
    {
        if ($value === null) {
            return null;
        }

        $number = (float) $value;

        return floor($number) === $number ? (int) $number : $number;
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
            : 'Nilai tidak dapat disimpan. Silakan periksa periode, hak akses, atau status rapor.';
    }
}
