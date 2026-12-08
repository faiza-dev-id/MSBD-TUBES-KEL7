<?php

namespace Tests\Feature;

use App\Support\FaseRapor;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FaseRaporTest extends TestCase
{
    #[DataProvider('faseCases')]
    public function test_it_maps_school_level_and_semester_to_the_configured_phase(
        string $tingkat,
        string $semester,
        string $expected
    ): void {
        $this->assertSame($expected, FaseRapor::kode($tingkat, $semester));
        $this->assertSame('Fase '.$expected, FaseRapor::label($tingkat, $semester));
    }

    public static function faseCases(): array
    {
        return [
            'X Ganjil' => ['X', 'Ganjil', 'A'],
            '10 Genap' => ['10', 'Genap', 'B'],
            'XI Ganjil' => ['XI', '1', 'C'],
            '11 Genap' => ['11', '2', 'D'],
            'XII Ganjil' => ['XII', 'Ganjil', 'E'],
            '12 Genap' => ['12', 'Genap', 'F'],
        ];
    }

    public function test_it_accepts_canonical_class_names_and_rejects_unknown_values(): void
    {
        $this->assertSame('F', FaseRapor::kode('12.0 MIA 7', 'Genap'));
        $this->assertSame('Fase F', FaseRapor::label('12.0 MIA 7', 'Genap'));
        $this->assertNull(FaseRapor::kode('IX', 'Ganjil'));
        $this->assertNull(FaseRapor::kode('X', 'Semester 3'));
        $this->assertNull(FaseRapor::labelDariKode('G'));
    }
}
