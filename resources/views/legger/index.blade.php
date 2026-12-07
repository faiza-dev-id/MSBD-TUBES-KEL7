@extends('layouts.app')
@section('title', 'Legger')
@section('heading', 'Legger Penilaian')
@section('sub', 'Lihat nilai pengetahuan, tugas, dan praktikum per siswa dan mata pelajaran; legger tidak menghitung rata-rata atau peringkat.')
@section('content')
<form method="GET" action="{{ route('legger.index') }}" class="card mb-5 grid gap-4 md:grid-cols-2 lg:grid-cols-5 lg:items-end">
    <div>
        <label class="label" for="arsip">Tahun ajaran</label>
        <select class="input" id="arsip" name="arsip">
            <option value="0" @selected(!$arsip)>Berjalan</option>
            <option value="1" @selected($arsip)>Arsip</option>
        </select>
    </div>
    @if ($role === 'wali_kelas')
        <input type="hidden" name="id_kelas" value="{{ $classId }}">
    @else
        <div>
            <label class="label" for="id_kelas">Kelas</label>
            <select class="input" id="id_kelas" name="id_kelas" required>
                <option value="">Pilih kelas</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id_kelas }}" @selected((int) $classId === (int) $class->id_kelas)>{{ $class->nama_kelas }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <div>
        <label class="label" for="id_periode">Periode</label>
        <select class="input" id="id_periode" name="id_periode" required>
            <option value="">Pilih periode</option>
            @foreach ($periods as $period)
                <option value="{{ $period->id_periode_penilaian }}" @selected((int) $periodId === (int) $period->id_periode_penilaian)>
                    {{ $period->judul_rapor }} · {{ $period->nama_semester }} {{ $period->nama_tahun_ajaran }}
                </option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="label" for="id_mapel">Mata pelajaran</label>
        <select class="input" id="id_mapel" name="id_mapel">
            <option value="">Semua mata pelajaran</option>
            @foreach ($availableSubjects as $subject)
                <option value="{{ $subject['id'] }}" @selected((int) $subjectId === $subject['id'])>{{ $subject['nama'] }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-flame" type="submit">Tampilkan</button>
</form>

@if ($data)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-serif text-xl font-bold">{{ $data['kelas'] }}</h2>
            <p class="text-sm text-mute">{{ $data['periode'] }} · {{ $data['semester'] }} {{ $data['tahun_ajaran'] }}</p>
            @if ($selectedSubject)
                <p class="mt-1 text-sm text-mute">Difilter pada {{ $selectedSubject }} · <a class="text-flame underline" href="{{ route('legger.index', ['id_kelas' => $classId, 'id_periode' => $periodId, 'arsip' => $arsip ? 1 : null]) }}">Tampilkan semua mapel</a></p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            <a class="btn btn-ghost" href="{{ route('legger.pdf', ['id_kelas' => $classId, 'id_periode' => $periodId, 'id_mapel' => $subjectId]) }}">Unduh PDF</a>
            <a class="btn btn-ghost" href="{{ route('legger.xlsx', ['id_kelas' => $classId, 'id_periode' => $periodId, 'id_mapel' => $subjectId]) }}">Unduh XLSX</a>
        </div>
    </div>
    <div class="space-y-4">
        @forelse ($data['subjects'] as $subject)
            <section class="card">
                <h3 class="sec-title mb-3">{{ $subject['nama'] }}</h3>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[36rem] text-left text-sm">
                        <thead>
                            <tr class="border-b border-line text-xs text-mute">
                                <th class="py-2">Nama siswa</th><th>NIS</th><th>Pengetahuan</th><th>Tugas</th><th>Praktikum</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['students'] as $student)
                                @php($score = $student['nilai'][$subject['id']] ?? [])
                                <tr class="border-b border-line/70">
                                    <td class="py-2 font-medium">{{ $student['nama'] }}</td>
                                    <td>{{ $student['nis'] }}</td>
                                    <td>{{ $score['pengetahuan'] ?? '—' }}</td>
                                    <td>{{ $score['tugas'] ?? '—' }}</td>
                                    <td>{{ $score['praktikum'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <div class="card text-sm text-mute">Belum ada siswa atau penugasan mata pelajaran untuk periode ini.</div>
        @endforelse
    </div>
@endif
@endsection
