<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PengaturanService;
use Illuminate\Http\Request;

/** Pengaturan teknis aplikasi yang dikelola Admin. */
class PengaturanController extends Controller
{
    public function __construct(private PengaturanService $svc) {}

    public function index()
    {
        return view('admin.pengaturan', [
            'set' => $this->svc->untukForm(),
        ]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'max_login_gagal' => 'required|integer|between:3,10',
            'durasi_kunci' => 'required|integer|between:1,1440',
            'ukuran_berkas_mb' => 'required|integer|between:1,20',
            'format_berkas' => ['required', 'string', 'max:100', function ($attr, $v, $fail) {
                $daftar = collect(explode(',', strtolower($v)))->map(fn ($x) => trim($x))->filter();
                if ($daftar->isEmpty() || $daftar->diff(PengaturanService::FORMAT_BOLEH)->isNotEmpty()) {
                    $fail('Format hanya boleh: '.implode(', ', PengaturanService::FORMAT_BOLEH).'.');
                }
            }],
            'sekolah_nama' => 'prohibited',
            'sekolah_alamat' => 'prohibited',
            'sekolah_kota_ttd' => 'prohibited',
            'logo' => 'prohibited',
            'cap' => 'prohibited',
        ]);

        $this->svc->simpan($d, (int) $r->session()->get('id_pengguna'));

        return redirect()->route('admin.pengaturan')->with('success', 'Pengaturan disimpan.');
    }
}
