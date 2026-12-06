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
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #98a2b3; padding: 5px 6px; vertical-align: top; }
        th { background: #f2f4f7; text-align: left; }
        .report-content { font-size: 10px; }
        .report-main-title { font-size: 17px; margin: 12px 0 4px; text-align: center; }
        .report-period-title { margin: 0 0 10px; text-align: center; }
        .report-identity-table { margin-bottom: 12px; }
        .report-identity-table th, .report-identity-table td { border: 0; padding: 3px 4px; }
        .report-identity-table th { background: transparent; width: 18%; }
        .report-identity-table td { width: 32%; }
        .report-section { margin-top: 12px; }
        .report-section-title { font-size: 11px; }
        .report-table { border-collapse: collapse; width: 100%; }
        .report-table th, .report-table td { border: 1px solid #98a2b3; padding: 4px 5px; }
        .report-table th { background: #f2f4f7; }
        .report-number { text-align: center; }
        .report-summary-grid { display: table; table-layout: fixed; width: 100%; }
        .report-summary { display: table-cell; padding-right: 8px; vertical-align: top; width: 50%; }
        .report-page-break { page-break-before: always; }
        .report-note { min-height: 36px; border: 1px solid #98a2b3; padding: 7px; }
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

    @include('rapor.partials.isi', [
        'content' => $content,
        'period' => $period,
        'pageBreakAfterAcademic' => ($period->templat ?? 'ringkas') === 'lengkap',
    ])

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
