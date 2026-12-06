<?php

namespace App\Http\Requests\Wali;

use Illuminate\Foundation\Http\FormRequest;

class FinalizeReportsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_kelas' => ['required', 'integer', 'min:1'],
            'id_periode' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_kelas.required' => 'Pilih kelas yang rapornya akan difinalisasi.',
            'id_kelas.integer' => 'Kelas tidak valid.',
            'id_kelas.min' => 'Kelas tidak valid.',
            'id_periode.required' => 'Pilih periode rapor yang akan difinalisasi.',
            'id_periode.integer' => 'Periode rapor tidak valid.',
            'id_periode.min' => 'Periode rapor tidak valid.',
        ];
    }
}
