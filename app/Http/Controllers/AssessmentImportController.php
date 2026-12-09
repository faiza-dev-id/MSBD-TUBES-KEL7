<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplyAssessmentImportRequest;
use App\Http\Requests\AssessmentImportRequest;
use App\Services\AssessmentImportService;
use App\Support\TahunAjaranStatus;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AssessmentImportController extends Controller
{
    public function masterIndex(): Response
    {
        return response()->view('admin.impor-data-master');
    }

    public function personalityTemplate(Request $request, AssessmentImportService $imports): Response
    {
        $contents = $imports->personalityTemplate(
            (int) $request->query('id_kelas'),
            (int) $request->query('id_periode_penilaian'),
            (int) $request->user()->id_pengguna,
        );

        return $this->csvResponse($contents, 'templat-kepribadian.csv');
    }

    public function personalityPreview(
        AssessmentImportRequest $request,
        AssessmentImportService $imports,
    ): RedirectResponse {
        $data = $request->validated();
        $batchId = $imports->previewPersonality(
            $data['file'],
            (int) ($data['id_kelas'] ?? 0),
            (int) ($data['id_periode_penilaian'] ?? 0),
            (int) $request->user()->id_pengguna,
            (string) $request->attributes->get('role_aktif'),
        );

        return redirect()->route($this->previewRoute('wali_kelas', 'kepribadian'), $batchId);
    }

    public function extracurricularTemplate(Request $request, AssessmentImportService $imports): Response
    {
        $role = (string) $request->attributes->get('role_aktif');
        $semesterId = (int) ($request->query('id_semester')
            ?: TahunAjaranStatus::semesterAktifId());

        return $this->csvResponse(
            $imports->extracurricularTemplate(
                $semesterId,
                $role === 'wali_kelas' ? (int) $request->query('id_kelas') : null,
                (int) $request->user()->id_pengguna,
                $role,
            ),
            'templat-ekstrakurikuler.csv',
        );
    }

    public function extracurricularPreview(
        AssessmentImportRequest $request,
        AssessmentImportService $imports,
    ): RedirectResponse {
        $data = $request->validated();
        $role = (string) $request->attributes->get('role_aktif');
        $semesterId = (int) ($data['id_semester']
            ?? TahunAjaranStatus::semesterAktifId());

        $batchId = $imports->previewExtracurricular(
            $data['file'],
            $semesterId,
            $role === 'wali_kelas' ? (int) ($data['id_kelas'] ?? 0) : null,
            (int) $request->user()->id_pengguna,
            $role,
        );

        return redirect()->route($this->previewRoute($role, 'nilai_ekskul'), $batchId);
    }

    public function masterTemplate(AssessmentImportService $imports, string $kind): Response
    {
        return $this->csvResponse($imports->masterTemplate($kind), 'templat-'.$kind.'.csv');
    }

    public function masterPreview(
        AssessmentImportRequest $request,
        AssessmentImportService $imports,
        string $kind,
    ): RedirectResponse {
        $batchId = $imports->previewMasterData(
            $request->validated('file'),
            $kind,
            (int) $request->user()->id_pengguna,
            (string) $request->attributes->get('role_aktif'),
        );

        return redirect()->route('admin.impor-data-master.preview', $batchId);
    }

    public function show(Request $request, int $batch): Response
    {
        $role = (string) $request->attributes->get('role_aktif');
        $record = $this->ownedBatch($request, $batch, $role);
        $rows = DB::table('impor_baris')
            ->where('id_impor_batch', $record->id_impor_batch)
            ->orderBy('nomor_baris')
            ->limit(5000)
            ->get()
            ->map(static function (object $row): object {
                $row->data = json_decode($row->data, true, flags: JSON_THROW_ON_ERROR);

                return $row;
            });

        return response()->view('imports.assessment-preview', [
            'batch' => $record,
            'rows' => $rows,
            'applyRoute' => $this->applyRoute($role, $record->jenis),
        ]);
    }

    public function apply(ApplyAssessmentImportRequest $request, int $batch): RedirectResponse
    {
        $role = (string) $request->attributes->get('role_aktif');
        $record = $this->ownedBatch($request, $batch, $role);
        abort_unless($record->status === 'pratinjau', 404);

        try {
            DB::statement('CALL public.sp_terapkan_impor(?, ?)', [
                $record->id_impor_batch,
                $request->boolean('batalkan_bila_gagal'),
            ]);
        } catch (QueryException $exception) {
            $message = (string) ($exception->errorInfo[2] ?? $exception->getMessage());
            $message = preg_split('/(?:\r?\n|CONTEXT:)/', $message)[0] ?? $message;
            $message = preg_replace('/^ERROR:\s*/', '', trim($message));

            throw ValidationException::withMessages([
                'impor' => $message !== ''
                    ? $message
                    : 'Batch impor tidak dapat diterapkan. Silakan periksa pratinjau dan data impor.',
            ]);
        }

        return redirect()
            ->route($this->previewRoute($role, $record->jenis), $record->id_impor_batch)
            ->with('success', 'Baris valid pada batch berhasil diterapkan.');
    }

    private function ownedBatch(Request $request, int $batch, string $role): object
    {
        $allowedKinds = match ($role) {
            'wali_kelas' => ['kepribadian', 'nilai_ekskul'],
            'pks_kesiswaan' => ['nilai_ekskul'],
            'admin' => ['data_guru', 'data_siswa'],
            default => [],
        };
        abort_unless($allowedKinds !== [], 404);

        $record = DB::table('impor_batch')
            ->where('id_impor_batch', $batch)
            ->where('id_pengunggah', $request->user()->id_pengguna)
            ->where('role_saat_unggah', $role)
            ->whereIn('jenis', $allowedKinds)
            ->first();
        abort_unless($record, 404);

        return $record;
    }

    private function previewRoute(string $role, string $kind): string
    {
        return match ([$role, $kind]) {
            ['wali_kelas', 'kepribadian'] => 'wali.penilaian-impor.kepribadian.preview',
            ['wali_kelas', 'nilai_ekskul'] => 'wali.penilaian-impor.ekskul.preview',
            ['pks_kesiswaan', 'nilai_ekskul'] => 'kesiswaan.ekstrakurikuler-impor.preview',
            ['admin', 'data_guru'], ['admin', 'data_siswa'] => 'admin.impor-data-master.preview',
            default => throw new \LogicException('Role tidak mendukung halaman pratinjau impor.'),
        };
    }

    private function applyRoute(string $role, string $kind): string
    {
        return match ([$role, $kind]) {
            ['wali_kelas', 'kepribadian'] => 'wali.penilaian-impor.kepribadian.apply',
            ['wali_kelas', 'nilai_ekskul'] => 'wali.penilaian-impor.ekskul.apply',
            ['pks_kesiswaan', 'nilai_ekskul'] => 'kesiswaan.ekstrakurikuler-impor.apply',
            ['admin', 'data_guru'], ['admin', 'data_siswa'] => 'admin.impor-data-master.apply',
            default => throw new \LogicException('Role tidak mendukung penerapan impor.'),
        };
    }

    private function csvResponse(string $contents, string $filename): Response
    {
        return response($contents, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
