<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\ApplyGradeImportRequest;
use App\Http\Requests\Guru\PreviewGradeImportRequest;
use App\Services\AssessmentImportService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class GradeImportController extends Controller
{
    public function template(Request $request, AssessmentImportService $imports): Response
    {
        $contents = $imports->gradeTemplate(
            (int) $request->query('id_penugasan_mengajar'),
            (int) $request->query('id_periode_penilaian'),
            (int) $request->user()->id_pengguna,
        );

        return response($contents, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="templat-nilai-mapel.csv"',
        ]);
    }

    public function preview(PreviewGradeImportRequest $request, AssessmentImportService $imports): RedirectResponse
    {
        $data = $request->validated();

        try {
            $batchId = $imports->previewSubjectGrades(
                $data['file'],
                (int) $data['id_penugasan_mengajar'],
                (int) $data['id_periode_penilaian'],
                (int) $request->user()->id_pengguna,
                (string) $request->attributes->get('role_aktif'),
            );
        } catch (RuntimeException|QueryException $exception) {
            throw ValidationException::withMessages([
                'file' => $this->pesanKesalahanImpor($exception),
            ]);
        }

        return redirect()->route('guru.nilai.impor.preview', $batchId);
    }

    public function show(Request $request, int $batch): Response
    {
        $record = DB::table('impor_batch')
            ->where('id_impor_batch', $batch)
            ->where('id_pengunggah', $request->user()->id_pengguna)
            ->where('jenis', 'nilai_mapel')
            ->first();
        abort_unless($record, 404);

        $rows = DB::table('impor_baris')
            ->where('id_impor_batch', $record->id_impor_batch)
            ->orderBy('nomor_baris')
            ->limit(5000)
            ->get();

        return response()->view('guru.impor-nilai-preview', [
            'batch' => $record,
            'rows' => $rows,
        ]);
    }

    public function apply(ApplyGradeImportRequest $request, int $batch): RedirectResponse
    {
        $record = DB::table('impor_batch')
            ->where('id_impor_batch', $batch)
            ->where('id_pengunggah', $request->user()->id_pengguna)
            ->where('jenis', 'nilai_mapel')
            ->first(['id_impor_batch', 'status']);
        abort_unless($record, 404);
        abort_unless($record->status === 'pratinjau', 404);

        try {
            DB::statement('CALL public.sp_terapkan_impor(?, ?)', [
                $record->id_impor_batch,
                $request->boolean('batalkan_bila_gagal'),
            ]);
        } catch (RuntimeException|QueryException $exception) {
            throw ValidationException::withMessages([
                'impor' => $this->pesanKesalahanImpor($exception),
            ]);
        }

        return redirect()
            ->route('guru.nilai.impor.preview', $record->id_impor_batch)
            ->with('success', 'Nilai valid pada batch berhasil diterapkan.');
    }

    private function pesanKesalahanImpor(Throwable $exception): string
    {
        $message = $exception instanceof QueryException
            ? (string) ($exception->errorInfo[2] ?? $exception->getMessage())
            : $exception->getMessage();
        $message = preg_split('/(?:\r?\n|CONTEXT:)/', $message)[0] ?? $message;
        $message = preg_replace('/^ERROR:\s*/', '', trim($message));

        return $message !== ''
            ? $message
            : 'Impor nilai tidak dapat diproses. Silakan periksa file, periode, atau hak akses.';
    }
}
