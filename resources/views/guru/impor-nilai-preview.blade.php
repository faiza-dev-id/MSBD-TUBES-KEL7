@extends('layouts.app')
@section('title', 'Pratinjau Impor Nilai')
@section('heading', 'Pratinjau Impor Nilai')
@section('sub', 'Periksa baris valid dan gagal sebelum menerapkan perubahan.')
@section('content')
@if (session('success'))
    <div class="mb-4 rounded-lg bg-leaf/10 p-3 text-sm text-leaf">{{ session('success') }}</div>
@endif

<div class="card mb-5">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="sec-title !mb-1">{{ $batch->nama_file }}</h2>
            <p class="text-sm text-mute">SHA-256: <span class="font-mono">{{ $batch->sha256 }}</span></p>
        </div>
        <span class="rounded-full bg-leaf/10 px-3 py-1 text-xs font-semibold text-leaf">{{ ucfirst($batch->status) }}</span>
    </div>
    <div class="flex flex-wrap gap-4 text-sm">
        <span>Total: <b>{{ $batch->total_baris }}</b></span>
        <span>Valid: <b class="text-leaf">{{ $batch->baris_valid }}</b></span>
        <span>Gagal: <b class="text-bad">{{ $batch->baris_gagal }}</b></span>
    </div>
</div>

<div class="card mb-5">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead>
                <tr class="border-b border-line text-mute">
                    <th class="py-2 pr-3">Baris</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 pr-3">NISN / NIS</th>
                    <th class="py-2 pr-3">Nama (penanda)</th>
                    <th class="py-2 pr-3">Nilai</th>
                    <th class="py-2">Pesan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php($data = json_decode($row->data, true, flags: JSON_THROW_ON_ERROR))
                    <tr class="border-b border-line last:border-0">
                        <td class="py-3 pr-3">{{ $row->nomor_baris }}</td>
                        <td class="py-3 pr-3">
                            <span class="{{ $row->status === 'valid' ? 'text-leaf' : 'text-bad' }}">{{ ucfirst($row->status) }}</span>
                        </td>
                        <td class="py-3 pr-3">{{ $data['nisn'] ?: $data['nis'] ?: '-' }}</td>
                        <td class="py-3 pr-3">{{ $data['nama'] ?: '-' }}</td>
                        <td class="py-3 pr-3">
                            {{ $data['nilai_pengetahuan'] ?? '—' }} /
                            {{ $data['nilai_tugas'] ?? '—' }} /
                            {{ $data['nilai_praktikum'] ?? '—' }}
                        </td>
                        <td class="py-3">{{ $row->pesan ?: 'Siap diterapkan' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="flex flex-wrap items-center gap-3">
    <a class="btn btn-secondary" href="{{ route('guru.nilai') }}">Kembali ke Nilai</a>
    @if ($batch->status === 'pratinjau')
        <form method="POST" action="{{ route('guru.nilai.impor.terapkan', $batch->id_impor_batch) }}" class="flex flex-wrap items-center gap-3">
            @csrf
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="batalkan_bila_gagal" value="1">
                Batalkan seluruh impor bila ada baris gagal
            </label>
            <button class="btn btn-primary" type="submit" @disabled($batch->baris_valid === 0)>Terapkan Baris Valid</button>
        </form>
    @endif
</div>
@endsection
