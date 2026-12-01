<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RaporService;
use App\Support\MapelNonAkademik;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RaporController extends Controller
{
    public function __construct(private RaporService $service) {}

    public function nilaiAkhir(Request $r)
    {
        abort_unless($r->user()->hasPermission('akademik.manage'), 403);
        $d = $r->validate(['id_anggota' => 'required|integer', 'id_mapel' => 'required|integer', 'id_semester' => 'required|integer']);

        if (in_array((int) $d['id_mapel'], MapelNonAkademik::ids(), true)) {
            throw ValidationException::withMessages([
                'id_mapel' => 'Kebaktian dan Upacara adalah kegiatan non-akademik dan tidak dinilai.',
            ]);
        }

        return response()->json($this->service->nilaiAkhir((int) $d['id_anggota'], (int) $d['id_mapel'], (int) $d['id_semester']));
    }
}
