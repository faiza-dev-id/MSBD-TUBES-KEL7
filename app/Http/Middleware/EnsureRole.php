<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aturan: belum login ATAU peran tidak diizinkan -> halaman 404,
 * supaya orang yang mengetik URL manual tidak tahu halaman itu ada.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $roleFromParent = $request->attributes->get('role_aktif');
        $authenticatedUser = $request->user();

        if (is_string($roleFromParent) && $authenticatedUser instanceof Pengguna) {
            if (in_array($roleFromParent, $roles, true)) {
                return $next($request);
            }

            $user = $authenticatedUser;
            $assignedRoles = $user->relationLoaded('roles')
                ? $user->roleCodes()
                : [];
            $activeRole = collect($roles)
                ->first(fn (string $role): bool => in_array($role, $assignedRoles, true));

            abort_unless(is_string($activeRole), 404);
        } else {
            $sessionId = $request->hasSession() ? $request->session()->get('id_pengguna') : null;
            $username = $request->hasSession() ? $request->session()->get('username') : null;
            $idPengguna = $sessionId ?: $authenticatedUser?->id_pengguna;

            // Belum login
            abort_unless($idPengguna, 404);

            // Cocokkan identitas sesi selain ID agar sesi usang tidak mengambil akun lain.
            $query = Pengguna::with(['role', 'roles'])->where('id_pengguna', $idPengguna);

            if ($username) {
                $query->where('username', $username);
            }

            $user = $query->first();

            // Akun sudah dihapus atau dinonaktifkan setelah login: keluarkan dengan pesan
            if (! $user || ! $user->is_aktif || ! $user->role) {
                if ($sessionId) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                } else {
                    abort(404);
                }

                return redirect()
                    ->route('login')
                    ->withErrors(['username' => 'Akun tidak ditemukan atau tidak aktif. Silakan login kembali.']);
            }

            if ($user->roles->isEmpty()) {
                $user->setRelation('roles', collect([$user->role]));
            }

            $assignedRoles = $user->roleCodes();
            $activeRole = $request->hasSession()
                ? $request->session()->get('role_aktif') ?? $request->session()->get('role')
                : null;

            if (! in_array($activeRole, $roles, true) || ! in_array($activeRole, $assignedRoles, true)) {
                $activeRole = collect($roles)
                    ->first(fn (string $role): bool => in_array($role, $assignedRoles, true));
            }

            abort_unless(is_string($activeRole), 404);
        }

        $databaseRole = config("sekolah.role_database.{$activeRole}");

        if (! is_string($databaseRole)) {
            throw new LogicException('Peran aplikasi tidak memiliki role PostgreSQL yang sesuai.');
        }

        $request->setUserResolver(static fn (?string $guard = null): Pengguna => $user);
        $request->attributes->set('role_aktif', $activeRole);
        if ($request->hasSession()) {
            $request->session()->put([
                'role_aktif' => $activeRole,
                'role' => $activeRole,
            ]);
        }

        $connection = DB::connection();
        $usesPostgreSqlRole = $connection->getDriverName() === 'pgsql';

        if (! $usesPostgreSqlRole && ! app()->environment('testing')) {
            throw new LogicException('Request berperan memerlukan koneksi PostgreSQL.');
        }

        if ($usesPostgreSqlRole) {
            $connection->statement("SET ROLE {$databaseRole}");
        }

        try {
            if ($usesPostgreSqlRole) {
                $connection->select(
                    "SELECT set_config('app.user_id', ?, false), set_config('app.username', ?, false), set_config('app.role', ?, false), set_config('app.absensi_batas_edit_hari', ?, false)",
                    [
                        (string) $user->id_pengguna,
                        (string) $user->username,
                        $activeRole,
                        (string) config('absensi.batas_edit_hari', 7),
                    ]
                );
            }

            $response = $next($request);
        } finally {
            if ($usesPostgreSqlRole) {
                try {
                    $connection->select(
                        "SELECT set_config('app.user_id', '', false), set_config('app.username', '', false), set_config('app.role', '', false), set_config('app.absensi_batas_edit_hari', '', false)"
                    );
                } finally {
                    $connection->statement('RESET ROLE');
                }
            }
        }

        // Halaman ber-otentikasi tidak boleh disimpan di cache/bfcache browser.
        // Dengan begitu tombol back setelah logout tidak menampilkan halaman lama.
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
