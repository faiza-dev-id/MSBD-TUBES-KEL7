<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\SaveHourlyAttendanceRequest;
use App\Support\TahunAjaranStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AbsensiController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'id_jadwal' => ['nullable', 'integer', 'min:1'],
        ]);
        $tanggal = $filters['tanggal'] ?? now()->toDateString();
        $semesterId = TahunAjaranStatus::semesterAktifId();
        $guruId = DB::table('guru')
            ->where('id_pengguna', $request->user()->id_pengguna)
            ->where('is_aktif', true)
            ->value('id_guru');

        abort_unless($semesterId && $guruId, 404);

        $jadwal = DB::table('jadwal_pelajaran as j')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
            ->join('kelas as k', 'k.id_kelas', '=', 'j.id_kelas')
            ->where('j.id_semester', $semesterId)
            ->where('j.id_guru', $guruId)
            ->where('j.hari', Carbon::parse($tanggal)->dayOfWeekIso)
            ->where('m.jenis', 'akademik')
            ->orderBy('j.jam_ke')
            ->get([
                'j.id_jadwal', 'j.id_kelas', 'j.id_semester', 'j.id_mata_pelajaran',
                'j.id_penugasan_mengajar', 'j.jam_ke', 'j.jam_mulai', 'j.jam_selesai',
                'k.nama_kelas', 'm.nama_mapel',
            ]);

        $selected = null;
        $students = [];
        $statusLabels = DB::table('status_kehadiran')->orderBy('id_status_hadir')->get(['kode', 'nama_status']);

        if (isset($filters['id_jadwal'])) {
            $selected = $jadwal->firstWhere('id_jadwal', (int) $filters['id_jadwal']);
            abort_unless($selected, 404);
            $selected->status_sesi = DB::table('sesi_absensi')
                ->where('id_jadwal', $selected->id_jadwal)
                ->where('tanggal', $tanggal)
                ->value('status_sesi');
            $students = $this->studentRows($selected, $tanggal);
        }

        return response()->view('guru.absensi-per-jam', compact(
            'tanggal',
            'jadwal',
            'selected',
            'students',
            'statusLabels'
        ));
    }

    public function store(SaveHourlyAttendanceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tanggal = Carbon::createFromFormat('Y-m-d', $data['tanggal'])->startOfDay();
        $guruId = DB::table('guru')
            ->where('id_pengguna', $request->user()->id_pengguna)
            ->where('is_aktif', true)
            ->value('id_guru');

        abort_unless($guruId, 404);
        $guruId = (int) $guruId;
        $this->assertEffectiveDate($tanggal);

        if ($tanggal->isFuture()) {
            throw ValidationException::withMessages(['tanggal' => 'Absensi tidak dapat dicatat untuk tanggal mendatang.']);
        }

        $batasEdit = (int) config('absensi.batas_edit_hari', 7);
        if ($tanggal->diffInDays(today()) > $batasEdit) {
            throw ValidationException::withMessages(['tanggal' => 'Batas waktu pengisian absensi telah lewat.']);
        }

        $jadwal = DB::table('jadwal_pelajaran as j')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
            ->where('j.id_jadwal', $data['id_jadwal'])
            ->where('j.id_guru', $guruId)
            ->where('m.jenis', 'akademik')
            ->first([
                'j.id_jadwal', 'j.id_kelas', 'j.id_semester', 'j.id_mata_pelajaran',
                'j.id_penugasan_mengajar', 'j.jam_ke', 'j.hari', 'j.jam_mulai',
            ]);

        abort_unless($jadwal, 404);
        if ((int) $jadwal->hari !== $tanggal->dayOfWeekIso) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal tidak sesuai dengan hari jadwal.']);
        }

        $students = DB::table('keanggotaan_kelas as kk')
            ->where('kk.id_kelas', $jadwal->id_kelas)
            ->where('kk.id_semester', $jadwal->id_semester)
            ->where('kk.status', 'aktif')
            ->where(function ($query) use ($data) {
                $query->whereNull('kk.tanggal_mulai')->orWhere('kk.tanggal_mulai', '<=', $data['tanggal']);
            })
            ->where(function ($query) use ($data) {
                $query->whereNull('kk.tanggal_selesai')->orWhere('kk.tanggal_selesai', '>=', $data['tanggal']);
            })
            ->pluck('kk.id_siswa')
            ->map(static fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();

        if ($students === []) {
            throw ValidationException::withMessages(['status' => 'Tidak ada siswa aktif pada jadwal ini.']);
        }

        $submittedIds = collect(array_keys($data['status']))
            ->map(static fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();

        if ($students !== $submittedIds) {
            throw ValidationException::withMessages(['status' => 'Status harus diisi tepat untuk semua siswa aktif di kelas.']);
        }

        $statusIds = DB::table('status_kehadiran')->pluck('id_status_hadir', 'kode')->all();
        foreach ($data['status'] as $idSiswa => $kode) {
            if ($kode === 'T' && empty($data['waktu_tiba'][$idSiswa])) {
                throw ValidationException::withMessages([
                    "waktu_tiba.{$idSiswa}" => 'Waktu tiba wajib diisi untuk status terlambat.',
                ]);
            }
        }

        $nextSchedule = null;
        if ($request->boolean('salin_ke_jam_berikutnya')) {
            $nextSchedule = DB::table('jadwal_pelajaran as j')
                ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
                ->where('j.id_kelas', $jadwal->id_kelas)
                ->where('j.id_semester', $jadwal->id_semester)
                ->where('j.id_guru', $guruId)
                ->where('j.id_mata_pelajaran', $jadwal->id_mata_pelajaran)
                ->where('j.id_penugasan_mengajar', $jadwal->id_penugasan_mengajar)
                ->where('j.hari', $jadwal->hari)
                ->where('j.jam_ke', $jadwal->jam_ke + 1)
                ->where('m.jenis', 'akademik')
                ->first(['j.id_jadwal']);

            if (! $nextSchedule) {
                throw ValidationException::withMessages([
                    'salin_ke_jam_berikutnya' => 'Tidak ada slot berurutan untuk mapel dan kelas yang sama.',
                ]);
            }
        }

        DB::transaction(function () use ($data, $tanggal, $jadwal, $guruId, $students, $statusIds, $nextSchedule): void {
            $this->saveSession($jadwal, $data, $tanggal, $guruId, $students, $statusIds);

            if ($nextSchedule) {
                $next = DB::table('jadwal_pelajaran as j')
                    ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
                    ->where('j.id_jadwal', $nextSchedule->id_jadwal)
                    ->where('m.jenis', 'akademik')
                    ->first([
                        'j.id_jadwal', 'j.id_kelas', 'j.id_semester', 'j.id_mata_pelajaran',
                        'j.id_penugasan_mengajar', 'j.jam_ke', 'j.hari', 'j.jam_mulai',
                    ]);

                if (! $next) {
                    throw new \RuntimeException('Jadwal berikutnya tidak ditemukan saat menyimpan absensi.');
                }

                $this->saveSession($next, $data, $tanggal, $guruId, $students, $statusIds);
            }
        });

        $redirectScheduleId = $nextSchedule->id_jadwal ?? $jadwal->id_jadwal;

        return redirect()
            ->route('guru.absensi', ['tanggal' => $data['tanggal'], 'id_jadwal' => $redirectScheduleId])
            ->with('success', $nextSchedule
                ? 'Absensi tersimpan dan diterapkan ke jam berikutnya.'
                : 'Absensi per jam berhasil disimpan.');
    }

    private function studentRows(object $jadwal, string $tanggal): array
    {
        $students = DB::table('keanggotaan_kelas as kk')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->where('kk.id_kelas', $jadwal->id_kelas)
            ->where('kk.id_semester', $jadwal->id_semester)
            ->where('kk.status', 'aktif')
            ->where(function ($query) use ($tanggal) {
                $query->whereNull('kk.tanggal_mulai')->orWhere('kk.tanggal_mulai', '<=', $tanggal);
            })
            ->where(function ($query) use ($tanggal) {
                $query->whereNull('kk.tanggal_selesai')->orWhere('kk.tanggal_selesai', '>=', $tanggal);
            })
            ->orderBy('s.nama_lengkap')
            ->get(['s.id_siswa', 's.nama_lengkap', 's.nisn']);

        if ($students->isEmpty()) {
            return [];
        }

        $idSiswa = $students->pluck('id_siswa')->all();
        $sesi = DB::table('sesi_absensi')
            ->where('id_jadwal', $jadwal->id_jadwal)
            ->where('tanggal', $tanggal)
            ->first(['id_sesi', 'status_sesi']);
        $detail = $sesi
            ? DB::table('detail_absensi as da')
                ->join('status_kehadiran as sh', 'sh.id_status_hadir', '=', 'da.id_status_hadir')
                ->where('da.id_sesi', $sesi->id_sesi)
                ->get(['da.id_siswa', 'sh.kode', 'da.waktu_tiba', 'da.keterangan'])
                ->keyBy('id_siswa')
            : collect();
        $izin = DB::table('izin_hari_penuh')
            ->where('tanggal', $tanggal)
            ->whereIn('id_siswa', $idSiswa)
            ->pluck('status', 'id_siswa');

        return $students->map(static function ($student) use ($detail, $izin): array {
            $recorded = $detail->get($student->id_siswa);

            return [
                'id' => (int) $student->id_siswa,
                'nama' => $student->nama_lengkap,
                'nisn' => $student->nisn ?? '-',
                'status' => $recorded->kode ?? $izin->get($student->id_siswa, 'H'),
                'waktu_tiba' => $recorded->waktu_tiba ?? '',
                'keterangan' => $recorded->keterangan ?? '',
                'prefill_izin' => ! $recorded && $izin->has($student->id_siswa),
            ];
        })->all();
    }

    private function saveSession(
        object $jadwal,
        array $data,
        Carbon $tanggal,
        int $guruId,
        array $students,
        array $statusIds
    ): void {
        DB::table('sesi_absensi')->upsert([[
            'id_jadwal' => $jadwal->id_jadwal,
            'id_kelas' => $jadwal->id_kelas,
            'id_semester' => $jadwal->id_semester,
            'id_guru_pencatat' => $guruId,
            'tanggal' => $data['tanggal'],
            'jam_dibuka' => $jadwal->jam_mulai,
            'jam_ditutup' => null,
            'status_sesi' => 'dibuka',
        ]], ['id_jadwal', 'tanggal'], ['status_sesi', 'id_guru_pencatat', 'jam_dibuka']);

        $session = DB::table('sesi_absensi')
            ->where('id_jadwal', $jadwal->id_jadwal)
            ->where('tanggal', $data['tanggal'])
            ->lockForUpdate()
            ->first(['id_sesi']);

        if (! $session) {
            throw new \RuntimeException('Sesi absensi tidak dapat dibuat atau ditemukan.');
        }

        $idSesi = (int) $session->id_sesi;

        $details = [];
        $statusCodes = [];
        foreach ($students as $idSiswa) {
            $kode = $data['status'][$idSiswa];
            $waktuTiba = $kode === 'T' ? $data['waktu_tiba'][$idSiswa] : null;
            $keterangan = trim((string) ($data['keterangan'][$idSiswa] ?? ''));
            $statusCodes[$idSiswa] = $kode;

            $details[] = [
                'id_sesi' => $idSesi,
                'id_siswa' => $idSiswa,
                'id_status_hadir' => $statusIds[$kode],
                'waktu_tiba' => $waktuTiba,
                'tanggal' => $data['tanggal'],
                'keterangan' => $keterangan === '' ? null : $keterangan,
                'waktu_dicatat' => now(),
            ];
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach ($details as $detail) {
                DB::select(
                    'SELECT public.sp_simpan_detail_absensi(?, ?, ?, ?::time, ?)',
                    [
                        $detail['id_sesi'],
                        $detail['id_siswa'],
                        $statusCodes[$detail['id_siswa']],
                        $detail['waktu_tiba'],
                        $detail['keterangan'],
                    ],
                );
            }
        } else {
            DB::table('detail_absensi')->upsert(
                $details,
                ['id_sesi', 'id_siswa'],
                ['id_status_hadir', 'waktu_tiba', 'tanggal', 'keterangan', 'waktu_dicatat'],
            );
        }

        DB::table('sesi_absensi')->where('id_sesi', $idSesi)->update([
            'status_sesi' => 'selesai',
            'jam_ditutup' => now()->format('H:i:s'),
        ]);
    }

    private function assertEffectiveDate(Carbon $tanggal): void
    {
        if ($tanggal->isWeekend()) {
            throw ValidationException::withMessages(['tanggal' => 'Absensi hanya dicatat pada hari efektif sekolah.']);
        }

        if (DB::table('kalender_akademik')->whereDate('tanggal', $tanggal->toDateString())->where('jenis', 'libur')->exists()) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal tersebut ditandai sebagai hari libur akademik.']);
        }
    }
}
