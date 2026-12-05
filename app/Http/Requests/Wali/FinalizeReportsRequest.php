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
        return ['id_rapor' => ['required'], 'id_rapor.*' => ['integer', 'min:1']];
    }

    public function messages(): array
    {
        return ['id_rapor.required' => 'Pilih rapor yang akan dikunci.', 'id_rapor.*.integer' => 'ID rapor tidak valid.', 'id_rapor.*.min' => 'ID rapor tidak valid.'];
    }
}
