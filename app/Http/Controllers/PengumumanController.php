<?php

namespace App\Http\Controllers;

use App\Services\PengumumanService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengumumanController extends Controller
{
    public function index(PengumumanService $service)
    {
        $idPengguna = (int) session('id_pengguna');
        $role = (string) session('role_aktif', session('role', ''));
        $manager = in_array($role, ['kepsek', 'pks_sarpras'], true);

        $announcements = $manager
            ? DB::table('pengumuman')->orderByDesc('mulai_tayang')->orderByDesc('id_pengumuman')->get()
            : $service->aktifUntuk($idPengguna, $role, 100);

        return view('pengumuman.index', [
            'announcements' => $announcements,
            'manager' => $manager,
            'roles' => $manager ? DB::table('role')->orderBy('nama_role')->get(['id_role', 'nama_role']) : collect(),
            'classes' => $manager ? DB::table('kelas')->where('is_aktif', true)->orderBy('nama_kelas')->get(['id_kelas', 'nama_kelas']) : collect(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(in_array(session('role_aktif', session('role')), ['kepsek', 'pks_sarpras'], true), 403);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'isi' => ['required', 'string', 'max:10000'],
            'status' => ['required', 'in:draf,tayang'],
            'target_semua' => ['required', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'distinct', 'exists:role,id_role'],
            'kelas' => ['nullable', 'array'],
            'kelas.*' => ['integer', 'distinct', 'exists:kelas,id_kelas'],
            'mulai_tayang' => ['required', 'date'],
            'akhir_tayang' => ['nullable', 'date', 'after:mulai_tayang'],
        ]);

        if (
            ! $data['target_semua']
            && empty($data['roles'])
            && empty($data['kelas'])
        ) {
            throw ValidationException::withMessages([
                'target_semua' => 'Pilih sasaran role atau kelas, atau pilih semua pengguna.',
            ]);
        }

        DB::transaction(function () use ($data): void {
            $id = DB::table('pengumuman')->insertGetId([
                'judul' => $data['judul'],
                'isi' => $data['isi'],
                'id_pembuat' => (int) session('id_pengguna'),
                'status' => $data['status'],
                'target_semua' => (bool) $data['target_semua'],
                'mulai_tayang' => Carbon::parse($data['mulai_tayang']),
                'akhir_tayang' => isset($data['akhir_tayang']) ? Carbon::parse($data['akhir_tayang']) : null,
                'dibuat_pada' => now(),
                'diubah_pada' => now(),
            ], 'id_pengumuman');

            foreach ($data['roles'] ?? [] as $idRole) {
                DB::table('pengumuman_sasaran_role')->insert([
                    'id_pengumuman' => $id,
                    'id_role' => (int) $idRole,
                ]);
            }
            foreach ($data['kelas'] ?? [] as $idKelas) {
                DB::table('pengumuman_sasaran_kelas')->insert([
                    'id_pengumuman' => $id,
                    'id_kelas' => (int) $idKelas,
                ]);
            }
        });

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman berhasil disimpan.');
    }

    public function archive(int $id)
    {
        abort_unless(in_array(session('role_aktif', session('role')), ['kepsek', 'pks_sarpras'], true), 403);
        $updated = DB::table('pengumuman')
            ->where('id_pengumuman', $id)
            ->whereIn('status', ['draf', 'tayang'])
            ->update(['status' => 'arsip', 'diubah_pada' => now()]);

        abort_unless($updated, 404);

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman berhasil diarsipkan.');
    }
}
