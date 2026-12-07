<?php

namespace App\Http\Requests\Kurikulum;

use Illuminate\Foundation\Http\FormRequest;

class DecideGradeCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_koreksi' => ['required', 'integer', 'min:1'],
            'keputusan' => ['required', 'in:disetujui,ditolak'],
            'catatan_pemutus' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
