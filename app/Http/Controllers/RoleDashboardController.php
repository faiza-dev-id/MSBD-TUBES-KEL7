<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RoleDashboardController extends Controller
{
    public function show(Request $request, DashboardService $dashboard): View
    {
        $role = (string) $request->attributes->get('role_aktif');
        $idPengguna = (int) $request->session()->get('id_pengguna');

        return view('role-dashboard', [
            'dashboard' => $dashboard->untukRole($role, $idPengguna),
        ]);
    }
}
