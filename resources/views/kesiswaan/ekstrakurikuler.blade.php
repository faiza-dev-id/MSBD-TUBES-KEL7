@extends('layouts.app')
@section('title', 'Ekstrakurikuler')
@section('heading', 'Master Ekstrakurikuler')
@section('sub', 'Kelola daftar kegiatan yang tersedia untuk penilaian ekstrakurikuler.')
@section('content')
<section class="card mb-5">
    <h2 class="sec-title">Tambah Ekstrakurikuler</h2>
    <form method="POST" action="{{ route('kesiswaan.ekstrakurikuler.simpan') }}">
        @csrf
        <label class="label" for="tambah-nama-ekskul">Nama kegiatan</label>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <input id="tambah-nama-ekskul" class="input min-w-0 flex-1" type="text" name="nama" maxlength="120" value="{{ old('nama') }}" placeholder="Contoh: Pramuka, Basket, Paduan Suara" required>
            <button class="btn shrink-0 self-start sm:self-center" type="submit">Tambah</button>
        </div>
    </form>
</section>

<section class="card mb-5">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-line pb-3">
        <div class="min-w-0">
            <h2 class="font-serif text-base font-semibold text-navy">Impor Nilai Sekolah</h2>
            <p class="mt-0.5 text-sm text-mute">Gunakan NISN (fallback NIS), nama ekstrakurikuler aktif, dan nilai A–D.</p>
        </div>
        @if ($semester)
            <a class="btn shrink-0" href="{{ route('kesiswaan.ekstrakurikuler-impor.template', ['id_semester' => $semester->id_semester]) }}">Unduh Templat</a>
        @endif
    </div>
    @if ($semester)
        <form method="POST" action="{{ route('kesiswaan.ekstrakurikuler-impor.upload') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <input type="hidden" name="id_semester" value="{{ $semester->id_semester }}">
            <x-file-dropzone label="File CSV atau XLSX" hint="Maksimal 2 MB, 5.000 baris." name="file" accept=".csv,.xlsx" required data-nama="File CSV atau XLSX" />
            <div class="flex justify-end">
                <button class="btn" type="submit">Pratinjau Impor Nilai</button>
            </div>
        </form>
    @else
        <p class="text-sm text-mute">Belum ada semester aktif untuk mengimpor nilai.</p>
    @endif
</section>

<section class="card">
    <h2 class="sec-title">Daftar Kegiatan</h2>
    <div class="space-y-3">
        @forelse ($activities as $activity)
            <div class="rounded-xl border border-line bg-white/70 p-3.5">
                <label class="label" for="ekskul-nama-{{ $activity->id_ekskul }}">Nama kegiatan</label>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <form method="POST" action="{{ route('kesiswaan.ekstrakurikuler.ubah', $activity->id_ekskul) }}" class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center">
                        @csrf
                        @method('PUT')
                        <input id="ekskul-nama-{{ $activity->id_ekskul }}" class="input min-w-0 flex-1" type="text" name="nama" maxlength="120" value="{{ $activity->nama }}" required>
                        <button class="btn shrink-0 self-start sm:self-center" type="submit">Simpan</button>
                    </form>
                    <div class="flex shrink-0 items-center justify-between gap-2.5 sm:justify-end">
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $activity->is_aktif ? 'bg-leaf/12 text-leaf' : 'bg-line/70 text-mute' }}">
                            {{ $activity->is_aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        <form method="POST" action="{{ route('kesiswaan.ekstrakurikuler.status', $activity->id_ekskul) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn shrink-0" type="submit">
                                {{ $activity->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <p class="py-4 text-center text-sm text-mute">Belum ada ekstrakurikuler terdaftar.</p>
        @endforelse
    </div>
</section>
@endsection
