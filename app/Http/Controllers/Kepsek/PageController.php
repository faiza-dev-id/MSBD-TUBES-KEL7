<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Concerns\PageControllerSupport;
use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\LogAudit;
use App\Models\LogLogin;
use App\Models\MutasiSiswa;
use App\Models\Pengguna;
use App\Models\Role;
use App\Models\Staf;
use App\Services\PengumumanService;
use App\Support\TahunAjaranStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    use PageControllerSupport;

    public function mutasiKepsek()
    {
        return $this->halamanMutasi('kepsek');
    }

    // ---- KEPALA SEKOLAH ----
    public function kepsekDashboard(Request $request, PengumumanService $pengumuman)
    {
        $periode = $this->periodeAktifSekarang();

        $statistik = [
            'siswa_aktif' => DB::table('siswa as s')
                ->join('status_siswa as st', 'st.id_status_siswa', '=', 's.id_status_siswa')
                ->where('st.kode_status', 'aktif')
                ->count(),
            'total_guru' => DB::table('guru')->count(),
            'total_pendaftar' => DB::table('pendaftaran_ppdb')->count('id_pendaftaran'),
            'disahkan' => DB::table('pendaftaran_ppdb')
                ->where('status_pendaftaran', 'diterima')
                ->count('id_pendaftaran'),
            'kelengkapan' => null,
            'rata_verifikasi' => null,
        ];

        if ($periode) {
            $rekap = DB::table('keanggotaan_kelas as kk')
                ->where('kk.status', 'aktif')
                ->leftJoin('konfirmasi_data as cd', function ($join) use ($periode) {
                    $join->on('cd.id_siswa', '=', 'kk.id_siswa')
                        ->where('cd.id_periode_update', '=', $periode->id_periode_update);
                })
                ->leftJoin('pengajuan_perubahan as pp', function ($join) use ($periode) {
                    $join->on('pp.id_siswa', '=', 'kk.id_siswa')
                        ->where('pp.id_periode_update', '=', $periode->id_periode_update);
                })
                ->select(
                    DB::raw('COUNT(DISTINCT kk.id_siswa) AS total'),
                    DB::raw("COUNT(DISTINCT kk.id_siswa) FILTER (WHERE cd.status = 'dikonfirmasi') AS konfirmasi"),
                    DB::raw("COUNT(DISTINCT kk.id_siswa) FILTER (WHERE pp.status_pengajuan = 'menunggu') AS pengajuan")
                )
                ->first();

            if ($rekap && (int) $rekap->total > 0) {
                $statistik['kelengkapan'] = (int) round(
                    (((int) $rekap->konfirmasi + (int) $rekap->pengajuan) / (int) $rekap->total) * 100
                );
            }
        }

        $durasi = DB::table('pendaftaran_ppdb')
            ->whereNotNull('diperiksa_pada')
            ->whereNotNull('diajukan_pada')
            ->selectRaw('AVG(EXTRACT(EPOCH FROM (diperiksa_pada - diajukan_pada)) / 86400) AS rata_hari')
            ->first();

        if ($durasi && $durasi->rata_hari !== null) {
            $statistik['rata_verifikasi'] = (int) round((float) $durasi->rata_hari);
        }

        $filterKelas = $this->rekapKelengkapanKelas($request, $periode, 'kelas_kepsek_page', 'kelas');

        $semesterAktifId = TahunAjaranStatus::semesterAktifId();
        $siswaPerKelas = $semesterAktifId
            ? DB::table('keanggotaan_kelas as kk')
                ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
                ->join('tingkat as t', 't.id_tingkat', '=', 'k.id_tingkat')
                ->where('kk.id_semester', $semesterAktifId)
                ->where('kk.status', 'aktif')
                ->groupBy('t.nama_tingkat', 'k.nama_kelas')
                ->orderBy('t.nama_tingkat')
                ->orderBy('k.nama_kelas')
                ->get([
                    't.nama_tingkat',
                    'k.nama_kelas',
                    DB::raw('COUNT(DISTINCT kk.id_siswa) AS jumlah_siswa'),
                ])
            : collect();

        $periodePenilaian = DB::table('periode_penilaian')
            ->where('status', 'dibuka')
            ->orderBy('urutan')
            ->first(['id_periode_penilaian', 'label']);
        $progresNilai = $periodePenilaian
            ? DB::table('vw_progres_nilai')
                ->where('id_periode_penilaian', $periodePenilaian->id_periode_penilaian)
                ->orderBy('persen')
                ->orderBy('nama_kelas')
                ->limit(8)
                ->get(['nama_kelas', 'nama_mapel', 'nama_guru', 'terisi', 'jumlah_siswa', 'persen'])
            : collect();

        $raporMenunggu = DB::table('rapor')
            ->where('status', 'diajukan')
            ->count();
        $kelasRaporMenunggu = DB::table('rapor as r')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
            ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
            ->where('r.status', 'diajukan')
            ->groupBy('k.nama_kelas')
            ->orderBy('k.nama_kelas')
            ->limit(6)
            ->get(['k.nama_kelas', DB::raw('COUNT(DISTINCT r.id_rapor) AS jumlah')]);

        $rekapKehadiran = DB::table('vw_rekap_absensi_siswa')
            ->selectRaw('COALESCE(SUM(hadir + terlambat), 0) AS hadir, COALESCE(SUM(hadir + sakit + izin + alpa + terlambat), 0) AS total')
            ->first();
        $rataKehadiran = (int) $rekapKehadiran->total > 0
            ? round(((int) $rekapKehadiran->hadir / (int) $rekapKehadiran->total) * 100, 1)
            : null;

        $auditTerbaru = DB::table('log_audit')
            ->orderByDesc('waktu')
            ->limit(5)
            ->get(['nama_tabel', 'operasi', 'username_pengubah', 'waktu']);

        $mutasiMenunggu = MutasiSiswa::query()
            ->with('siswa:id_siswa,nama_lengkap')
            ->where('status', 'menunggu')
            ->orderByDesc('tgl_pengajuan')
            ->limit(5)
            ->get()
            ->map(fn (MutasiSiswa $m) => [
                'id' => $m->id_mutasi,
                'nama' => $m->siswa?->nama_lengkap ?? '-',
                'jenis' => match ($m->jenis) {
                    'pindah_masuk' => 'Pindah masuk',
                    'pindah_keluar' => 'Pindah keluar',
                    'keluar' => 'Keluar',
                    default => $m->jenis,
                },
                'tgl' => $m->tgl_pengajuan
                    ? Carbon::parse($m->tgl_pengajuan)->locale('id')->translatedFormat('d M Y')
                    : '-',
            ]);

        $totalMutasiMenunggu = MutasiSiswa::where('status', 'menunggu')->count();

        return view('kepsek.dashboard', [
            'kelas' => $filterKelas['kelas'],
            'filterKelas' => $filterKelas,
            'statistik' => $statistik,
            'mutasiMenunggu' => $mutasiMenunggu,
            'totalMutasiMenunggu' => $totalMutasiMenunggu,
            'siswaPerKelas' => $siswaPerKelas,
            'periodePenilaian' => $periodePenilaian,
            'progresNilai' => $progresNilai,
            'raporMenunggu' => $raporMenunggu,
            'kelasRaporMenunggu' => $kelasRaporMenunggu,
            'rataKehadiran' => $rataKehadiran,
            'auditTerbaru' => $auditTerbaru,
            'tahunAktif' => DB::table('tahun_ajaran')
                ->where('is_aktif', true)
                ->orderByDesc('tanggal_mulai')
                ->value('nama_tahun_ajaran'),
            'pengumumanAktif' => DB::getDriverName() === 'pgsql'
                ? $pengumuman->aktifUntuk((int) session('id_pengguna'), 'kepsek')
                : collect(),
        ]);
    }

    public function pengguna(Request $request)
    {
        $cari = trim($request->query('cari', ''));

        $pengguna = Pengguna::query()
            ->select(['id_pengguna', 'id_role', 'username', 'terakhir_login', 'is_aktif'])
            ->with([
                'role:id_role,nama_role',
                'guru:id_guru,id_pengguna,nama_guru',
                'staf:id_staf,id_pengguna,nama_staf',
            ])
            ->whereHas('role', fn ($query) => $query->whereIn('nama_role', ['tu', 'wali_kelas']))
            ->orderBy('username')
            ->get()
            ->map(function ($u) {
                $guru = $u->guru->first();
                $staf = $u->staf->first();

                return [
                    'id_pengguna' => $u->id_pengguna,
                    'nama' => $guru->nama_guru
                        ?? $staf->nama_staf
                        ?? $u->username,
                    'username' => $u->username,
                    'role' => ($u->role->nama_role ?? null) === 'wali_kelas'
                        ? 'Wali Kelas'
                        : 'Tata Usaha',
                    'login' => $u->terakhir_login ?? '-',
                    'aktif' => (bool) $u->is_aktif,
                ];
            });

        if ($cari !== '') {
            $pengguna = $pengguna->filter(function ($u) use ($cari) {
                return stripos($u['nama'], $cari) !== false
                    || stripos($u['username'], $cari) !== false
                    || stripos($u['role'], $cari) !== false;
            })->values();
        }

        return view('admin.pengguna', compact('pengguna', 'cari'));
    }

    public function penggunaSimpan(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', 'unique:pengguna,username'],
            'id_role' => ['required', 'integer', Rule::in(Role::whereIn('nama_role', ['tu', 'wali_kelas'])->pluck('id_role')->all())],
            'nip' => ['nullable', 'string', 'max:40'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'id_rumpun' => ['nullable', 'integer', Rule::exists('rumpun_mapel', 'id_rumpun')],
        ]);

        $role = Role::findOrFail($data['id_role']);

        if (! in_array($role->nama_role, ['tu', 'wali_kelas'], true)) {
            return back()
                ->withInput()
                ->withErrors([
                    'id_role' => 'Akun yang dapat ditambahkan hanya Wali Kelas atau Tata Usaha.',
                ]);
        }

        if ($role->nama_role === 'wali_kelas' && empty($data['id_rumpun'])) {
            return back()
                ->withInput()
                ->withErrors([
                    'id_rumpun' => 'Rumpun mapel wajib dipilih untuk akun Wali Kelas.',
                ]);
        }

        DB::transaction(function () use ($data, $role) {
            $pengguna = Pengguna::create([
                'id_role' => $role->id_role,
                'username' => $data['username'],
                'password_hash' => Hash::make($data['password']),
                'is_aktif' => true,
                'dibuat_pada' => now(),
                'diubah_pada' => now(),
            ]);

            DB::table('pengguna_role')->upsert(
                [[
                    'id_pengguna' => $pengguna->id_pengguna,
                    'id_role' => $role->id_role,
                    'sumber' => 'manual',
                ]],
                ['id_pengguna', 'id_role'],
                ['sumber']
            );

            if ($role->nama_role === 'wali_kelas') {
                Guru::create([
                    'id_pengguna' => $pengguna->id_pengguna,
                    'id_rumpun' => (int) $data['id_rumpun'],
                    'nip' => $data['nip'] ?: null,
                    'nama_guru' => $data['nama'],
                    'no_telepon' => $data['no_hp'] ?: null,
                    'is_aktif' => true,
                ]);
            } elseif ($role->nama_role === 'tu') {
                Staf::create([
                    'id_pengguna' => $pengguna->id_pengguna,
                    'nama_staf' => $data['nama'],
                    'jabatan' => 'Tata Usaha',
                    'no_telepon' => $data['no_hp'] ?: null,
                    'is_aktif' => true,
                ]);
            }
        });

        return redirect()
            ->route('admin.pengguna')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function penggunaTambah()
    {
        $roles = Role::whereIn('nama_role', ['wali_kelas', 'tu'])->orderBy('id_role')->get();
        $rumpun = DB::table('rumpun_mapel')->orderBy('nama')->get(['id_rumpun', 'nama']);

        return view('admin.pengguna-tambah', compact('roles', 'rumpun'));
    }

    public function penggunaEdit($id)
    {
        $user = Pengguna::query()
            ->select(['id_pengguna', 'id_role', 'username'])
            ->with([
                'role:id_role,nama_role',
                'guru:id_guru,id_pengguna,nama_guru,nip,no_telepon,id_rumpun',
                'staf:id_staf,id_pengguna,nama_staf,no_telepon',
            ])
            ->findOrFail($id);

        $roles = Role::whereIn('nama_role', ['wali_kelas', 'tu'])->orderBy('id_role')->get();
        $rumpun = DB::table('rumpun_mapel')->orderBy('nama')->get(['id_rumpun', 'nama']);

        $guru = $user->guru->first();
        $staf = $user->staf->first();

        $dataPengguna = [
            'id_pengguna' => $user->id_pengguna,
            'nama' => $guru->nama_guru
                ?? $staf->nama_staf
                ?? $user->username,
            'username' => $user->username,
            'id_role' => $user->id_role,
            'nip' => $guru->nip ?? '',
            'no_hp' => $guru->no_telepon
                ?? $staf->no_telepon
                ?? '',
            'id_rumpun' => $guru->id_rumpun ?? null,
        ];

        return view('admin.pengguna-edit', [
            'user' => $dataPengguna,
            'roles' => $roles,
            'rumpun' => $rumpun,
        ]);
    }

    public function penggunaUpdate(Request $request, $id)
    {
        $user = Pengguna::findOrFail($id);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'username' => [
                'required',
                'string',
                'max:100',
                Rule::unique('pengguna', 'username')
                    ->ignore($user->id_pengguna, 'id_pengguna'),
            ],
            'id_role' => ['required', 'integer', 'exists:role,id_role'],
            'nip' => ['nullable', 'string', 'max:40'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'id_rumpun' => ['nullable', 'integer', Rule::exists('rumpun_mapel', 'id_rumpun')],
        ]);

        $role = Role::findOrFail($data['id_role']);

        if ($role->nama_role === 'siswa') {
            return back()->withInput()->withErrors([
                'id_role' => 'Peran siswa tidak dapat dipilih melalui form ini.',
            ]);
        }

        $guru = Guru::where('id_pengguna', $user->id_pengguna)->first();
        $idRumpun = $data['id_rumpun'] ?? $guru?->id_rumpun;
        if ($role->nama_role === 'wali_kelas' && ! $idRumpun) {
            return back()->withInput()->withErrors([
                'id_rumpun' => 'Rumpun mapel wajib dipilih untuk akun Wali Kelas.',
            ]);
        }

        DB::transaction(function () use ($user, $data, $role, $idRumpun) {
            $user->update([
                'id_role' => $role->id_role,
                'username' => $data['username'],
                'diubah_pada' => now(),
            ]);

            $guru = Guru::where(
                'id_pengguna',
                $user->id_pengguna
            )->first();

            $staf = Staf::where(
                'id_pengguna',
                $user->id_pengguna
            )->first();

            if ($role->nama_role === 'wali_kelas') {
                if ($staf) {
                    $staf->delete();
                }

                Guru::updateOrCreate(
                    ['id_pengguna' => $user->id_pengguna],
                    [
                        'id_rumpun' => (int) $idRumpun,
                        'nip' => $data['nip'] ?: null,
                        'nama_guru' => $data['nama'],
                        'no_telepon' => $data['no_hp'] ?: null,
                        'is_aktif' => true,
                    ]
                );
            } elseif (in_array($role->nama_role, ['tu', 'kepsek'])) {
                if ($guru) {
                    $guru->delete();
                }

                Staf::updateOrCreate(
                    ['id_pengguna' => $user->id_pengguna],
                    [
                        'nama_staf' => $data['nama'],
                        'jabatan' => $role->nama_role === 'tu'
                            ? 'Tata Usaha'
                            : 'Kepala Sekolah',
                        'no_telepon' => $data['no_hp'] ?: null,
                        'is_aktif' => true,
                    ]
                );
            }
        });

        return redirect()
            ->route('admin.pengguna')
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function penggunaUbahStatus($id)
    {
        $user = Pengguna::findOrFail($id);

        if ((int) session('id_pengguna') === (int) $user->id_pengguna) {
            return back()->withErrors([
                'status' => 'Kamu tidak dapat menonaktifkan akun sendiri.',
            ]);
        }

        $user->is_aktif = ! $user->is_aktif;
        $user->diubah_pada = now();
        $user->save();

        $pesan = $user->is_aktif
            ? 'Akun berhasil diaktifkan.'
            : 'Akun berhasil dinonaktifkan.';

        return redirect()
            ->route('admin.pengguna')
            ->with('success', $pesan);
    }

    public function staf()
    {
        return view('admin.staf', ['guru' => [], 'staf' => []]);
    }

    public function pengaturan()
    {
        return view('admin.pengaturan', ['set' => []]);
    }

    public function logLogin()
    {
        $log = LogLogin::query()
            ->orderByDesc('waktu')
            ->limit(100)
            ->get()
            ->map(function ($l) {
                return [
                    'waktu' => $l->waktu
                        ? Carbon::parse($l->waktu)
                            ->format('d-m-Y H:i:s')
                        : '-',
                    'user' => $l->username_dicoba ?? '-',
                    'ok' => (bool) $l->berhasil,
                    'ip' => $l->ip_address ?? '-',
                    'perangkat' => $l->user_agent ?? '-',
                ];
            });

        return view('admin.log-login', compact('log'));
    }

    public function audit()
    {
        $log = LogAudit::query()
            ->orderByDesc('waktu')
            ->limit(100)
            ->get();

        return view('admin.audit', compact('log'));
    }
}
