@extends('layouts.publik')
@section('title', 'Verifikasi Dokumen')
@section('heading', 'Verifikasi Dokumen Resmi')
@section('sub', 'Status ini hanya memeriksa keabsahan dokumen dan tidak menampilkan data akademik.')
@section('content')
@php
    $valid = $status === 'VALID';
    $cancelled = $status === 'DIBATALKAN';
    $kartu = $jenisDokumen === 'kartu_pelajar';
@endphp
<section class="card max-w-2xl">
    <div class="rounded-xl p-5 {{ $valid ? 'bg-emerald-50 text-emerald-800' : ($cancelled ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-800') }}">
        <p class="text-xs font-semibold uppercase tracking-wide">Hasil verifikasi</p>
        <p class="mt-1 text-sm font-semibold">{{ $kartu ? 'Kartu pelajar' : ($jenisDokumen === 'rapor' ? 'Rapor' : 'Dokumen') }}</p>
        <h2 class="mt-1 text-2xl font-bold">{{ $status }}</h2>
        <p class="mt-2 text-sm">
            @if ($valid)
                {{ $kartu ? 'Kartu pelajar aktif dan masih dalam masa berlaku.' : 'Dokumen memiliki nomor dan tanda tangan digital yang masih berlaku.' }}
            @elseif ($cancelled)
                Dokumen ini telah dibatalkan dan tidak lagi berlaku.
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
@endsection
