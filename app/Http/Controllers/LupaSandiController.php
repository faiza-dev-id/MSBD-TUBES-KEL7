<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Pengguna;
use App\Models\Siswa;
use App\Models\Staf;
use App\Support\AuditContext;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Lupa kata sandi mandiri untuk seluruh role (siswa, wali kelas, Tata Usaha, Kepala Sekolah).
 *
 * Tidak memakai SMTP: identitas diverifikasi dari data profil yang sudah terdaftar,
 * lalu token sekali pakai disimpan di tabel password_reset_tokens yang sudah ada.
 * Kolom email pada tabel tersebut dipakai sebagai kunci internal
 * "reset-{id_pengguna}@lupasandi.internal" agar tidak ada perubahan skema.
 */
class LupaSandiController extends Controller
{
    private const MASA_BERLAKU_MENIT = 15;

    private const BATAS_PERCOBAAN = 5;

    private const ROLE_DIIZINKAN = ['siswa', 'wali_kelas', 'tu', 'kepsek'];

    public function showRequestForm(): View
    {
        return view('auth.lupa-sandi');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identitas' => 'required|string|max:100',
            'verifikasi' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    $nilai = trim($value);
                    $angka = preg_replace('/\D+/', '', $nilai) ?? '';
                    $hanyaKontak = preg_match('/^\+?[0-9\s().-]+$/', $nilai) === 1;
                    $nomorHp = $hanyaKontak && strlen($angka) >= 7 && strlen($angka) <= 15;
                    $nik = $hanyaKontak && strlen($angka) === 16;

                    if (filter_var($nilai, FILTER_VALIDATE_EMAIL) === false && ! $nomorHp && ! $nik) {
                        $fail('Data verifikasi harus berupa email, nomor HP, atau NIK.');
                    }
                },
            ],
        ], [
            'identitas.required' => 'Username atau NISN wajib diisi.',
            'identitas.max' => 'Username atau NISN terlalu panjang.',
            'verifikasi.required' => 'Data verifikasi wajib diisi.',
            'verifikasi.max' => 'Data verifikasi terlalu panjang.',
        ]);

        $identitas = trim($data['identitas']);
        $kunci = 'lupa-sandi|'.$request->ip().'|'.Str::lower($this->normalisasi($identitas));

        if (RateLimiter::tooManyAttempts($kunci, self::BATAS_PERCOBAAN)) {
            return back()
                ->withErrors([
                    'verifikasi' => 'Terlalu banyak percobaan verifikasi. Coba lagi dalam '
                        .RateLimiter::availableIn($kunci).' detik.',
                ])
                ->withInput($request->only('identitas'));
        }

        $pengguna = $this->cariAkun($identitas);
        $valid = $pengguna
            && $pengguna->is_aktif
            && in_array($pengguna->role?->kode(), self::ROLE_DIIZINKAN, true)
            && $this->cocokVerifikasi($pengguna, $data['verifikasi']);

        if (! $valid) {
            RateLimiter::hit($kunci, self::MASA_BERLAKU_MENIT * 60);

            // Pesan sengaja seragam agar tidak membocorkan keberadaan suatu akun.
            return back()
                ->withErrors([
                    'verifikasi' => 'Akun tidak ditemukan, tidak aktif, atau data verifikasi tidak cocok. '
                        .'Periksa kembali username/NISN serta email, nomor HP, atau NIK yang terdaftar.',
                ])
                ->withInput($request->only('identitas'));
        }

        RateLimiter::clear($kunci);

        return redirect()
            ->route('password.reset', $this->terbitkanToken($pengguna))
            ->with('success', 'Identitas terverifikasi. Silakan buat kata sandi baru.');
    }

    public function showResetForm(string $token): View|RedirectResponse
    {
        $pengguna = $this->penggunaDariToken($token);

        if (! $pengguna) {
            return redirect()
                ->route('password.request')
                ->with('error', 'Tautan tidak valid, sudah dipakai, atau sudah kedaluwarsa. '
                    .'Silakan verifikasi identitas lagi.');
        }

        return view('auth.reset-sandi', [
            'token' => $token,
            'akun' => [
                'nama' => $this->namaAkun($pengguna),
                'username' => (string) $pengguna->username,
                'role' => (string) ($pengguna->role?->nama_role ?? $pengguna->role?->kode() ?? 'Pengguna'),
            ],
        ]);
    }

    public function reset(Request $request, string $token): RedirectResponse
    {
        $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/[A-Za-z]/',
                'regex:/[0-9]/',
            ],
            'password_confirmation' => 'required|same:password',
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.regex' => 'Kata sandi baru harus mengandung huruf dan angka.',
            'password_confirmation.required' => 'Ulangi kata sandi baru wajib diisi.',
            'password_confirmation.same' => 'Ulangi kata sandi tidak sama.',
        ]);

        $kunci = 'reset-sandi|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, self::BATAS_PERCOBAAN)) {
            return back()
                ->withErrors([
                    'password' => 'Terlalu banyak percobaan. Coba lagi dalam '
                        .RateLimiter::availableIn($kunci).' detik.',
                ]);
        }

        $klaim = $this->parseToken($token);

        if (! $klaim) {
            return back()->withErrors([
                'password' => 'Tautan tidak valid. Silakan verifikasi identitas lagi.',
            ]);
        }

        $id = $klaim['id'];
        $kunciToken = $this->kunciToken($id);
        $username = Pengguna::query()->where('id_pengguna', $id)->value('username');

        // Pemilik akun menjadi pelaku audit (trigger PostgreSQL membaca app.user_id/app.username).
        $request->attributes->set('audit_pelaku', [
            'id' => $id,
            'username' => (string) ($username ?? ''),
        ]);

        $galat = null;

        AuditContext::transaksi(function () use (&$galat, $token, $request, $id, $kunciToken): void {
            $pengguna = $this->penggunaDariToken($token, true);

            if (! $pengguna) {
                $galat = 'Tautan tidak valid, sudah dipakai, atau sudah kedaluwarsa. '
                    .'Silakan verifikasi identitas lagi.';

                return;
            }

            $pengguna->password_hash = Hash::make($request->input('password'));
            $pengguna->diubah_pada = now();
            $pengguna->save();

            // Trigger PostgreSQL (atau AuditObserver pada driver lain) mencatat perubahan
            // sandi tanpa menyimpan hash, mengikuti pola Tu/ResetSandiController.

            // Token hangus: tidak bisa dipakai untuk reset kedua kalinya.
            DB::table('password_reset_tokens')->where('email', $kunciToken)->delete();
        });

        if ($galat !== null) {
            RateLimiter::hit($kunci, self::MASA_BERLAKU_MENIT * 60);

            return back()->withErrors(['password' => $galat]);
        }

        RateLimiter::clear($kunci);

        return redirect()
            ->route('login')
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
    }

    /**
     * Cari akun dari username, NISN siswa, NIP guru, atau NIP staf bila kolomnya tersedia.
     */
    private function cariAkun(string $identitas): ?Pengguna
    {
        $identitas = trim($identitas);

        if ($identitas === '') {
            return null;
        }

        $pengguna = Pengguna::query()
            ->with('role')
            ->where('username', $identitas)
            ->first();

        if ($pengguna) {
            return $pengguna;
        }

        $id = Siswa::query()
            ->where('nisn', $identitas)
            ->whereNotNull('id_pengguna')
            ->value('id_pengguna');

        if ($id) {
            $siswa = Pengguna::query()->with('role')->where('id_pengguna', $id)->first();

            if ($siswa?->role?->kode() === 'siswa') {
                return $siswa;
            }
        }

        $id = Guru::query()
            ->where('nip', $identitas)
            ->whereNotNull('id_pengguna')
            ->value('id_pengguna');

        if ($id) {
            $guru = Pengguna::query()->with('role')->where('id_pengguna', $id)->first();

            if ($guru && in_array($guru->role?->kode(), self::ROLE_DIIZINKAN, true)) {
                return $guru;
            }
        }

        // Skema bawaan tidak punya staf.nip; pengecekan ini menjaga kompatibilitas
        // bila suatu saat kolom tersebut ditambahkan tanpa mengubah kode ini.
        if (Schema::hasColumn('staf', 'nip')) {
            $id = Staf::query()
                ->where('nip', $identitas)
                ->whereNotNull('id_pengguna')
                ->value('id_pengguna');

            if ($id) {
                $staf = Pengguna::query()->with('role')->where('id_pengguna', $id)->first();

                if ($staf && in_array($staf->role?->kode(), self::ROLE_DIIZINKAN, true)) {
                    return $staf;
                }
            }
        }

        return null;
    }

    /**
     * Data verifikasi diambil hanya dari profil yang terhubung ke akun tersebut.
     *
     * @return array<int, array{nilai:mixed, kontak:bool}>
     */
    private function dataVerifikasi(Pengguna $pengguna): array
    {
        $data = [];

        $siswa = $pengguna->siswa()->first();
        if ($siswa) {
            $data[] = ['nilai' => $siswa->email, 'kontak' => false];
            $data[] = ['nilai' => $siswa->no_telepon, 'kontak' => true];

            if (Schema::hasColumn('siswa', 'nik')) {
                $data[] = ['nilai' => $siswa->nik, 'kontak' => true];
            }
        }

        $guru = $pengguna->guru()->first();
        if ($guru) {
            $data[] = ['nilai' => $guru->email, 'kontak' => false];
            $data[] = ['nilai' => $guru->no_telepon, 'kontak' => true];
        }

        $staf = $pengguna->staf()->first();
        if ($staf) {
            $data[] = ['nilai' => $staf->email, 'kontak' => false];
            $data[] = ['nilai' => $staf->no_telepon, 'kontak' => true];
        }

        return $data;
    }

    private function cocokVerifikasi(Pengguna $pengguna, string $input): bool
    {
        foreach ($this->dataVerifikasi($pengguna) as $item) {
            $tersimpan = $item['nilai'];

            if ($tersimpan === null || trim((string) $tersimpan) === '') {
                continue;
            }

            if (! $item['kontak']) {
                $aEmail = mb_strtolower(trim($input));
                $bEmail = mb_strtolower(trim((string) $tersimpan));

                if ($aEmail !== '' && hash_equals($bEmail, $aEmail)) {
                    return true;
                }

                continue;
            }

            // Nomor HP/NIK boleh ditulis dengan atau tanpa kode negara, spasi, atau tanda baca.
            $aAngka = preg_replace('/\D+/', '', $input) ?? '';
            $bAngka = preg_replace('/\D+/', '', (string) $tersimpan) ?? '';

            if ($bAngka !== '' && hash_equals($bAngka, $aAngka)) {
                return true;
            }

            // Nomor seluler Indonesia umum ditulis 08xx atau +628xx.
            // Pembatasan panjang mencegah NIK 16 digit ikut dinormalisasi.
            $aLokal = $this->nomorLokal($aAngka);
            $bLokal = $this->nomorLokal($bAngka);

            if ($aLokal !== '' && hash_equals($bLokal, $aLokal)) {
                return true;
            }
        }

        return false;
    }

    private function normalisasi(string $nilai): string
    {
        $nilai = mb_strtolower(trim($nilai));

        return preg_replace('/[\s\-().]/u', '', $nilai) ?? $nilai;
    }

    private function nomorLokal(string $angka): string
    {
        $panjang = strlen($angka);

        if ($panjang >= 12 && $panjang <= 15 && str_starts_with($angka, '62')) {
            return '0'.substr($angka, 2);
        }

        return $angka;
    }

    private function terbitkanToken(Pengguna $pengguna): string
    {
        $raw = bin2hex(random_bytes(32));
        $kunci = $this->kunciToken((int) $pengguna->id_pengguna);

        DB::table('password_reset_tokens')->where('email', $kunci)->delete();
        DB::table('password_reset_tokens')->insert([
            'email' => $kunci,
            'token' => Hash::make($raw),
            'created_at' => now(),
        ]);

        return (int) $pengguna->id_pengguna.'.'.$raw;
    }

    private function kunciToken(int $id): string
    {
        return 'reset-'.$id.'@lupasandi.internal';
    }

    /**
     * @return array{id:int, raw:string}|null
     */
    private function parseToken(string $token): ?array
    {
        if (! preg_match('/^([1-9][0-9]{0,18})\.([0-9a-f]{64})$/', trim($token), $cocok)) {
            return null;
        }

        return ['id' => (int) $cocok[1], 'raw' => $cocok[2]];
    }

    private function penggunaDariToken(string $token, bool $kunciBaris = false): ?Pengguna
    {
        $klaim = $this->parseToken($token);

        if (! $klaim) {
            return null;
        }

        $query = DB::table('password_reset_tokens')
            ->where('email', $this->kunciToken($klaim['id']));

        if ($kunciBaris) {
            $query->lockForUpdate();
        }

        $baris = $query->first();

        if (! $baris || ! Hash::check($klaim['raw'], (string) $baris->token)) {
            return null;
        }

        if ($this->kedaluwarsa($baris->created_at ?? null)) {
            return null;
        }

        $pengguna = Pengguna::query()
            ->with('role')
            ->where('id_pengguna', $klaim['id'])
            ->first();

        if (
            ! $pengguna
            || ! $pengguna->is_aktif
            || ! in_array($pengguna->role?->kode(), self::ROLE_DIIZINKAN, true)
        ) {
            return null;
        }

        return $pengguna;
    }

    private function kedaluwarsa(mixed $createdAt): bool
    {
        if (empty($createdAt)) {
            return true;
        }

        try {
            return Carbon::parse((string) $createdAt)
                ->lt(now()->subMinutes(self::MASA_BERLAKU_MENIT));
        } catch (\Throwable) {
            return true;
        }
    }

    private function namaAkun(Pengguna $pengguna): string
    {
        $nama = match ($pengguna->role?->kode()) {
            'wali_kelas' => $pengguna->guru()->value('nama_guru'),
            'tu', 'kepsek' => $pengguna->staf()->value('nama_staf'),
            'siswa' => $pengguna->siswa()->value('nama_lengkap'),
            default => null,
        };

        return (string) ($nama ?: $pengguna->username);
    }
}
