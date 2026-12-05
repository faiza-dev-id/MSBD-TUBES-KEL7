<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class AssessmentImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', File::types(['csv', 'xlsx'])->max(2048)],
            'id_kelas' => ['nullable', 'integer', 'min:1'],
            'id_periode_penilaian' => ['nullable', 'integer', 'min:1'],
            'id_semester' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
