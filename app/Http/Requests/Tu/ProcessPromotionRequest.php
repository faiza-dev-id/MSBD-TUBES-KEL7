<?php

namespace App\Http\Requests\Tu;

use Illuminate\Foundation\Http\FormRequest;

class ProcessPromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_tahun_ajaran' => ['required', 'integer', 'exists:tahun_ajaran,id_tahun_ajaran'],
            'id_siswa' => ['nullable', 'array'],
            'id_siswa.*' => ['integer', 'exists:siswa,id_siswa'],
            'tingkat' => ['nullable', 'in:X,XI,XII'],
            'program' => ['nullable', 'in:MIA,IIS'],
            'pemetaan_kelas' => ['nullable', 'array'],
            'pemetaan_kelas.*' => ['array:id_jurusan,nomor_paralel'],
            'pemetaan_kelas.*.id_jurusan' => ['required', 'integer', 'exists:jurusan,id_jurusan'],
            'pemetaan_kelas.*.nomor_paralel' => ['required', 'integer', 'between:1,32767'],
        ];
    }

    public function messages(): array
    {
        return ['id_tahun_ajaran.required' => 'Pilih tahun ajaran asal.', 'id_tahun_ajaran.exists' => 'Tahun ajaran tidak ditemukan.', 'id_siswa.*.exists' => 'Ada siswa yang tidak ditemukan.'];
    }
}
