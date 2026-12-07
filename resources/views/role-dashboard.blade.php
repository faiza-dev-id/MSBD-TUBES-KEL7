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
            <h2 class="sec-title">Kondisi &amp; Fasilitas Ruang Kelas</h2>
            <p class="mb-4 text-sm text-mute">Catat kapasitas dan kondisi setiap kelas aktif pada tahun ajaran berjalan.</p>
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-warn/30 bg-warn/5 p-3 text-sm text-warn" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] table-fixed border-collapse text-left text-sm">
                    <colgroup>
                        <col style="width: 17%">
                        <col style="width: 16%">
                        <col style="width: 10%">
                        <col style="width: 20%">
                        <col style="width: 27%">
                        <col style="width: 10%">
                    </colgroup>
                    <thead>
                        <tr class="border-b border-line text-xs text-mute">
                            <th class="py-2 pr-3">Kelas</th>
                            <th class="py-2 pr-3">Tahun Ajaran</th>
                            <th class="py-2 pr-3">Kapasitas</th>
                            <th class="py-2 pr-3">Jenis Masalah / Kondisi</th>
                            <th class="py-2 pr-3">Keterangan</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dashboard['pengelolaan_sarpras']['kelas'] as $kelas)
                            @php($formId = 'form-kondisi-kelas-'.$kelas->id_kelas)
                            @php($isOldRow = (int) old('_sarpras_kelas') === (int) $kelas->id_kelas)
                            @php($statusKondisi = $isOldRow ? old('kondisi_ruang', $kelas->kondisi_ruang ?? 'baik') : ($kelas->kondisi_ruang ?? 'baik'))
                            @php($statusKondisi = is_string($statusKondisi) ? $statusKondisi : 'baik')
                            @php($nilaiKapasitas = $isOldRow ? old('kapasitas', $kelas->kapasitas ?? 36) : ($kelas->kapasitas ?? 36))
                            @php($nilaiKapasitas = is_scalar($nilaiKapasitas) ? $nilaiKapasitas : ($kelas->kapasitas ?? 36))
                            @php($nilaiKeterangan = $isOldRow ? old('keterangan_kondisi', $kelas->keterangan_kondisi) : $kelas->keterangan_kondisi)
                            @php($nilaiKeterangan = is_scalar($nilaiKeterangan) ? $nilaiKeterangan : '')
                            <tr class="border-b border-line last:border-0" data-sarpras-condition-row>
                                <td class="py-3 pr-3 align-top">
                                    <form id="{{ $formId }}" method="POST" action="{{ route('sarpras.kelas.kondisi.update', $kelas->id_kelas) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="_sarpras_kelas" value="{{ $kelas->id_kelas }}">
                                    </form>
                                    <div class="font-semibold text-ink">{{ $kelas->nama_kelas }}</div>
                                </td>
                                <td class="py-3 pr-3 align-top text-sm text-mute">{{ $kelas->nama_tahun_ajaran }}</td>
                                <td class="py-3 pr-3 align-top">
                                    <input
                                        form="{{ $formId }}"
                                        class="input w-full"
                                        type="number"
                                        name="kapasitas"
                                        min="1"
                                        max="100"
                                        value="{{ $nilaiKapasitas }}"
                                        aria-label="Kapasitas {{ $kelas->nama_kelas }}"
                                        required
                                    >
                                </td>
                                <td class="py-3 pr-3 align-top">
                                    <select
                                        form="{{ $formId }}"
                                        class="input w-full"
                                        name="kondisi_ruang"
                                        data-sarpras-condition-select
                                        required
                                    >
                                        <option value="baik" @selected($statusKondisi === 'baik')>Normal / Baik</option>
                                        <option value="kerusakan" @selected($statusKondisi === 'kerusakan')>Kerusakan Fasilitas</option>
                                        <option value="penambahan_fasilitas" @selected($statusKondisi === 'penambahan_fasilitas')>Penambahan Fasilitas</option>
                                        <option value="perbaikan" @selected($statusKondisi === 'perbaikan')>Perbaikan / Pemeliharaan</option>
                                        <option value="kebersihan" @selected($statusKondisi === 'kebersihan')>Kebersihan / Sanitasi</option>
                                    </select>
                                </td>
                                <td class="py-3 pr-3 align-top">
                                    <textarea
                                        form="{{ $formId }}"
                                        class="input mt-0 w-full {{ $statusKondisi !== 'baik' ? 'border-flame/40 bg-flame/5' : '' }}"
                                        name="keterangan_kondisi"
                                        rows="2"
                                        maxlength="2000"
                                        placeholder="Keterangan tambahan (opsional)"
                                        data-sarpras-condition-notes
                                        @if ($statusKondisi !== 'baik') required @endif
                                    >{{ $nilaiKeterangan }}</textarea>
                                </td>
                                <td class="py-3 align-top">
                                    <button class="btn btn-soft w-full" type="submit" form="{{ $formId }}">Simpan</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="py-3 text-sm text-mute" colspan="6">Belum ada kelas aktif pada tahun ajaran berjalan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endisset
@endsection
