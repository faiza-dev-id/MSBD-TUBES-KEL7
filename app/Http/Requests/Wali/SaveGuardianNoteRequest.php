<?php

namespace App\Http\Requests\Wali;

use Illuminate\Foundation\Http\FormRequest;

class SaveGuardianNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['id_siswa' => ['required', 'integer', 'exists:siswa,id_siswa'], 'isi_catatan' => ['required', 'string', 'max:2000']];
    }

    public function messages(): array
    {
        return ['id_siswa.required' => 'Pilih siswa terlebih dahulu.', 'id_siswa.exists' => 'Siswa yang dipilih tidak ditemukan.', 'isi_catatan.required' => 'Isi catatan tidak boleh kosong.'];
    }
}
