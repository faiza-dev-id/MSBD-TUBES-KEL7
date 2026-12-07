@extends('layouts.app')
@section('title', 'Input Nilai')
@section('heading', 'Input Nilai')
@section('sub', 'Catat nilai akhir siswa untuk mata pelajaran dan periode yang ditugaskan.')
@section('content')
@if ($assignments->isEmpty())
    <div class="card">
        <p class="text-sm text-mute">Belum ada penugasan mengajar pada semester aktif.</p>
    </div>
@elseif (! $period)
    <div class="card">
        <p class="text-sm text-mute">Periode penilaian belum tersedia untuk semester aktif.</p>
    </div>
@else
<form method="GET" action="{{ route('guru.nilai') }}" class="card mb-5 flex flex-wrap items-end gap-3">
    <label class="min-w-64 text-sm">
        <span class="mb-1 block text-mute">Kelas dan mata pelajaran</span>
        <select class="input" name="id_penugasan_mengajar" required>
            @foreach ($assignments as $item)
                <option value="{{ $item->id_penugasan_mengajar }}" @selected((int) $assignment->id_penugasan_mengajar === (int) $item->id_penugasan_mengajar)>
                    {{ $item->nama_kelas }} · {{ $item->nama_mapel }}
                </option>
            @endforeach
        </select>
    </label>
    <label class="min-w-52 text-sm">
        <span class="mb-1 block text-mute">Periode</span>
        <select class="input" name="id_periode_penilaian" required>
            @foreach ($periods as $item)
                <option value="{{ $item->id_periode_penilaian }}" @selected((int) $period->id_periode_penilaian === (int) $item->id_periode_penilaian)>
                    {{ $item->label }} · {{ ucfirst(str_replace('_', ' ', $item->status)) }}
                </option>
            @endforeach
        </select>
    </label>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
</form>
@endif

@if ($assignment && $period)
<section class="card mb-5">
    <div class="mb-3">
        <h2 class="sec-title !mb-1">Impor Nilai</h2>
        <p class="text-sm text-mute">Unggah CSV/XLSX dari templat. File hanya dipratinjau dan tidak mengubah nilai sebelum diterapkan.</p>
    </div>
    <div class="flex flex-wrap items-end gap-3">
        <a
            class="btn btn-secondary"
            href="{{ route('guru.nilai.impor.templat', [
                'id_penugasan_mengajar' => $assignment->id_penugasan_mengajar,
                'id_periode_penilaian' => $period->id_periode_penilaian,
            ]) }}"
        >Unduh Templat CSV</a>
        <form method="POST" action="{{ route('guru.nilai.impor.upload') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="id_penugasan_mengajar" value="{{ $assignment->id_penugasan_mengajar }}">
            <input type="hidden" name="id_periode_penilaian" value="{{ $period->id_periode_penilaian }}">
            <x-file-dropzone
                label="File nilai CSV atau XLSX"
                hint="Maksimal 2 MB, 5.000 baris."
                name="file"
                accept=".csv,.xlsx"
                required
                :disabled="! $periodeDibuka"
                data-nama="File nilai"
            />
            <button class="btn btn-primary" type="submit" @disabled(! $periodeDibuka)>Pratinjau Impor</button>
        </form>
    </div>
</section>
@endif

@if (session('success'))
    <div class="mb-4 rounded-lg bg-leaf/10 p-3 text-sm text-leaf">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-lg bg-bad/10 p-3 text-sm text-bad">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($assignment && $period)
<section class="card">
    <form id="grade-entry-form" method="POST" action="{{ route('guru.nilai.simpan') }}">
    @csrf
    <input type="hidden" name="id_penugasan_mengajar" value="{{ $assignment->id_penugasan_mengajar }}">
    <input type="hidden" name="id_periode_penilaian" value="{{ $period->id_periode_penilaian }}">
    </form>
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="sec-title !mb-1">{{ $assignment->nama_mapel }} · {{ $assignment->nama_kelas }}</h2>
            <p class="text-sm text-mute">{{ $period->judul_rapor }} · {{ $period->label }}</p>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $periodeDibuka ? 'bg-leaf/10 text-leaf' : 'bg-sun/15 text-sun-dark' }}">
            {{ $periodeDibuka ? 'Periode dibuka' : 'Periode ditutup' }}
        </span>
    </div>

    <p class="mb-4 text-sm text-mute">Masukkan nilai akhir 0–100 tanpa bobot. Nilai praktikum hanya berlaku untuk mata pelajaran yang memilikinya.</p>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[860px] text-left text-sm">
            <thead>
                <tr class="border-b border-line text-mute">
                    <th class="py-2 pr-3">Siswa</th>
                    <th class="py-2 pr-3">Pengetahuan</th>
                    <th class="py-2 pr-3">Tugas</th>
                    @if ($assignment->punya_praktikum)
                        <th class="py-2 pr-3">Praktikum</th>
                    @endif
                    <th class="py-2">KKTP</th>
                    @if ($periodeDitutup)
                        <th class="py-2">Koreksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $student)
                    <tr class="border-b border-line last:border-0">
                        <td class="py-3 pr-3">
                            <b class="block">{{ $student->nama_lengkap }}</b>
                            <span class="text-xs text-mute">{{ $student->nisn ?: $student->nis ?: '-' }}</span>
                        </td>
                        @foreach (['nilai_pengetahuan' => $student->nilai_pengetahuan, 'nilai_tugas' => $student->nilai_tugas] as $field => $value)
                            <td class="py-3 pr-3">
                                <input
                                    class="input w-28"
                                    form="grade-entry-form"
                                    type="number"
                                    name="nilai[{{ $student->id_keanggotaan }}][{{ $field }}]"
                                    value="{{ old('nilai.'.$student->id_keanggotaan.'.'.$field, $value) }}"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    @disabled(! $periodeDibuka)
                                >
                            </td>
                        @endforeach
                        @if ($assignment->punya_praktikum)
                            <td class="py-3 pr-3">
                                <input
                                    class="input w-28"
                                    form="grade-entry-form"
                                    type="number"
                                    name="nilai[{{ $student->id_keanggotaan }}][nilai_praktikum]"
                                    value="{{ old('nilai.'.$student->id_keanggotaan.'.nilai_praktikum', $student->nilai_praktikum) }}"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    @disabled(! $periodeDibuka)
                                >
                            </td>
                        @endif
                        <td class="py-3">{{ number_format((float) $assignment->kktp, 0, ',', '.') }}</td>
                        @if ($periodeDitutup)
                            <td class="py-3">
                                @if ($student->id_penilaian)
                                    @if ($student->koreksi_menunggu)
                                        <span class="text-mute">Menunggu keputusan</span>
                                    @else
                                    <details>
                                        <summary class="cursor-pointer font-semibold text-leaf">Ajukan</summary>
                                        <form method="POST" action="{{ route('guru.nilai.koreksi') }}" class="mt-3 min-w-56 space-y-2">
                                            @csrf
                                            <input type="hidden" name="id_penilaian" value="{{ $student->id_penilaian }}">
                                            <label class="block text-xs text-mute">Pengetahuan
                                                <input class="input mt-1" type="number" name="nilai_pengetahuan" value="{{ $student->nilai_pengetahuan }}" min="0" max="100" step="0.01">
                                            </label>
                                            <label class="block text-xs text-mute">Tugas
                                                <input class="input mt-1" type="number" name="nilai_tugas" value="{{ $student->nilai_tugas }}" min="0" max="100" step="0.01">
                                            </label>
                                            @if ($assignment->punya_praktikum)
                                                <label class="block text-xs text-mute">Praktikum
                                                    <input class="input mt-1" type="number" name="nilai_praktikum" value="{{ $student->nilai_praktikum }}" min="0" max="100" step="0.01">
                                                </label>
                                            @else
                                                <input type="hidden" name="nilai_praktikum" value="">
                                            @endif
                                            <label class="block text-xs text-mute">Alasan
                                                <textarea class="input mt-1" name="alasan" rows="2" required maxlength="1000"></textarea>
                                            </label>
                                            <button class="btn btn-primary" type="submit">Kirim Koreksi</button>
                                        </section>
                                    </details>
                                    @endif
                                @else
                                    <span class="text-mute">Belum ada nilai</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td class="py-5 text-center text-mute" colspan="{{ ($assignment->punya_praktikum ? 5 : 4) + ($periodeDitutup ? 1 : 0) }}">Belum ada siswa aktif untuk kelas ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($periodeDibuka && $students->isNotEmpty())
        <div class="mt-5">
            <button class="btn btn-primary" type="submit" form="grade-entry-form">Simpan Nilai</button>
        </div>
    @endif
</form>

<section class="card mt-5">
    <h2 class="sec-title">Progres Input Periode Ini</h2>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[560px] text-left text-sm">
            <thead>
                <tr class="border-b border-line text-mute">
                    <th class="py-2 pr-3">Kelas</th>
                    <th class="py-2 pr-3">Mata Pelajaran</th>
                    <th class="py-2 pr-3">Nilai Lengkap</th>
                    <th class="py-2">Progres</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($progress as $item)
                    <tr class="border-b border-line last:border-0">
                        <td class="py-3 pr-3">{{ $item->nama_kelas }}</td>
                        <td class="py-3 pr-3">{{ $item->nama_mapel }}</td>
                        <td class="py-3 pr-3">{{ $item->terisi }}/{{ $item->jumlah_siswa }} siswa</td>
                        <td class="py-3">
                            <span class="font-semibold">{{ number_format((float) $item->persen, 2, ',', '.') }}%</span>
                            <div class="mt-1 h-1.5 w-32 overflow-hidden rounded-full bg-line">
                                <div class="h-full rounded-full bg-leaf" style="width: {{ min(100, max(0, (float) $item->persen)) }}%"></div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="py-4 text-center text-mute" colspan="4">Belum ada progres untuk periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endif
@endsection
