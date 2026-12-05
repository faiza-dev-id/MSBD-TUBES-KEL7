<?php

namespace App\Http\Requests\Guru;

use Illuminate\Foundation\Http\FormRequest;

class SaveSubjectGradesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_penugasan_mengajar' => ['required', 'integer', 'min:1'],
            'id_periode_penilaian' => ['required', 'integer', 'min:1'],
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*' => ['required', 'array'],
            'nilai.*.nilai_pengetahuan' => ['nullable', 'numeric', 'between:0,100'],
            'nilai.*.nilai_tugas' => ['nullable', 'numeric', 'between:0,100'],
            'nilai.*.nilai_praktikum' => ['nullable', 'numeric', 'between:0,100'],
        ];
    }
}
