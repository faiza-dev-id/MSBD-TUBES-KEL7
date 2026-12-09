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
        $file = $this->file('file');
        $fileRules = ['required', 'file', 'max:2048'];

        if (strtolower((string) $file?->getClientOriginalExtension()) === 'csv') {
            $fileRules[] = 'extensions:csv';
            $fileRules[] = 'mimetypes:text/plain,text/csv,text/x-csv,application/csv,application/vnd.ms-excel';
        } else {
            $fileRules[] = File::types(['xlsx'])->extensions(['xlsx']);
        }

        return [
            'file' => $fileRules,
            'id_kelas' => ['nullable', 'integer', 'min:1'],
            'id_periode_penilaian' => ['nullable', 'integer', 'min:1'],
            'id_semester' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
