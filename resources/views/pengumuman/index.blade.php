@extends('layouts.app')
@section('title', 'Pengumuman')
@section('heading', 'Pengumuman')
@section('sub', $manager ? 'Buat pengumuman dan atur sasaran serta masa tayangnya.' : 'Pengumuman aktif yang ditujukan untuk role atau kelas Anda.')
@section('content')
@if ($manager)
    <form method="GET" action="{{ route('pengumuman.index') }}" class="card mb-3 flex items-end gap-3" data-auto-filter>
        <div><label class="label" for="arsip">Tahun ajaran sasaran kelas</label>
            <select class="input" id="arsip" name="arsip">
                <option value="0" @selected(!$arsip)>Berjalan</option>
                <option value="1" @selected($arsip)>Arsip</option>
            </select></div>
    </form>
    @php
        $formRoleIds = array_map('strval', (array) old('roles', $selectedRoleIds ?? []));
        $formClassIds = array_map('strval', (array) old('kelas', $selectedClassIds ?? []));
    @endphp
    <form method="POST" action="{{ $editing ? route('pengumuman.update', $editing->id_pengumuman) : route('pengumuman.simpan') }}" class="card mb-5 max-w-4xl space-y-4" data-announcement-target-form>
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <input type="hidden" name="arsip" value="{{ $arsip ? 1 : 0 }}">
        <h2 class="sec-title">{{ $editing ? 'Ubah pengumuman' : 'Buat pengumuman' }}</h2>
        <div>
            <label class="label" for="judul">Judul</label>
            <input class="input" id="judul" name="judul" maxlength="180" value="{{ old('judul', $editing->judul ?? '') }}" required>
        </div>
        <div>
            <label class="label" for="isi">Isi pengumuman</label>
            <textarea class="input" id="isi" name="isi" rows="4" maxlength="10000" required>{{ old('isi', $editing->isi ?? '') }}</textarea>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="mulai_tayang">Mulai tayang</label>
                <input class="input" id="mulai_tayang" name="mulai_tayang" type="datetime-local" value="{{ old('mulai_tayang', $editing ? \Illuminate\Support\Carbon::parse($editing->mulai_tayang)->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}" required>
            </div>
            <div>
                <label class="label" for="akhir_tayang">Akhir tayang <span class="font-normal">(opsional)</span></label>
                <input class="input" id="akhir_tayang" name="akhir_tayang" type="datetime-local" value="{{ old('akhir_tayang', $editing && $editing->akhir_tayang ? \Illuminate\Support\Carbon::parse($editing->akhir_tayang)->format('Y-m-d\TH:i') : '') }}">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <fieldset class="space-y-2">
                <legend class="label">Sasaran role</legend>
                @foreach ($roles as $role)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="roles[]" value="{{ $role->id_role }}" data-announcement-role-target @checked(in_array((string) $role->id_role, $formRoleIds, true))>
                        <span>{{ str_replace('_', ' ', ucfirst($role->nama_role)) }}</span>
                    </label>
                @endforeach
            </fieldset>
            <fieldset class="space-y-2">
                <legend class="label">Sasaran kelas</legend>
                <div class="max-h-48 space-y-2 overflow-y-auto rounded-xl border border-line p-3">
                    @foreach ($classes as $class)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="kelas[]" value="{{ $class->id_kelas }}" data-announcement-class-target @checked(in_array((string) $class->id_kelas, $formClassIds, true))>
                            <span>{{ $class->nama_kelas }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>
        <input type="hidden" name="target_semua" value="0">
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="target_semua" value="1" data-announcement-all-targets @checked(old('target_semua', $editing->target_semua ?? false))>
            <span>Tampilkan kepada semua pengguna</span>
        </label>
        <div>
            <label class="label" for="status">Status</label>
            <select class="input max-w-xs" id="status" name="status" required>
                <option value="draf" @selected(old('status', $editing->status ?? 'tayang') === 'draf')>Simpan sebagai draf</option>
                <option value="tayang" @selected(old('status', $editing->status ?? 'tayang') === 'tayang')>Tayangkan sesuai jadwal</option>
            </select>
        </div>
        <div class="flex flex-wrap gap-2">
            <button class="btn btn-flame" type="submit">{{ $editing ? 'Perbarui pengumuman' : 'Simpan pengumuman' }}</button>
            @if ($editing)
                <a class="btn btn-ghost" href="{{ route('pengumuman.index', ['arsip' => $arsip ? 1 : 0]) }}">Batal</a>
            @endif
        </div>
    </form>
@endif

<div class="space-y-3">
    @forelse ($announcements as $announcement)
        <article class="card">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-serif text-lg font-bold">{{ $announcement->judul }}</h2>
                    <p class="mt-1 text-xs text-mute">
                        Mulai {{ \Illuminate\Support\Carbon::parse($announcement->mulai_tayang)->locale('id')->translatedFormat('d M Y H:i') }}
                        @if ($announcement->akhir_tayang)
                            · Berakhir {{ \Illuminate\Support\Carbon::parse($announcement->akhir_tayang)->locale('id')->translatedFormat('d M Y H:i') }}
                        @endif
                    </p>
                </div>
                @if ($manager)
                    <x-badge :status="$announcement->status" />
                @endif
            </div>
            <p class="mt-3 whitespace-pre-line text-sm">{{ $announcement->isi }}</p>
            @if ($manager && in_array($announcement->status, ['draf', 'tayang'], true))
                <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-3">
                    <a class="btn btn-ghost" href="{{ route('pengumuman.edit', ['id' => $announcement->id_pengumuman, 'arsip' => $arsip ? 1 : 0]) }}">Ubah</a>
                    <form method="POST" action="{{ route('pengumuman.arsip', $announcement->id_pengumuman) }}" data-konfirmasi="Arsipkan pengumuman ini?">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-ghost !text-bad" type="submit">Arsipkan</button>
                    </form>
                </div>
            @endif
        </article>
    @empty
        <div class="card text-sm text-mute">Belum ada pengumuman aktif.</div>
    @endforelse
</div>
@endsection
