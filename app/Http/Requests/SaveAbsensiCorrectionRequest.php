<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveAbsensiCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_detail_absensi' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:H,S,I,A,T'],
            'waktu_tiba' => ['nullable', 'date_format:H:i'],
            'keterangan' => ['required', 'string', 'max:1000'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
