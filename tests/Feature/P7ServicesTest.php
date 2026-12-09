<?php

use App\Services\KartuPelajarService;
use App\Services\LeggerService;
use App\Services\PengumumanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    Schema::disableForeignKeyConstraints();
    foreach ([
        'cetak_dokumen',
        'penilaian_mapel',
        'mata_pelajaran',
        'penugasan_mengajar',
        'periode_penilaian',
        'keanggotaan_kelas',
        'kelas',
        'semester',
        'tahun_ajaran',
        'dokumen_siswa',
        'kartu_pelajar',
        'pengumuman_sasaran_kelas',
        'pengumuman_sasaran_role',
        'pengumuman',
        'alamat_siswa',
        'siswa',
        'role',
    ] as $table) {
        Schema::dropIfExists($table);
    }
    Schema::enableForeignKeyConstraints();

    Schema::create('siswa', function (Blueprint $table): void {
        $table->id('id_siswa');
        $table->unsignedBigInteger('id_pengguna')->nullable();
        $table->string('nis')->nullable();
        $table->string('nisn')->nullable();
        $table->string('nama_lengkap');
        $table->string('tempat_lahir')->nullable();
        $table->date('tanggal_lahir')->nullable();
        $table->char('jenis_kelamin', 1)->nullable();
    });
    Schema::create('alamat_siswa', function (Blueprint $table): void {
        $table->id('id_alamat');
        $table->unsignedBigInteger('id_siswa')->unique();
        $table->text('alamat');
    });
    Schema::create('kelas', function (Blueprint $table): void {
        $table->id('id_kelas');
        $table->string('nama_kelas');
    });
    Schema::create('semester', function (Blueprint $table): void {
        $table->id('id_semester');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->string('nama_semester');
        $table->date('tanggal_mulai')->nullable();
        $table->boolean('is_aktif')->default(false);
    });
    Schema::create('tahun_ajaran', function (Blueprint $table): void {
        $table->id('id_tahun_ajaran');
        $table->string('nama_tahun_ajaran');
    });
    Schema::create('keanggotaan_kelas', function (Blueprint $table): void {
        $table->id('id_keanggotaan');
        $table->unsignedBigInteger('id_siswa');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
        $table->string('status');
    });
    Schema::create('dokumen_siswa', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('id_siswa');
        $table->string('jenis_dokumen');
        $table->boolean('is_aktif')->default(true);
        $table->timestamp('diunggah_pada')->nullable();
        $table->string('path_file')->nullable();
    });
    Schema::create('kartu_pelajar', function (Blueprint $table): void {
        $table->id('id_kartu');
        $table->unsignedBigInteger('id_siswa');
        $table->string('nomor_kartu');
        $table->unsignedInteger('tahun_terbit');
        $table->date('berlaku_sampai')->nullable();
        $table->string('status');
        $table->string('kode_verifikasi');
        $table->unsignedInteger('jumlah_cetak')->default(0);
        $table->unsignedBigInteger('dicetak_oleh')->nullable();
        $table->timestamp('dicetak_pada')->nullable();
    });
    Schema::create('cetak_dokumen', function (Blueprint $table): void {
        $table->id('id_cetak');
        $table->string('jenis_dokumen');
        $table->unsignedBigInteger('id_dokumen');
        $table->unsignedBigInteger('id_pencetak');
        $table->string('role_saat_cetak');
        $table->timestamp('dicetak_pada');
        $table->unsignedSmallInteger('jumlah_lembar');
        $table->string('ip')->nullable();
        $table->string('hash_dokumen');
    });
    Schema::create('role', function (Blueprint $table): void {
        $table->id('id_role');
        $table->string('nama_role');
    });
    Schema::create('pengumuman', function (Blueprint $table): void {
        $table->id('id_pengumuman');
        $table->string('judul');
        $table->text('isi');
        $table->unsignedBigInteger('id_pembuat')->nullable();
        $table->string('status');
        $table->boolean('target_semua')->default(false);
        $table->timestamp('mulai_tayang');
        $table->timestamp('akhir_tayang')->nullable();
        $table->timestamp('dibuat_pada')->nullable();
        $table->timestamp('diubah_pada')->nullable();
    });
    Schema::create('pengumuman_sasaran_role', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('id_pengumuman');
        $table->unsignedBigInteger('id_role');
    });
    Schema::create('pengumuman_sasaran_kelas', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('id_pengumuman');
        $table->unsignedBigInteger('id_kelas');
    });
    Schema::create('periode_penilaian', function (Blueprint $table): void {
        $table->id('id_periode_penilaian');
        $table->unsignedBigInteger('id_semester');
        $table->string('judul_rapor');
        $table->unsignedTinyInteger('urutan')->default(1);
    });
    Schema::create('penugasan_mengajar', function (Blueprint $table): void {
        $table->id('id_penugasan_mengajar');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
        $table->unsignedBigInteger('id_mata_pelajaran');
    });
    Schema::create('mata_pelajaran', function (Blueprint $table): void {
        $table->id('id_mata_pelajaran');
        $table->string('nama_mapel');
        $table->unsignedInteger('urutan_tampil')->default(1);
    });
    Schema::create('penilaian_mapel', function (Blueprint $table): void {
        $table->id('id_penilaian');
        $table->unsignedBigInteger('id_keanggotaan');
        $table->unsignedBigInteger('id_penugasan_mengajar');
        $table->unsignedBigInteger('id_periode_penilaian');
        $table->decimal('nilai_pengetahuan', 5, 2)->nullable();
        $table->decimal('nilai_tugas', 5, 2)->nullable();
        $table->decimal('nilai_praktikum', 5, 2)->nullable();
    });
});

it('prints queued cards eight-up with a matching back sheet and records each print', function () {
    DB::table('kelas')->insert(['id_kelas' => 1, 'nama_kelas' => 'XII MIA 3']);
    DB::table('semester')->insert(['id_semester' => 1, 'id_tahun_ajaran' => 1, 'nama_semester' => 'Ganjil', 'is_aktif' => true]);
    for ($id = 1; $id <= 9; $id++) {
        DB::table('siswa')->insert([
            'id_siswa' => $id,
            'id_pengguna' => $id + 100,
            'nis' => 'NIS'.$id,
            'nisn' => 'NISN'.$id,
            'nama_lengkap' => 'Siswa '.$id,
            'tempat_lahir' => $id === 1 ? 'Medan' : null,
            'tanggal_lahir' => $id === 1 ? '2007-12-25' : null,
            'jenis_kelamin' => $id === 1 ? 'L' : null,
        ]);
        DB::table('keanggotaan_kelas')->insert([
            'id_siswa' => $id,
            'id_kelas' => 1,
            'id_semester' => 1,
            'status' => 'aktif',
        ]);
        DB::table('kartu_pelajar')->insert([
            'id_kartu' => $id,
            'id_siswa' => $id,
            'nomor_kartu' => 'KARTU-'.$id,
            'tahun_terbit' => 2026,
            'status' => 'antrean',
            'kode_verifikasi' => str_pad((string) $id, 32, '0', STR_PAD_LEFT),
        ]);
    }
    DB::table('alamat_siswa')->insert([
        'id_siswa' => 1,
        'alamat' => 'Jalan Contoh 1, Medan',
    ]);

    $this->withSession(['id_pengguna' => 10, 'role' => 'tu', 'role_aktif' => 'tu']);
    $pdfViewData = null;
    View::composer('kartu.pdf', function ($view) use (&$pdfViewData): void {
        $pdfViewData = $view->getData();
    });
    $response = app(KartuPelajarService::class)->downloadUntukTu(
        range(1, 9),
        Request::create('/tu/kartu/cetak', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1'])
    );

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF');
    preg_match_all('/\\/Type\\s*\\/Page\\b/', $response->getContent(), $pages);
    expect(count($pages[0]))->toBe(3);

    expect($pdfViewData)->toBeArray();
    $renderedHtml = view('kartu.pdf', $pdfViewData)->render();
    $previousLibxmlSetting = libxml_use_internal_errors(true);
    $document = new DOMDocument;
    $document->loadHTML($renderedHtml);
    libxml_clear_errors();
    libxml_use_internal_errors($previousLibxmlSetting);
    $xpath = new DOMXPath($document);
    $pageNodes = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " sheet ")]');
    $expectedPairsPerPage = [4, 4, 1];
    $cardNumber = 1;

    expect($pageNodes)->toHaveCount(3);
    foreach ($pageNodes as $pageIndex => $pageNode) {
        $cardNodes = $xpath->query(
            './article[contains(concat(" ", normalize-space(@class), " "), " card ")]',
            $pageNode
        );
        expect($cardNodes)->toHaveCount($expectedPairsPerPage[$pageIndex] * 2);

        for ($nodeIndex = 0; $nodeIndex < $cardNodes->length; $nodeIndex += 2) {
            $front = $cardNodes->item($nodeIndex);
            $back = $cardNodes->item($nodeIndex + 1);
            $backText = preg_replace('/\s+/', ' ', $back->textContent);

            expect($front->getAttribute('style'))->toContain('left: 0mm')
                ->and($back->getAttribute('style'))->toContain('left: 90mm')
                ->and($backText)->toContain('Siswa '.$cardNumber)
                ->and($backText)->toContain('NIS'.$cardNumber);

            $cardNumber++;
        }
    }
    expect($cardNumber)->toBe(10);

    $this->assertSame(9, DB::table('cetak_dokumen')->count());
    $this->assertSame(9, DB::table('kartu_pelajar')->where('status', 'aktif')->count());
    $this->assertSame(9, DB::table('kartu_pelajar')->where('jumlah_cetak', 1)->count());
});

it('does not expose digital cards until the physical card is active', function () {
    DB::table('siswa')->insert([
        'id_siswa' => 1,
        'id_pengguna' => 101,
        'nis' => 'NIS1',
        'nisn' => 'NISN1',
        'nama_lengkap' => 'Siswa Uji',
        'tempat_lahir' => 'Medan',
        'tanggal_lahir' => '2007-12-25',
        'jenis_kelamin' => 'P',
    ]);
    DB::table('alamat_siswa')->insert([
        'id_siswa' => 1,
        'alamat' => 'Jalan Uji 2, Medan',
    ]);
    DB::table('kelas')->insert(['id_kelas' => 1, 'nama_kelas' => 'XII MIA 3']);
    DB::table('semester')->insert(['id_semester' => 1, 'id_tahun_ajaran' => 1, 'nama_semester' => 'Ganjil', 'is_aktif' => true]);
    DB::table('keanggotaan_kelas')->insert(['id_siswa' => 1, 'id_kelas' => 1, 'id_semester' => 1, 'status' => 'aktif']);
    DB::table('kartu_pelajar')->insert([
        'id_kartu' => 1,
        'id_siswa' => 1,
        'nomor_kartu' => 'KARTU-1',
        'tahun_terbit' => 2026,
        'status' => 'antrean',
        'kode_verifikasi' => str_repeat('a', 32),
    ]);

    $service = app(KartuPelajarService::class);
    expect($service->digitalMilikSiswa(101))->toBeNull();

    DB::table('kartu_pelajar')->where('id_kartu', 1)->update(['status' => 'aktif']);
    $card = $service->digitalMilikSiswa(101);
    expect($card['nomor'])->toBe('KARTU-1')
        ->and($card['tempat_tanggal_lahir'])->toBe('Medan, 25 Desember 2007')
        ->and($card['jenis_kelamin'])->toBe('Perempuan')
        ->and($card['alamat'])->toBe('Jalan Uji 2, Medan')
        ->and($card['foto'])->toBeNull()
        ->and($card['assets']['logoSekolah'])->toStartWith('data:image/png;base64,')
        ->and($card['assets']['gedungSekolah'])->toStartWith('data:image/jpeg;base64,');

    DB::table('dokumen_siswa')->insert([
        'id_siswa' => 1,
        'jenis_dokumen' => 'Pas Foto 3x4',
        'is_aktif' => true,
        'diunggah_pada' => now(),
        'path_file' => 'foto-tidak-ada/berkas-yang-tidak-ada.png',
    ]);

    $missingPhotoCard = $service->digitalMilikSiswa(101);
    expect($missingPhotoCard['foto'])->toBeNull()
        ->and($missingPhotoCard['foto_pesan'])->toContain('tidak ditemukan');

    Storage::fake('private');
    Storage::disk('private')->put('foto-bukan-gambar.pdf', "%PDF-1.4\nfixture\n");
    DB::table('dokumen_siswa')->where('id_siswa', 1)->update([
        'path_file' => 'foto-bukan-gambar.pdf',
    ]);

    $unsupportedPhotoCard = $service->digitalMilikSiswa(101);
    expect($unsupportedPhotoCard['foto'])->toBeNull()
        ->and($unsupportedPhotoCard['foto_pesan'])->toContain('belum dapat diproses otomatis');

    Storage::disk('private')->put(
        'foto-ppdb.pdf',
        Pdf::loadHTML('<html><body><div style="color: #243b8a">Foto PPDB fixture</div></body></html>')->output()
    );
    DB::table('dokumen_siswa')->where('id_siswa', 1)->update([
        'path_file' => 'foto-ppdb.pdf',
    ]);

    $pdfPhotoCard = $service->digitalMilikSiswa(101);
    expect($pdfPhotoCard['foto'])->toStartWith('data:image/jpeg;base64,')
        ->and($pdfPhotoCard['foto_pesan'])->toBeNull();
});

it('filters announcements by publication window and assigned role', function () {
    DB::table('role')->insert([
        ['id_role' => 1, 'nama_role' => 'pks_sarpras'],
        ['id_role' => 2, 'nama_role' => 'siswa'],
    ]);
    DB::table('pengumuman')->insert([
        ['id_pengumuman' => 1, 'judul' => 'Untuk Sarpras', 'isi' => 'Isi 1', 'status' => 'tayang', 'target_semua' => false, 'mulai_tayang' => now()->subHour(), 'akhir_tayang' => null],
        ['id_pengumuman' => 2, 'judul' => 'Untuk Siswa', 'isi' => 'Isi 2', 'status' => 'tayang', 'target_semua' => false, 'mulai_tayang' => now()->subHour(), 'akhir_tayang' => null],
        ['id_pengumuman' => 3, 'judul' => 'Belum Aktif', 'isi' => 'Isi 3', 'status' => 'tayang', 'target_semua' => true, 'mulai_tayang' => now()->addHour(), 'akhir_tayang' => null],
        ['id_pengumuman' => 4, 'judul' => 'Kedaluwarsa', 'isi' => 'Isi 4', 'status' => 'tayang', 'target_semua' => true, 'mulai_tayang' => now()->subDay(), 'akhir_tayang' => now()->subHour()],
        ['id_pengumuman' => 5, 'judul' => 'Draf', 'isi' => 'Isi 5', 'status' => 'draf', 'target_semua' => true, 'mulai_tayang' => now()->subHour(), 'akhir_tayang' => null],
    ]);
    DB::table('pengumuman_sasaran_role')->insert([
        ['id_pengumuman' => 1, 'id_role' => 1],
        ['id_pengumuman' => 2, 'id_role' => 2],
    ]);

    $results = app(PengumumanService::class)->aktifUntuk(101, 'pks_sarpras');

    expect($results->pluck('judul')->all())->toBe(['Untuk Sarpras']);
});

it('updates an active announcement and replaces its role audience atomically', function () {
    DB::table('role')->insert([
        ['id_role' => 1, 'nama_role' => 'pks_sarpras'],
        ['id_role' => 2, 'nama_role' => 'siswa'],
    ]);
    DB::table('pengumuman')->insert([
        'id_pengumuman' => 1,
        'judul' => 'Judul awal',
        'isi' => 'Isi awal',
        'id_pembuat' => 10,
        'status' => 'tayang',
        'target_semua' => false,
        'mulai_tayang' => now()->subHour(),
        'akhir_tayang' => null,
        'dibuat_pada' => now()->subDay(),
        'diubah_pada' => now()->subDay(),
    ]);
    DB::table('pengumuman_sasaran_role')->insert([
        'id_pengumuman' => 1,
        'id_role' => 1,
    ]);

    $this->withoutMiddleware()
        ->withSession(['id_pengguna' => 10, 'role' => 'kepsek', 'role_aktif' => 'kepsek'])
        ->put(route('pengumuman.update', 1), [
            'judul' => 'Judul diperbarui',
            'isi' => 'Isi diperbarui',
            'status' => 'draf',
            'target_semua' => '0',
            'roles' => ['2'],
            'mulai_tayang' => '2026-12-10T09:00',
            'akhir_tayang' => '',
            'arsip' => '0',
        ])
        ->assertRedirect(route('pengumuman.index', ['arsip' => 0]))
        ->assertSessionHas('success', 'Pengumuman berhasil diperbarui.');

    $this->assertDatabaseHas('pengumuman', [
        'id_pengumuman' => 1,
        'judul' => 'Judul diperbarui',
        'isi' => 'Isi diperbarui',
        'id_pembuat' => 10,
        'status' => 'draf',
        'target_semua' => false,
    ]);
    $this->assertDatabaseMissing('pengumuman_sasaran_role', [
        'id_pengumuman' => 1,
        'id_role' => 1,
    ]);
    $this->assertDatabaseHas('pengumuman_sasaran_role', [
        'id_pengumuman' => 1,
        'id_role' => 2,
    ]);
});

it('includes historical class membership and exports spreadsheet text as literal strings', function () {
    DB::table('tahun_ajaran')->insert(['id_tahun_ajaran' => 1, 'nama_tahun_ajaran' => '2025/2026']);
    DB::table('semester')->insert(['id_semester' => 1, 'id_tahun_ajaran' => 1, 'nama_semester' => 'Ganjil', 'is_aktif' => false]);
    DB::table('kelas')->insert(['id_kelas' => 1, 'nama_kelas' => 'XII MIA 3']);
    DB::table('siswa')->insert([
        'id_siswa' => 1,
        'nis' => '000123',
        'nisn' => 'NISN123',
        'nama_lengkap' => '=HYPERLINK("https://example.invalid","Siswa")',
    ]);
    DB::table('keanggotaan_kelas')->insert([
        'id_keanggotaan' => 1,
        'id_siswa' => 1,
        'id_kelas' => 1,
        'id_semester' => 1,
        'status' => 'naik_kelas',
    ]);
    DB::table('periode_penilaian')->insert([
        'id_periode_penilaian' => 1,
        'id_semester' => 1,
        'judul_rapor' => 'Sumatif',
    ]);
    DB::table('mata_pelajaran')->insert(['id_mata_pelajaran' => 1, 'nama_mapel' => '=Nama Mapel']);
    DB::table('penugasan_mengajar')->insert([
        'id_penugasan_mengajar' => 1,
        'id_kelas' => 1,
        'id_semester' => 1,
        'id_mata_pelajaran' => 1,
    ]);
    DB::table('penilaian_mapel')->insert([
        'id_penilaian' => 1,
        'id_keanggotaan' => 1,
        'id_penugasan_mengajar' => 1,
        'id_periode_penilaian' => 1,
        'nilai_pengetahuan' => 90,
        'nilai_tugas' => 88,
    ]);
    $this->withSession(['id_pengguna' => 10, 'role' => 'pks_kurikulum', 'role_aktif' => 'pks_kurikulum']);

    $service = app(LeggerService::class);
    $data = $service->data(1, 1);
    expect($data['students'])->toHaveCount(1)
        ->and((float) $data['students'][0]['nilai']['=Nama Mapel']['pengetahuan'])->toBe(90.0);

    $response = $service->xlsx(
        1,
        1,
        Request::create('/legger/xlsx', 'GET', [], [], [], ['REMOTE_ADDR' => '127.0.0.1'])
    );
    $path = tempnam(sys_get_temp_dir(), 'p7-xlsx-test-');
    expect($path)->not->toBeFalse();

    try {
        file_put_contents($path, $response->getContent());
        $spreadsheet = (new Xlsx)->load($path);
        $sheet = $spreadsheet->getActiveSheet();
        expect($sheet->getCell('A2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getCell('A2')->getValue())->toStartWith('=')
            ->and($sheet->getCell('C1')->getDataType())->toBe(DataType::TYPE_STRING);
    } finally {
        unlink($path);
    }
});

it('does not allow reprinting an active card outside the approval queue', function () {
    DB::table('kelas')->insert(['id_kelas' => 1, 'nama_kelas' => 'XII MIA 3']);
    DB::table('semester')->insert(['id_semester' => 1, 'id_tahun_ajaran' => 1, 'nama_semester' => 'Ganjil', 'is_aktif' => true]);
    DB::table('siswa')->insert(['id_siswa' => 1, 'nis' => 'NIS1', 'nisn' => 'NISN1', 'nama_lengkap' => 'Siswa Uji']);
    DB::table('kartu_pelajar')->insert([
        'id_kartu' => 1,
        'id_siswa' => 1,
        'nomor_kartu' => 'KARTU-1',
        'tahun_terbit' => 2026,
        'status' => 'aktif',
        'kode_verifikasi' => str_repeat('b', 32),
    ]);
    $this->withSession(['id_pengguna' => 10, 'role' => 'tu', 'role_aktif' => 'tu']);

    try {
        app(KartuPelajarService::class)->downloadUntukTu(
            [1],
            Request::create('/tu/kartu/cetak', 'POST')
        );
        $this->fail('Active cards must go through the approved reprint workflow.');
    } catch (HttpException $exception) {
        $this->assertSame(422, $exception->getStatusCode());
    }

    $this->assertDatabaseCount('cetak_dokumen', 0);
});
