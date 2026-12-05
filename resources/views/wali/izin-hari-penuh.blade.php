@extends('layouts.app')
@section('title', 'Izin/Sakit Sehari')
@section('heading', 'Izin/Sakit Sehari')
@section('sub', 'Catatan ini menjadi prefill status saat guru mapel mengisi absensi per jam.')
@section('content')
<form method="GET" action="{{ route('wali.izin-hari-penuh') }}" class="card mb-5 flex flex-wrap items-end gap-3">
    <label class="text-sm">
        <span class="mb-1 block text-mute">Tanggal</span>
        <input class="input" type="date" name="tanggal" value="{{ $tanggal }}" required>
    </label>
    @if ($kelasWali->count() > 1)
        <label class="text-sm">
            <span class="mb-1 block text-mute">Kelas</span>
            <select class="input" name="id_kelas">
                @foreach ($kelasWali as $kelasOption)
                    <option value="{{ $kelasOption->id_kelas }}" @selected((int) $kelas?->id_kelas === (int) $kelasOption->id_kelas)>
                        {{ $kelasOption->nama_kelas }}
                    </option>
                @endforeach
            </select>
        </label>
    @endif
    <button class="btn btn-primary" type="submit">Tampilkan</button>
</form>

@error('tanggal')
    <div class="mb-4 rounded-lg bg-bad/10 p-3 text-sm text-bad">{{ $message }}</div>
@enderror

@if (! $kelas)
    <div class="card py-8 text-center text-sm text-mute">Belum ada kelas perwalian pada semester aktif.</div>
@else
    @if ($ringkasan->isNotEmpty())
        <div class="card mb-5">
            <h2 class="sec-title">Rekap sesi {{ $tanggal }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left text-sm">
                    <thead><tr class="border-b border-line text-mute">
                        <th class="py-2 pr-3">Jam</th><th class="py-2 pr-3">Mata Pelajaran</th>
                        <th class="py-2 pr-3">Hadir</th><th class="py-2 pr-3">Sakit/Izin/Alpa</th>
                        <th class="py-2 pr-3">Terlambat</th><th class="py-2">Belum Dicatat</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($ringkasan as $sesi)
                            <tr class="border-b border-line last:border-0">
                                <td class="py-2 pr-3">{{ $sesi->jam_ke }}</td>
                                <td class="py-2 pr-3">{{ $sesi->nama_mapel }}</td>
                                <td class="py-2 pr-3">{{ $sesi->hadir }}</td>
                                <td class="py-2 pr-3">{{ $sesi->sakit }}/{{ $sesi->izin }}/{{ $sesi->alpa }}</td>
                                <td class="py-2 pr-3">{{ $sesi->terlambat }}</td>
                                <td class="py-2">{{ $sesi->belum_dicatat }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($anomali->isNotEmpty() || $sesiBelumDiabsen->isNotEmpty())
        <div class="card mb-5">
            <h2 class="sec-title">Anomali dan sesi belum diisi</h2>
            @foreach ($anomali as $row)
                <p class="py-2 text-sm text-mute">
                    {{ $row->nama_lengkap }}: {{ $row->status_sebelumnya }} pada jam {{ $row->jam_hadir_atau_terlambat }},
                    lalu {{ $row->status_berikutnya }} pada jam {{ $row->jam_status_berikutnya }}.
                </p>
            @endforeach
            @foreach ($sesiBelumDiabsen as $sesi)
                <p class="py-2 text-sm text-mute">
                    Belum diisi: jam {{ $sesi->jam_ke }} · {{ $sesi->nama_mapel }}
                    ({{ substr((string) $sesi->jam_mulai, 0, 5) }}–{{ substr((string) $sesi->jam_selesai, 0, 5) }})
                </p>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h2 class="sec-title">{{ $kelas->nama_kelas }}</h2>
        @forelse ($students as $student)
            <form method="POST" action="{{ route('wali.izin-hari-penuh.simpan') }}" class="grid gap-3 border-b border-line py-4 last:border-0 md:grid-cols-[minmax(12rem,1fr)_10rem_minmax(14rem,2fr)_auto] md:items-end">
                @csrf
                <input type="hidden" name="id_kelas" value="{{ $kelas->id_kelas }}">
                <input type="hidden" name="id_siswa" value="{{ $student['id'] }}">
                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                <div>
                    <b class="block">{{ $student['nama'] }}</b>
                    <span class="text-xs text-mute">{{ $student['nisn'] }}</span>
                </div>
                <label class="text-sm">
                    <span class="mb-1 block text-mute">Status</span>
                    <select class="input" name="status">
                        <option value="">Tanpa catatan</option>
                        <option value="S" @selected($student['status'] === 'S')>Sakit</option>
                        <option value="I" @selected($student['status'] === 'I')>Izin</option>
                    </select>
                </label>
                <label class="text-sm">
                    <span class="mb-1 block text-mute">Keterangan</span>
                    <input class="input w-full" type="text" name="keterangan" value="{{ $student['keterangan'] }}" maxlength="1000">
                </label>
                <button class="btn btn-primary" type="submit">Simpan</button>
            </form>
        @empty
            <p class="py-5 text-center text-sm text-mute">Tidak ada siswa aktif di kelas ini.</p>
        @endforelse
    </div>
@endif
@endsection
