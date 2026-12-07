@extends('layouts.app')
@section('title', 'Kartu Pelajar Digital')
@section('heading', 'Kartu Pelajar Digital')
@section('sub', 'Kartu digital ditampilkan hanya untuk akun siswa yang bersangkutan.')
@section('content')
@if ($card)
    <article class="card max-w-2xl overflow-hidden border-2 border-navy/15">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
            <div class="flex items-center gap-3">
                <x-logo size="w-12 h-12" />
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-mute">{{ config('sekolah.nama') }}</p>
                    <h2 class="font-serif text-xl font-bold">Kartu Pelajar</h2>
                </div>
            </div>
            <x-badge :status="$card['status']" />
        </div>
        <div class="grid gap-5 py-5 sm:grid-cols-[1fr_auto]">
            <dl class="space-y-3 text-sm">
                <div><dt class="text-xs text-mute">Nama</dt><dd class="font-semibold">{{ $card['nama'] }}</dd></div>
                <div><dt class="text-xs text-mute">NIS</dt><dd class="font-semibold">{{ $card['nis'] ?: '-' }}</dd></div>
                <div><dt class="text-xs text-mute">Kelas</dt><dd class="font-semibold">{{ $card['kelas'] }}</dd></div>
                <div><dt class="text-xs text-mute">Nomor kartu</dt><dd class="font-mono font-semibold">{{ $card['nomor'] }}</dd></div>
                <div><dt class="text-xs text-mute">Berlaku sampai</dt><dd class="font-semibold">{{ $card['berlaku_sampai'] ?: 'Belum ditetapkan' }}</dd></div>
            </dl>
            <div class="flex flex-col items-center gap-3">
                @if ($card['foto'])
                    <img src="{{ $card['foto'] }}" alt="Foto siswa" class="h-36 w-28 rounded-lg border border-line object-cover">
                @else
                    <div class="grid h-36 w-28 place-items-center rounded-lg border border-dashed border-line bg-page p-3 text-center text-xs text-mute">Foto belum tersedia</div>
                @endif
                <img src="{{ $card['qr'] }}" alt="QR verifikasi kartu" class="h-24 w-24">
            </div>
        </div>
        <a class="btn btn-flame" href="{{ route('siswa.kartu.pdf') }}">Unduh kartu PDF</a>
    </article>
@else
    <div class="card max-w-2xl text-sm text-mute">Kartu digital belum tersedia. Tata Usaha akan menampilkan kartu setelah penerbitan dan pencetakan.</div>
@endif
@endsection
