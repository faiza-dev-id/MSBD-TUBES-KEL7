<?php

namespace App\Http\Requests\Guru;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class PreviewGradeImportRequest extends FormRequest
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
            'file' => ['required', File::types(['csv', 'xlsx'])->max(2048)],
        ];
    }
}
