@extends('layouts.app')
@section('title', 'Koreksi Absensi')
@section('heading', 'Koreksi Absensi')
@section('sub', 'Koreksi data di luar batas edit memerlukan alasan dan tercatat pada audit.')
@section('content')
<form method="GET" action="{{ route('absensi.koreksi') }}" class="card mb-5 flex flex-wrap items-end gap-3">
    <label class="text-sm">
        <span class="mb-1 block text-mute">Tanggal sebelum {{ $cutoff }}</span>
        <input class="input" type="date" name="tanggal" value="{{ $filters['tanggal'] ?? '' }}">
    </label>
    <button class="btn btn-primary" type="submit">Cari</button>
    <a class="btn btn-ghost" href="{{ route('absensi.koreksi') }}">Hapus filter</a>
</form>

@error('waktu_tiba')
    <div class="mb-4 rounded-lg bg-bad/10 p-3 text-sm text-bad">{{ $message }}</div>
@enderror

<div class="space-y-3">
    @forelse ($rows as $row)
        <form method="POST" action="{{ route('absensi.koreksi.simpan') }}" class="card grid gap-3 md:grid-cols-[minmax(12rem,1fr)_8rem_9rem_minmax(14rem,2fr)_auto] md:items-end">
            @csrf
            <input type="hidden" name="id_detail_absensi" value="{{ $row->id_detail_absensi }}">
            <input type="hidden" name="tanggal" value="{{ $row->tanggal }}">
            <div>
                <b class="block">{{ $row->nama_lengkap }}</b>
                <span class="text-xs text-mute">{{ $row->tanggal }} · Jam {{ $row->jam_ke }} · {{ $row->nama_mapel }}</span>
            </div>
            <label class="text-sm">
                <span class="mb-1 block text-mute">Status</span>
                <select class="input" name="status" required>
                    @foreach ($statusLabels as $status)
                        <option value="{{ $status->kode }}" @selected($row->kode === $status->kode)>
                            {{ $status->kode }} · {{ $status->nama_status }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-mute">Waktu tiba (T)</span>
                <input class="input" type="time" name="waktu_tiba" value="{{ substr((string) $row->waktu_tiba, 0, 5) }}">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-mute">Alasan koreksi</span>
                <input class="input w-full" type="text" name="keterangan" value="{{ $row->keterangan }}" maxlength="1000" required>
            </label>
            <button class="btn btn-primary" type="submit">Simpan Koreksi</button>
        </form>
    @empty
        <div class="card py-8 text-center text-sm text-mute">Tidak ada data absensi yang memenuhi batas koreksi.</div>
    @endforelse
</div>
@endsection
