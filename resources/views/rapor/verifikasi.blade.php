@extends('layouts.publik')
@section('title', 'Verifikasi Rapor')
@section('heading', 'Verifikasi Dokumen Rapor')
@section('sub', 'Status ini hanya memeriksa keabsahan dokumen dan tidak menampilkan nilai siswa.')
@section('content')
@php
    $valid = $status === 'VALID';
    $cancelled = $status === 'DIBATALKAN';
@endphp
<section class="card max-w-2xl">
    <div class="rounded-xl p-5 {{ $valid ? 'bg-emerald-50 text-emerald-800' : ($cancelled ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-800') }}">
        <p class="text-xs font-semibold uppercase tracking-wide">Hasil verifikasi</p>
        <h2 class="mt-1 text-2xl font-bold">{{ $status }}</h2>
        <p class="mt-2 text-sm">
            @if ($valid)
                Dokumen memiliki nomor dan dua tanda tangan digital yang masih berlaku.
            @elseif ($cancelled)
                Dokumen ini telah dibatalkan dan tidak lagi berlaku.
            @else
                Kode verifikasi tidak ditemukan.
            @endif
        </p>
    </div>
</section>
@endsection
