<?php

namespace App\Http\Controllers;

use App\Services\PengumumanService;
use App\Support\KelasOperasional;
use App\Support\TahunAjaranStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengumumanController extends Controller
{
    public function index(Request $request, PengumumanService $service)
    {
        $idPengguna = (int) session('id_pengguna');
        $role = (string) session('role_aktif', session('role', ''));
        $manager = in_array($role, ['kepsek', 'pks_sarpras'], true);
        $arsip = $manager && $request->boolean('arsip');

        $announcements = $manager
            ? DB::table('pengumuman')->orderByDesc('mulai_tayang')->orderByDesc('id_pengumuman')->get()
            : $service->aktifUntuk($idPengguna, $role, 100);
        $classes = collect();
        if ($manager) {
            $classesQuery = DB::table('kelas as k')
                ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
                ->where('k.is_aktif', true);
            KelasOperasional::batasi($classesQuery, 'k');
            TahunAjaranStatus::batasiQuery(
                $classesQuery,
                'ta',
                $arsip ? TahunAjaranStatus::SELESAI : TahunAjaranStatus::BERJALAN,
            );
            $classes = $classesQuery
                ->orderBy('k.nama_kelas')
                ->get(['k.id_kelas', 'k.nama_kelas']);
        }

        return view('pengumuman.index', [
            'announcements' => $announcements,
            'manager' => $manager,
            'arsip' => $arsip,
            'roles' => $manager ? DB::table('role')->orderBy('nama_role')->get(['id_role', 'nama_role']) : collect(),
            'classes' => $classes,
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
            'arsip' => ['sometimes', 'boolean'],
            'mulai_tayang' => ['required', 'date'],
            'akhir_tayang' => ['nullable', 'date', 'after:mulai_tayang'],
        ]);
        if (! empty($data['kelas'])) {
            $kelasDiizinkan = DB::table('kelas as k')
                ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
                ->where('k.is_aktif', true)
                ->whereIn('k.id_kelas', array_map('intval', $data['kelas']));
            KelasOperasional::batasi($kelasDiizinkan, 'k');
            TahunAjaranStatus::batasiQuery(
                $kelasDiizinkan,
                'ta',
                $request->boolean('arsip') ? TahunAjaranStatus::SELESAI : TahunAjaranStatus::BERJALAN,
            );
            $jumlahDiizinkan = $kelasDiizinkan->count();
            if ($jumlahDiizinkan !== count($data['kelas'])) {
                throw ValidationException::withMessages([
                    'kelas' => 'Sasaran kelas harus berasal dari tahun ajaran berjalan atau arsip yang sedang dipilih.',
                ]);
            }
        }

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

        return redirect()
            ->route('pengumuman.index', ['arsip' => $request->boolean('arsip') ? 1 : 0])
            ->with('success', 'Pengumuman berhasil disimpan.');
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
