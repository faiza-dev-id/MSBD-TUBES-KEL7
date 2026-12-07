@extends('layouts.app')
@section('title', 'Buat Tahun Ajaran Baru')
@section('heading', 'Buat Tahun Ajaran Baru')
@section('sub', 'Wizard PKS 1 untuk membuat tahun ajaran, semester, periode penilaian, dan kelas.')
@section('content')
<form method="POST" action="{{ route('akademik.tahun-ajaran.wizard.simpan') }}" class="card space-y-5 max-w-3xl">
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label" for="nama_tahun_ajaran">Nama tahun ajaran</label>
            <input class="input" id="nama_tahun_ajaran" name="nama_tahun_ajaran" value="{{ old('nama_tahun_ajaran') }}" placeholder="2027/2028" required>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <h3 class="font-semibold mb-2">Semester Ganjil</h3>
            <div class="grid gap-3">
                <div><label class="label" for="ganjil_mulai">Tanggal mulai</label><input class="input" type="date" id="ganjil_mulai" name="ganjil_mulai" value="{{ old('ganjil_mulai', '2027-07-01') }}" required></div>
                <div><label class="label" for="ganjil_selesai">Tanggal selesai</label><input class="input" type="date" id="ganjil_selesai" name="ganjil_selesai" value="{{ old('ganjil_selesai', '2027-12-31') }}" required></div>
            </div>
        </div>
        <div>
            <h3 class="font-semibold mb-2">Semester Genap</h3>
            <div class="grid gap-3">
                <div><label class="label" for="genap_mulai">Tanggal mulai</label><input class="input" type="date" id="genap_mulai" name="genap_mulai" value="{{ old('genap_mulai', '2028-01-01') }}" required></div>
                <div><label class="label" for="genap_selesai">Tanggal selesai</label><input class="input" type="date" id="genap_selesai" name="genap_selesai" value="{{ old('genap_selesai', '2028-06-30') }}" required></div>
            </div>
        </div>
    </div>

    <div>
        <h3 class="font-semibold mb-3">Jumlah paralel per tingkat dan jurusan</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr><th class="text-left py-2">Tingkat</th><th class="text-left py-2">MIA</th><th class="text-left py-2">IIS</th></tr></thead>
                <tbody>
                    @foreach (['X', 'XI', 'XII'] as $tingkat)
                        <tr class="border-t border-line">
                            <td class="py-2 font-medium">{{ $tingkat }}</td>
                            @foreach (['MIA', 'IIS'] as $jurusan)
                                @php $field = 'tingkat_'.strtolower($tingkat).'_'.strtolower($jurusan); @endphp
                                <td class="py-2 pr-2"><input class="input !w-24" type="number" min="0" max="40" name="{{ $field }}" value="{{ old($field, 20) }}" required></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex gap-2">
        <button class="btn btn-flame">Buat tahun ajaran</button>
        <a class="btn btn-ghost" href="{{ route('akademik.konfigurasi', 'tahun-ajaran') }}">Batal</a>
    </div>
</form>
@endsection
