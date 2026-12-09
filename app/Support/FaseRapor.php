<?php

namespace App\Support;

final class FaseRapor
{
    private const PEMETAAN = [
        '10' => ['1' => 'A', '2' => 'B'],
        '11' => ['1' => 'C', '2' => 'D'],
        '12' => ['1' => 'E', '2' => 'F'],
    ];

    public static function kode(?string $tingkat, string|int|null $semester): ?string
    {
        $tingkat = strtoupper(trim((string) $tingkat));
        $tingkat = preg_split('/\s+/', $tingkat)[0] ?? '';
        $tingkat = match ($tingkat) {
            'X', '10', '10.0' => '10',
            'XI', '11', '11.0' => '11',
            'XII', '12', '12.0' => '12',
            default => '',
        };

        $semester = strtoupper(trim((string) $semester));
        $semester = match ($semester) {
            'GANJIL', '1' => '1',
            'GENAP', '2' => '2',
            default => '',
        };

        return self::PEMETAAN[$tingkat][$semester] ?? null;
    }

    public static function label(?string $tingkat, string|int|null $semester): ?string
    {
        $kode = self::kode($tingkat, $semester);

        return $kode === null ? null : 'Fase '.$kode;
    }

    public static function labelDariKode(?string $kode): ?string
    {
        $kode = strtoupper(trim((string) $kode));

        return in_array($kode, ['A', 'B', 'C', 'D', 'E', 'F'], true)
            ? 'Fase '.$kode
            : null;
    }
}
