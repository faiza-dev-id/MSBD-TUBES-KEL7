@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('heading', 'Edit Pengguna')
@section('sub', 'Ubah informasi akun pengguna.')

@section('content')
<form class="card max-w-xl space-y-4"
      method="POST"
      action="{{ route('admin.pengguna.update', $user['id_pengguna']) }}">
    @csrf
    @method('PUT')

    <x-field label="Nama lengkap" name="nama" :value="old('nama', $user['nama'])" />

    <x-field label="Username" name="username" :value="old('username', $user['username'])" />

    <div>
        <label class="label" for="id_role">Peran</label>
        <select class="input" id="id_role" name="id_role" required>
            @foreach ($roles as $role)
                <option value="{{ $role->id_role }}"
                    @selected(old('id_role', $user['id_role']) == $role->id_role)>
                    {{ $role->nama_role === 'tu' ? 'Tata Usaha' : 'Wali Kelas' }}
                </option>
            @endforeach
        </select>
        @error('id_role')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
        <x-field label="NIP" name="nip" :value="old('nip', $user['nip'])" />
        <x-field label="No. HP" name="no_hp" :value="old('no_hp', $user['no_hp'])" />
    </div>

    <div>
        <label class="label" for="id_rumpun">Rumpun mapel</label>
        <select class="input" id="id_rumpun" name="id_rumpun">
            <option value="">— Tidak ada / bukan guru mapel —</option>
            @foreach ($rumpun as $r)
                <option value="{{ $r->id_rumpun }}"
                    @selected(old('id_rumpun', $user['id_rumpun']) == $r->id_rumpun)>
                    {{ $r->nama }}
                </option>
            @endforeach
        </select>
        <p class="text-sm text-gray-500 mt-1">Wajib dipilih bila peran diubah menjadi Wali Kelas.</p>
        @error('id_rumpun')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex gap-2">
        <button type="submit" class="btn btn-flame">Simpan Perubahan</button>
        <a href="{{ route('admin.pengguna') }}" class="btn btn-ghost">Batal</a>
    </div>
</form>
@endsection