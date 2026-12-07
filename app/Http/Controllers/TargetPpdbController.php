<?php

namespace App\Http\Controllers;

use App\Services\TahunAjaranTargetPpdbService;
use Illuminate\Http\Request;

class TargetPpdbController extends Controller
{
    public function __construct(private readonly TahunAjaranTargetPpdbService $targetPpdb) {}

    public function index(Request $request)
    {
        return view('ppdb.target-tahun-ajaran', [
            'tahunAjaran' => $this->targetPpdb->pilihan(),
            'idTarget' => $this->targetPpdb->idTarget(),
            'formAction' => $request->routeIs('tu.*')
                ? route('tu.ppdb-target.simpan')
                : route('akademik.ppdb-target.simpan'),
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'id_tahun_ajaran' => ['required', 'integer', 'exists:tahun_ajaran,id_tahun_ajaran'],
        ]);

        $this->targetPpdb->simpan(
            (int) $data['id_tahun_ajaran'],
            $request->session()->get('id_pengguna')
                ? (int) $request->session()->get('id_pengguna')
                : null
        );

        $route = $request->routeIs('tu.*')
            ? 'tu.ppdb-target'
            : 'akademik.ppdb-target';

        return redirect()->route($route)->with('success', 'Tahun ajaran target PPDB berhasil disimpan.');
    }
}
