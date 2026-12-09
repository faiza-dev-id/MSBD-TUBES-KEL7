<?php

namespace App\Http\Controllers;

use App\Services\TahunAjaranWizardService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TahunAjaranWizardController extends Controller
{
    public function __construct(private readonly TahunAjaranWizardService $wizard) {}

    public function create()
    {
        return view('akademik.tahun-ajaran-wizard');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_tahun_ajaran' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/'],
            'ganjil_mulai' => ['required', 'date'],
            'ganjil_selesai' => ['required', 'date', 'after:ganjil_mulai'],
            'genap_mulai' => ['required', 'date', 'after:ganjil_selesai'],
            'genap_selesai' => ['required', 'date', 'after:genap_mulai'],
            'tingkat_x_mia' => ['required', 'integer', 'min:0', 'max:40'],
            'tingkat_x_iis' => ['required', 'integer', 'min:0', 'max:40'],
            'tingkat_xi_mia' => ['required', 'integer', 'min:0', 'max:40'],
            'tingkat_xi_iis' => ['required', 'integer', 'min:0', 'max:40'],
            'tingkat_xii_mia' => ['required', 'integer', 'min:0', 'max:40'],
            'tingkat_xii_iis' => ['required', 'integer', 'min:0', 'max:40'],
        ]);

        [$awal, $akhir] = explode('/', $data['nama_tahun_ajaran']);
        if ((int) $akhir !== (int) $awal + 1) {
            throw ValidationException::withMessages([
                'nama_tahun_ajaran' => 'Nama tahun ajaran harus menggunakan dua tahun berurutan.',
            ]);
        }

        $hasil = $this->wizard->buat($data);

        return redirect()
            ->route('akademik.konfigurasi', 'tahun-ajaran')
            ->with('success', "Tahun ajaran {$data['nama_tahun_ajaran']} dibuat dengan {$hasil['dibuat_kelas']} kelas dan 2 semester.");
    }
}
