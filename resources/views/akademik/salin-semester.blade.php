@extends('layouts.app')
@section('title', 'Salin Semester')
@section('heading', 'Salin ke Semester Berikutnya')
@section('sub', 'Salin penugasan mengajar, penugasan wali kelas, dan jadwal tanpa menimpa data tujuan.')
@section('content')
<div class="card mb-4 text-sm text-mute">
    Penyalinan hanya tersedia untuk semester berikutnya dalam tahun ajaran yang sama. Penyalinan lintas tahun ajaran ditahan sampai kelas tujuan dipetakan melalui proses kenaikan kelas.
</div>

<form method="GET" action="{{ route('akademik.semester.salin') }}" class="card mb-4 flex flex-wrap items-end gap-3">
    <div>
        <label class="label" for="semester_asal">Semester asal</label>
        <select class="input !w-72" id="semester_asal" name="semester_asal" required>
            @foreach ($semesterList as $semester)
                <option value="{{ $semester->id_semester }}" @selected($semesterAsalId === (int) $semester->id_semester)>
                    {{ $semester->nama_semester }} {{ $semester->nama_tahun_ajaran }}
                </option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-flame">Tampilkan pratinjau</button>
</form>

@if ($pratinjau)
    <section class="card space-y-4">
        <div>
            <h2 class="font-semibold">Pratinjau penyalinan</h2>
            <p class="text-sm text-mute mt-1">
                {{ $pratinjau['asal']->nama_semester }} {{ $pratinjau['asal']->nama_tahun_ajaran }}
                @if ($pratinjau['tujuan'])
                    → {{ $pratinjau['tujuan']->nama_semester }} {{ $pratinjau['asal']->nama_tahun_ajaran }}
                @else
                    → belum ada semester berikutnya dalam tahun ajaran ini
                @endif
            </p>
        </div>

        @error('semester_tujuan')
            <div class="rounded-lg border border-bad/30 bg-bad/5 px-4 py-3 text-sm text-bad">{{ $message }}</div>
        @enderror

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-lg border border-line p-3">
                <div class="text-xs text-mute">Penugasan mengajar</div>
                <div class="font-semibold">{{ $pratinjau['jumlah_asal']['mengajar'] }} baris akan disalin</div>
                <div class="text-xs text-mute">Tujuan: {{ $pratinjau['jumlah_tujuan']['mengajar'] }} baris</div>
            </div>
            <div class="rounded-lg border border-line p-3">
                <div class="text-xs text-mute">Penugasan wali kelas</div>
                <div class="font-semibold">{{ $pratinjau['jumlah_asal']['wali'] }} baris akan disalin</div>
                <div class="text-xs text-mute">Tujuan: {{ $pratinjau['jumlah_tujuan']['wali'] }} baris</div>
            </div>
            <div class="rounded-lg border border-line p-3">
                <div class="text-xs text-mute">Jadwal pelajaran</div>
                <div class="font-semibold">{{ $pratinjau['jumlah_asal']['jadwal'] }} baris akan disalin</div>
                <div class="text-xs text-mute">Tujuan: {{ $pratinjau['jumlah_tujuan']['jadwal'] }} baris</div>
            </div>
        </div>

        @if ($pratinjau['dapat_disalin'])
            <form method="POST" action="{{ route('akademik.semester.salin.proses') }}" onsubmit="return confirm('Salin semua penugasan dan jadwal ke semester tujuan?')">
                @csrf
                <input type="hidden" name="semester_asal" value="{{ $semesterAsalId }}">
                <button class="btn btn-flame">Salin ke semester berikutnya</button>
            </form>
        @elseif ($pratinjau['tujuan'])
            <div class="rounded-lg border border-warn/40 bg-warn/10 px-4 py-3 text-sm text-warn">
                Semester tujuan sudah berisi data. Penyalinan dibatalkan untuk mencegah duplikasi atau penimpaan.
            </div>
        @endif
    </section>
@endif
@endsection
