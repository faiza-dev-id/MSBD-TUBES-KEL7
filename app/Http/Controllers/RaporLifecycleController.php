<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Services\RaporLifecycleService;
use App\Services\RaporPdfService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RaporLifecycleController extends Controller
{
    public function index(Request $request)
    {
        $role = (string) session('role_aktif', session('role', ''));
        $classes = DB::table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->when($role === 'wali_kelas', function ($query): void {
                $query->join('penugasan_wali_kelas as pw', 'pw.id_kelas', '=', 'k.id_kelas')
                    ->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
                    ->where('g.id_pengguna', (int) session('id_pengguna'))
                    ->where('g.is_aktif', true);
            })
            ->orderBy('ta.tanggal_mulai', 'desc')
            ->orderBy('k.nama_kelas')
            ->distinct()
            ->get(['k.id_kelas', 'k.nama_kelas', 'ta.nama_tahun_ajaran', 'ta.tanggal_mulai']);

        $periods = DB::table('periode_penilaian as pp')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->orderBy('sm.tanggal_mulai', 'desc')
            ->orderBy('pp.urutan')
            ->get([
                'pp.id_periode_penilaian',
                'pp.judul_rapor',
                'pp.status',
                'pp.id_semester',
                'sm.nama_semester',
            ]);

        $classId = $request->integer('id_kelas');
        $periodId = $request->integer('id_periode');
        $reports = collect();

        if ($classId > 0 && $periodId > 0) {
            $reports = DB::table('rapor as r')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
                ->where('kk.id_kelas', $classId)
                ->where('r.id_periode_penilaian', $periodId)
                ->orderBy('s.nama_lengkap')
                ->get([
                    'r.id_rapor',
                    'r.status',
                    'r.nomor_dokumen',
                    'r.nama_siswa_snapshot',
                    's.nama_lengkap',
                ]);
        }

        return view('rapor.workflow', [
            'role' => $role,
            'classes' => $classes,
            'periods' => $periods,
            'reports' => $reports,
            'selectedClass' => $classId,
            'selectedPeriod' => $periodId,
            'approvalResults' => session('approval_results', []),
        ]);
    }

    public function generate(Request $request, RaporLifecycleService $service)
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'min:1'],
            'id_periode' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $service->generate((int) $data['id_kelas'], (int) $data['id_periode']);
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
        $data = $request->validate([
            'id_periode' => ['required', 'integer', 'min:1'],
            'id_kelas' => ['required', 'array', 'min:1'],
            'id_kelas.*' => ['required', 'integer', 'min:1', 'distinct'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $user = Pengguna::query()->where('id_pengguna', (int) session('id_pengguna'))->first();
        if (! $user || ! Hash::check($data['password'], (string) $user->password_hash)) {
            throw ValidationException::withMessages([
                'password' => 'Kata sandi tidak sesuai. Tidak ada rapor yang disahkan.',
            ]);
        }

        $results = [];
        foreach ($data['id_kelas'] as $classId) {
            try {
                $count = $service->approve(
                    (int) $classId,
                    (int) $data['id_periode'],
                    (int) session('id_pengguna')
                );
                $results[] = [
                    'class_id' => (int) $classId,
                    'success' => true,
                    'message' => "{$count} rapor disahkan.",
                ];
            } catch (Throwable $exception) {
                report($exception);
                $results[] = [
                    'class_id' => (int) $classId,
                    'success' => false,
                    'message' => $this->exceptionMessage($exception),
                ];
            }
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

    public function verify(string $kode)
    {
        abort_unless(preg_match('/^[a-f0-9]{32}$/', $kode) === 1, 404);
        if (DB::getDriverName() === 'pgsql') {
            $result = DB::selectOne(
                'SELECT * FROM public.fn_verifikasi_dokumen(?)',
                [$kode]
            );
            $status = $result?->status ?? 'TIDAK DITEMUKAN';
            $jenisDokumen = $result?->jenis_dokumen ?? null;
        } else {
            $result = DB::selectOne('SELECT public.fn_verifikasi_rapor(?) AS status', [$kode]);
            $status = $result?->status ?? 'TIDAK DITEMUKAN';
            $jenisDokumen = $result ? 'rapor' : null;
        }

        return view('rapor.verifikasi', [
            'status' => $status,
            'jenisDokumen' => $jenisDokumen,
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
        return redirect()->route($this->workflowRoute(), array_filter([
            'id_kelas' => $request->integer('id_kelas') ?: null,
            'id_periode' => $request->integer('id_periode') ?: null,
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
}
