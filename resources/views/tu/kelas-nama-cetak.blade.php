@extends('layouts.app')
@section('title', 'Nama Cetak Kelas')
@section('heading', 'Nama Cetak Kelas')
@section('sub', 'Atur label kelas yang digunakan pada dokumen resmi tanpa mengubah identitas akademik kelas.')
@section('content')
<form method="GET" action="{{ route('tu.kelas-nama-cetak') }}" class="card mb-4 flex flex-wrap items-end gap-3" data-auto-filter>
    <div>
        <label class="label" for="arsip">Tahun ajaran</label>
        <select class="input" id="arsip" name="arsip">
            <option value="0" @selected(!$arsip)>Berjalan</option>
            <option value="1" @selected($arsip)>Arsip</option>
        </select>
    </div>
</form>

<div class="card">
    <div class="mb-3">
        <h2 class="sec-title !mb-1">Daftar kelas</h2>
        <p class="text-xs text-mute">Kosongkan nama cetak untuk kembali menggunakan nama kelas kanonis.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[36rem] text-sm">
            <thead>
                <tr class="border-b border-line text-left text-xs uppercase tracking-wide text-mute">
                    <th class="py-2.5 pr-3 font-semibold">Nama kelas</th>
                    <th class="py-2.5 pr-3 font-semibold">Tahun ajaran</th>
                    <th class="py-2.5 pr-3 font-semibold">Nama cetak</th>
                    <th class="py-2.5 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kelas as $baris)
                    <tr class="border-b border-line last:border-0">
                        <td class="py-3 pr-3 font-semibold text-ink">{{ $baris->nama_kelas }}</td>
                        <td class="py-3 pr-3 text-mute">{{ $baris->nama_tahun_ajaran }}</td>
                        <td class="py-3 pr-3">
                            <form id="nama-cetak-{{ $baris->id_kelas }}" method="POST" action="{{ route('tu.kelas-nama-cetak.simpan', $baris->id_kelas) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="arsip" value="{{ $arsip ? 1 : 0 }}">
                                <label class="sr-only" for="nama-cetak-input-{{ $baris->id_kelas }}">Nama cetak {{ $baris->nama_kelas }}</label>
                                <input class="input min-w-56" id="nama-cetak-input-{{ $baris->id_kelas }}" name="nama_cetak" value="{{ $baris->nama_cetak }}" maxlength="80">
                            </form>
                        </td>
                        <td class="py-3 text-right">
                            <button type="submit" form="nama-cetak-{{ $baris->id_kelas }}" class="btn btn-ghost !py-1.5">Simpan</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-mute">Tidak ada kelas pada daftar tahun ajaran ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
