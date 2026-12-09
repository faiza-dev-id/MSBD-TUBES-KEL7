@extends('layouts.app')
@section('title', 'Kartu Pelajar')
@section('heading', 'Kartu Pelajar')
@section('sub', 'Terbitkan kartu siswa aktif, pantau antrean, dan ajukan cetak ulang untuk persetujuan PKS 2.')
@section('content')
<section class="card mb-5 space-y-4">
    <h2 class="sec-title">Terbitkan kartu</h2>
    <p class="text-sm text-mute">Siswa tanpa foto Pas Foto 3x4 aktif akan masuk antrean dengan placeholder; lengkapi fotonya sebelum pencetakan fisik.</p>

    <form method="GET" action="{{ route('tu.kartu') }}" class="flex flex-wrap items-end gap-3">
        <label class="min-w-52 flex-1">
            <span class="label">Filter kelas</span>
            <select class="input" name="id_kelas">
                <option value="">Semua Kelas</option>
                @foreach ($kelas as $item)
                    <option value="{{ $item->id_kelas }}" @selected($selectedClassId === (int) $item->id_kelas)>{{ $item->nama_kelas }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn" type="submit">Tampilkan siswa</button>
    </form>

    <form method="POST" action="{{ route('tu.kartu.terbitkan') }}" class="space-y-4">
        @csrf
    @if ($students->isNotEmpty())
        <div class="max-h-72 space-y-2 overflow-y-auto rounded-xl border border-line p-3">
            @foreach ($students as $student)
                <label class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <span class="flex items-center gap-2">
                        <input type="checkbox" name="id_siswa[]" value="{{ $student->id_siswa }}">
                        <span class="font-medium">{{ $student->nama_lengkap }}</span>
                        <span class="text-mute">NISN {{ $student->nisn ?: '-' }}</span>
                    </span>
                    @if ((int) $student->jumlah_foto_aktif === 0)
                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">Foto aktif belum tersedia</span>
                    @endif
                </label>
            @endforeach
        </div>
        <button class="btn btn-flame" type="submit">Terbitkan kartu terpilih</button>
    @else
        <p class="text-sm text-mute">Semua siswa aktif sudah memiliki kartu atau antrean kartu.</p>
    @endif
    </form>
</section>

<section class="card mb-5">
    <h2 class="sec-title mb-3">Antrean cetak</h2>
    @if ($queue->isNotEmpty())
        <form method="POST" action="{{ route('tu.kartu.cetak') }}" class="space-y-3">
            @csrf
            <div class="overflow-x-auto">
                <table class="w-full min-w-[36rem] text-left text-sm">
                    <thead><tr class="border-b border-line text-xs text-mute"><th class="py-2">Pilih</th><th>Siswa</th><th>Nomor kartu</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach ($queue as $card)
                        <tr class="border-b border-line/70">
                            <td class="py-2"><input type="checkbox" name="id_kartu[]" value="{{ $card->id_kartu }}"></td>
                            <td>{{ $card->nama_lengkap }} <span class="text-xs text-mute">· NISN {{ $card->nisn ?: '-' }}</span></td>
                            <td class="font-mono text-xs">{{ $card->nomor_kartu }}</td>
                            <td><x-badge :status="$card->status" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <button class="btn" type="submit">Cetak PDF kartu terpilih</button>
        </form>
    @else
        <p class="text-sm text-mute">Belum ada kartu yang menunggu cetak.</p>
    @endif
</section>

<section class="card">
    <h2 class="sec-title mb-3">Permintaan cetak ulang menunggu PKS 2</h2>
    @forelse ($requests as $item)
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line py-3 first:border-0">
            <div>
                <div class="font-semibold">{{ $item->nama_lengkap }} <span class="font-mono text-xs text-mute">{{ $item->nomor_kartu }}</span></div>
                <p class="text-sm text-mute">{{ $item->alasan }}</p>
            </div>
            <span class="text-xs text-mute">{{ \Illuminate\Support\Carbon::parse($item->diajukan_pada)->locale('id')->translatedFormat('d M Y H:i') }}</span>
        </div>
    @empty
        <p class="text-sm text-mute">Tidak ada permintaan cetak ulang.</p>
    @endforelse
    <details class="mt-4 border-t border-line pt-3">
        <summary class="cursor-pointer text-sm font-semibold text-flame-dark">Ajukan cetak ulang kartu</summary>
        <div class="mt-3 space-y-3">
            @foreach ($activeCards as $card)
                    <form method="POST" action="{{ route('tu.kartu.cetak-ulang', $card->id_kartu) }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        <div class="min-w-40">
                            <span class="label">{{ $card->nama_lengkap }} · {{ $card->nomor_kartu }}</span>
                            <select class="input" name="kondisi" required>
                                <option value="rusak">Rusak</option>
                                <option value="hilang">Hilang</option>
                                <option value="perubahan_data">Perubahan data</option>
                            </select>
                        </div>
                        <label class="min-w-60 flex-1">
                            <input class="input" name="alasan" maxlength="1000" required placeholder="Alasan cetak ulang">
                        </label>
                        <button class="btn btn-ghost" type="submit">Ajukan</button>
                    </form>
            @endforeach
            @if ($activeCards->isEmpty())
                <p class="text-sm text-mute">Belum ada kartu yang dapat dimintakan cetak ulang.</p>
            @endif
        </div>
    </details>
</section>
@endsection
