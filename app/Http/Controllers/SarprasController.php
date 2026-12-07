<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SarprasController extends Controller
{
    public function storeRoom(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:40', 'unique:ruang,kode'],
            'nama' => ['required', 'string', 'max:120'],
            'jenis' => ['required', Rule::in(['kelas', 'lab', 'aula', 'lainnya'])],
            'kapasitas' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::table('ruang')->insert([
            ...$data,
            'kondisi' => 'baik',
            'keterangan_kondisi' => null,
            'is_aktif' => true,
        ]);

        return redirect()->route('sarpras.dashboard')->with('success', 'Ruang berhasil ditambahkan.');
    }

    public function updateRoom(Request $request, int $idRuang): RedirectResponse
    {
        $data = $request->validate([
            'kondisi' => ['required', Rule::in(['baik', 'perlu_perhatian', 'perbaikan'])],
            'keterangan_kondisi' => ['nullable', 'string', 'max:2000'],
            'is_aktif' => ['required', 'boolean'],
        ]);

        $updated = DB::table('ruang')
            ->where('id_ruang', $idRuang)
            ->update($data);

        abort_if($updated === 0 && ! DB::table('ruang')->where('id_ruang', $idRuang)->exists(), 404);

        return redirect()->route('sarpras.dashboard')->with('success', 'Kondisi ruang berhasil diperbarui.');
    }

    public function assignRoom(Request $request, int $idKelas): RedirectResponse
    {
        $data = $request->validate([
            'id_ruang' => [
                'nullable',
                'integer',
                Rule::exists('ruang', 'id_ruang')->where('is_aktif', true),
            ],
        ]);

        DB::transaction(function () use ($data, $idKelas): void {
            $kelas = DB::table('kelas')
                ->where('id_kelas', $idKelas)
                ->where('is_aktif', true)
                ->lockForUpdate()
                ->first(['id_tahun_ajaran']);

            if ($kelas === null) {
                abort(404);
            }

            $idRuang = isset($data['id_ruang']) ? (int) $data['id_ruang'] : null;

            if ($idRuang !== null) {
                $ruangAktif = DB::table('ruang')
                    ->where('id_ruang', $idRuang)
                    ->where('is_aktif', true)
                    ->lockForUpdate()
                    ->first(['id_ruang']);

                if ($ruangAktif === null) {
                    throw ValidationException::withMessages([
                        'id_ruang' => 'Ruang yang dipilih tidak aktif atau tidak ditemukan.',
                    ]);
                }

                $kelasLainDenganRuang = DB::table('kelas')
                    ->where('is_aktif', true)
                    ->where('id_ruang', $idRuang)
                    ->where('id_kelas', '<>', $idKelas);
                $sudahDipakai = ($kelas->id_tahun_ajaran === null
                    ? $kelasLainDenganRuang->whereNull('id_tahun_ajaran')
                    : $kelasLainDenganRuang->where('id_tahun_ajaran', $kelas->id_tahun_ajaran))
                    ->exists();

                if ($sudahDipakai) {
                    throw ValidationException::withMessages([
                        'id_ruang' => 'Ruang tersebut sudah ditetapkan pada kelas aktif lain di tahun ajaran ini.',
                    ]);
                }
            }

            DB::table('kelas')
                ->where('id_kelas', $idKelas)
                ->update(['id_ruang' => $idRuang]);
        });

        return redirect()->route('sarpras.dashboard')->with('success', 'Penempatan ruang kelas berhasil diperbarui.');
    }
}
