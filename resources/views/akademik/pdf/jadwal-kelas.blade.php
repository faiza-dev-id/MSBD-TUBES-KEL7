<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Jadwal {{ $kelas }}</title>
    <style>
        @page { margin: 20px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 9px; }
        .header { border-bottom: 2px solid #172033; padding-bottom: 8px; }
        .kop { width: 100%; }
        .kop td { vertical-align: middle; }
        .kop .logo { width: 15%; }
        .kop .logo img { width: 58px; height: auto; }
        .kop .school-info { text-align: center; }
        .kop .balance { width: 15%; }
        .school { font-size: 16px; font-weight: bold; }
        .title { font-size: 13px; font-weight: bold; margin-top: 6px; }
        .meta { margin: 10px 0; width: 100%; }
        .meta td { padding: 2px 6px; }
        table.schedule { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .schedule th, .schedule td { border: 1px solid #64748b; padding: 5px 3px; vertical-align: top; }
        .schedule th { background: #e2e8f0; text-align: center; }
        .schedule .day { width: 60px; font-weight: bold; }
        .time { color: #475569; font-size: 8px; margin-top: 3px; }
        .teacher, .room { color: #475569; font-size: 8px; margin-top: 3px; }
        .activity { color: #475569; font-style: italic; }
        .watermark { position: fixed; top: 42%; left: 34%; font-size: 58px; color: #cbd5e1; opacity: .35; transform: rotate(-24deg); }
        .signatures { margin-top: 20px; width: 100%; }
        .signatures td { width: 50%; text-align: center; padding-top: 6px; }
    </style>
</head>
<body>
    @if ($draft)
        <div class="watermark">DRAF</div>
    @endif
    <header class="header">
        <table class="kop">
            <tr>
                <td class="logo">
                    @if ($logo)
                        <img src="{!! $logo !!}" alt="Logo sekolah">
                    @endif
                </td>
                <td class="school-info">
                    <div class="school">{{ config('sekolah.nama') }}</div>
                    <div>{{ config('sekolah.alamat') }}</div>
                    <div class="title">JADWAL PELAJARAN</div>
                    <div><strong>TAHUN AJARAN {{ $tahunAjaran }}</strong></div>
                </td>
                <td class="balance"></td>
            </tr>
        </table>
    </header>

    <table class="meta">
        <tr>
            <td><strong>Kelas:</strong> {{ $kelas }}</td>
            <td><strong>Semester:</strong> {{ $semester }} {{ $tahunAjaran }}</td>
            <td><strong>Wali Kelas:</strong> {{ $wali ?: 'Belum ditetapkan' }}</td>
        </tr>
    </table>

    <table class="schedule">
        <thead>
            <tr>
                <th class="day">Hari / Jam</th>
                @foreach ($slot as $jamKe => $waktu)
                    <th>
                        {{ $waktu['label'] }}
                        <div class="time">{{ $waktu['waktu'] }}</div>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($hari as $nomorHari => $namaHari)
                <tr>
                    <th class="day">{{ $namaHari }}</th>
                    @foreach ($slot as $jamKe => $waktu)
                        @php($cell = $matriks[$nomorHari][$jamKe] ?? null)
                        <td>
                            @if ($cell)
                                <strong>{{ $cell['mapel'] }}</strong>
                                @if ($cell['guru'])
                                    <div class="teacher">{{ $cell['guru'] }}</div>
                                @else
                                    <div class="activity">Kegiatan</div>
                                @endif
                                @if ($cell['ruang'])
                                    <div class="room">{{ $cell['ruang'] }}</div>
                                @endif
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td></td>
            <td>Medan, {{ now()->format('d-m-Y') }}<br>Kepala Sekolah</td>
        </tr>
        <tr><td style="height: 55px"></td><td>Cap sekolah</td></tr>
        <tr>
            <td></td>
            <td><strong>{{ $draft ? 'Belum disahkan' : ' ' }}</strong></td>
        </tr>
    </table>
</body>
</html>
