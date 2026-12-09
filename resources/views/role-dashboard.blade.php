@extends('layouts.app')

@section('title', $dashboard['judul'])
@section('heading', $dashboard['judul'])
@section('sub', $dashboard['keterangan'])

@section('content')
    <x-dashboard-pengumuman :pengumuman="$dashboard['pengumuman']" />

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($dashboard['statistik'] as $statistik)
            <x-stat
                :angka="$statistik['nilai']"
                :label="$statistik['label']"
                :ket="$statistik['keterangan']"
                :ikon="$statistik['ikon']"
                :warna="$statistik['warna']"
                motion
            />
        @endforeach
    </div>

    @if (!empty($dashboard['peringatan_semester']))
        <section class="mb-6 rounded-xl border border-warn/40 bg-warn/10 px-4 py-4" role="alert">
            <h2 class="font-semibold text-warn">Hari ini berada di luar semester aktif</h2>
            <p class="mt-1 text-sm text-mute">{{ $dashboard['peringatan_semester']['pesan'] }}</p>
            @if ($dashboard['peringatan_semester']['id_semester'] !== null)
                <form method="POST" action="{{ route('akademik.semester.aktifkan', $dashboard['peringatan_semester']['id_semester']) }}" class="mt-3">
                    @csrf
                    <button class="btn btn-flame">
                        Aktifkan semester berikutnya ({{ $dashboard['peringatan_semester']['label'] }})
                    </button>
                </form>
            @endif
        </section>
    @endif

    @if ($dashboard['tautan'] !== [])
        <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($dashboard['tautan'] as $tautan)
                <x-tile
                    :href="route($tautan['rute'])"
                    :judul="$tautan['judul']"
                    :ket="$tautan['keterangan']"
                    :ikon="$tautan['ikon'] ?? 'arrow'"
                    warna="blue"
                    motion
                />
            @endforeach
        </div>
    @endif

    <div class="grid items-start gap-4 lg:grid-cols-2">
        @foreach ($dashboard['bagian'] as $bagian)
            <section class="card min-w-0">
                <h2 class="sec-title">{{ $bagian['judul'] }}</h2>
                @forelse ($bagian['baris'] as $baris)
                    <article class="grid grid-cols-[minmax(0,1fr)_5.5rem_max-content] items-center gap-x-3 border-b border-line py-3 last:border-0 last:pb-0">
                        <div class="min-w-0">
                            <h3 class="break-words text-sm font-semibold">{{ $baris['judul'] }}</h3>
                            <p class="mt-1 break-words text-xs text-mute">{{ $baris['keterangan'] }}</p>
                        </div>
                        @isset($baris['badge'])
                            <span class="col-start-2 justify-self-center whitespace-nowrap rounded-full bg-tint px-2.5 py-1 text-xs font-semibold text-navy">{{ $baris['badge'] }}</span>
                        @endisset
                        @isset($baris['url'])
                            <a class="col-start-3 justify-self-end whitespace-nowrap text-xs font-semibold text-flame underline" href="{{ $baris['url'] }}">Buka Legger</a>
                        @endisset
                    </article>
                @empty
                    <p class="text-sm text-mute">Belum ada data untuk ditampilkan.</p>
                @endforelse
            </section>
        @endforeach
    </div>

@endsection
