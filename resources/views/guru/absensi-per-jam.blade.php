@extends('layouts.app')
@section('title', 'Absensi per Jam')
@section('heading', 'Absensi per Jam')
@section('sub', 'Catat kehadiran sesuai jadwal mengajar pada hari efektif.')
@section('content')
<form method="GET" action="{{ route('guru.absensi') }}" class="card mb-5 flex flex-wrap items-end gap-3">
    <label class="text-sm">
        <span class="mb-1 block text-mute">Tanggal</span>
        <input class="input" type="date" name="tanggal" value="{{ $tanggal }}" required>
    </label>
    <button class="btn btn-primary" type="submit">Lihat Jadwal</button>
</form>

@error('tanggal')
    <div class="mb-4 rounded-lg bg-bad/10 p-3 text-sm text-bad">{{ $message }}</div>
@enderror

<div class="card mb-5">
    <h2 class="sec-title">Jadwal Mengajar</h2>
    @forelse ($jadwal as $slot)
        <a
            href="{{ route('guru.absensi', ['tanggal' => $tanggal, 'id_jadwal' => $slot->id_jadwal]) }}"
            class="mb-2 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line p-3 text-sm hover:border-leaf"
        >
            <span><b>Jam {{ $slot->jam_ke }}</b> · {{ $slot->nama_mapel }} · {{ $slot->nama_kelas }}</span>
            <span class="text-mute">{{ substr((string) $slot->jam_mulai, 0, 5) }}–{{ substr((string) $slot->jam_selesai, 0, 5) }}</span>
        </a>
    @empty
        <p class="py-4 text-sm text-mute">Tidak ada jadwal akademik yang ditugaskan untuk tanggal ini.</p>
    @endforelse
</div>

@if ($selected)
    <form method="POST" action="{{ route('guru.absensi.simpan') }}" class="card">
        @csrf
        <input type="hidden" name="id_jadwal" value="{{ $selected->id_jadwal }}">
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="sec-title !mb-1">{{ $selected->nama_mapel }} · {{ $selected->nama_kelas }}</h2>
                <p class="text-sm text-mute">Jam {{ $selected->jam_ke }} · {{ substr((string) $selected->jam_mulai, 0, 5) }}–{{ substr((string) $selected->jam_selesai, 0, 5) }}</p>
            </div>
            @if ($selected->status_sesi ?? null)
                <span class="rounded-full bg-leaf/10 px-3 py-1 text-xs font-semibold text-leaf">{{ ucfirst($selected->status_sesi) }}</span>
            @endif
        </div>

        @error('status')
            <div class="mb-3 rounded-lg bg-bad/10 p-3 text-sm text-bad">{{ $message }}</div>
        @enderror
        @error('salin_ke_jam_berikutnya')
            <div class="mb-3 rounded-lg bg-bad/10 p-3 text-sm text-bad">{{ $message }}</div>
        @enderror

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-mute">
                        <th class="py-2 pr-3">Siswa</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 pr-3">Waktu tiba (T)</th>
                        <th class="py-2">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr class="border-b border-line last:border-0">
                            <td class="py-3 pr-3">
                                <b class="block">{{ $student['nama'] }}</b>
                                <span class="text-xs text-mute">{{ $student['nisn'] }}</span>
                                @if ($student['prefill_izin'])
                                    <span class="mt-1 block text-xs text-sun-dark">Prefill {{ $student['status'] === 'S' ? 'sakit' : 'izin' }} sehari</span>
                                @endif
                            </td>
                            <td class="py-3 pr-3">
                                <select class="input min-w-32" name="status[{{ $student['id'] }}]" required>
                                    @foreach ($statusLabels as $status)
                                        <option value="{{ $status->kode }}" @selected(old('status.'.$student['id'], $student['status']) === $status->kode)>
                                            {{ $status->kode }} · {{ $status->nama_status }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-3 pr-3">
                                <input
                                    class="input"
                                    type="time"
                                    name="waktu_tiba[{{ $student['id'] }}]"
                                    value="{{ old('waktu_tiba.'.$student['id'], substr((string) $student['waktu_tiba'], 0, 5)) }}"
                                >
                                @error('waktu_tiba.'.$student['id'])
                                    <span class="mt-1 block text-xs text-bad">{{ $message }}</span>
                                @enderror
                            </td>
                            <td class="py-3">
                                <input
                                    class="input min-w-56"
                                    type="text"
                                    name="keterangan[{{ $student['id'] }}]"
                                    value="{{ old('keterangan.'.$student['id'], $student['keterangan']) }}"
                                    maxlength="1000"
                                >
                            </td>
                        </tr>
                    @empty
                        <tr><td class="py-5 text-center text-mute" colspan="4">Belum ada siswa aktif untuk jadwal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students !== [])
            <div class="mt-5 flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit">Simpan Absensi</button>
                <button class="btn btn-ghost" type="submit" name="salin_ke_jam_berikutnya" value="1">
                    Terapkan ke Jam Berikutnya dalam Blok yang Sama
                </button>
            </div>
        @endif
    </form>
@endif
@endsection
