@extends('layouts.app')
@section('title', 'Dokumen Siswa')
@section('heading', 'Dokumen siswa')
@section('sub', ($nama ?? 'Siswa #' . $id) . ($activeStateAvailable ? ' · tambah, ganti, atau nonaktifkan dokumen.' : ' · lihat dan unduh dokumen.'))
@section('content')
<div class="mb-4"><a href="{{ route('tu.siswa.detail', $id) }}" class="text-sm font-semibold text-flame-dark hover:underline">Kembali ke detail siswa</a></div>

@if (! $activeStateAvailable)
    <div role="status" class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
        Status aktif dokumen belum tersedia karena migrasi database belum diterapkan. Berkas yang ada tetap dapat dilihat dan diunduh, tetapi penambahan, penggantian, dan penonaktifan sementara dinonaktifkan.
    </div>
@endif

<div class="grid items-start gap-4 lg:grid-cols-[1.3fr_1fr]">
    <div class="card">
        <h2 class="sec-title">Dokumen tercatat</h2>
        @forelse ($dokumen as $d)
            @php
                $urlPreview = route('tu.dokumen.preview', ['idDokumen' => $d['id_dokumen']]);
                $urlUnduh = route('tu.dokumen.preview', ['idDokumen' => $d['id_dokumen'], 'download' => 1]);
            @endphp
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line py-3 text-sm last:border-0">
                <div class="min-w-0">
                    <b>{{ $d['jenis'] }}</b> <span class="text-mute">· {{ $d['format'] }}, {{ $d['ukuran'] }}</span>
                    <div class="text-xs text-mute">No. {{ $d['nomor'] }} · diunggah {{ $d['tgl'] }} · {{ $d['fisik'] ? 'fisik sudah diterima' : 'fisik belum diterima' }}</div>
                    <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $d['is_aktif'] ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                        {{ $d['is_aktif'] ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                @if (! empty($d['id_dokumen']))
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ $urlPreview }}" target="_blank" rel="noopener" class="text-xs font-semibold text-flame-dark hover:underline">Lihat</a>
                        <a href="{{ $urlUnduh }}" class="text-xs font-semibold text-mute hover:underline">Unduh</a>
                        @if ($activeStateAvailable && $d['is_aktif'])
                            <form method="POST" action="{{ route('tu.siswa.dokumen.nonaktif', [$id, $d['id_dokumen']]) }}" data-konfirmasi="Nonaktifkan dokumen {{ $d['jenis'] }}?">
                                @csrf @method('PATCH')
                                <button class="btn btn-ghost !py-1.5 !text-bad">Nonaktifkan</button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <p class="py-3 text-sm text-mute">Belum ada dokumen tercatat.</p>
        @endforelse
    </div>

    @if ($activeStateAvailable)
    <form class="card space-y-4" method="POST" action="{{ route('tu.siswa.dokumen.simpan', $id) }}" enctype="multipart/form-data" data-validasi>
        @csrf
        <h2 class="sec-title">Tambah atau ganti dokumen</h2>
        <input type="hidden" name="id_siswa" value="{{ $id }}">
        <div>
            <label class="label" for="id_jenis_dokumen">Jenis dokumen</label>
            {{-- value masih nama jenis; ganti ke id_jenis_dokumen dari database --}}
            <select class="input" id="id_jenis_dokumen" name="id_jenis_dokumen" data-wajib>
                <option value="">Pilih jenis</option>
                @foreach ($jenis as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach
            </select>
        </div>
        <x-field label="Nomor dokumen" name="nomor_dokumen" hint="Kosongkan jika tidak ada nomornya" />
        <div>
            <label class="label" for="berkas">Berkas <span class="text-bad">*</span></label>
            <div x-cloak x-data="{
                namaFile: '',
                pilihBerkas(event) {
                    const berkas = event.target.files && event.target.files[0];
                    this.namaFile = berkas ? berkas.name : '';
                },
                batalkanBerkas() {
                    this.$refs.berkas.value = '';
                    this.namaFile = '';
                    this.$refs.berkas.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }">
                <label for="berkas"
                       class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-white px-3.5 py-2.5 cursor-pointer hover:border-flame focus-within:border-flame focus-within:ring-4 focus-within:ring-flame/15 transition">
                    {{-- Empty state --}}
                    <span x-show="!namaFile" class="flex min-w-0 items-center gap-2 text-sm text-mute">
                        <x-icon name="file" size="w-4 h-4" />
                        <span>Belum ada file dipilih</span>
                    </span>
                    <span x-show="!namaFile" class="btn btn-ghost !py-1.5 !min-h-0 pointer-events-none">Pilih berkas</span>

                    {{-- Selected state: "Pilih berkas" tidak ditampilkan lagi --}}
                    <span x-show="namaFile" class="flex min-w-0 items-center gap-2 text-sm text-ink">
                        <x-icon name="file" size="w-4 h-4 text-flame" />
                        <span class="truncate font-medium" x-text="namaFile"></span>
                    </span>

                    <input id="berkas" name="berkas" type="file" accept=".pdf,.jpg,.jpeg,.png"
                           class="sr-only" data-wajib data-nama="Berkas" data-maks-mb="2"
                           x-ref="berkas" @change="pilihBerkas($event)">
                </label>
                <div x-show="namaFile" class="mt-2 flex items-center justify-end gap-2">
                    <label for="berkas" class="text-xs font-semibold text-flame-dark hover:underline cursor-pointer">Ganti</label>
                    <button type="button" @click="batalkanBerkas()" aria-label="Batalkan pilihan berkas"
                            class="inline-flex size-6 items-center justify-center rounded-full border border-line text-mute hover:bg-paper hover:text-bad cursor-pointer">
                        <x-icon name="close" size="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>
            <p class="mt-1 text-[11px] text-mute">PDF, JPG, atau PNG. Maksimal 2 MB.</p>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="ada_fisik" value="1" class="size-4 accent-flame"> Dokumen fisik sudah diterima sekolah</label>
        <button class="btn btn-flame w-full">Simpan dokumen</button>
    </form>
    @else
        <div class="card text-sm text-mute">
            Formulir pengelolaan akan aktif setelah migrasi database selesai.
        </div>
    @endif
</div>
@endsection