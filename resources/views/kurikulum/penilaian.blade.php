@extends('layouts.app')
@section('title', 'Penilaian Akademik')
@section('heading', 'Penilaian Akademik')
@section('sub', 'Atur periode, pantau progres nilai, dan putuskan permintaan koreksi.')
@section('content')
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

@if (! $semester)
    <div class="card"><p class="text-sm text-mute">Belum ada semester aktif.</p></div>
@else
    <section class="card mb-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="sec-title !mb-1">Periode Penilaian</h2>
                <p class="text-sm text-mute">{{ $semester->nama_semester }}</p>
            </div>
            <form method="POST" action="{{ route('akademik.penilaian.periode-standar') }}">
                @csrf
                <button class="btn btn-primary" type="submit">Buat 6 Periode Standar</button>
            </form>
        </div>

        <div class="space-y-3">
            @forelse ($periods as $period)
                <form method="POST" action="{{ route('akademik.penilaian.periode-simpan') }}" class="rounded-lg border border-line p-3">
                    @csrf
                    <input type="hidden" name="id_periode_penilaian" value="{{ $period->id_periode_penilaian }}">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <b>{{ $period->label }} · {{ $period->judul_rapor }}</b>
                        <span class="rounded-full bg-leaf/10 px-3 py-1 text-xs font-semibold text-leaf">{{ ucfirst(str_replace('_', ' ', $period->status)) }}</span>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="text-xs text-mute">Judul rapor
                            <input class="input mt-1" name="judul_rapor" maxlength="120" value="{{ $period->judul_rapor }}" required>
                        </label>
                        <label class="text-xs text-mute">Templat
                            <select class="input mt-1" name="templat" required>
                                <option value="ringkas" @selected($period->templat === 'ringkas')>Ringkas</option>
                                <option value="lengkap" @selected($period->templat === 'lengkap')>Lengkap</option>
                            </select>
                        </label>
                        <label class="text-xs text-mute">Status
                            <select class="input mt-1" name="status" required>
                                @foreach (['belum_dibuka' => 'Belum dibuka', 'dibuka' => 'Dibuka', 'ditutup' => 'Ditutup'] as $value => $label)
                                    <option value="{{ $value }}" @selected($period->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs text-mute">Mulai input
                            <input class="input mt-1" type="date" name="tanggal_mulai_input" value="{{ $period->tanggal_mulai_input }}">
                        </label>
                        <label class="text-xs text-mute">Akhir input
                            <input class="input mt-1" type="date" name="tanggal_akhir_input" value="{{ $period->tanggal_akhir_input }}">
                        </label>
                        <label class="text-xs text-mute">Cutoff kehadiran
                            <input class="input mt-1" type="date" name="tanggal_cutoff" value="{{ $period->tanggal_cutoff }}">
                        </label>
                        <label class="text-xs text-mute">Tanggal rapor
                            <input class="input mt-1" type="date" name="tanggal_rapor" value="{{ $period->tanggal_rapor }}">
                        </label>
                        <div class="flex items-end"><button class="btn btn-primary" type="submit">Simpan Periode</button></div>
                    </div>
                </form>
            @empty
                <p class="py-4 text-sm text-mute">Periode belum dibuat. Gunakan tombol untuk menambahkan enam periode standar.</p>
            @endforelse
        </div>
    </section>

    <section class="card mb-5">
        <h2 class="sec-title">Progres Nilai Periode Aktif</h2>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-mute">
                        <th class="py-2 pr-3">Kelas</th>
                        <th class="py-2 pr-3">Mata Pelajaran</th>
                        <th class="py-2 pr-3">Guru</th>
                        <th class="py-2 pr-3">Lengkap</th>
                        <th class="py-2">Progres</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($progress as $item)
                        <tr class="border-b border-line last:border-0">
                            <td class="py-3 pr-3">{{ $item->nama_kelas }}</td>
                            <td class="py-3 pr-3">{{ $item->nama_mapel }}</td>
                            <td class="py-3 pr-3">{{ $item->nama_guru }}</td>
                            <td class="py-3 pr-3">{{ $item->terisi }}/{{ $item->jumlah_siswa }}</td>
                            <td class="py-3">{{ number_format((float) $item->persen, 2, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr><td class="py-4 text-center text-mute" colspan="5">Progres belum tersedia untuk periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2 class="sec-title">Permintaan Koreksi Menunggu</h2>
        <div class="space-y-3">
            @forelse ($corrections as $correction)
                <article class="rounded-lg border border-line p-4">
                    <div class="mb-2 flex flex-wrap justify-between gap-2">
                        <b>{{ $correction->nama_lengkap }} · {{ $correction->nama_mapel }} · {{ $correction->nama_kelas }}</b>
                        <span class="text-xs text-mute">{{ $correction->label }} · {{ $correction->nama_guru }}</span>
                    </div>
                    <p class="mb-3 text-sm text-mute">{{ $correction->alasan }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['disetujui' => 'Setujui dan Terapkan', 'ditolak' => 'Tolak'] as $decision => $label)
                            <form method="POST" action="{{ route('akademik.penilaian.koreksi-putuskan') }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <input type="hidden" name="id_koreksi" value="{{ $correction->id_koreksi }}">
                                <input type="hidden" name="keputusan" value="{{ $decision }}">
                                <input class="input max-w-64" name="catatan_pemutus" maxlength="1000" placeholder="Catatan keputusan (opsional)">
                                <button class="btn {{ $decision === 'disetujui' ? 'btn-primary' : 'btn-secondary' }}" type="submit">{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                </article>
            @empty
                <p class="py-4 text-sm text-mute">Tidak ada koreksi nilai yang menunggu keputusan.</p>
            @endforelse
        </div>
    </section>
@endif
@endsection
