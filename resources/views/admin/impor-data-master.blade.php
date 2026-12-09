@extends('layouts.app')
@section('title', 'Impor Data Master')
@section('heading', 'Impor Data Master')
@section('sub', 'Impor data guru dan siswa melalui staging dan pratinjau. Akun login dan penempatan kelas tidak dibuat atau diubah.')
@section('content')
<x-pesan class="mb-4" />
<div class="grid gap-5 lg:grid-cols-2">
    @foreach ([
        'data_guru' => ['Guru', 'Kolom: NIP, Nama, Email, Telepon, Rumpun. Rumpun harus sudah tersedia. NIP menjadi kunci pencocokan.'],
        'data_siswa' => ['Siswa', 'Kolom: NIS, NISN, NIK, Nama, Jenis Kelamin, Tempat Lahir, Tanggal Lahir, Email, Telepon, Tanggal Masuk, Agama, Status. Cocokkan melalui NISN lalu NIS.'],
    ] as $kind => [$label, $description])
        <section class="card">
            <h2 class="sec-title">{{ $label }}</h2>
            <p class="mb-4 text-sm text-mute">{{ $description }}</p>
            <a class="btn btn-secondary mb-4" href="{{ route('admin.impor-data-master.template', $kind) }}">Unduh Templat CSV</a>
            <form method="POST" action="{{ route('admin.impor-data-master.upload', $kind) }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <x-file-dropzone label="File CSV atau XLSX" hint="Maksimal 2 MB, 5.000 baris." name="file" accept=".csv,.xlsx" required data-nama="File CSV atau XLSX" />
                <button class="btn btn-primary" type="submit">Pratinjau Impor {{ $label }}</button>
            </form>
        </section>
    @endforeach
</div>
<div class="card mt-5 text-sm text-mute">
    Data guru/siswa yang cocok akan diperbarui tanpa mengubah relasi akun yang sudah ada. Baris kosong pada kolom opsional mempertahankan nilai lama. Data baru hanya membuat baris master; akun pengguna, role, agama/status baru, dan penempatan kelas tetap dikelola melalui alur terpisah.
</div>
@endsection
