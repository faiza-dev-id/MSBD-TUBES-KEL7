<?php

namespace App\Http\Requests\Wali;

use Illuminate\Foundation\Http\FormRequest;

class SaveAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'], 'tanggal' => ['required', 'date'], 'status' => ['required', 'array'], 'status.*' => ['required', 'in:H,I,S,A'], 'keterangan' => ['nullable', 'array'], 'keterangan.*' => ['nullable', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return ['id_kelas.required' => 'Pilih kelas terlebih dahulu.', 'id_kelas.exists' => 'Kelas yang dipilih tidak ditemukan.', 'tanggal.required' => 'Tanggal presensi wajib diisi.', 'tanggal.date' => 'Tanggal presensi tidak valid.', 'status.required' => 'Isi status kehadiran siswa.', 'status.*.in' => 'Status kehadiran hanya boleh H (Hadir), I (Izin), S (Sakit), atau A (Alpha).'];
    }
}
