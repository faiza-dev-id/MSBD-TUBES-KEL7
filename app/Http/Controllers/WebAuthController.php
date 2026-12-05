<?php

namespace App\Http\Controllers;

use App\Models\LogLogin;
use App\Models\Pengguna;
use App\Services\PengaturanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class WebAuthController extends Controller
{
    public function login(Request $request, PengaturanService $pengaturan)
    {
        $data = $request->validate([
            'username' => 'required|string|max:100',
            'password' => 'required|string|max:255',
        ]);

        // Dari Pengaturan Sistem (DFD 1.4); bawaan 5 kali gagal, dikunci 15 menit.
        $maksGagal = max(1, (int) $pengaturan->nilai('max_login_gagal'));
        $detikKunci = max(60, (int) $pengaturan->nilai('durasi_kunci') * 60);

        $key = Str::lower($data['username']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, $maksGagal)) {
            return back()
                ->withErrors([
                    'username' => 'Terlalu banyak percobaan login. Coba lagi dalam '
                        .RateLimiter::availableIn($key)
                        .' detik.',
                ])
                ->withInput($request->only('username'));
        }

        $user = Pengguna::findForLogin($data['username']);

        $role = $user?->defaultRoleCode();
        $tujuan = $role ? $this->dashboardUrlForRole($role) : null;

        $valid = $user
            && $user->is_aktif
            && Hash::check($data['password'], $user->password_hash)
            && $tujuan !== null;

        try {
            LogLogin::create([
                'id_pengguna' => $user?->id_pengguna,
                'username_dicoba' => $data['username'],
                'berhasil' => (bool) $valid,
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'waktu' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withErrors([
                    'username' => 'Login belum dapat diproses karena pencatatan login bermasalah.',
                ])
                ->withInput($request->only('username'));
        }

        if (! $valid) {
            RateLimiter::hit($key, $detikKunci);

            return back()
                ->withErrors([
                    'username' => 'Login gagal. Periksa username dan kata sandi.',
                ])
                ->withInput($request->only('username'));
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $nama = match ($role) {
            'wali_kelas',
            'guru_mapel' => $user->guru()->value('nama_guru') ?? $user->username,
            'admin',
            'tu',
            'kepsek',
            'pks_kurikulum',
            'pks_kesiswaan',
            'pks_sarpras' => $user->staf()->value('nama_staf') ?? $user->username,
            'siswa' => $user->siswa()->value('nama_lengkap') ?? $user->username,
            default => $user->username,
        };

        $request->session()->put([
            'id_pengguna' => $user->id_pengguna,
            'username' => $user->username,
            'role' => $role,
            'role_aktif' => $role,
            'nama' => $nama,
        ]);

        $user->forceFill(['terakhir_login' => now()])->save();

        return redirect()->to($tujuan);
    }

    public function switchRole(Request $request)
    {
        $data = $request->validate([
            'role_aktif' => 'required|string|max:50',
        ]);

        $user = $request->user();
        abort_unless($user instanceof Pengguna && $user->hasRole($data['role_aktif']), 404);

        $request->session()->put([
            'role_aktif' => $data['role_aktif'],
            'role' => $data['role_aktif'],
        ]);

        return redirect()->to($this->dashboardUrlForRole($data['role_aktif']));
    }

    public function roleDashboard(Request $request)
    {
        $role = (string) $request->attributes->get('role_aktif');

        return redirect()->to($this->dashboardUrlForRole($role));
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'sandi_lama' => 'required|string',
            'sandi_baru' => [
                'required',
                'string',
                'min:8',
                'regex:/[A-Za-z]/',
                'regex:/[0-9]/',
                'different:sandi_lama',
            ],
            'sandi_ulang' => 'required|same:sandi_baru',
        ], [
            'sandi_baru.min' => 'Kata sandi baru minimal 8 karakter.',
            'sandi_baru.regex' => 'Kata sandi baru harus mengandung huruf dan angka.',
            'sandi_baru.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.',
            'sandi_ulang.same' => 'Ulangi kata sandi dengan benar.',
        ]);

        $idPengguna = $request->session()->get('id_pengguna');

        $pengguna = $request->user();

        if (
            ! $pengguna instanceof Pengguna
            || (int) $pengguna->id_pengguna !== (int) $idPengguna
            || ! $pengguna->is_aktif
        ) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'username' => 'Akun tidak ditemukan atau sudah tidak aktif.',
                ]);
        }

        if (! Hash::check(
            $request->input('sandi_lama'),
            $pengguna->password_hash
        )) {
            return back()->withErrors([
                'sandi_lama' => 'Kata sandi lama tidak benar.',
            ]);
        }

        $pengguna->password_hash = Hash::make(
            $request->input('sandi_baru')
        );
        $pengguna->diubah_pada = now();

        $pengguna->save();

        return redirect()
            ->route('akun.sandi')
            ->with('success', 'Kata sandi berhasil diubah.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Kamu berhasil keluar.')
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
    }

    private function dashboardUrlForRole(string $role): string
    {
        return match ($role) {
            'admin' => route('admin.dashboard'),
            'siswa' => route('siswa.dashboard'),
            'wali_kelas' => route('wali.dashboard'),
            'tu' => route('tu.dashboard'),
            'kepsek' => route('kepsek.dashboard'),
            'pks_kurikulum' => route('kurikulum.dashboard'),
            'pks_kesiswaan' => route('kesiswaan.dashboard'),
            'pks_sarpras' => route('sarpras.dashboard'),
            'guru_mapel' => route('guru.dashboard'),
            default => throw new \LogicException('Peran aplikasi tidak memiliki dashboard.'),
        };
    }
}
