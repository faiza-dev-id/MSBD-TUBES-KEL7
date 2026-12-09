<?php

namespace App\Http\Controllers;

use App\Services\KartuPelajarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class KartuPelajarController extends Controller
{
    public function tuIndex(Request $request)
    {
        $kelas = DB::table('kelas as k')
            ->join('keanggotaan_kelas as kk', 'kk.id_kelas', '=', 'k.id_kelas')
            ->join('semester as sm', 'sm.id_semester', '=', 'kk.id_semester')
            ->where('k.is_aktif', true)
            ->where('kk.status', 'aktif')
            ->where('sm.is_aktif', true)
            ->distinct()
            ->orderBy('k.nama_kelas')
            ->get(['k.id_kelas', 'k.nama_kelas']);

        $selectedClassId = null;
        $requestedClassId = $request->query('id_kelas');

        if ($requestedClassId !== null && $requestedClassId !== '') {
            $validatedClassId = is_string($requestedClassId)
                ? filter_var($requestedClassId, FILTER_VALIDATE_INT)
                : false;

            if (
                $validatedClassId === false
                || $validatedClassId < 1
                || ! $kelas->contains(fn ($item): bool => (int) $item->id_kelas === $validatedClassId)
            ) {
                return redirect()
                    ->route('tu.kartu')
                    ->with('error', 'Kelas yang dipilih tidak tersedia pada semester aktif.');
            }

            $selectedClassId = $validatedClassId;
        }

        $students = DB::table('siswa as s')
            ->join('status_siswa as st', 'st.id_status_siswa', '=', 's.id_status_siswa')
            ->where('st.kode_status', 'aktif')
            ->when($selectedClassId !== null, function ($query) use ($selectedClassId): void {
                $query->whereExists(function ($membership) use ($selectedClassId): void {
                    $membership->selectRaw('1')
                        ->from('keanggotaan_kelas as kk')
                        ->join('semester as sm', 'sm.id_semester', '=', 'kk.id_semester')
                        ->whereColumn('kk.id_siswa', 's.id_siswa')
                        ->where('kk.id_kelas', $selectedClassId)
                        ->where('kk.status', 'aktif')
                        ->where('sm.is_aktif', true);
                });
            })
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('kartu_pelajar as kp')
                    ->whereColumn('kp.id_siswa', 's.id_siswa')
                    ->whereIn('kp.status', ['antrean', 'tercetak', 'aktif']);
            })
            ->select(['s.id_siswa', 's.nis', 's.nisn', 's.nama_lengkap'])
            ->selectSub(
                DB::table('dokumen_siswa')
                    ->whereColumn('id_siswa', 's.id_siswa')
                    ->where('jenis_dokumen', 'Pas Foto 3x4')
                    ->where('is_aktif', true)
                    ->selectRaw('COUNT(*)')
                    ->limit(1),
                'jumlah_foto_aktif'
            )
            ->orderBy('s.nama_lengkap')
            ->get();

        $queue = DB::table('kartu_pelajar as kp')
            ->join('siswa as s', 's.id_siswa', '=', 'kp.id_siswa')
            ->whereIn('kp.status', ['antrean', 'tercetak'])
            ->orderBy('s.nama_lengkap')
            ->get([
                'kp.id_kartu',
                'kp.nomor_kartu',
                'kp.status',
                'kp.tahun_terbit',
                's.nama_lengkap',
                's.nisn',
            ]);

        $activeCards = DB::table('kartu_pelajar as kp')
            ->join('siswa as s', 's.id_siswa', '=', 'kp.id_siswa')
            ->whereIn('kp.status', ['aktif', 'tercetak', 'hilang'])
            ->orderBy('s.nama_lengkap')
            ->get(['kp.id_kartu', 'kp.nomor_kartu', 'kp.status', 's.nama_lengkap']);

        $requests = DB::table('kartu_cetak_ulang as r')
            ->join('kartu_pelajar as kp', 'kp.id_kartu', '=', 'r.id_kartu')
            ->join('siswa as s', 's.id_siswa', '=', 'kp.id_siswa')
            ->where('r.status', 'menunggu')
            ->orderBy('r.diajukan_pada')
            ->get(['r.id_permintaan', 'r.alasan', 'r.diajukan_pada', 'kp.nomor_kartu', 's.nama_lengkap']);

        return view('kartu.tu', compact('students', 'queue', 'activeCards', 'requests', 'kelas', 'selectedClassId'));
    }

    public function terbitkan(Request $request)
    {
        $data = $request->validate([
            'id_siswa' => ['required', 'array', 'min:1', 'max:200'],
            'id_siswa.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data['id_siswa'] as $idSiswa) {
                DB::statement('CALL public.sp_terbitkan_kartu(?, ?)', [
                    (int) $idSiswa,
                    (int) session('id_pengguna'),
                ]);
            }
        });

        return redirect()->route('tu.kartu')->with('success', count($data['id_siswa']).' kartu masuk ke antrean cetak.');
    }

    public function cetak(Request $request, KartuPelajarService $service): Response
    {
        $data = $request->validate([
            'id_kartu' => ['required', 'array', 'min:1', 'max:200'],
            'id_kartu.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        return $service->downloadUntukTu(
            array_map('intval', $data['id_kartu']),
            $request
        );
    }

    public function ajukanCetakUlang(Request $request, int $idKartu)
    {
        $data = $request->validate([
            'kondisi' => ['required', 'in:hilang,rusak,perubahan_data'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $idKartu): void {
            $card = DB::table('kartu_pelajar')
                ->where('id_kartu', $idKartu)
                ->lockForUpdate()
                ->first(['id_kartu', 'status']);
            if (! $card || $card->status === 'dicabut') {
                throw ValidationException::withMessages([
                    'kartu' => 'Kartu tidak tersedia untuk permintaan cetak ulang.',
                ]);
            }

            $pending = DB::table('kartu_cetak_ulang')
                ->where('id_kartu', $idKartu)
                ->where('status', 'menunggu')
                ->exists();
            if ($pending) {
                throw ValidationException::withMessages([
                    'kartu' => 'Permintaan cetak ulang kartu ini masih menunggu persetujuan.',
                ]);
            }

            DB::table('kartu_cetak_ulang')->insert([
                'id_kartu' => $idKartu,
                'id_pengaju' => (int) session('id_pengguna'),
                'kondisi' => $data['kondisi'],
                'alasan' => $data['alasan'],
                'status' => 'menunggu',
                'diajukan_pada' => now(),
            ]);
            if ($data['kondisi'] === 'hilang') {
                DB::table('kartu_pelajar')
                    ->where('id_kartu', $idKartu)
                    ->update(['status' => 'hilang']);
            }
        });

        return redirect()->route('tu.kartu')->with('success', 'Permintaan cetak ulang dikirim kepada PKS 2.');
    }

    public function pksIndex()
    {
        $requests = DB::table('kartu_cetak_ulang as r')
            ->join('kartu_pelajar as kp', 'kp.id_kartu', '=', 'r.id_kartu')
            ->join('siswa as s', 's.id_siswa', '=', 'kp.id_siswa')
            ->leftJoin('pengguna as p', 'p.id_pengguna', '=', 'r.id_pengaju')
            ->where('r.status', 'menunggu')
            ->orderBy('r.diajukan_pada')
            ->get([
                'r.id_permintaan',
                'r.id_kartu',
                'r.alasan',
                'r.kondisi',
                'r.diajukan_pada',
                'kp.nomor_kartu',
                's.nama_lengkap',
                'p.username as pengaju',
            ]);

        $cards = DB::table('kartu_pelajar as kp')
            ->join('siswa as s', 's.id_siswa', '=', 'kp.id_siswa')
            ->whereIn('kp.status', ['antrean', 'tercetak', 'aktif', 'hilang'])
            ->orderBy('s.nama_lengkap')
            ->get(['kp.status', 'kp.berlaku_sampai', 'kp.nomor_kartu', 's.nama_lengkap']);

        return view('kartu.kesiswaan', compact('requests', 'cards'));
    }

    public function putuskanCetakUlang(Request $request, int $idPermintaan)
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:setujui,tolak'],
            'catatan_keputusan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $idPermintaan): void {
            $requestCetak = DB::table('kartu_cetak_ulang')
                ->where('id_permintaan', $idPermintaan)
                ->lockForUpdate()
                ->first();

            if (! $requestCetak || $requestCetak->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'keputusan' => 'Permintaan cetak ulang ini sudah diputuskan atau tidak ditemukan.',
                ]);
            }

            $approved = $data['keputusan'] === 'setujui';
            DB::table('kartu_cetak_ulang')
                ->where('id_permintaan', $idPermintaan)
                ->update([
                    'status' => $approved ? 'disetujui' : 'ditolak',
                    'id_penyetuju' => (int) session('id_pengguna'),
                    'catatan_keputusan' => $data['catatan_keputusan'] ?? null,
                    'diputuskan_pada' => now(),
                ]);

            if ($approved) {
                DB::table('kartu_pelajar')
                    ->where('id_kartu', $requestCetak->id_kartu)
                    ->update([
                        'status' => 'antrean',
                        'alasan_cetak_ulang' => $requestCetak->alasan,
                        'id_penyetuju_cetak_ulang' => (int) session('id_pengguna'),
                    ]);
            } elseif ($requestCetak->kondisi === 'hilang') {
                DB::table('kartu_pelajar')
                    ->where('id_kartu', $requestCetak->id_kartu)
                    ->update(['status' => 'hilang']);
            }
        });

        return redirect()->route('kesiswaan.kartu')->with('success', $data['keputusan'] === 'setujui'
            ? 'Cetak ulang disetujui dan kartu masuk ke antrean TU.'
            : 'Permintaan cetak ulang ditolak.');
    }

    public function digitalSiswa(KartuPelajarService $service)
    {
        $card = $service->digitalMilikSiswa((int) session('id_pengguna'));

        return view('kartu.digital', compact('card'));
    }

    public function pdfSiswa(Request $request, KartuPelajarService $service): Response
    {
        return $service->downloadMilikSiswa((int) session('id_pengguna'), $request);
    }
}
