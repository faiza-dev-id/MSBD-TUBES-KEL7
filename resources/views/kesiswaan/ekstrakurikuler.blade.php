@extends('layouts.app')
@section('title', 'Ekstrakurikuler')
@section('heading', 'Master Ekstrakurikuler')
@section('sub', 'Kelola daftar kegiatan yang tersedia untuk penilaian ekstrakurikuler.')
@section('content')
<section class="card mb-5">
    <h2 class="sec-title">Tambah Ekstrakurikuler</h2>
    <form method="POST" action="{{ route('kesiswaan.ekstrakurikuler.simpan') }}" class="flex flex-wrap items-end gap-3">
        @csrf
        <label class="min-w-64 flex-1 text-sm">
            <span class="mb-1 block text-mute">Nama kegiatan</span>
            <input class="input" type="text" name="nama" maxlength="120" value="{{ old('nama') }}" required>
        </label>
        <button class="btn btn-primary" type="submit">Tambah</button>
    </form>
</section>

<section class="card mb-5">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="sec-title !mb-1">Impor Nilai Sekolah</h2>
            <p class="text-sm text-mute">Gunakan NISN (fallback NIS), nama ekstrakurikuler aktif, dan nilai A–D.</p>
        </div>
        @if ($semester)
            <a class="btn btn-secondary" href="{{ route('kesiswaan.ekstrakurikuler-impor.template', ['id_semester' => $semester->id_semester]) }}">Unduh Templat</a>
        @endif
    </div>
    @if ($semester)
        <form method="POST" action="{{ route('kesiswaan.ekstrakurikuler-impor.upload') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="id_semester" value="{{ $semester->id_semester }}">
            <label class="min-w-64 flex-1 text-sm">
                <span class="mb-1 block text-mute">File CSV atau XLSX (maksimal 2 MB, 5.000 baris)</span>
                <input class="input" type="file" name="file" accept=".csv,.xlsx" required>
            </label>
            <button class="btn btn-primary" type="submit">Pratinjau Impor Nilai</button>
        </form>
    @else
        <p class="text-sm text-mute">Belum ada semester aktif untuk mengimpor nilai.</p>
    @endif
</section>

<section class="card">
    <h2 class="sec-title">Daftar Kegiatan</h2>
    <div class="space-y-3">
        @forelse ($activities as $activity)
            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-line p-3">
                <form method="POST" action="{{ route('kesiswaan.ekstrakurikuler.ubah', $activity->id_ekskul) }}" class="flex min-w-64 flex-1 items-end gap-2">
                    @csrf
                    @method('PUT')
                    <label class="flex-1 text-sm">
                        <span class="mb-1 block text-mute">Nama</span>
                        <input class="input" type="text" name="nama" maxlength="120" value="{{ $activity->nama }}" required>
                    </label>
                    <button class="btn btn-secondary" type="submit">Simpan</button>
                </form>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $activity->is_aktif ? 'bg-leaf/10 text-leaf' : 'bg-line text-mute' }}">
                    {{ $activity->is_aktif ? 'Aktif' : 'Nonaktif' }}
                </span>
                <form method="POST" action="{{ route('kesiswaan.ekstrakurikuler.status', $activity->id_ekskul) }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-secondary" type="submit">{{ $activity->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
            </div>
        @empty
            <p class="py-4 text-center text-sm text-mute">Belum ada ekstrakurikuler terdaftar.</p>
        @endforelse
    </div>
</section>
@endsection
