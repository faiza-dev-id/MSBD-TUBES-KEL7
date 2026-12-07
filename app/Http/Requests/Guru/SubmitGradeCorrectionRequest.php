<?php

namespace App\Http\Requests\Guru;

use Illuminate\Foundation\Http\FormRequest;

class SubmitGradeCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_penilaian' => ['required', 'integer', 'min:1'],
            'nilai_pengetahuan' => ['present', 'nullable', 'numeric', 'between:0,100'],
            'nilai_tugas' => ['present', 'nullable', 'numeric', 'between:0,100'],
            'nilai_praktikum' => ['present', 'nullable', 'numeric', 'between:0,100'],
            'alasan' => ['required', 'string', 'max:1000'],
        ];
    }
}
