<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Klasifikasi eksplisit untuk kegiatan yang hanya dijadwalkan: Kebaktian dan Upacara.
 *
 * Keduanya sengaja tidak diberi flag baru pada master mata pelajaran agar tidak
 * mengubah kontrak DDL yang sudah disetujui. Penentuan memakai kode dan nama
 * master yang sudah ada, lalu dipakai bersama oleh jadwal, penilaian, dan rapor.
 */
final class MapelNonAkademik
{
    /** @var list<string> */
    public const KODE = ['UPACARA', 'KEBAKTIAN'];

    /** @var list<string> */
    public const NAMA = ['upacara', 'kebaktian'];

    public static function adalah(?string $nama, ?string $kode = null): bool
    {
        $nama = mb_strtolower(trim((string) $nama));
        $kode = mb_strtoupper(trim((string) $kode));

        if ($nama !== '' && in_array($nama, self::NAMA, true)) {
            return true;
        }

        return $kode !== '' && in_array($kode, self::KODE, true);
    }

    /**
     * @return list<int>
     */
    public static function ids(): array
    {
        $query = DB::table('mata_pelajaran');

        if (Schema::hasColumn('mata_pelajaran', 'kode_mapel')) {
            $query->where(function ($q) {
                $q->whereIn(DB::raw('LOWER(nama_mapel)'), self::NAMA)
                    ->orWhereIn(DB::raw('UPPER(kode_mapel)'), self::KODE);
            });
        } else {
            $query->whereIn(DB::raw('LOWER(nama_mapel)'), self::NAMA);
        }

        return $query->pluck('id_mata_pelajaran')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Pasang filter pengecualian pada query mata pelajaran (alias boleh diisi).
     *
     * @param  Builder|EloquentBuilder  $query
     */
    public static function filterQuery($query, ?string $alias = null): void
    {
        $nama = $alias ? "{$alias}.nama_mapel" : 'nama_mapel';
        $kode = $alias ? "{$alias}.kode_mapel" : 'kode_mapel';

        $query->where(function ($q) use ($nama, $kode) {
            $q->whereNotIn(DB::raw("LOWER({$nama})"), self::NAMA);

            if (Schema::hasColumn('mata_pelajaran', 'kode_mapel')) {
                $q->where(function ($q2) use ($kode) {
                    $q2->whereNull(DB::raw("UPPER({$kode})"))
                        ->orWhereNotIn(DB::raw("UPPER({$kode})"), self::KODE);
                });
            }
        });
    }
}
