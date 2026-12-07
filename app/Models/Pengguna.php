<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class Pengguna extends User
{
    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    public $timestamps = false;

    protected $guarded = ['id_pengguna'];

    use HasApiTokens;

    protected $hidden = ['password_hash'];

    public function getAuthIdentifierName(): string
    {
        return 'id_pengguna';
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role', 'id_role');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'pengguna_role', 'id_pengguna', 'id_role')
            ->withPivot(['sumber', 'dibuat_pada']);
    }

    /**
     * Cari akun untuk login berdasarkan username, atau NISN untuk akun siswa.
     */
    public static function findForLogin(string $identitas): ?self
    {
        $identitas = trim($identitas);

        if ($identitas === '') {
            return null;
        }

        $user = static::with(['role', 'roles'])
            ->where('username', $identitas)
            ->first();

        if ($user) {
            return $user;
        }

        $idPengguna = Siswa::query()
            ->where('nisn', $identitas)
            ->whereNotNull('id_pengguna')
            ->value('id_pengguna');

        if (! $idPengguna) {
            return null;
        }

        $user = static::with(['role', 'roles'])
            ->where('id_pengguna', $idPengguna)
            ->first();

        return $user?->hasRole('siswa') ? $user : null;
    }

    public function hasPermission(string $code): bool
    {
        if (! $this->is_aktif) {
            return false;
        }

        $activeRole = session('role_aktif') ?? session('role');
        if ($activeRole && ! in_array($activeRole, $this->roleCodes(), true)) {
            return false;
        }

        $roles = $activeRole && $this->relationLoaded('roles')
            ? $this->roles->where('nama_role', $activeRole)
            : ($activeRole ? $this->roles()->where('nama_role', $activeRole)->get() : $this->roles);
        if (
            $roles->isEmpty()
            && $this->role
            && in_array($this->role->kode(), $this->roleCodes(), true)
        ) {
            $roles = collect([$this->role]);
        }

        return $this->hasPermissionInRoles($code, $roles);
    }

    public function hasPermissionForRole(string $code, string $roleCode): bool
    {
        if (! $this->is_aktif) {
            return false;
        }

        if (! in_array($roleCode, $this->roleCodes(), true)) {
            return false;
        }

        $roles = $this->relationLoaded('roles')
            ? $this->roles->where('nama_role', $roleCode)
            : $this->roles()->where('nama_role', $roleCode)->get();
        if ($roles->isEmpty() && $this->role?->kode() === $roleCode) {
            $roles = collect([$this->role]);
        }

        return $this->hasPermissionInRoles($code, $roles);
    }

    private function hasPermissionInRoles(string $code, iterable $roles): bool
    {
        foreach ($roles as $role) {
            $permissions = Cache::remember(
                'pengguna.role_permissions.'.$role->id_role,
                now()->addMinutes(10),
                fn (): array => DB::table('role_hak_akses as rha')
                    ->join('hak_akses as ha', 'ha.id_hak_akses', '=', 'rha.id_hak_akses')
                    ->where('rha.id_role', $role->id_role)
                    ->pluck('ha.kode')
                    ->all()
            );

            if (in_array($code, $permissions, true)) {
                return true;
            }
        }

        return false;
    }

    public function hasRole(string $code): bool
    {
        return in_array($code, $this->roleCodes(), true);
    }

    /**
     * @return list<string>
     */
    public function roleCodes(): array
    {
        $roleCodes = $this->roles
            ->map(fn (Role $role): string => $role->kode())
            ->values()
            ->all();

        if ($roleCodes === [] && $this->role) {
            return [$this->role->kode()];
        }

        return $roleCodes;
    }

    public function defaultRoleCode(): ?string
    {
        $primaryRole = $this->role?->kode();
        $roleCodes = $this->roleCodes();

        if ($primaryRole !== null && in_array($primaryRole, $roleCodes, true)) {
            return $primaryRole;
        }

        return $roleCodes[0] ?? null;
    }

    public function guru(): HasMany
    {
        return $this->hasMany(Guru::class, 'id_pengguna', 'id_pengguna');
    }

    public function logAudit(): HasMany
    {
        return $this->hasMany(LogAudit::class, 'id_pengguna_pengubah', 'id_pengguna');
    }

    public function logLogin(): HasMany
    {
        return $this->hasMany(LogLogin::class, 'id_pengguna', 'id_pengguna');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_pengguna', 'id_pengguna');
    }

    public function pendaftaranPpdb(): HasMany
    {
        return $this->hasMany(PendaftaranPpdb::class, 'id_pengguna_pemeriksa', 'id_pengguna');
    }

    public function pengajuanPerubahan(): HasMany
    {
        return $this->hasMany(PengajuanPerubahan::class, 'id_pemeriksa', 'id_pengguna');
    }

    public function periodeUpdate(): HasMany
    {
        return $this->hasMany(PeriodeUpdate::class, 'dibuat_oleh', 'id_pengguna');
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'id_pengguna', 'id_pengguna');
    }

    public function staf(): HasMany
    {
        return $this->hasMany(Staf::class, 'id_pengguna', 'id_pengguna');
    }
}
