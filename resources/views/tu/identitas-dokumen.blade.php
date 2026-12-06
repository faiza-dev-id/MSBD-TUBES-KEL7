@extends('layouts.app')

@section('title', 'Cap dan Identitas Dokumen')
@section('heading', 'Cap dan Identitas Dokumen')
@section('sub', 'Perubahan identitas dicatat pada jejak audit. Cap hanya disematkan di server saat PDF resmi dibuat.')

@section('content')
<form
    method="POST"
    action="{{ route('tu.identitas-dokumen.simpan') }}"
    enctype="multipart/form-data"
    class="card max-w-3xl space-y-5"
    data-validasi
>
    @csrf
    @method('PUT')

    <div>
        <label class="label" for="sekolah_nama">Nama sekolah pada dokumen</label>
        <input class="input" id="sekolah_nama" name="sekolah_nama" maxlength="180" required value="{{ old('sekolah_nama', $identitas['sekolah_nama']) }}">
        @error('sekolah_nama') <p class="text-xs text-bad mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="label" for="sekolah_alamat">Alamat sekolah pada dokumen</label>
        <textarea class="input" id="sekolah_alamat" name="sekolah_alamat" maxlength="255" rows="2" required>{{ old('sekolah_alamat', $identitas['sekolah_alamat']) }}</textarea>
        @error('sekolah_alamat') <p class="text-xs text-bad mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="label" for="sekolah_kota_ttd">Kota tanda tangan</label>
        <input class="input" id="sekolah_kota_ttd" name="sekolah_kota_ttd" maxlength="100" required value="{{ old('sekolah_kota_ttd', $identitas['sekolah_kota_ttd']) }}">
        @error('sekolah_kota_ttd') <p class="text-xs text-bad mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="label" for="logo">Logo sekolah (PNG/JPG, maksimal 2 MB, 1600 × 1000 piksel)</label>
        <input class="input" id="logo" name="logo" type="file" accept=".png,.jpg,.jpeg,image/png,image/jpeg">
        @error('logo') <p class="text-xs text-bad mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="label" for="cap">Cap sekolah (PNG/JPG, maksimal 2 MB, 1600 × 1000 piksel)</label>
        <input class="input" id="cap" name="cap" type="file" accept=".png,.jpg,.jpeg,image/png,image/jpeg">
        <p class="text-[11px] text-mute mt-1">Gambar dinormalisasi menjadi PNG transparan. Berkas cap tidak disajikan langsung ke browser.</p>
        @error('cap') <p class="text-xs text-bad mt-1">{{ $message }}</p> @enderror
    </div>

    <section class="rounded-xl border border-line bg-white p-5" aria-labelledby="pratinjau-rapor">
        <h2 id="pratinjau-rapor" class="font-semibold">Pratinjau penempatan pada rapor</h2>
        <div class="mt-4 border-t-2 border-ink pt-3">
            <div class="flex items-start gap-3">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded border border-line bg-slate-50">
                    <img id="logo-preview" src="{{ $logoPreviewUrl ?? '' }}" alt="Logo sekolah" class="{{ $logoPreviewUrl ? 'h-full w-full object-contain' : 'hidden' }}">
                    <span id="logo-placeholder" class="{{ $logoPreviewUrl ? 'hidden' : 'text-[9px] text-mute' }}">Logo</span>
                </div>
                <div>
                    <div id="preview-nama" class="font-bold">{{ $identitas['sekolah_nama'] }}</div>
                    <div id="preview-alamat" class="text-xs">{{ $identitas['sekolah_alamat'] }}</div>
                </div>
            </div>
            <div class="mt-8 flex justify-end">
                <div class="text-center text-xs">
                    <div id="preview-kota">{{ $identitas['sekolah_kota_ttd'] }}</div>
                    <div class="mt-5 h-12 w-20 rounded-full border border-dashed border-blue-500 text-blue-700 flex items-center justify-center">Cap sekolah</div>
                    <div class="mt-1">Kepala Sekolah</div>
                </div>
            </div>
        </div>
        <p class="mt-3 text-[11px] text-mute">Pratinjau menunjukkan tata letak. Cap sebenarnya hanya disematkan server pada PDF resmi.</p>
    </section>

    <button class="btn btn-flame">Simpan cap dan identitas</button>
</form>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fields = [
            ['sekolah_nama', 'preview-nama'],
            ['sekolah_alamat', 'preview-alamat'],
            ['sekolah_kota_ttd', 'preview-kota'],
        ];
        fields.forEach(([inputId, previewId]) => {
            document.getElementById(inputId)?.addEventListener('input', (event) => {
                document.getElementById(previewId).textContent = event.target.value;
            });
        });

        document.getElementById('logo')?.addEventListener('change', (event) => {
            const file = event.target.files?.[0];
            if (!file) return;

            const preview = document.getElementById('logo-preview');
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
            document.getElementById('logo-placeholder').classList.add('hidden');
        });
    });
</script>
@endsection
