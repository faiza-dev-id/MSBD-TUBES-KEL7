<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class TahunAjaranStatus
{
    public const BERJALAN = 'berjalan';

    public const SELESAI = 'selesai';

    public const DIRENCANAKAN = 'direncanakan';

    public static function dariRentang(string|\DateTimeInterface $mulai, string|\DateTimeInterface $selesai, ?Carbon $hariIni = null): string
    {
        $tanggal = ($hariIni ?? today())->toDateString();
        $tanggalMulai = Carbon::parse($mulai)->toDateString();
        $tanggalSelesai = Carbon::parse($selesai)->toDateString();

        if ($tanggal < $tanggalMulai) {
            return self::DIRENCANAKAN;
        }

        return $tanggal > $tanggalSelesai ? self::SELESAI : self::BERJALAN;
    }

    public static function batasiQuery(Builder $query, string $alias, string $status): Builder
    {
        $hariIni = today()->toDateString();

        return match ($status) {
            self::BERJALAN => $query
                ->whereDate("{$alias}.tanggal_mulai", '<=', $hariIni)
                ->whereDate("{$alias}.tanggal_selesai", '>=', $hariIni),
            self::SELESAI => $query->whereDate("{$alias}.tanggal_selesai", '<', $hariIni),
            self::DIRENCANAKAN => $query->whereDate("{$alias}.tanggal_mulai", '>', $hariIni),
            default => throw new \InvalidArgumentException("Status tahun ajaran tidak dikenal: {$status}"),
        };
    }

    public static function semesterAktifId(?Connection $connection = null): ?int
    {
        $connection ??= DB::connection();

        if ($connection->getDriverName() === 'pgsql') {
            $id = $connection->selectOne('SELECT public.fn_semester_aktif() AS id_semester')?->id_semester;

            return $id === null ? null : (int) $id;
        }

        $id = $connection->table('semester')
            ->where('is_aktif', true)
            ->whereDate('tanggal_mulai', '<=', today()->toDateString())
            ->whereDate('tanggal_selesai', '>=', today()->toDateString())
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id_semester')
            ->value('id_semester');

        return $id === null ? null : (int) $id;
    }
}
