<?php

namespace App\Http\Requests\Siswa;

use App\Rules\SafeUploadFile;
use App\Services\PengaturanService;
use Illuminate\Foundation\Http\FormRequest;

class SubmitDataChangeRequest extends FormRequest
{
    private ?int $maksimalUploadMb = null;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pengaturan = app(PengaturanService::class);
        $maksMb = $this->maksimalUploadMb($pengaturan);
        $maksKb = $maksMb * 1024;

        return ['id_field' => ['required', 'integer'], 'nilai_baru' => ['required', 'string', 'max:500'], 'bukti' => ['nullable', 'file', new SafeUploadFile($pengaturan->formatBerkasDiizinkan()), 'max:'.$maksKb]];
    }

    public function messages(): array
    {
        $pengaturan = app(PengaturanService::class);
        $maksMb = $this->maksimalUploadMb($pengaturan);

        return ['id_field.required' => 'Pilih data yang ingin diubah.', 'id_field.integer' => 'Data yang dipilih tidak valid.', 'nilai_baru.required' => 'Isi nilai baru.', 'bukti.mimes' => 'Bukti harus berupa PDF, JPG, atau PNG.', 'bukti.max' => 'Ukuran bukti maksimal '.$maksMb.' MB.'];
    }

    private function maksimalUploadMb(PengaturanService $pengaturan): int
    {
        return $this->maksimalUploadMb ??= max(1, (int) ($pengaturan->nilai('ukuran_berkas_mb') ?: 2));
    }
}
