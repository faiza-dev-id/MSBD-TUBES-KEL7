<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Rules\SafeUploadFile;
use App\Services\IdentitasDokumenService;
use Illuminate\Http\Request;

class IdentitasDokumenController extends Controller
{
    public function __construct(private readonly IdentitasDokumenService $identitas) {}

    public function index()
    {
        return view('tu.identitas-dokumen', [
            'identitas' => $this->identitas->nilaiForm(),
            'logoPreviewUrl' => $this->identitas->logoPreviewUrl(),
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'sekolah_nama' => ['required', 'string', 'max:180'],
            'sekolah_alamat' => ['required', 'string', 'max:255'],
            'sekolah_kota_ttd' => ['required', 'string', 'max:100'],
            'cap' => ['nullable', 'file', 'max:2048', new SafeUploadFile(['png', 'jpg', 'jpeg'])],
            'logo' => ['nullable', 'file', 'max:2048', new SafeUploadFile(['png', 'jpg', 'jpeg'])],
        ]);

        $this->identitas->simpan($data, (int) $request->session()->get('id_pengguna'));

        return redirect()->route('tu.identitas-dokumen')
            ->with('success', 'Cap dan identitas dokumen berhasil disimpan.');
    }
}
