<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 portrait; margin: 0; }
        body { margin: 0; color: #172554; font-family: DejaVu Sans, sans-serif; }
        .sheet { position: relative; width: 171.2mm; height: 216mm; margin: 40.5mm auto; page-break-inside: avoid; }
        .back-sheet { page-break-before: always; }
        .card { position: absolute; box-sizing: border-box; width: 85.6mm; height: 54mm; overflow: hidden; border: 0.25mm dashed #64748b; background: #eef2f7; }
        .front-header { position: absolute; top: 0; left: 0; width: 100%; height: 11.5mm; display: table; background: #243b8a; color: #fff; text-align: center; }
        .front-header-text { display: table-cell; vertical-align: middle; font-size: 9px; font-weight: bold; line-height: 1.35; letter-spacing: 0.3px; }
        .photo { position: absolute; top: 15mm; right: 4.3mm; width: 24mm; height: 32mm; border: 0.66mm solid #243b8a; object-fit: cover; }
        .photo-placeholder { position: absolute; top: 15mm; right: 4.3mm; box-sizing: border-box; width: 24mm; height: 32mm; border: 0.66mm solid #243b8a; padding-top: 11mm; color: #64748b; font-size: 6px; line-height: 1.4; text-align: center; }
        .photo-placeholder small { display: block; font-size: 5px; }
        .signing { position: absolute; left: 4.3mm; bottom: 2.2mm; width: 51mm; font-size: 6px; line-height: 1.25; }
        .signing p { margin: 0 0 0.7mm; }
        .signature-box { position: relative; width: 37mm; height: 12mm; }
        .signature { position: absolute; left: 8mm; bottom: 0; width: 27mm; height: 12mm; object-fit: contain; }
        .stamp { position: absolute; left: 0; bottom: 0; width: 13mm; height: 12mm; object-fit: contain; opacity: 0.85; }
        .signature-placeholder { position: absolute; left: 8mm; bottom: 1mm; color: #64748b; font-size: 5px; }
        .stamp-placeholder { position: absolute; left: 0; bottom: 1mm; color: #64748b; font-size: 4.5px; }
        .principal { font-size: 6px; font-weight: bold; }
        .back-header { position: absolute; top: 0; left: 0; width: 100%; height: 18mm; background-position: center right; background-size: cover; }
        .back-logo { position: absolute; top: 2mm; left: 4mm; width: 10mm; height: 10mm; object-fit: contain; }
        .school-info { position: absolute; top: 3mm; left: 16mm; right: 2mm; font-size: 6px; line-height: 1.35; }
        .school-info strong { display: block; font-size: 7px; }
        .details { position: absolute; top: 17.5mm; left: 4mm; width: 66mm; font-size: 5.4px; line-height: 1.38; }
        .detail-row { display: table; width: 100%; table-layout: fixed; }
        .detail-label, .detail-colon, .detail-value { display: table-cell; vertical-align: top; }
        .detail-label { width: 37%; }
        .detail-colon { width: 4%; }
        .detail-value { width: 59%; overflow-wrap: break-word; }
        .qr { position: absolute; right: 3mm; bottom: 8mm; width: 11mm; height: 11mm; }
        .footer { position: absolute; right: 1mm; bottom: 1.3mm; left: 1mm; font-size: 4.5px; line-height: 1.25; text-align: center; }
        .footer strong { display: block; font-size: 4.8px; }
    </style>
</head>
<body>
@foreach ($sheets as $sheet)
    <div class="sheet">
        @foreach ($sheet as $index => $card)
            @if ($card)
                <article class="card" style="left:{{ ($index % 2) * 85.6 }}mm;top:{{ intdiv($index, 2) * 54 }}mm">
                    <header class="front-header">
                        <div class="front-header-text">
                            KARTU TANDA PELAJAR<br>
                            SMA METHODIST - 2 MEDAN
                        </div>
                    </header>
                    @if ($card['foto'])
                        <img class="photo" src="{{ $card['foto'] }}" alt="Pas foto siswa">
                    @else
                        <div class="photo-placeholder">
                            Foto belum tersedia
                            @if ($card['foto_pesan'])
                                <small>Foto perlu diperbarui</small>
                            @endif
                        </div>
                    @endif
                    <div class="signing">
                        <p>Medan, {{ $card['bulan_tahun_terbit'] }}</p>
                        <p>Kepala Sekolah</p>
                        <div class="signature-box">
                            @if ($assets['ttdKepsek'])
                                <img class="signature" src="{{ $assets['ttdKepsek'] }}" alt="Tanda tangan Kepala Sekolah">
                            @else
                                <span class="signature-placeholder">Tanda tangan belum tersedia</span>
                            @endif
                            @if ($assets['stempelSekolah'])
                                <img class="stamp" src="{{ $assets['stempelSekolah'] }}" alt="Stempel sekolah">
                            @else
                                <span class="stamp-placeholder">Stempel belum tersedia</span>
                            @endif
                        </div>
                        <div class="principal">{{ $assets['namaKepsek'] ?: 'Kepala Sekolah belum dikonfigurasi' }}</div>
                    </div>
                </article>
            @endif
        @endforeach
    </div>

    <div class="sheet back-sheet">
        @foreach ($sheet as $index => $card)
            @if ($card)
                <article class="card" style="left:{{ (1 - ($index % 2)) * 85.6 }}mm;top:{{ intdiv($index, 2) * 54 }}mm">
                    <header class="back-header" style="background-image:linear-gradient(to bottom,rgba(238,242,247,0) 0%,#eef2f7 100%),url({{ $assets['gedungSekolah'] }});">
                        <img class="back-logo" src="{{ $assets['logoSekolah'] }}" alt="Logo sekolah">
                        <div class="school-info">
                            <strong>SMA METHODIST - 2</strong>
                            Jalan. M.H. Thamrin No. 96 Medan
                        </div>
                    </header>

                    <div class="details">
                        @foreach ([
                            'Nama' => $card['nama'],
                            'No. Induk' => $card['nis'] ?: '-',
                            'NISN' => $card['nisn'] ?: '-',
                            'Tempat & Tgl Lahir' => $card['tempat_tanggal_lahir'],
                            'Jenis Kelamin' => $card['jenis_kelamin'],
                            'Kelas' => $card['kelas'],
                            'Alamat' => $card['alamat'],
                        ] as $label => $value)
                            <div class="detail-row">
                                <span class="detail-label">{{ $label }}</span>
                                <span class="detail-colon">:</span>
                                <span class="detail-value">{{ $value }}</span>
                            </div>
                        @endforeach
                    </div>

                    <img class="qr" src="{{ $card['qr'] }}" alt="QR verifikasi kartu">
                    <footer class="footer">
                        <div>Apabila kartu ini ditemukan, mohon dikembalikan kepada :</div>
                        <strong>YAYASAN METHODIST-2 MEDAN | Tel. (061) 4565281</strong>
                    </footer>
                </article>
            @endif
        @endforeach
    </div>
@endforeach
</body>
</html>
