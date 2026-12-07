<?php

namespace App\Http\Requests\Wali;

use Illuminate\Foundation\Http\FormRequest;

class CopyPersonalityGradesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_kelas' => ['required', 'integer', 'min:1'],
            'id_periode_sumber' => ['required', 'integer', 'min:1'],
            'id_periode_tujuan' => ['required', 'integer', 'min:1', 'different:id_periode_sumber'],
        ];
    }
}
