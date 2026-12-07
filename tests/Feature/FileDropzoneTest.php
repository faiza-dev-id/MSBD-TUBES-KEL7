<?php

use Illuminate\Support\Facades\Blade;

it('keeps file inputs hidden while preserving upload attributes in the shared dropzone', function (): void {
    $html = Blade::render(<<<'BLADE'
        <x-file-dropzone
            label="Dokumen"
            existing-name="dokumen-lama.pdf"
            name="berkas[]"
            id="dokumen"
            accept=".pdf,.png"
            required
            multiple
            data-wajib
            data-nama="Dokumen"
            data-maks-mb="2"
        />
        BLADE);

    expect($html)
        ->toContain('type="file"')
        ->toContain('class="sr-only"')
        ->toContain('name="berkas[]"')
        ->toContain('id="dokumen"')
        ->toContain('accept=".pdf,.png"')
        ->toContain('required')
        ->toContain('multiple')
        ->toContain('data-wajib')
        ->toContain('data-nama="Dokumen"')
        ->toContain('data-maks-mb="2"')
        ->toContain('Klik untuk memilih file atau seret file ke sini')
        ->toContain('dokumen-lama.pdf')
        ->toContain('Ganti file')
        ->not->toContain('Choose File');
});
