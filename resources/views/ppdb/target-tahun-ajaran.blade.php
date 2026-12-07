@extends('layouts.app')
@section('title', 'Tahun Ajaran Target PPDB')
@section('heading', 'Tahun Ajaran Target PPDB')
@section('sub', 'Pilih tahun ajaran tujuan pendaftaran siswa baru. Pilihan kelas PPDB mengikuti target ini, bukan tahun ajaran aktif.')
@section('content')
<div class="card max-w-3xl">
    <p class="text-sm text-mute mb-4">
        Jika target belum diatur, formulir pendaftaran tidak menampilkan kelas. Sistem tidak mengganti target yang kosong dengan tahun ajaran aktif.
    </p>

    <form method="POST" action="{{ $formAction }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="label" for="id_tahun_ajaran">Tahun ajaran tujuan</label>
            <select class="input w-full" id="id_tahun_ajaran" name="id_tahun_ajaran" required>
                <option value="">Pilih tahun ajaran</option>
                @foreach ($tahunAjaran as $tahun)
                    <option value="{{ $tahun->id_tahun_ajaran }}" @selected((int) $idTarget === (int) $tahun->id_tahun_ajaran)>
                        {{ $tahun->nama_tahun_ajaran }} — {{ ucfirst($tahun->status_tanggal) }}{{ $tahun->is_aktif ? ' (aktif)' : '' }}
                    </option>
                @endforeach
            </select>
            @error('id_tahun_ajaran') <p class="mt-1 text-sm text-bad">{{ $message }}</p> @enderror
        </div>
        <div class="flex justify-end">
            <button class="btn btn-flame" @disabled($tahunAjaran->isEmpty())>Simpan target PPDB</button>
        </div>
    </form>
</div>
@endsection
