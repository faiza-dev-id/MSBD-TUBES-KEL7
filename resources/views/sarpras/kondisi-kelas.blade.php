@extends('layouts.app')

@section('title', 'Kondisi & Fasilitas Kelas')
@section('heading', 'Kondisi & Fasilitas Kelas')
@section('sub', 'Catat kapasitas dan kondisi setiap kelas aktif pada tahun ajaran berjalan.')

@section('content')
    <section class="card">
        <div class="mb-5">
            <h2 class="sec-title">Kondisi &amp; Fasilitas Ruang Kelas</h2>
            <p class="text-sm text-mute">Pilih kelas untuk menyaring daftar. Perubahan disimpan per baris.</p>
        </div>

        <form method="GET" action="{{ route('sarpras.kondisi-kelas') }}" class="mb-5 max-w-md" data-auto-filter>
            <label class="label" for="filter-kelas-sarpras">Cari kelas</label>
            <select class="input w-full" id="filter-kelas-sarpras" name="kelas" data-searchable>
                <option value="">Semua kelas</option>
                @foreach ($kelasAktif as $opsiKelas)
                    <option value="{{ $opsiKelas->id_kelas }}" @selected($filterKelas === (int) $opsiKelas->id_kelas)>
                        {{ $opsiKelas->nama_kelas }} · {{ $opsiKelas->nama_tahun_ajaran }}
                    </option>
                @endforeach
            </select>
        </form>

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
                    @forelse ($kelasTampil as $kelas)
                        @php($formId = 'form-kondisi-kelas-'.$kelas->id_kelas)
                        @php($isOldRow = (int) old('_sarpras_kelas') === (int) $kelas->id_kelas)
                        @php($statusKondisi = $isOldRow ? old('kondisi_ruang', $kelas->kondisi_ruang ?? 'baik') : ($kelas->kondisi_ruang ?? 'baik'))
                        @php($statusKondisi = is_string($statusKondisi) ? $statusKondisi : 'baik')
                        @php($nilaiKapasitas = $isOldRow ? old('kapasitas', $kelas->kapasitas ?? 36) : ($kelas->kapasitas ?? 36))
                        @php($nilaiKapasitas = is_scalar($nilaiKapasitas) ? $nilaiKapasitas : ($kelas->kapasitas ?? 36))
                        @php($nilaiKeterangan = $isOldRow ? old('keterangan_kondisi', $kelas->keterangan_kondisi) : $kelas->keterangan_kondisi)
                        @php($nilaiKeterangan = is_scalar($nilaiKeterangan) ? $nilaiKeterangan : '')
                        @php($aksi = route('sarpras.kelas.kondisi.update', array_filter(['idKelas' => $kelas->id_kelas, 'kelas' => $filterKelas])))
                        <tr class="border-b border-line last:border-0" data-sarpras-condition-row>
                            <td class="py-3 pr-3 align-top">
                                <form id="{{ $formId }}" method="POST" action="{{ $aksi }}">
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
                            <td class="py-3 text-sm text-mute" colspan="6">
                                @if ($filterKelas === null)
                                    Belum ada kelas aktif pada tahun ajaran berjalan.
                                @else
                                    Kelas yang dipilih tidak ada dalam tahun ajaran berjalan.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
