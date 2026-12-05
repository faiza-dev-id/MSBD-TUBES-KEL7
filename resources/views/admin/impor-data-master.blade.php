@extends('layouts.app')
@section('title', 'Impor Data Master')
@section('heading', 'Impor Data Master')
@section('sub', 'Impor data guru dan siswa melalui staging dan pratinjau. Akun login dan penempatan kelas tidak dibuat atau diubah.')
@section('content')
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
                <label class="block text-sm">
                    <span class="mb-1 block text-mute">File CSV atau XLSX (maksimal 2 MB, 5.000 baris)</span>
                    <input class="input" type="file" name="file" accept=".csv,.xlsx" required>
                </label>
                <button class="btn btn-primary" type="submit">Pratinjau Impor {{ $label }}</button>
            </form>
        </section>
    @endforeach
</div>
<div class="card mt-5 text-sm text-mute">
    Data guru/siswa yang cocok akan diperbarui tanpa mengubah relasi akun yang sudah ada. Baris kosong pada kolom opsional mempertahankan nilai lama. Data baru hanya membuat baris master; akun pengguna, role, agama/status baru, dan penempatan kelas tetap dikelola melalui alur terpisah.
</div>
@endsection
