<?php

namespace App\Http\Requests\Wali;

use Illuminate\Foundation\Http\FormRequest;

class DecideDataChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['id_pengajuan' => ['required', 'integer', 'exists:pengajuan_perubahan,id_pengajuan'], 'keputusan' => ['required', 'in:setujui,tolak'], 'catatan' => ['nullable', 'string', 'max:2000']];
    }

    public function messages(): array
    {
        return ['id_pengajuan.required' => 'Pengajuan tidak dikenali.', 'id_pengajuan.integer' => 'Data contoh tidak dapat diproses. Pengajuan asli dari siswa akan muncul di sini.', 'id_pengajuan.exists' => 'Pengajuan tidak ditemukan atau data contoh tidak dapat diproses.', 'keputusan.required' => 'Pilih keputusan terlebih dahulu.', 'keputusan.in' => 'Keputusan tidak dikenali.'];
    }
}
