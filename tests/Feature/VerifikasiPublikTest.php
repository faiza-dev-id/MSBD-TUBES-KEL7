<?php

use App\Services\RaporLifecycleService;

it('menampilkan status VALID untuk kode rapor yang masih berlaku', function (): void {
    $kode = str_repeat('a', 32);

    $this->mock(RaporLifecycleService::class)
        ->shouldReceive('verifyDocument')
        ->once()
        ->with($kode)
        ->andReturn(['status' => 'VALID', 'jenis' => 'rapor']);

    $this->get(route('dokumen.verifikasi', $kode))
        ->assertOk()
        ->assertSeeText('VALID')
        ->assertSeeText('Rapor')
        ->assertSeeText('Dokumen memiliki nomor dan tanda tangan digital yang masih berlaku.');
});

it('menampilkan status DIBATALKAN untuk dokumen yang sudah dicabut', function (): void {
    $kode = str_repeat('b', 32);

    $this->mock(RaporLifecycleService::class)
        ->shouldReceive('verifyDocument')
        ->once()
        ->with($kode)
        ->andReturn(['status' => 'DIBATALKAN', 'jenis' => 'rapor']);

    $this->get(route('dokumen.verifikasi', $kode))
        ->assertOk()
        ->assertSeeText('DIBATALKAN')
        ->assertSeeText('Dokumen ini telah dibatalkan dan tidak lagi berlaku.');
});

it('menampilkan ringkasan kartu valid tanpa NIS atau alamat', function (): void {
    $kode = str_repeat('d', 32);

    $this->mock(RaporLifecycleService::class)
        ->shouldReceive('verifyDocument')
        ->once()
        ->with($kode)
        ->andReturn([
            'status' => 'VALID',
            'jenis' => 'kartu_pelajar',
            'kartu' => [
                'inisial' => 'D.M.N.',
                'kelas' => 'X MIA 1',
                'berlaku_sampai' => '2027-11-03',
            ],
        ]);

    $this->get(route('dokumen.verifikasi', $kode))
        ->assertOk()
        ->assertSeeText(['Ringkasan kartu pelajar', 'Inisial siswa', 'D.M.N.', 'X MIA 1', '3 November 2027'])
        ->assertDontSeeText(['NIS', 'Alamat', 'Nilai']);
});

it('menampilkan TIDAK DITEMUKAN untuk kode yang tidak terdaftar', function (): void {
    $kode = str_repeat('c', 32);

    $this->mock(RaporLifecycleService::class)
        ->shouldReceive('verifyDocument')
        ->once()
        ->with($kode)
        ->andReturn(['status' => 'TIDAK DITEMUKAN', 'jenis' => null]);

    $this->get(route('dokumen.verifikasi', $kode))
        ->assertOk()
        ->assertSeeText('TIDAK DITEMUKAN')
        ->assertSeeText('Kode verifikasi tidak ditemukan.');
});

it('menolak kode yang bentuknya tidak sah tanpa menyentuh basis data', function (): void {
    $this->mock(RaporLifecycleService::class)
        ->shouldNotReceive('verifyDocument');

    $this->get('/verifikasi/bukan-kode-verifikasi')->assertNotFound();
});
