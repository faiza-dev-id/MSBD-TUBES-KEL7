@extends('layouts.app')
@section('title', 'Jadwal Pelajaran')
@section('heading', 'Penyusunan Jadwal Pelajaran')
@section('sub', 'Pilih semester dan kelas, lalu isi mata pelajaran dan guru untuk tiap jam pelajaran dari Senin hingga Jumat.')
@section('content')
@php
    $daftarHari = $daftarHari ?? \App\Http\Controllers\PageController::daftarHariJadwal();
    $daftarSlot = $daftarSlot ?? \App\Http\Controllers\PageController::daftarSlotJadwal();
    $matriks = $matriks ?? [];

    $bisaSimpan = $semesterTerpilih
        && (int) ($semesterTerpilih['id'] ?? 0) > 0
        && $kelasTerpilih
        && (int) ($kelasTerpilih['id'] ?? 0) > 0
        && count($mapel) > 0;
@endphp

<div class="space-y-3 mb-4">
    <div class="card bg-white !border-warn/40 text-sm text-warn">
        <b>Petunjuk:</b> Isi satu mapel/kegiatan untuk setiap slot. Mapel akademik wajib memakai penugasan mengajar yang sesuai kelas dan semester; kegiatan non-akademik tidak memakai guru. Ruang bersifat opsional.
    </div>
    @if (!$mapel)
        <div class="card bg-white !border-warn/40 text-sm text-warn">
            Belum ada mata pelajaran aktif. <a href="{{ route('akademik.konfigurasi', 'mapel') }}" class="font-semibold underline">Tambahkan mata pelajaran</a> terlebih dahulu agar jadwal bisa disimpan.
        </div>
    @endif
    @if (!$penugasan)
        <div class="card bg-white !border-warn/40 text-sm text-warn">
            Belum ada penugasan mengajar untuk kelas dan semester ini. Jadwalkan guru dan mapel terlebih dahulu.
        </div>
    @endif
</div>

<form method="GET" action="{{ route('akademik.jadwal') }}" class="card mb-4 flex flex-wrap items-end gap-3" data-auto-filter>
    <div>
        <label class="label" for="arsip">Tahun ajaran</label>
        <select class="input" id="arsip" name="arsip">
            <option value="0" @selected(!$arsip)>Berjalan</option>
            <option value="1" @selected($arsip)>Arsip</option>
        </select>
    </div>
    <div>
        <label class="label" for="pilih_semester">Semester</label>
        <select class="input !w-60" id="pilih_semester" name="semester">
            @foreach ($semester as $s)
                <option value="{{ $s['id'] }}" @selected((string) ($semesterTerpilih['id'] ?? '') === (string) $s['id'])>{{ $s['nama'] }} {{ $s['tahun'] }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="label" for="pilih_kelas">Kelas</label>
        <select class="input !w-44" id="pilih_kelas" name="kelas">
            @foreach ($kelas as $k)
                <option value="{{ $k['id'] }}" @selected((string) ($kelasTerpilih['id'] ?? '') === (string) $k['id'])>{{ $k['nama'] }}</option>
            @endforeach
        </select>
    </div>
</form>

@if (!$semesterTerpilih || !$kelasTerpilih)
    <div class="card text-sm text-mute">
        Data semester atau kelas belum tersedia. Lengkapi dulu di Konfigurasi Akademik sebelum menyusun jadwal.
    </div>
@else
    <form method="POST" action="{{ route('akademik.jadwal.simpan') }}" class="card">
        @csrf
        <input type="hidden" name="id_semester" value="{{ $semesterTerpilih['id'] }}">
        <input type="hidden" name="id_kelas" value="{{ $kelasTerpilih['id'] }}">

        <div class="flex items-center justify-between gap-3 flex-wrap mb-4">
            <div>
                <div class="font-semibold text-base">{{ $kelasTerpilih['nama'] }}</div>
                <div class="text-xs text-mute">{{ $semesterTerpilih['nama'] }} {{ $semesterTerpilih['tahun'] }} · Wali kelas: {{ $kelasTerpilih['wali'] }}</div>
            </div>
            <a class="btn btn-ghost" href="{{ route('akademik.jadwal.pdf', ['semester' => $semesterTerpilih['id'], 'kelas' => $kelasTerpilih['id']]) }}">Unduh PDF jadwal</a>
        </div>

        @if (!$bisaSimpan)
            <div class="mb-4 rounded-lg border border-warn/40 bg-warn/10 px-4 py-3 text-sm text-warn">
                Jadwal belum bisa disimpan karena semester, kelas, atau mata pelajaran belum lengkap.
            </div>
        @endif

        <div class="overflow-x-auto rounded-lg border border-line">
            <table class="w-full text-sm border-collapse min-w-[1000px]">
                <thead>
                    <tr class="bg-tint/60 text-xs">
                        <th class="border border-line p-2 text-center w-28 min-w-[110px]">
                            <div class="flex flex-col justify-between h-12">
                                <span class="text-right text-[11px] font-bold text-ink">JAM</span>
                                <span class="text-left text-[11px] font-bold text-ink">HARI</span>
                            </div>
                        </th>
                        @foreach ($daftarSlot as $s => $slot)
                            <th class="border border-line p-2 text-center min-w-[125px] {{ in_array($s, [3, 6]) ? 'border-r-4 border-r-line' : '' }}">
                                <div class="font-bold text-ink text-xs">{{ $slot['label'] }}</div>
                                <div class="text-[11px] text-mute font-normal mt-0.5">{{ $slot['waktu'] }}</div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarHari as $h => $namaHari)
                        <tr class="hover:bg-tint/10 transition-colors">
                            <td class="border border-line bg-tint/40 p-2 text-center font-bold text-xs tracking-wider text-ink align-middle">
                                {{ $namaHari }}
                            </td>
                            @foreach ($daftarSlot as $s => $slot)
                                @php
                                    $cell = $matriks[$h][$s] ?? null;
                                    $idTerpilih = old("matriks.$h.$s.id_mata_pelajaran", $cell['id_mata_pelajaran'] ?? '');
                                    $penugasanTerpilih = old("matriks.$h.$s.id_penugasan_mengajar", $cell['id_penugasan_mengajar'] ?? '');
                                    $ruangTerpilih = old("matriks.$h.$s.id_ruang", $cell['id_ruang'] ?? '');
                                    $idJadwal = $cell['id_jadwal'] ?? '';
                                    $mapelTerpilih = collect($mapel)->firstWhere('id', (int) $idTerpilih);
                                    $kegiatanNonAkademik = (bool) ($mapelTerpilih['kegiatan_non_akademik'] ?? false);
                                @endphp
                                <td class="border border-line p-1.5 align-top {{ in_array($s, [3, 6]) ? 'border-r-4 border-r-line' : '' }}">
                                    @if ($idJadwal)
                                        <input type="hidden" name="matriks[{{ $h }}][{{ $s }}][id_jadwal]" value="{{ $idJadwal }}">
                                    @endif
                                    <div class="space-y-1" data-jadwal-cell>
                                        <select name="matriks[{{ $h }}][{{ $s }}][id_mata_pelajaran]" class="input !text-xs !py-1 !px-1.5 w-full font-semibold" aria-label="{{ $namaHari }} Jam {{ $s }}" data-mapel-select>
                                            <option value="">— Kosong —</option>
                                            @foreach ($mapel as $m)
                                                <option value="{{ $m['id'] }}" data-jenis="{{ $m['jenis'] }}" @selected((string) $idTerpilih === (string) $m['id'])>{{ $m['nama'] }}</option>
                                            @endforeach
                                        </select>
                                        <div data-penugasan-wrap @if ($kegiatanNonAkademik) hidden @endif>
                                            <select name="matriks[{{ $h }}][{{ $s }}][id_penugasan_mengajar]" class="input !text-[11px] !py-0.5 !px-1.5 w-full" aria-label="Penugasan {{ $namaHari }} Jam {{ $s }}" data-penugasan-select>
                                                <option value="">— Pilih guru —</option>
                                                @foreach ($penugasan as $assignment)
                                                    <option value="{{ $assignment['id'] }}" data-mapel="{{ $assignment['id_mata_pelajaran'] }}" @selected((string) $penugasanTerpilih === (string) $assignment['id'])>{{ $assignment['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div data-kegiatan-label @if (!$kegiatanNonAkademik) hidden @endif>
                                            <div class="text-[11px] text-mute italic px-1">Tanpa guru (kegiatan non-akademik)</div>
                                        </div>
                                        <select name="matriks[{{ $h }}][{{ $s }}][id_ruang]" class="input !text-[11px] !py-0.5 !px-1.5 w-full" aria-label="Ruang {{ $namaHari }} Jam {{ $s }}">
                                            <option value="">— Tanpa ruang —</option>
                                            @foreach ($ruang as $room)
                                                <option value="{{ $room['id'] }}" @selected((string) $ruangTerpilih === (string) $room['id'])>{{ $room['nama'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex items-center justify-between gap-3 flex-wrap">
            <span class="text-xs text-mute">
                * Kolom ganda menandakan jeda istirahat (09:00 - 09:20 dan 11:20 - 11:30).
            </span>
            <button class="btn btn-flame" @disabled(!$bisaSimpan)>Simpan jadwal</button>
        </div>
    </form>
@endif
<script>
    document.querySelectorAll('[data-jadwal-cell]').forEach((cell) => {
        const mapel = cell.querySelector('[data-mapel-select]');
        const penugasan = cell.querySelector('[data-penugasan-select]');
        const penugasanWrap = cell.querySelector('[data-penugasan-wrap]');
        const kegiatanLabel = cell.querySelector('[data-kegiatan-label]');

        const syncCell = () => {
            const option = mapel.options[mapel.selectedIndex];
            const isKegiatan = option?.dataset.jenis === 'kegiatan';
            penugasanWrap.hidden = isKegiatan;
            kegiatanLabel.hidden = !isKegiatan;

            Array.from(penugasan.options).forEach((assignment) => {
                if (!assignment.value) {
                    assignment.hidden = false;
                    return;
                }
                assignment.hidden = assignment.dataset.mapel !== mapel.value;
            });

            const selected = penugasan.options[penugasan.selectedIndex];
            if (selected?.dataset.mapel && selected.dataset.mapel !== mapel.value) {
                penugasan.value = '';
            }
        };

        mapel.addEventListener('change', syncCell);
        syncCell();
    });
</script>
@endsection
