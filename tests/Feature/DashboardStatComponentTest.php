<?php

use Illuminate\Support\Facades\Blade;

it('uses compact typography for short KPI values and wraps long values safely', function (): void {
    $short = Blade::render('<x-stat angka="92.8%" label="Kelengkapan data" />');
    $long = Blade::render('<x-stat angka="2026_12_22_000015_sample" label="Versi migration" ket="Belum ada metadata cadangan" />');

    expect($short)
        ->toContain('text-2xl font-bold tracking-tight leading-tight text-slate-800')
        ->not->toContain('line-clamp-2')
        ->and($long)
        ->toContain('text-sm sm:text-base font-bold leading-snug text-slate-800 line-clamp-2 break-words')
        ->toContain('title="2026_12_22_000015_sample"')
        ->toContain('class="mt-1 truncate text-[11px] font-medium leading-tight text-leaf"')
        ->toContain('min-w-0 flex-1')
        ->toContain('rounded-2xl')
        ->toContain('h-11 w-11');
});
