<?php

namespace App\Http\Requests\Kurikulum;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssessmentPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tanggalAkhirRules = ['nullable', 'date'];
        if ($this->filled('tanggal_mulai_input')) {
            $tanggalAkhirRules[] = 'after_or_equal:tanggal_mulai_input';
        }

        return [
            'id_periode_penilaian' => ['required', 'integer', 'min:1'],
            'judul_rapor' => ['required', 'string', 'max:120'],
            'templat' => ['required', 'in:ringkas,lengkap'],
            'status' => ['required', 'in:belum_dibuka,dibuka,ditutup'],
            'tanggal_mulai_input' => ['nullable', 'date'],
            'tanggal_akhir_input' => $tanggalAkhirRules,
            'tanggal_cutoff' => ['nullable', 'date'],
            'tanggal_rapor' => ['nullable', 'date'],
        ];
    }
}
