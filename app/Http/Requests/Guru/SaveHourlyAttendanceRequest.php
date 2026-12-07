<?php

namespace App\Http\Requests\Guru;

use Illuminate\Foundation\Http\FormRequest;

class SaveHourlyAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_jadwal' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', 'array', 'min:1'],
            'status.*' => ['required', 'in:H,S,I,A,T'],
            'waktu_tiba' => ['nullable', 'array'],
            'waktu_tiba.*' => ['nullable', 'date_format:H:i'],
            'keterangan' => ['nullable', 'array'],
            'keterangan.*' => ['nullable', 'string', 'max:1000'],
            'salin_ke_jam_berikutnya' => ['nullable', 'boolean'],
        ];
    }
}
