<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 portrait; margin: 0; }
        body { color: #143354; font-family: DejaVu Sans, sans-serif; font-size: 7px; }
        .sheet { position: relative; width: 171.2mm; height: 216mm; margin: 39mm auto; page-break-inside: avoid; }
        .card { position: absolute; box-sizing: border-box; width: 85.6mm; height: 54mm; border: 0.25mm dashed #64748b; padding: 2mm; overflow: hidden; }
        .header { height: 9mm; border-bottom: 0.2mm solid #cbd5e1; padding-bottom: 1mm; }
        .logo { width: 8mm; height: 8mm; object-fit: contain; vertical-align: middle; margin-right: 1mm; }
        .name { font-size: 10px; font-weight: bold; margin: 0.5mm 0 0; }
        .school { font-size: 6px; text-transform: uppercase; letter-spacing: 0.3px; }
        .photo { position: absolute; right: 2mm; top: 11mm; width: 19mm; height: 24mm; object-fit: cover; border: 0.2mm solid #cbd5e1; }
        .placeholder { position: absolute; right: 2mm; top: 11mm; width: 19mm; height: 24mm; border: 0.2mm dashed #94a3b8; color: #64748b; text-align: center; padding-top: 9mm; }
        .qr { position: absolute; right: 3.5mm; bottom: 1.5mm; width: 14mm; height: 14mm; }
        .data { position: absolute; left: 2mm; top: 12mm; width: 59mm; line-height: 1.45; }
        .label { color: #64748b; font-size: 5.5px; text-transform: uppercase; }
        .value { font-size: 7px; font-weight: bold; }
        .bottom { position: absolute; left: 2mm; bottom: 2mm; width: 58mm; font-size: 5.5px; color: #475569; }
        .back-title { font-size: 8px; font-weight: bold; margin: 0 0 1mm; }
        .rules { line-height: 1.45; margin: 1mm 0 0 3mm; padding: 0; }
        .rules li { margin-bottom: 0.5mm; }
    </style>
</head>
<body>
@php($pageIndex = 0)
@foreach ($sheets as $sheetIndex => $sheet)
    <div class="sheet" @if ($pageIndex++ > 0) style="page-break-before:always" @endif>
        @foreach ($sheet as $index => $card)
            @if ($card)
                <div class="card" style="left:{{ ($index % 2) * 85.6 }}mm;top:{{ intdiv($index, 2) * 54 }}mm">
                    <div class="header">
                        @if ($logo)<img class="logo" src="{{ $logo }}" alt="">@endif
                        <span>
                            <span class="school">{{ config('sekolah.nama') }}</span>
                            <h1 class="name">KARTU PELAJAR</h1>
                        </span>
                    </div>
                    <div class="data">
                        <div><span class="label">Nama</span><br><span class="value">{{ $card['nama'] }}</span></div>
                        <div><span class="label">NIS / NISN</span><br><span class="value">{{ $card['nis'] ?: '-' }} / {{ $card['nisn'] ?: '-' }}</span></div>
                        <div><span class="label">Kelas</span><br><span class="value">{{ $card['kelas'] }}</span></div>
                        <div><span class="label">Nomor kartu</span><br><span class="value">{{ $card['nomor'] }}</span></div>
                    </div>
                    @if ($card['foto'])
                        <img class="photo" src="{{ $card['foto'] }}" alt="Foto siswa">
                    @else
                        <div class="placeholder">Foto belum tersedia</div>
                    @endif
                    <img class="qr" src="{{ $card['qr'] }}" alt="QR verifikasi">
                    <div class="bottom">Terbit {{ $card['tahun'] }} · Berlaku s.d. {{ $card['berlaku_sampai'] ?: 'belum ditetapkan' }}</div>
                </div>
            @endif
        @endforeach
    </div>

    <div class="sheet" style="page-break-before:always">
        @foreach ($sheet as $index => $card)
            @if ($card)
                <div class="card" style="left:{{ ($index % 2) * 85.6 }}mm;top:{{ intdiv($index, 2) * 54 }}mm">
                    <p class="back-title">{{ config('sekolah.nama') }}</p>
                    <div>{{ $alamat !== '' ? $alamat : 'Alamat sekolah belum dikonfigurasi.' }}</div>
                    <ul class="rules">
                        <li>Kartu digunakan oleh pemiliknya dan ditunjukkan kepada petugas sekolah bila diminta.</li>
                        <li>Kehilangan atau kerusakan kartu dilaporkan kepada Tata Usaha.</li>
                    </ul>
                    <div class="bottom">Verifikasi: {{ $card['kode_verifikasi'] }}</div>
                </div>
            @endif
        @endforeach
    </div>
@endforeach
</body>
</html>
