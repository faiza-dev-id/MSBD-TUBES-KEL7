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
        $file = $this->file('file');
        $fileRules = ['required', 'file', 'max:2048'];

        if (strtolower((string) $file?->getClientOriginalExtension()) === 'csv') {
            $fileRules[] = 'extensions:csv';
            $fileRules[] = 'mimetypes:text/plain,text/csv,text/x-csv,application/csv,application/vnd.ms-excel';
        } else {
            $fileRules[] = File::types(['xlsx'])->extensions(['xlsx']);
        }

        return [
            'id_penugasan_mengajar' => ['required', 'integer', 'min:1'],
            'id_periode_penilaian' => ['required', 'integer', 'min:1'],
            'file' => $fileRules,
        ];
    }
}
