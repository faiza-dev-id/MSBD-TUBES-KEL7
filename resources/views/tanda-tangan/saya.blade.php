@extends('layouts.app')
@section('title', 'Tanda Tangan Saya')
@section('heading', 'Tanda Tangan Saya')
@section('sub', 'Kelola tanda tangan digital yang disimpan secara privat untuk dokumen sekolah.')
@section('content')
<div class="grid gap-4 lg:grid-cols-2">
    <section class="card">
        <h2 class="sec-title">Tanda tangan aktif</h2>
        @if ($aktif)
            <div class="rounded-xl border border-line bg-white p-4">
                <img
                    class="mx-auto max-h-36 max-w-full object-contain"
                    src="{{ route(request()->routeIs('wali.*') ? 'wali.tanda-tangan.preview' : 'kepsek.tanda-tangan.preview', $aktif->id_tanda_tangan) }}"
                    alt="Pratinjau tanda tangan aktif"
                >
                <p class="mt-3 text-center text-xs text-mute">
                    Disimpan {{ \Illuminate\Support\Carbon::parse($aktif->dibuat_pada)->locale('id')->translatedFormat('d M Y, H:i') }}
                </p>
            </div>
            <form
                class="mt-4"
                method="POST"
                action="{{ route(request()->routeIs('wali.*') ? 'wali.tanda-tangan.cabut' : 'kepsek.tanda-tangan.cabut') }}"
                data-validasi
                data-konfirmasi="Cabut tanda tangan aktif? Tanda tangan yang sudah ditempel pada dokumen tidak berubah."
            >
                @csrf
                @method('DELETE')
                <button class="btn btn-ghost">Cabut tanda tangan aktif</button>
            </form>
        @else
            <p class="rounded-xl bg-warn/10 p-4 text-sm text-ink">
                Belum ada tanda tangan aktif. Finalisasi atau pengesahan rapor akan diblokir sampai tanda tangan disimpan.
            </p>
        @endif
    </section>

    <section class="card">
        <h2 class="sec-title">Gambar langsung</h2>
        <p class="mb-3 text-sm text-mute">Gunakan mouse atau layar sentuh. Gambar tidak dikirim ke layanan pihak ketiga.</p>
        <canvas id="signature-canvas" class="w-full rounded-xl border border-line bg-white touch-none" width="900" height="360"></canvas>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <label class="text-sm text-mute" for="signature-width">Ketebalan pena</label>
            <input id="signature-width" type="range" min="2" max="12" value="4" class="w-32">
            <button type="button" id="signature-undo" class="btn btn-ghost">Urung</button>
            <button type="button" id="signature-clear" class="btn btn-ghost">Hapus</button>
        </div>
        <div class="mt-4 rounded-xl border border-line bg-white p-3">
            <p class="mb-2 text-xs font-semibold text-mute">Pratinjau di rapor</p>
            <img id="signature-preview" class="mx-auto max-h-24 max-w-full object-contain" alt="Pratinjau gambar tanda tangan">
        </div>
        <form method="POST" action="{{ route(request()->routeIs('wali.*') ? 'wali.tanda-tangan.simpan' : 'kepsek.tanda-tangan.simpan') }}" class="mt-4" id="signature-canvas-form">
            @csrf
            <input type="hidden" name="metode" value="gambar">
            <input type="hidden" name="gambar" id="signature-data">
            <button class="btn btn-flame">Simpan gambar tanda tangan</button>
        </form>
        @error('gambar') <p class="err mt-2 text-sm" role="alert">{{ $message }}</p> @enderror
    </section>

    <section class="card lg:col-span-2">
        <h2 class="sec-title">Unggah gambar</h2>
        <p class="mb-4 text-sm text-mute">PNG atau JPG/JPEG, maksimal 2 MB dan 1200 × 600 piksel. Gambar akan dinormalisasi sebagai PNG tanpa metadata.</p>
        <div class="mb-4 rounded-xl border border-line bg-white p-3">
            <p class="mb-2 text-xs font-semibold text-mute">Pratinjau di rapor</p>
            <img id="upload-preview" class="mx-auto max-h-24 max-w-full object-contain" alt="Pratinjau tanda tangan yang diunggah">
        </div>
        <form method="POST" enctype="multipart/form-data" action="{{ route(request()->routeIs('wali.*') ? 'wali.tanda-tangan.simpan' : 'kepsek.tanda-tangan.simpan') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="metode" value="unggah">
            <div class="min-w-60 flex-1">
                <x-file-dropzone id="signature-upload" label="Berkas tanda tangan" hint="PNG atau JPG/JPEG, maksimal 2 MB dan 1200 × 600 piksel." name="berkas" accept="image/png,image/jpeg" required data-nama="Berkas tanda tangan" />
                @error('berkas') <p class="err mt-1 text-sm" role="alert">{{ $message }}</p> @enderror
            </div>
            <button class="btn btn-flame">Simpan berkas</button>
        </form>
    </section>
</div>
<script>
(() => {
    const canvas = document.getElementById('signature-canvas');
    const context = canvas.getContext('2d');
    const strokes = [];
    let activeStroke = null;
    const widthInput = document.getElementById('signature-width');

    const redraw = () => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        context.lineCap = 'round';
        context.lineJoin = 'round';
        for (const stroke of strokes) {
            context.beginPath();
            context.lineWidth = stroke.width;
            context.strokeStyle = '#172033';
            stroke.points.forEach((point, index) => {
                if (index === 0) context.moveTo(point.x, point.y);
                else context.lineTo(point.x, point.y);
            });
            context.stroke();
        }
        document.getElementById('signature-preview').src = canvas.toDataURL('image/png');
    };

    const point = event => {
        const bounds = canvas.getBoundingClientRect();
        return {
            x: (event.clientX - bounds.left) * canvas.width / bounds.width,
            y: (event.clientY - bounds.top) * canvas.height / bounds.height
        };
    };

    canvas.addEventListener('pointerdown', event => {
        event.preventDefault();
        canvas.setPointerCapture(event.pointerId);
        activeStroke = { width: Number(widthInput.value), points: [point(event)] };
        strokes.push(activeStroke);
        redraw();
    });
    canvas.addEventListener('pointermove', event => {
        if (!activeStroke) return;
        activeStroke.points.push(point(event));
        redraw();
    });
    canvas.addEventListener('pointerup', () => { activeStroke = null; });
    canvas.addEventListener('pointercancel', () => { activeStroke = null; });
    document.getElementById('signature-undo').addEventListener('click', () => { strokes.pop(); activeStroke = null; redraw(); });
    document.getElementById('signature-clear').addEventListener('click', () => { strokes.length = 0; activeStroke = null; redraw(); });
    document.getElementById('signature-canvas-form').addEventListener('submit', event => {
        if (strokes.length === 0) {
            event.preventDefault();
            alert('Gambar tanda tangan belum diisi.');
            return;
        }
        document.getElementById('signature-data').value = canvas.toDataURL('image/png');
    });
    document.getElementById('signature-upload').addEventListener('change', event => {
        const file = event.target.files[0];
        document.getElementById('upload-preview').src = file ? URL.createObjectURL(file) : '';
    });
    redraw();
})();
</script>
@endsection
