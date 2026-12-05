<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AbsensiService;
use Illuminate\Http\Request;

class AbsensiController extends Controller
{
    public function __construct(private AbsensiService $service) {}

    public function rekap(Request $r)
    {
        $role = $r->attributes->get('role_aktif');
        abort_unless(
            is_string($role) && $r->user()->hasPermissionForRole('absensi.lihat_semua', $role),
            403
        );
        $d = $r->validate(['id_semester' => 'required|integer']);

        return response()->json($this->service->rekap((int) $d['id_semester']));
    }
}
