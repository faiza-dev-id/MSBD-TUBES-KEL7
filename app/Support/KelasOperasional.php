<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Schema;

final class KelasOperasional
{
    /**
     * Batasi daftar operasional ke kelas yang punya anggota atau relasi akademik.
     */
    public static function batasi(EloquentBuilder|QueryBuilder $query, string $alias): EloquentBuilder|QueryBuilder
    {
        $relasi = array_values(array_filter([
            Schema::hasTable('keanggotaan_kelas') ? 'keanggotaan_kelas' : null,
            Schema::hasTable('kelas_mapel') ? 'kelas_mapel' : null,
            Schema::hasTable('penugasan_mengajar') ? 'penugasan_mengajar' : null,
            Schema::hasTable('penugasan_wali_kelas') ? 'penugasan_wali_kelas' : null,
            Schema::hasTable('jadwal_pelajaran') ? 'jadwal_pelajaran' : null,
        ]));

        return $query->where(function (EloquentBuilder|QueryBuilder $aktivitas) use ($alias, $relasi): void {
            foreach ($relasi as $indeks => $tabel) {
                $aktivitas->{$indeks === 0 ? 'whereExists' : 'orWhereExists'}(
                    fn (QueryBuilder $subquery) => $subquery
                        ->selectRaw('1')
                        ->from($tabel.' as relasi_kelas_'.$indeks)
                        ->whereColumn('relasi_kelas_'.$indeks.'.id_kelas', $alias.'.id_kelas')
                );
            }

            if ($relasi === []) {
                $aktivitas->whereRaw('1 = 0');
            }
        });
    }
}
