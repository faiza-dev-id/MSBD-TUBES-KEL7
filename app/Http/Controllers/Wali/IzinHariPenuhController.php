<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wali\SaveFullDayExcuseRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class IzinHariPenuhController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'id_kelas' => ['nullable', 'integer', 'min:1'],
        ]);
        $tanggal = $filters['tanggal'] ?? now()->toDateString();
        $guruId = DB::table('guru')
            ->where('id_pengguna', $request->user()->id_pengguna)
            ->where('is_aktif', true)
            ->value('id_guru');
        $semesterId = DB::table('semester')->where('is_aktif', true)->value('id_semester');

        abort_unless($guruId && $semesterId, 404);

        $kelasWali = DB::table('penugasan_wali_kelas as pw')
            ->join('kelas as k', 'k.id_kelas', '=', 'pw.id_kelas')
            ->where('pw.id_guru', $guruId)
            ->where('pw.id_semester', $semesterId)
            ->orderBy('k.nama_kelas')
            ->get(['k.id_kelas', 'k.nama_kelas']);

        $kelas = $kelasWali->firstWhere('id_kelas', (int) ($filters['id_kelas'] ?? 0)) ?? $kelasWali->first();
        if (isset($filters['id_kelas']) && ! $kelas) {
            abort(404);
        }

        $students = [];
        $ringkasan = collect();
        $anomali = collect();
        $sesiBelumDiabsen = collect();
        if ($kelas) {
            if (DB::getDriverName() === 'pgsql') {
                $ringkasan = DB::table('vw_ringkasan_sesi_absensi')
                    ->where('id_kelas', $kelas->id_kelas)
                    ->where('id_semester', $semesterId)
                    ->where('tanggal', $tanggal)
                    ->orderBy('jam_ke')
                    ->get([
                        'jam_ke', 'nama_mapel', 'jumlah_siswa', 'hadir', 'sakit',
                        'izin', 'alpa', 'terlambat', 'belum_dicatat',
                    ]);
                $anomali = DB::table('vw_anomali_absensi_harian')
                    ->where('id_kelas', $kelas->id_kelas)
                    ->where('tanggal', $tanggal)
                    ->orderBy('jam_status_berikutnya')
                    ->get([
                        'nama_lengkap', 'jam_hadir_atau_terlambat',
                        'status_sebelumnya', 'jam_status_berikutnya', 'status_berikutnya',
                    ]);
            }

            if (DB::getDriverName() === 'pgsql' && $tanggal === today()->toDateString()) {
                $sesiBelumDiabsen = DB::table('vw_sesi_belum_diabsen')
                    ->where('id_kelas', $kelas->id_kelas)
                    ->orderBy('jam_ke')
                    ->get(['jam_ke', 'nama_mapel', 'jam_mulai', 'jam_selesai']);
            }

            $students = DB::table('keanggotaan_kelas as kk')
                ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
                ->leftJoin('izin_hari_penuh as izin', function ($join) use ($tanggal) {
                    $join->on('izin.id_siswa', '=', 'kk.id_siswa')
                        ->where('izin.tanggal', '=', $tanggal);
                })
                ->where('kk.id_kelas', $kelas->id_kelas)
                ->where('kk.id_semester', $semesterId)
                ->where('kk.status', 'aktif')
                ->orderBy('s.nama_lengkap')
                ->get([
                    's.id_siswa', 's.nama_lengkap', 's.nisn',
                    'izin.status as status_izin', 'izin.keterangan',
                ])
                ->map(static fn ($student): array => [
                    'id' => (int) $student->id_siswa,
                    'nama' => $student->nama_lengkap,
                    'nisn' => $student->nisn ?? '-',
                    'status' => $student->status_izin ?? '',
                    'keterangan' => $student->keterangan ?? '',
                ])
                ->all();
        }

        return response()->view('wali.izin-hari-penuh', compact(
            'tanggal',
            'kelasWali',
            'kelas',
            'students',
            'ringkasan',
            'anomali',
            'sesiBelumDiabsen'
        ));
    }

    public function store(SaveFullDayExcuseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tanggal = Carbon::createFromFormat('Y-m-d', $data['tanggal'])->startOfDay();

        if ($tanggal->isFuture() || $tanggal->isWeekend()) {
            throw ValidationException::withMessages([
                'tanggal' => 'Izin/sakit hanya dapat dicatat untuk hari efektif yang sudah terjadi.',
            ]);
        }

        if (DB::table('kalender_akademik')->whereDate('tanggal', $data['tanggal'])->where('jenis', 'libur')->exists()) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal tersebut ditandai sebagai hari libur akademik.']);
        }

        $guruId = DB::table('guru')
            ->where('id_pengguna', $request->user()->id_pengguna)
            ->where('is_aktif', true)
            ->value('id_guru');
        $semesterId = DB::table('semester')->where('is_aktif', true)->value('id_semester');
        abort_unless($guruId && $semesterId, 404);

        $waliMemilikiSiswa = DB::table('penugasan_wali_kelas as pw')
            ->join('keanggotaan_kelas as kk', function ($join) {
                $join->on('kk.id_kelas', '=', 'pw.id_kelas')
                    ->on('kk.id_semester', '=', 'pw.id_semester');
            })
            ->where('pw.id_guru', $guruId)
            ->where('pw.id_kelas', $data['id_kelas'])
            ->where('pw.id_semester', $semesterId)
            ->where('kk.id_siswa', $data['id_siswa'])
            ->where('kk.status', 'aktif')
            ->where(function ($query) use ($data) {
                $query->whereNull('kk.tanggal_mulai')->orWhere('kk.tanggal_mulai', '<=', $data['tanggal']);
            })
            ->where(function ($query) use ($data) {
                $query->whereNull('kk.tanggal_selesai')->orWhere('kk.tanggal_selesai', '>=', $data['tanggal']);
            })
            ->exists();
        abort_unless($waliMemilikiSiswa, 404);

        if (blank($data['status'] ?? null)) {
            DB::table('izin_hari_penuh')
                ->where('id_siswa', $data['id_siswa'])
                ->where('tanggal', $data['tanggal'])
                ->delete();
        } else {
            DB::table('izin_hari_penuh')->upsert(
                [[
                    'id_siswa' => $data['id_siswa'],
                    'tanggal' => $data['tanggal'],
                    'status' => $data['status'],
                    'keterangan' => trim((string) $data['keterangan']),
                    'id_pencatat' => $guruId,
                ]],
                ['id_siswa', 'tanggal'],
                ['status', 'keterangan', 'id_pencatat']
            );
        }

        return redirect()
            ->route('wali.izin-hari-penuh', ['tanggal' => $data['tanggal'], 'id_kelas' => $data['id_kelas']])
            ->with('success', blank($data['status'] ?? null)
                ? 'Catatan izin/sakit sehari berhasil dihapus.'
                : 'Izin/sakit sehari berhasil disimpan.');
    }
}
