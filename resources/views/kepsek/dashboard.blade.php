@extends('layouts.app')
@section('title', 'Ringkasan')
@section('heading', 'Ringkasan Kepala Sekolah')
@section('sub', 'Gambaran singkat data siswa dan proses PPDB tahun ajaran ini.')
@section('content')
@php
    $stat = $statistik ?? [];
    $kelas = $kelas ?? [];
    $mutasiMenunggu = $mutasiMenunggu ?? collect();
    $totalMutasiMenunggu = $totalMutasiMenunggu ?? 0;
@endphp
<x-dashboard-pengumuman :pengumuman="$pengumumanAktif ?? collect()" />
<x-hero judul="Tahun ajaran {{ $tahunAktif ?? '-' }}" sub="{{ $stat['siswa_aktif'] ?? 0 }} siswa aktif. Pantau proses PPDB, kelengkapan data, dan perubahan di sistem.">
    <a href="{{ route('admin.audit') }}" class="btn !bg-white !text-flame hover:!bg-tint">Lihat jejak audit</a>
</x-hero>

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-stat :angka="$stat['siswa_aktif'] ?? 0" label="Siswa aktif" ikon="users" warna="blue" motion />
    <x-stat :angka="$stat['total_pendaftar'] ?? 0" label="Total pendaftar" ikon="idcard" warna="grape" motion />
    <x-stat :angka="$stat['disahkan'] ?? 0" label="Sudah disahkan" ikon="check" warna="leaf" motion />
    <x-stat :angka="($stat['kelengkapan'] ?? null) !== null ? $stat['kelengkapan'] . '%' : '—'" label="Kelengkapan data" ikon="trend" warna="sun" motion />
    <x-stat :angka="($stat['rata_verifikasi'] ?? null) !== null ? $stat['rata_verifikasi'] . ' hari' : '—'" label="Rata-rata waktu verifikasi" ikon="clock" warna="coral" motion />
    <x-stat :angka="$rataKehadiran !== null ? $rataKehadiran . '%' : '—'" label="Kehadiran rata-rata" ikon="check" warna="leaf" motion />
    <x-stat :angka="$progresNilai->isEmpty() ? '—' : number_format((float) $progresNilai->avg('persen'), 1) . '%'" label="Progres nilai periode aktif" ikon="book" warna="blue" motion />
    <x-stat :angka="$raporMenunggu" label="Rapor menunggu pengesahan" ikon="clock" warna="sun" motion />
</div>

<div class="grid items-start gap-4 lg:grid-cols-2">
    <div class="grid min-w-0 content-start gap-4">
        <div class="card">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
                <h2 class="flex items-center gap-2 font-serif text-base font-semibold text-navy">
                    Persetujuan Mutasi Menunggu
                    <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-sun/15 px-2 py-0.5 text-xs font-semibold text-sun-dark">{{ $totalMutasiMenunggu }}</span>
                </h2>
                <a href="{{ route('kepsek.mutasi') }}" class="text-xs font-semibold text-flame hover:underline">Lihat semua</a>
            </div>
            @forelse ($mutasiMenunggu as $m)
                <div class="flex items-start justify-between gap-3 border-b border-line py-3 first:pt-0 last:border-0 last:pb-0">
                    <div class="min-w-0">
                        <b class="block truncate text-sm">{{ $m['nama'] }}</b>
                        <span class="text-xs text-mute">{{ $m['jenis'] }} · {{ $m['tgl'] }}</span>
                    </div>
                    <a href="{{ route('kepsek.mutasi') }}" class="btn btn-ghost shrink-0 !min-h-0 !px-4 !py-1.5 !text-xs">Tinjau</a>
                </div>
            @empty
                <p class="text-sm text-mute">Tidak ada pengajuan yang menunggu</p>
            @endforelse
        </div>

        <section class="card">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="sec-title mb-0">Progres nilai{{ $periodePenilaian ? ' · '.$periodePenilaian->label : '' }}</h2>
            </div>
            @forelse ($progresNilai as $item)
                <div class="border-b border-line py-2.5 last:border-0">
                    <div class="flex items-start justify-between gap-3">
                        <b class="min-w-0 break-words text-sm">{{ $item->nama_kelas }} · {{ $item->nama_mapel }}</b>
                        <span class="shrink-0 text-xs font-semibold text-navy">{{ number_format((float) $item->persen, 1) }}%</span>
                    </div>
                    <p class="mt-1 text-xs text-mute">{{ $item->terisi }}/{{ $item->jumlah_siswa }} siswa · {{ $item->nama_guru }}</p>
                </div>
            @empty
                <p class="text-sm text-mute">Belum ada periode penilaian aktif.</p>
            @endforelse
        </section>

        <section class="card">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h2 class="sec-title mb-0">Ringkasan audit terbaru</h2>
                <a href="{{ route('admin.audit') }}" class="text-xs font-semibold text-flame hover:underline">Lihat semua</a>
            </div>
            @forelse ($auditTerbaru as $item)
                <div class="border-b border-line py-2.5 last:border-0">
                    <b class="text-sm">{{ $item->operasi }} · {{ $item->nama_tabel }}</b>
                    <p class="mt-1 text-xs text-mute">{{ $item->username_pengubah }} · {{ \Illuminate\Support\Carbon::parse($item->waktu)->locale('id')->translatedFormat('d M Y H:i') }}</p>
                </div>
            @empty
                <p class="text-sm text-mute">Belum ada aktivitas audit.</p>
            @endforelse
        </section>
    </div>

    <div class="grid min-w-0 content-start gap-4">
        <div class="card" id="kelas">
            <h2 class="sec-title">Kelengkapan data per kelas</h2>
            <x-filter-kelas :action="route('kepsek.dashboard') . '#kelas'" :filter="$filterKelas" />
            @forelse ($kelas as $k)
                @php $pct = $k['total_siswa'] > 0 ? round(($k['sudah_konfirmasi'] + $k['mengajukan_perubahan']) / $k['total_siswa'] * 100) : 0; @endphp
                <x-progress :nilai="$pct" :label="$k['nama_kelas']" />
            @empty
                <p class="text-sm text-mute">Belum ada kelas untuk filter ini.</p>
            @endforelse
            <x-pagination :paginator="$kelas" label="kelas" />
        </div>

        <section class="card">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h2 class="sec-title mb-0">Rapor menunggu pengesahan</h2>
                <a href="{{ route('kepsek.rapor.alur') }}" class="text-xs font-semibold text-flame hover:underline">Buka alur rapor</a>
            </div>
            @forelse ($kelasRaporMenunggu as $item)
                <div class="flex items-center justify-between gap-3 border-b border-line py-2.5 last:border-0">
                    <b class="text-sm">{{ $item->nama_kelas }}</b>
                    <span class="text-xs text-mute">{{ $item->jumlah }} rapor</span>
                </div>
            @empty
                <p class="text-sm text-mute">Tidak ada rapor yang menunggu pengesahan.</p>
            @endforelse
        </section>

        <section class="card">
            <h2 class="sec-title">Siswa aktif per tingkat dan kelas</h2>
            @forelse ($siswaPerKelas as $item)
                <div class="flex items-center justify-between gap-3 border-b border-line py-2.5 last:border-0">
                    <span class="min-w-0 truncate text-sm">{{ $item->nama_tingkat }} · {{ $item->nama_kelas }}</span>
                    <span class="shrink-0 text-xs text-mute">{{ $item->jumlah_siswa }} siswa</span>
                </div>
            @empty
                <p class="text-sm text-mute">Belum ada keanggotaan kelas aktif.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
