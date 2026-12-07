<?php

namespace App\Http\Requests\Kurikulum;

use Illuminate\Foundation\Http\FormRequest;

class SaveScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['id_semester' => ['required', 'integer', 'exists:semester,id_semester'], 'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas']];
    }

    public function messages(): array
    {
        return ['id_semester.required' => 'Pilih semester terlebih dahulu.', 'id_semester.exists' => 'Semester yang dipilih tidak ditemukan.', 'id_kelas.required' => 'Pilih kelas terlebih dahulu.', 'id_kelas.exists' => 'Kelas yang dipilih tidak ditemukan.'];
    }
}
