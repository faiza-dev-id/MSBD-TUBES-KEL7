<?php

namespace App\Http\Requests\Siswa;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['id_periode' => ['required', 'integer', 'exists:periode_update,id_periode_update'], 'konfirmasi' => ['accepted']];
    }

    public function messages(): array
    {
        return ['konfirmasi.accepted' => 'Centang dulu pernyataan bahwa datamu masih benar.', 'id_periode.required' => 'Belum ada periode update yang bisa dikonfirmasi. Hubungi Tata Usaha.', 'id_periode.exists' => 'Periode update tidak ditemukan atau sudah dihapus.'];
    }
}
