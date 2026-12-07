<?php

namespace App\Http\Requests\Kesiswaan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPpdbApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['id_pendaftaran' => ['required', 'integer', 'exists:pendaftaran_ppdb,id_pendaftaran'], 'hasil' => ['required', 'in:terima,kembalikan,sahkan'], 'catatan' => ['nullable', 'string', 'max:2000'], 'id_alasan' => ['required_if:hasil,kembalikan', 'nullable', 'string', 'max:150', Rule::exists('ref_alasan_pengembalian', 'nama_alasan')], 'id_dokumen_perbaikan' => ['nullable', 'integer']];
    }

    public function messages(): array
    {
        return ['id_pendaftaran.required' => 'Data pendaftaran tidak dikenali.', 'id_pendaftaran.exists' => 'Data pendaftaran tidak ditemukan.', 'hasil.required' => 'Pilih keputusan verifikasi.', 'hasil.in' => 'Keputusan verifikasi tidak dikenali.', 'id_alasan.required_if' => 'Pilih alasan pengembalian.'];
    }
}
