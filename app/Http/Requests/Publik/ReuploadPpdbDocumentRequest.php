<?php

namespace App\Http\Requests\Publik;

use Illuminate\Foundation\Http\FormRequest;

class ReuploadPpdbDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['kode_pendaftaran' => ['required', 'string', 'max:40'], 'nisn' => ['required', 'digits:10']];
    }

    public function messages(): array
    {
        return ['kode_pendaftaran.required' => 'Kode pendaftaran tidak ditemukan. Cek status terlebih dahulu.', 'nisn.required' => 'NISN diperlukan untuk memastikan pengajuan yang akan diperbaiki.', 'nisn.digits' => 'NISN harus 10 digit.'];
    }
}
