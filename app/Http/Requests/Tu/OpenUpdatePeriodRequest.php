<?php

namespace App\Http\Requests\Tu;

use Illuminate\Foundation\Http\FormRequest;

class OpenUpdatePeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['id_tahun_ajaran' => ['required', 'integer', 'exists:tahun_ajaran,id_tahun_ajaran'], 'tgl_buka' => ['required', 'date'], 'tgl_tutup' => ['required', 'date', 'after_or_equal:tgl_buka']];
    }

    public function messages(): array
    {
        return ['id_tahun_ajaran.required' => 'Pilih tahun ajaran. Tambahkan dulu di Konfigurasi Akademik bila belum ada.', 'id_tahun_ajaran.exists' => 'Tahun ajaran yang dipilih tidak ditemukan.', 'tgl_buka.required' => 'Tanggal buka wajib diisi.', 'tgl_tutup.required' => 'Tanggal tutup wajib diisi.', 'tgl_tutup.after_or_equal' => 'Tanggal tutup tidak boleh sebelum tanggal buka.'];
    }
}
