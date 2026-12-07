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
                    ikon="arrow"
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

    @isset($dashboard['pengelolaan_sarpras'])
        <section class="card mt-6">
            <h2 class="sec-title">Pengelolaan ruang dan penempatan kelas</h2>
            <p class="mb-4 text-sm text-mute">Tetapkan ruang pada kelas aktif dan catat kondisi ruang. Satu ruang hanya dapat digunakan satu kelas aktif pada tahun ajaran yang sama.</p>

            @if (!($dashboard['pengelolaan_sarpras']['skema_penempatan_ruang_tersedia'] ?? true))
                <p class="rounded-lg border border-warn/30 bg-warn/5 p-3 text-sm text-warn">
                    Pengelolaan ruang sementara tidak tersedia sampai pembaruan skema database diterapkan.
                </p>
            @else
            <form method="POST" action="{{ route('sarpras.ruang.store') }}" class="mb-6 grid gap-3 rounded-xl border border-line p-4 sm:grid-cols-2 lg:grid-cols-5">
                @csrf
                <label class="text-xs font-medium text-mute">
                    Kode ruang
                    <input class="input mt-1 w-full" name="kode" maxlength="40" value="{{ old('kode') }}" required>
                </label>
                <label class="text-xs font-medium text-mute">
                    Nama ruang
                    <input class="input mt-1 w-full" name="nama" maxlength="120" value="{{ old('nama') }}" required>
                </label>
                <label class="text-xs font-medium text-mute">
                    Jenis
                    <select class="input mt-1 w-full" name="jenis" required>
                        <option value="kelas" @selected(old('jenis', 'kelas') === 'kelas')>Kelas</option>
                        <option value="lab" @selected(old('jenis') === 'lab')>Laboratorium</option>
                        <option value="aula" @selected(old('jenis') === 'aula')>Aula</option>
                        <option value="lainnya" @selected(old('jenis') === 'lainnya')>Lainnya</option>
                    </select>
                </label>
                <label class="text-xs font-medium text-mute">
                    Kapasitas
                    <input class="input mt-1 w-full" type="number" min="1" name="kapasitas" value="{{ old('kapasitas') }}">
                </label>
                <div class="flex items-end">
                    <button class="btn btn-flame w-full">Tambah ruang</button>
                </div>
            </form>

            <div class="mb-6 overflow-x-auto">
                <h3 class="mb-2 text-sm font-semibold">Daftar ruang dan kondisi</h3>
                <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-line text-xs text-mute">
                            <th class="py-2 pr-3">Ruang</th>
                            <th class="py-2 pr-3">Jenis / kapasitas</th>
                            <th class="py-2 pr-3">Kondisi dan catatan</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dashboard['pengelolaan_sarpras']['ruang'] as $ruang)
                            <tr class="border-b border-line last:border-0">
                                <td class="py-3" colspan="5">
                                    <form method="POST" action="{{ route('sarpras.ruang.update', $ruang->id_ruang) }}" class="grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-5">
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <div class="font-semibold">{{ $ruang->nama }} <span class="font-normal text-mute">({{ $ruang->kode }})</span></div>
                                            <div class="mt-1 text-xs text-mute">{{ ucfirst(str_replace('_', ' ', $ruang->jenis)) }} · {{ $ruang->kapasitas ?? 'kapasitas belum diatur' }}</div>
                                        </div>
                                        <label class="text-xs font-medium text-mute">
                                            Kondisi
                                            <select class="input mt-1 w-full" name="kondisi" required>
                                                <option value="baik" @selected($ruang->kondisi === 'baik')>Baik</option>
                                                <option value="perlu_perhatian" @selected($ruang->kondisi === 'perlu_perhatian')>Perlu perhatian</option>
                                                <option value="perbaikan" @selected($ruang->kondisi === 'perbaikan')>Perbaikan</option>
                                            </select>
                                        </label>
                                        <label class="text-xs font-medium text-mute lg:col-span-2">
                                            Catatan kondisi
                                            <textarea class="input mt-1 w-full" name="keterangan_kondisi" rows="2" maxlength="2000" placeholder="Catatan kondisi">{{ $ruang->keterangan_kondisi }}</textarea>
                                        </label>
                                        <div class="flex items-end justify-between gap-3">
                                            <label class="inline-flex items-center gap-2 pb-2 text-xs">
                                                <input type="hidden" name="is_aktif" value="0">
                                                <input type="checkbox" name="is_aktif" value="1" @checked($ruang->is_aktif)>
                                                Aktif
                                            </label>
                                            <button class="btn btn-soft">Simpan</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="py-3 text-sm text-mute" colspan="5">Belum ada ruang. Tambahkan ruang di formulir atas agar dapat ditetapkan pada kelas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="overflow-x-auto">
                <h3 class="mb-2 text-sm font-semibold">Ruang per kelas aktif</h3>
                <table class="w-full min-w-[520px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-line text-xs text-mute">
                            <th class="py-2 pr-3">Kelas</th>
                            <th class="py-2 pr-3">Tahun ajaran</th>
                            <th class="py-2 pr-3">Ruang</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dashboard['pengelolaan_sarpras']['kelas'] as $kelas)
                            <tr class="border-b border-line last:border-0">
                                <td class="py-3" colspan="4">
                                    <form method="POST" action="{{ route('sarpras.kelas.ruang.update', $kelas->id_kelas) }}" class="grid items-center gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_max-content]">
                                        @csrf
                                        @method('PUT')
                                        <div class="font-semibold">
                                            {{ $kelas->nama_kelas }}
                                            <span class="ml-1 text-xs font-normal text-mute">{{ $kelas->nama_tahun_ajaran ?? 'Tahun ajaran belum ditetapkan' }}</span>
                                        </div>
                                        <select class="input min-w-48" name="id_ruang">
                                            <option value="">Tanpa ruang</option>
                                            @foreach ($dashboard['pengelolaan_sarpras']['ruang_pilihan'] as $opsiRuang)
                                                <option value="{{ $opsiRuang->id_ruang }}" @selected((int) $kelas->id_ruang === (int) $opsiRuang->id_ruang)>{{ $opsiRuang->nama }} ({{ $opsiRuang->kode }})</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-soft">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="py-3 text-sm text-mute" colspan="4">Belum ada kelas aktif untuk ditetapkan ruangnya.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @endif
        </section>
    @endisset
@endsection
