<?php

namespace App\Http\Requests\Kesiswaan;

use Illuminate\Foundation\Http\FormRequest;

class DecideStudentTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['keputusan' => ['required', 'in:setujui,tolak'], 'catatan_keputusan' => ['required_if:keputusan,tolak', 'nullable', 'string', 'max:2000']];
    }

    public function messages(): array
    {
        return ['keputusan.required' => 'Pilih keputusan terlebih dahulu.', 'keputusan.in' => 'Keputusan tidak dikenali.', 'catatan_keputusan.required_if' => 'Catatan wajib diisi saat pengajuan ditolak.'];
    }
}
