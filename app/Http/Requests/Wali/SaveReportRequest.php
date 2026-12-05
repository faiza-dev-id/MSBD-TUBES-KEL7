<?php

namespace App\Http\Requests\Wali;

use Illuminate\Foundation\Http\FormRequest;

class SaveReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $nilai = $this->input('nilai');
        $nilaiMassal = is_array($nilai)
            && collect($nilai)->contains(fn ($baris) => is_array($baris));

        if ($nilaiMassal || $this->has('nilai_mentah') || $this->has('catatan_siswa') || $this->has('status_siswa')) {
            return [];
        }

        return ['id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'], 'id_siswa' => ['required', 'integer', 'exists:siswa,id_siswa'], 'nilai' => ['nullable', 'array'], 'nilai.*' => ['nullable', 'numeric', 'min:0', 'max:100'], 'catatan_wali' => ['nullable', 'string', 'max:2000'], 'status_rapor' => ['nullable', 'in:draft']];
    }

    public function messages(): array
    {
        return ['id_kelas.required' => 'Pilih kelas terlebih dahulu.', 'id_kelas.exists' => 'Kelas yang dipilih tidak ditemukan.', 'id_siswa.required' => 'Pilih siswa terlebih dahulu.', 'id_siswa.exists' => 'Siswa yang dipilih tidak ditemukan.', 'nilai.*.numeric' => 'Nilai harus berupa angka.', 'nilai.*.min' => 'Nilai minimal 0.', 'nilai.*.max' => 'Nilai maksimal 100.', 'status_rapor.in' => 'Status rapor tidak dikenali.'];
    }
}
