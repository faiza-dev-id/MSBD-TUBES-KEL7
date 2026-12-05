<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MapelNonAkademik
{
    /** @var list<string> */
    public const KODE = ['UPACARA', 'KEBAKTIAN'];

    /** @var list<string> */
    public const NAMA = ['upacara', 'kebaktian'];

    public static function adalah(?string $jenis, ?string $kode = null): bool
    {
        if (Schema::hasColumn('mata_pelajaran', 'jenis')) {
            return mb_strtolower(trim((string) $jenis)) === 'kegiatan';
        }

        $nama = mb_strtolower(trim((string) $jenis));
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

        if (Schema::hasColumn('mata_pelajaran', 'jenis')) {
            $query->where('jenis', 'kegiatan');
        } elseif (Schema::hasColumn('mata_pelajaran', 'kode_mapel')) {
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
        if (Schema::hasColumn('mata_pelajaran', 'jenis')) {
            $query->where(function ($q) use ($alias): void {
                $q->whereNull($alias ? "{$alias}.jenis" : 'jenis')
                    ->orWhere($alias ? "{$alias}.jenis" : 'jenis', '<>', 'kegiatan');
            });

            return;
        }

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
