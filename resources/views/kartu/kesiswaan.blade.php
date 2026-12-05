@extends('layouts.app')
@section('title', 'Persetujuan Kartu Pelajar')
@section('heading', 'Kartu Pelajar')
@section('sub', 'Pantau status kartu dan putuskan permintaan cetak ulang dari Tata Usaha.')
@section('content')
<section class="card mb-5">
    <h2 class="sec-title mb-3">Status kartu</h2>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($cards as $card)
            <div class="rounded-xl border border-line p-3">
                <div class="font-semibold">{{ $card->nama_lengkap }}</div>
                <div class="font-mono text-xs text-mute">{{ $card->nomor_kartu }}</div>
                <div class="mt-2 flex items-center justify-between gap-2 text-sm">
                    <x-badge :status="$card->status" />
                    <span class="text-xs text-mute">Berlaku: {{ $card->berlaku_sampai ?: 'belum ditetapkan' }}</span>
                </div>
            </div>
        @empty
            <p class="text-sm text-mute">Belum ada kartu pelajar.</p>
        @endforelse
    </div>
</section>
<section class="card">
    <h2 class="sec-title mb-3">Cetak ulang menunggu persetujuan</h2>
    @forelse ($requests as $item)
        <article class="border-t border-line py-4 first:border-0">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="font-semibold">{{ $item->nama_lengkap }}</h3>
                    <p class="text-xs text-mute">{{ $item->nomor_kartu }} · diajukan {{ $item->pengaju ?: 'TU' }}</p>
                    <p class="mt-2 text-sm">{{ ucfirst(str_replace('_', ' ', $item->kondisi)) }} · {{ $item->alasan }}</p>
                </div>
                <form method="POST" action="{{ route('kesiswaan.kartu.cetak-ulang.putuskan', $item->id_permintaan) }}" class="space-y-2" data-kartu-decision>
                    @csrf
                    <label class="sr-only" for="catatan_{{ $item->id_permintaan }}">Catatan keputusan</label>
                    <input class="input" id="catatan_{{ $item->id_permintaan }}" name="catatan_keputusan" maxlength="1000" placeholder="Catatan (opsional)">
                    <div class="flex gap-2">
                        <button class="btn" type="submit" name="keputusan" value="setujui">Setujui</button>
                        <button class="btn btn-ghost !text-bad" type="submit" name="keputusan" value="tolak">Tolak</button>
                    </div>
                </form>
            </div>
        </article>
    @empty
        <p class="text-sm text-mute">Tidak ada permintaan cetak ulang yang menunggu.</p>
    @endforelse
</section>
@endsection
