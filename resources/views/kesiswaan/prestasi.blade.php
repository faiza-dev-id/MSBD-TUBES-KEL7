@extends('layouts.app')
@section('title', 'Prestasi Siswa')
@section('heading', 'Prestasi Siswa')
@section('sub', 'Catat dan kelola prestasi siswa pada semester aktif.')
@section('content')
@if (! $semester)
    <div class="card"><p class="text-sm text-mute">Belum ada semester aktif.</p></div>
@else
    <section class="card mb-5">
        <h2 class="sec-title">Catat Prestasi</h2>
        @if ($students->isEmpty())
            <p class="text-sm text-mute">Belum ada siswa aktif pada semester ini.</p>
        @else
            <form method="POST" action="{{ route('kesiswaan.prestasi.simpan') }}" class="grid gap-3 md:grid-cols-2">
                @csrf
                <label class="text-sm md:col-span-2">
                    <span class="mb-1 block text-mute">Siswa · Kelas</span>
                    <select class="input" name="id_siswa" required>
                        <option value="">Pilih siswa</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id_siswa }}" @selected(old('id_siswa') == $student->id_siswa)>
                                {{ $student->nama_lengkap }} · {{ $student->nama_kelas }} · {{ $student->nisn ?: $student->nis ?: '-' }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm">
                    <span class="mb-1 block text-mute">Jenis kegiatan</span>
                    <input class="input" type="text" name="jenis_kegiatan" maxlength="150" value="{{ old('jenis_kegiatan') }}" required>
                </label>
                <label class="text-sm">
                    <span class="mb-1 block text-mute">Keterangan</span>
                    <input class="input" type="text" name="keterangan" maxlength="5000" value="{{ old('keterangan') }}" required>
                </label>
                <div class="md:col-span-2"><button class="btn btn-primary" type="submit">Simpan Prestasi</button></div>
            </form>
        @endif
    </section>

    <section class="card">
        <h2 class="sec-title">Daftar Prestasi · {{ $semester->nama_semester }}</h2>
        <div class="space-y-4">
            @forelse ($achievements as $achievement)
                <article class="rounded-xl border border-line p-4">
                    <div class="mb-3 text-sm text-mute">
                        <b class="text-ink">{{ $achievement->nama_lengkap }}</b>
                        · {{ $achievement->nama_kelas ?: 'Kelas tidak aktif' }}
                        · {{ $achievement->nisn ?: $achievement->nis ?: '-' }}
                    </div>
                    <form method="POST" action="{{ route('kesiswaan.prestasi.ubah', $achievement->id_prestasi) }}" class="grid gap-3 md:grid-cols-2">
                        @csrf
                        @method('PUT')
                        <label class="text-sm">
                            <span class="mb-1 block text-mute">Jenis kegiatan</span>
                            <input class="input" type="text" name="jenis_kegiatan" maxlength="150" value="{{ $achievement->jenis_kegiatan }}" required>
                        </label>
                        <label class="text-sm">
                            <span class="mb-1 block text-mute">Keterangan</span>
                            <input class="input" type="text" name="keterangan" maxlength="5000" value="{{ $achievement->keterangan }}" required>
                        </label>
                        <div class="md:col-span-2">
                            <button class="btn btn-secondary" type="submit">Simpan Perubahan</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('kesiswaan.prestasi.hapus', $achievement->id_prestasi) }}" class="mt-2">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-secondary" type="submit">Hapus</button>
                    </form>
                </article>
            @empty
                <p class="py-4 text-center text-sm text-mute">Belum ada prestasi pada semester aktif.</p>
            @endforelse
        </div>
    </section>
@endif
@endsection
