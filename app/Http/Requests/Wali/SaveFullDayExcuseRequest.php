<?php

namespace App\Http\Requests\Wali;

use Illuminate\Foundation\Http\FormRequest;

class SaveFullDayExcuseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_siswa' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:S,I'],
            'keterangan' => ['nullable', 'required_with:status', 'string', 'max:1000'],
            'id_kelas' => ['required', 'integer', 'min:1'],
        ];
    }
}
