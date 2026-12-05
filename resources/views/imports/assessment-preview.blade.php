@extends('layouts.app')
@section('title', 'Pratinjau Impor')
@section('heading', 'Pratinjau Impor')
@section('sub', 'Periksa baris valid, gagal, dan dilewati sebelum menerapkan perubahan.')
@section('content')
<div class="card mb-5">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="sec-title !mb-1">{{ $batch->nama_file }}</h2>
            <p class="text-sm text-mute">Jenis: {{ str_replace('_', ' ', $batch->jenis) }} · SHA-256 tersimpan pada batch.</p>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $batch->status === 'pratinjau' ? 'bg-sun/15 text-sun-dark' : 'bg-leaf/10 text-leaf' }}">
            {{ ucfirst($batch->status) }}
        </span>
    </div>
    <div class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
        <div class="rounded-lg bg-white/70 p-3"><span class="text-mute">Total</span><b class="float-right">{{ $batch->total_baris }}</b></div>
        <div class="rounded-lg bg-leaf/10 p-3"><span class="text-leaf">Valid</span><b class="float-right">{{ $batch->baris_valid }}</b></div>
        <div class="rounded-lg bg-bad/10 p-3"><span class="text-bad">Gagal</span><b class="float-right">{{ $batch->baris_gagal }}</b></div>
    </div>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead>
                <tr class="border-b border-line text-mute">
                    <th class="py-2 pr-3">Baris</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 pr-3">Data</th>
                    <th class="py-2 pr-3">Pesan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="border-b border-line align-top last:border-0">
                        <td class="py-3 pr-3">{{ $row->nomor_baris }}</td>
                        <td class="py-3 pr-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $row->status === 'valid' ? 'bg-leaf/10 text-leaf' : ($row->status === 'dilewati' ? 'bg-sun/15 text-sun-dark' : 'bg-bad/10 text-bad') }}">
                                {{ ucfirst($row->status) }}
                            </span>
                        </td>
                        <td class="max-w-xl whitespace-pre-wrap break-words py-3 pr-3 font-mono text-xs">{{ json_encode($row->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</td>
                        <td class="py-3 pr-3 text-mute">{{ $row->pesan ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($batch->status === 'pratinjau' && $batch->baris_valid > 0)
        <form method="POST" action="{{ route($applyRoute, $batch->id_impor_batch) }}" class="mt-5 flex flex-wrap items-center gap-4 border-t border-line pt-4">
            @csrf
            <label class="flex items-center gap-2 text-sm text-mute">
                <input type="checkbox" name="batalkan_bila_gagal" value="1" class="rounded border-line text-navy focus:ring-sky">
                Batalkan seluruh penerapan jika ada baris gagal
            </label>
            <button type="submit" class="btn btn-primary">Terapkan Baris Valid</button>
        </form>
    @endif
</div>
@endsection
