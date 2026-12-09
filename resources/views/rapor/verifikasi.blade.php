@extends('layouts.publik')
@section('title', 'Verifikasi Dokumen')
@section('heading', 'Verifikasi Dokumen Resmi')
@section('sub', 'Status ini hanya memeriksa keabsahan dokumen dan tidak menampilkan data akademik.')
@section('content')
@php
    $valid = $status === 'VALID';
    $cancelled = $status === 'DIBATALKAN';
    $isKartu = $jenisDokumen === 'kartu_pelajar';
@endphp
<section class="card max-w-2xl">
    <div class="rounded-xl p-5 {{ $valid ? 'bg-emerald-50 text-emerald-800' : ($cancelled ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-800') }}">
        <p class="text-xs font-semibold uppercase tracking-wide">Hasil verifikasi</p>
        <p class="mt-1 text-sm font-semibold">{{ $isKartu ? 'Kartu pelajar' : ($jenisDokumen === 'rapor' ? 'Rapor' : 'Dokumen') }}</p>
        <h2 class="mt-1 text-2xl font-bold">{{ $status }}</h2>
        <p class="mt-2 text-sm">
            @if ($valid)
                {{ $isKartu ? 'Kartu pelajar aktif dan masih dalam masa berlaku.' : 'Dokumen memiliki nomor dan tanda tangan digital yang masih berlaku.' }}
            @elseif ($cancelled)
                {{ $isKartu ? 'Kartu pelajar ini telah dicabut atau dilaporkan hilang dan tidak lagi berlaku.' : 'Dokumen ini telah dibatalkan dan tidak lagi berlaku.' }}
            @elseif ($status === 'KEDALUWARSA')
                Masa berlaku kartu pelajar ini telah berakhir.
            @elseif ($status === 'BELUM AKTIF')
                Kartu pelajar belum diaktifkan melalui pencetakan.
            @elseif ($status === 'TIDAK BERLAKU')
                Kartu pelajar hilang atau telah dicabut.
            @else
                Kode verifikasi tidak ditemukan.
            @endif
        </p>
    </div>
</section>
@if ($isKartu && $kartu && $valid)
    <section class="card mt-4 max-w-2xl">
        <h3 class="sec-title">Ringkasan kartu pelajar</h3>
        <dl class="grid gap-3 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-xs text-mute">Inisial siswa</dt>
                <dd class="font-semibold">{{ $kartu['inisial'] }}</dd>
            </div>
            <div>
                <dt class="text-xs text-mute">Kelas</dt>
                <dd class="font-semibold">{{ $kartu['kelas'] }}</dd>
            </div>
            <div>
                <dt class="text-xs text-mute">Masa berlaku</dt>
                <dd class="font-semibold">
                    {{ $kartu['berlaku_sampai']
                        ? \Illuminate\Support\Carbon::parse($kartu['berlaku_sampai'])->locale('id')->translatedFormat('d F Y')
                        : 'Tidak ditentukan' }}
                </dd>
            </div>
        </dl>
    </section>
@endif
@endsection
