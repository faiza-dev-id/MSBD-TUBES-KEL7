<?php

namespace App\Http\Requests\Wali;

use Illuminate\Foundation\Http\FormRequest;

class SavePersonalityGradesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_kelas' => ['required', 'integer', 'min:1'],
            'id_periode_penilaian' => ['required', 'integer', 'min:1'],
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*' => ['required', 'array'],
            'nilai.*.perilaku' => ['nullable', 'in:A,B,C,D'],
            'nilai.*.kerajinan' => ['nullable', 'in:A,B,C,D'],
            'nilai.*.kerapian' => ['nullable', 'in:A,B,C,D'],
            'nilai.*.kebersihan' => ['nullable', 'in:A,B,C,D'],
            'nilai.*.predikat_sikap_spiritual' => ['nullable', 'in:A,B,C,D'],
            'nilai.*.deskripsi_sikap_spiritual' => ['nullable', 'string', 'max:1000'],
            'nilai.*.predikat_sikap_sosial' => ['nullable', 'in:A,B,C,D'],
            'nilai.*.deskripsi_sikap_sosial' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
