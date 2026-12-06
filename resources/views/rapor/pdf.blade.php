<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 34px 32px; }
        body { color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        .header { border-bottom: 2px solid #172033; padding-bottom: 10px; margin-bottom: 14px; }
        .logo { float: left; width: 58px; height: 58px; object-fit: contain; margin-right: 12px; }
        .school { font-size: 15px; font-weight: bold; margin: 7px 0 3px; }
        .muted { color: #667085; }
        h1 { font-size: 17px; margin: 12px 0 8px; text-align: center; }
        h2 { font-size: 12px; margin: 12px 0 6px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #98a2b3; padding: 5px 6px; vertical-align: top; }
        th { background: #f2f4f7; text-align: left; }
        .identity td { border: 0; padding: 3px 4px; }
        .number { text-align: center; width: 35px; }
        .score { text-align: center; width: 60px; }
        .section { margin-top: 12px; }
        .summary { width: 66%; }
        .signatures { margin-top: 30px; width: 100%; }
        .signatures td { border: 0; text-align: center; width: 33.3%; vertical-align: bottom; }
        .signature { height: 54px; max-width: 130px; object-fit: contain; }
        .stamp { height: 62px; max-width: 84px; object-fit: contain; }
        .qr { height: 62px; width: 62px; }
        .line { border-bottom: 1px solid #344054; display: inline-block; min-width: 140px; padding-top: 3px; }
        .watermark { position: fixed; top: 38%; left: 16%; color: #e4e7ec; font-size: 78px; font-weight: bold; transform: rotate(-32deg); z-index: -1; }
        .page-break { page-break-before: always; }
        .small { font-size: 8px; }
        .footer { position: fixed; bottom: -18px; left: 0; right: 0; text-align: center; color: #667085; font-size: 8px; }
    </style>
</head>
<body>
    @unless ($official)
        <div class="watermark">DRAF</div>
    @endunless

    <div class="header">
        @if ($logoData)
            <img class="logo" src="{{ $logoData }}" alt="">
        @endif
        <div class="school">{{ $identitasSekolah['nama'] }}</div>
        <div class="muted">{{ $identitasSekolah['alamat'] }}</div>
        <div style="clear: both"></div>
    </div>

    <h1>{{ $period->judul_rapor }}</h1>
    <table class="identity">
        <tr>
            <td><strong>Nama</strong>: {{ $content['identitas']['nama_siswa'] ?? '-' }}</td>
            <td><strong>Kelas</strong>: {{ $content['identitas']['nama_kelas'] ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>NIS</strong>: {{ $content['identitas']['nis'] ?? '-' }}</td>
            <td><strong>NISN</strong>: {{ $content['identitas']['nisn'] ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Fase</strong>: {{ $content['identitas']['fase'] ?? '-' }}</td>
            <td><strong>Nomor urut</strong>: {{ $content['identitas']['nomor_urut'] ?? '-' }}</td>
        </tr>
    </table>

    <div class="section">
        <h2>Capaian pembelajaran</h2>
        <table>
            <thead>
                <tr>
                    <th class="number">No.</th>
                    <th>Kelompok</th>
                    <th>Mata pelajaran</th>
                    <th class="score">Pengetahuan</th>
                    <th class="score">Tugas</th>
                    <th>Deskripsi capaian</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($content['nilai'] ?? [] as $index => $row)
                    <tr>
                        <td class="number">{{ $index + 1 }}</td>
                        <td>{{ ucfirst($row['kelompok'] ?? '-') }}</td>
                        <td>{{ $row['nama_mapel'] ?? '-' }}{{ ($row['jenis_baris'] ?? '') === 'praktikum' ? ' (Praktikum)' : '' }}</td>
                        <td class="score">{{ $row['nilai_pengetahuan'] ?? '-' }}</td>
                        <td class="score">{{ $row['nilai_tugas'] ?? '-' }}</td>
                        <td>{{ $row['deskripsi'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada data capaian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if (($period->templat ?? 'ringkas') === 'lengkap')
        <div class="page-break"></div>
    @endif

    <div class="section">
        <h2>Kepribadian</h2>
        <table class="summary">
            <tr><th>Perilaku</th><td>{{ $content['kepribadian']['perilaku'] ?? '-' }}</td><th>Kerajinan</th><td>{{ $content['kepribadian']['kerajinan'] ?? '-' }}</td></tr>
            <tr><th>Kerapian</th><td>{{ $content['kepribadian']['kerapian'] ?? '-' }}</td><th>Kebersihan</th><td>{{ $content['kepribadian']['kebersihan'] ?? '-' }}</td></tr>
        </table>
    </div>

    <div class="section">
        <h2>Ketidakhadiran</h2>
        <table class="summary">
            <tr><th>Sakit</th><td>{{ ($content['kehadiran']['sakit'] ?? 0) ?: '-' }} hari</td><th>Izin</th><td>{{ ($content['kehadiran']['izin'] ?? 0) ?: '-' }} hari</td></tr>
            <tr><th>Alpa</th><td>{{ ($content['kehadiran']['alpa'] ?? 0) ?: '-' }} hari</td><th>Terlambat</th><td>{{ ($content['kehadiran']['terlambat'] ?? 0) ?: '-' }} hari</td></tr>
        </table>
    </div>

    @if (! empty($content['ekstrakurikuler']))
        <div class="section">
            <h2>Ekstrakurikuler</h2>
            <table>
                <tr><th>Kegiatan</th><th>Nilai</th><th>Keterangan</th></tr>
                @foreach ($content['ekstrakurikuler'] as $item)
                    <tr><td>{{ $item['nama'] ?? '-' }}</td><td>{{ $item['nilai'] ?? '-' }}</td><td>{{ $item['keterangan'] ?? '-' }}</td></tr>
                @endforeach
            </table>
        </div>
    @endif

    @if (! empty($content['prestasi']))
        <div class="section">
            <h2>Prestasi</h2>
            <table>
                <tr><th>Kegiatan</th><th>Keterangan</th></tr>
                @foreach ($content['prestasi'] as $item)
                    <tr><td>{{ $item['jenis'] ?? '-' }}</td><td>{{ $item['keterangan'] ?? '-' }}</td></tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="section">
        <h2>Catatan wali kelas</h2>
        <div style="min-height: 36px; border: 1px solid #98a2b3; padding: 7px;">
            {{ $content['catatan_wali'] ?: ' ' }}
        </div>
    </div>

    <table class="signatures">
        <tr>
            @if ($official)
                @foreach ($signatures as $signature)
                    <td>
                        <div>{{ $signature['title'] }}</div>
                        <img class="signature" src="{{ $signature['image'] }}" alt="">
                        <div><span class="line">{{ $signature['name'] }}</span></div>
                    </td>
                @endforeach
                <td>
                    <div>{{ $identitasSekolah['kota'] }}{{ $period->tanggal_rapor ? ', '.\Illuminate\Support\Carbon::parse($period->tanggal_rapor)->locale('id')->translatedFormat('d F Y') : '' }}</div>
                    <div>Verifikasi dokumen</div>
                    <img class="qr" src="{{ $qrData }}" alt="">
                    @if ($stampData)
                        <div><img class="stamp" src="{{ $stampData }}" alt="Stempel sekolah"></div>
                    @endif
                    <div class="small">{{ $report->nomor_dokumen }}</div>
                </td>
            @else
                <td colspan="3">
                    <div>Wali kelas</div>
                    <div style="height: 54px"></div>
                    <div class="line">{{ $content['identitas']['nama_wali'] ?? 'Belum difinalisasi' }}</div>
                </td>
            @endif
        </tr>
    </table>

    <div class="footer">
        {{ $period->tanggal_rapor ? \Illuminate\Support\Carbon::parse($period->tanggal_rapor)->locale('id')->translatedFormat('d F Y') : '' }}
        @if ($official) · Hash dokumen {{ $report->hash_dokumen }} @endif
    </div>
</body>
</html>
