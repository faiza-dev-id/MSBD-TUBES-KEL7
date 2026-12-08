<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 portrait; margin: 0; }
        body { margin: 0; color: #111827; font-family: DejaVu Sans, sans-serif; }
        .sheet { position: relative; width: 175.6mm; height: 222mm; margin: 37.5mm auto; page-break-inside: avoid; }
        .card {
            position: absolute;
            box-sizing: border-box;
            width: 85.6mm;
            height: 54mm;
            overflow: hidden;
            border: 0.3mm dashed #64748b;
            border-radius: 3.2mm;
            background: #e8edf3;
        }

        /* SISI DEPAN */
        .front-header {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 12.6mm;
            display: table;
            background: #263c8a;
            color: #ffffff;
            text-align: center;
            border-top-left-radius: 3mm;
            border-top-right-radius: 3mm;
        }
        .front-header-text { display: table-cell; vertical-align: middle; }
        .front-title { font-size: 9.3pt; font-weight: bold; line-height: 1.15; letter-spacing: 0.3px; }
        .front-subtitle { font-size: 8.3pt; font-weight: bold; line-height: 1.2; letter-spacing: 0.2px; margin-top: 0.4mm; }

        .photo { position: absolute; top: 15.2mm; right: 3.9mm; width: 22.5mm; height: 34mm; border: 0.75mm solid #263c8a; object-fit: cover; }
        .photo-placeholder { position: absolute; top: 15.2mm; right: 3.9mm; box-sizing: border-box; width: 22.5mm; height: 34mm; border: 0.75mm solid #263c8a; background: #ffffff; padding-top: 12mm; color: #64748b; font-size: 6pt; line-height: 1.4; text-align: center; }
        .photo-placeholder small { display: block; font-size: 5pt; }

        .signing { position: absolute; left: 3.5mm; top: 22mm; width: 50.5mm; text-align: center; font-size: 7.1pt; line-height: 1.25; color: #1e293b; }
        .signing p { margin: 0 0 0.4mm; }
        .signature-box { position: relative; width: 50.5mm; height: 15.5mm; margin: 0.5mm 0; }
        .stamp { position: absolute; left: 1.5mm; top: -0.8mm; width: 17mm; height: 17mm; object-fit: contain; opacity: 0.85; }
        .signature { position: absolute; left: 11mm; top: 0.3mm; width: 29mm; height: 15mm; object-fit: contain; }
        .signature-placeholder { position: absolute; left: 11mm; top: 5mm; width: 29mm; color: #64748b; font-size: 5pt; text-align: center; }
        .principal { font-size: 7.9pt; font-weight: bold; color: #0f172a; line-height: 1.2; }

        /* SISI BELAKANG */
        .back-header {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 15.5mm;
            background-position: right center;
            background-size: cover;
            border-top-left-radius: 3mm;
            border-top-right-radius: 3mm;
        }
        .back-logo { position: absolute; top: 2mm; left: 3mm; width: 8.8mm; height: 10.5mm; object-fit: contain; }
        .school-info { position: absolute; top: 2.5mm; left: 13.2mm; right: 2mm; font-size: 5.5pt; line-height: 1.22; color: #1f2937; }
        .school-info strong { display: block; font-size: 7.4pt; color: #111827; margin-bottom: 0.3mm; }

        .details { position: absolute; top: 16mm; left: 3.5mm; width: 67.5mm; font-size: 5.9pt; line-height: 1.3; color: #111827; }
        .detail-row { display: table; width: 100%; table-layout: fixed; }
        .detail-label, .detail-colon, .detail-value { display: table-cell; vertical-align: top; }
        .detail-label { width: 24.5mm; white-space: nowrap; }
        .detail-colon { width: 2mm; }
        .detail-value { width: 41mm; overflow-wrap: break-word; }

        .qr { position: absolute; right: 3mm; bottom: 7.4mm; width: 11mm; height: 11mm; background: #ffffff; padding: 0.4mm; }
        .footer { position: absolute; right: 2mm; bottom: 1.4mm; left: 2mm; font-size: 5pt; line-height: 1.22; text-align: center; color: #111827; }
        .footer strong { display: block; font-size: 5.2pt; }
    </style>
</head>
<body>
@php
    $allCards = collect($sheets ?? [])->flatten(1)->filter()->values();
    $pages = $allCards->chunk(4);
@endphp

@foreach ($pages as $page)
    <div class="sheet" @if (! $loop->first) style="page-break-before: always;" @endif>
        @foreach ($page->values() as $rowIndex => $card)
            @php($top = $rowIndex * 56)

            {{-- KOLOM KIRI: SISI DEPAN --}}
            <article class="card" style="left: 0mm; top: {{ $top }}mm;">
                <header class="front-header">
                    <div class="front-header-text">
                        <div class="front-title">KARTU TANDA PELAJAR</div>
                        <div class="front-subtitle">SMA METHODIST - 2 MEDAN</div>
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
                        @if ($assets['stempelSekolah'])
                            <img class="stamp" src="{{ $assets['stempelSekolah'] }}" alt="Stempel sekolah">
                        @endif
                        @if ($assets['ttdKepsek'])
                            <img class="signature" src="{{ $assets['ttdKepsek'] }}" alt="Tanda tangan Kepala Sekolah">
                        @else
                            <span class="signature-placeholder">Tanda tangan belum tersedia</span>
                        @endif
                    </div>
                    <div class="principal">{{ $assets['namaKepsek'] ?: 'Kepala Sekolah belum dikonfigurasi' }}</div>
                </div>
            </article>

            {{-- KOLOM KANAN: SISI BELAKANG --}}
            <article class="card" style="left: 90mm; top: {{ $top }}mm;">
                <header class="back-header" style="background-image:linear-gradient(to bottom,rgba(232,237,243,0.08) 0%,rgba(232,237,243,0.2) 65%,#e8edf3 100%),url({{ $assets['gedungSekolah'] }});">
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
        @endforeach
    </div>
@endforeach
</body>
</html>