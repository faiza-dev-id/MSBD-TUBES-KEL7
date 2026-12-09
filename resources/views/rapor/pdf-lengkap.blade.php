<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 portrait;
            margin: 24px 28px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            color: #17212a;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            margin: 0;
        }

        .page {
            position: relative;
            height: 1000px;
            overflow: hidden;
            padding: 23px 24px;
            border: 7px double #6f8993;
            page-break-after: always;
        }

        .page:last-child {
            page-break-after: auto;
        }

        .page::before {
            position: absolute;
            inset: 5px;
            border: 1px solid #9aadb3;
            content: "";
            pointer-events: none;
        }

        .watermark {
            position: absolute;
            top: 43%;
            left: 7%;
            width: 86%;
            color: #71858c;
            opacity: 0.075;
            text-align: center;
            transform: rotate(-38deg);
            z-index: -1;
        }

        .watermark strong {
            display: block;
            font-size: 47px;
            letter-spacing: 8px;
        }

        .watermark span {
            display: block;
            margin-top: 12px;
            font-size: 24px;
            letter-spacing: 10px;
        }

        .watermark-logo {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 340px;
            height: 340px;
            margin: -170px 0 0 -170px;
            object-fit: contain;
            opacity: 0.07;
            z-index: -1;
        }

        .school-logo {
            display: block;
            width: 70px;
            height: 70px;
            margin: 0 auto 10px;
            object-fit: contain;
        }

        .fallback-logo {
            width: 64px;
            height: 70px;
            margin: 0 auto 10px;
            text-align: center;
        }

        .report-title {
            margin: 19px 0 24px;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
        }

        .identity {
            width: 100%;
            margin: 0 0 22px;
            border-collapse: collapse;
            font-size: 9px;
            line-height: 1.65;
        }

        .identity td {
            border: 0;
            padding: 0 3px;
            vertical-align: top;
        }

        .identity .label {
            width: 16%;
            white-space: nowrap;
        }

        .identity .colon {
            width: 2%;
            text-align: center;
        }

        .identity .value {
            width: 37%;
        }

        .identity .right-label {
            width: 13%;
            white-space: nowrap;
        }

        .identity .right-value {
            width: 18%;
        }

        .section-title {
            margin: 9px 0 6px;
            font-size: 11px;
            font-weight: bold;
        }

        .attitude-title {
            margin: 19px 0 8px 18px;
            font-weight: bold;
        }

        .attitude-box {
            min-height: 92px;
            margin: 0 16px 21px 38px;
            padding: 12px 14px;
            border: 1px solid #222;
            line-height: 1.6;
            white-space: pre-line;
        }

        .tut-wuri {
            position: absolute;
            bottom: 60px;
            left: 50%;
            width: 210px;
            height: 220px;
            margin-left: -105px;
        }

        .minimum {
            margin: 2px 0 7px 23px;
            font-weight: bold;
        }

        .grade-table,
        .simple-table,
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 8px;
        }

        .grade-table th,
        .grade-table td,
        .simple-table th,
        .simple-table td,
        .attendance-table th,
        .attendance-table td {
            border: 1px solid #171717;
            padding: 4px 5px;
            vertical-align: middle;
        }

        .grade-table td {
            padding: 3px 5px;
        }

        .grade-table th,
        .simple-table th {
            text-align: center;
            font-weight: bold;
        }

        .grade-table .number,
        .grade-table .score,
        .grade-table .predicate,
        .simple-table .number {
            text-align: center;
        }

        .grade-table .group-row td {
            background: #e5e5e5;
            font-weight: bold;
            font-style: italic;
        }

        .grade-table .description {
            line-height: 1.3;
        }

        .simple-table td {
            height: 28px;
        }

        .attendance-table {
            width: 45%;
            margin-top: 5px;
        }

        .note-box {
            min-height: 62px;
            margin-top: 5px;
            padding: 8px;
            border: 1px solid #171717;
            white-space: pre-line;
        }

        .signatures {
            position: relative;
            height: 234px;
            margin-top: 14px;
            text-align: center;
        }

        .signature {
            position: absolute;
            width: 32%;
            line-height: 1.55;
        }

        .signature-parent {
            top: 0;
            left: 0;
            text-align: left;
        }

        .signature-homeroom {
            top: 0;
            right: 0;
        }

        .signature-principal {
            top: 104px;
            left: 34%;
        }

        .signature-space {
            position: relative;
            height: 76px;
        }

        .signature-image {
            max-width: 105px;
            max-height: 66px;
            object-fit: contain;
        }

        .stamp-image {
            position: absolute;
            top: 4px;
            left: 50%;
            width: 62px;
            height: 62px;
            margin-left: -31px;
            object-fit: contain;
            opacity: 0.82;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }

        .page-four .identity {
            margin-bottom: 10px;
        }

        .page-four .section-title {
            margin: 5px 0 3px;
        }

        .page-four .simple-table td {
            height: 21px;
            padding: 2px 4px;
        }

        .page-four .attendance-table {
            margin-top: 2px;
        }

        .page-four .attendance-table td {
            padding: 2px 5px;
        }

        .page-four .note-box {
            min-height: 44px;
            margin-top: 3px;
            padding: 5px;
        }

        .page-four .signatures {
            height: 180px;
            margin-top: 8px;
        }

        .page-four .signature-principal {
            top: 86px;
        }

        .page-four .signature-space {
            height: 48px;
        }

        .page-four .signature-image {
            max-height: 42px;
        }

        .page-four .stamp-image {
            width: 52px;
            height: 52px;
            margin-left: -26px;
        }

    </style>
</head>
<body>
@php
    $identitas = $content['identitas'] ?? [];
    $nilai = collect($content['nilai'] ?? []);
    $mapel = $nilai->where('jenis_baris', 'mapel')->sortBy('urutan')->values();
    $praktikum = $nilai->where('jenis_baris', 'praktikum')->values();
    $groups = ['A' => [], 'B' => [], 'C' => [], 'D' => []];
    $groupTitles = [
        'A' => 'Kelompok A ( Umum )',
        'B' => 'Kelompok B ( Umum )',
        'C' => 'Kelompok C ( Peminatan )',
        'D' => 'Kelompok D ( Lintas Minat )',
    ];
    $explicitGroups = [
        'A' => [
            'pend. agama & budi pekerti',
            'pendidikan agama dan budi pekerti',
            'pendidikan agama',
            'pendidikan pancasila',
            'pendidikan pancasila dan kewarganegaraan',
            'bahasa indonesia',
            'matematika',
            'sejarah',
            'bahasa inggris',
        ],
        'B' => [
            'seni budaya',
            'seni musik',
            'pjok',
            'pend. jasmani, olah raga, dan kesehatan',
            'prakarya dan kewirausahaan',
            'informatika',
        ],
        'C' => ['biologi', 'fisika', 'kimia', 'matematika tingkat lanjut'],
        'D' => ['bahasa mandarin', 'bahasa inggris tingkat lanjut', 'writing'],
    ];

    foreach ($mapel as $row) {
        $name = mb_strtolower(trim((string) ($row['nama_mapel'] ?? '')));
        $legacyGroup = $row['kelompok'] ?? '';
        $group = null;

        foreach ($explicitGroups as $groupCode => $subjects) {
            if (in_array($name, $subjects, true)) {
                $group = $groupCode;
                break;
            }
        }

        $group ??= match ($legacyGroup) {
            'wajib' => 'A',
            'pilihan' => 'C',
            'muatan_lokal' => 'D',
            default => 'A',
        };

        $groups[$group][] = $row;
    }

    $predicateFor = static function ($score, $kktp): string {
        if ($score === null || $score === '') {
            return '-';
        }

        $minimum = is_numeric($kktp) ? (float) $kktp : 75.0;

        return match (true) {
            (float) $score >= $minimum + 18 => 'A',
            (float) $score >= $minimum + 9 => 'B',
            (float) $score >= $minimum => 'C',
            default => 'D',
        };
    };
    $descriptionFor = static function ($score, $kktp): string {
        if ($score === null || $score === '') {
            return '';
        }

        $minimum = is_numeric($kktp) ? (float) $kktp : 75.0;

        return match (true) {
            (float) $score >= $minimum + 18 => 'Menguasai seluruh kompetensi dengan kualitas melebihi yang diharapkan',
            (float) $score >= $minimum + 9 => 'Menguasai seluruh kompetensi pada tingkat kriteria minimum yang dipersyaratkan',
            (float) $score >= $minimum => 'Menguasai sebagian kompetensi, ada satu atau dua kompetensi yang belum dikuasai',
            default => 'Belum menguasai sebagian besar kompetensi dan perlu bimbingan',
        };
    };
    $semesterRaw = (string) ($period->nama_semester ?? 'Ganjil');
    $semesterNumber = str_contains(mb_strtolower($semesterRaw), 'genap') || trim($semesterRaw) === '2' ? '2 ( dua )' : '1 ( satu )';
    $schoolYear = str_replace('/', ' / ', (string) ($period->nama_tahun_ajaran ?? ''));
    $tanggalRapor = $period->tanggal_rapor
        ? \Illuminate\Support\Carbon::parse($period->tanggal_rapor)->locale('id')->translatedFormat('d F Y')
        : now()->locale('id')->translatedFormat('d F Y');
    $legacyPersonality = $content['kepribadian'] ?? [];
    $sikap = $content['sikap'] ?? [
        'spiritual' => ['predikat' => $legacyPersonality['perilaku'] ?? null],
        'sosial' => ['predikat' => $legacyPersonality['kerajinan'] ?? null],
    ];
    $attitudeDescription = static function (string $kind, ?string $predicate): ?string {
        $descriptions = [
            'spiritual' => [
                'A' => 'Menunjukkan sikap spiritual dengan sangat baik dan konsisten.',
                'B' => 'Menunjukkan sikap spiritual dengan baik.',
                'C' => 'Menunjukkan sikap spiritual dengan cukup baik.',
                'D' => 'Perlu bimbingan dalam menunjukkan sikap spiritual.',
            ],
            'sosial' => [
                'A' => 'Menunjukkan sikap sosial dengan sangat baik dan konsisten.',
                'B' => 'Menunjukkan sikap sosial dengan baik.',
                'C' => 'Menunjukkan sikap sosial dengan cukup baik.',
                'D' => 'Perlu bimbingan dalam menunjukkan sikap sosial.',
            ],
        ];

        return $descriptions[$kind][$predicate ?? ''] ?? null;
    };
    $signatureRows = collect($signatures ?? []);
    $sigWali = $signatureRows->first(fn ($item) => stripos($item['title'] ?? '', 'wali') !== false) ?? ($signatures[0] ?? null);
    $sigKepsek = $signatureRows->first(fn ($item) => stripos($item['title'] ?? '', 'kepala') !== false) ?? ($signatures[1] ?? null);
    $namaWali = $sigWali['name'] ?? ($identitas['nama_wali'] ?? '');
    $namaKepsek = $sigKepsek['name'] ?? 'Drs. KUSNO';
    $activityRows = collect($content['ekstrakurikuler'] ?? []);
    $achievementRows = collect($content['prestasi'] ?? []);
    $activityCount = max(5, $activityRows->count());
    $achievementCount = max(3, $achievementRows->count());
@endphp

<section class="page">
    <div class="watermark"><strong>METHODIST - 2</strong><span>AKAL BUDI</span></div>
    @if (! empty($logoData))
        <img class="watermark-logo" src="{{ $logoData }}" alt="">
    @endif
    @if (! empty($logoData))
        <img class="school-logo" src="{{ $logoData }}" alt="Logo sekolah">
    @else
        <div class="fallback-logo"><strong>METHODIST-2</strong><br>AKAL BUDI</div>
    @endif
    <h1 class="report-title">PENCAPAIAN KOMPETENSI PESERTA DIDIK</h1>

    <table class="identity">
        <tr><td class="label">Nama Sekolah</td><td class="colon">:</td><td class="value"><strong>SMA SWASTA METHODIST - 2 MEDAN</strong></td><td class="right-label"></td><td class="colon"></td><td class="right-value"></td></tr>
        <tr><td class="label">Alamat</td><td class="colon">:</td><td class="value">Jalan M. H. Thamrin No. 96 Medan</td><td class="right-label"></td><td class="colon"></td><td class="right-value"></td></tr>
        <tr><td class="label">Nama</td><td class="colon">:</td><td class="value"><strong>{{ mb_strtoupper((string) ($identitas['nama_siswa'] ?? '-')) }}</strong></td><td class="right-label">Semester</td><td class="colon">:</td><td class="right-value">{{ $semesterNumber }}</td></tr>
        <tr><td class="label">Kelas</td><td class="colon">:</td><td class="value">{{ $identitas['nama_kelas'] ?? '-' }}</td><td class="right-label">Fase</td><td class="colon">:</td><td class="right-value">{{ \App\Support\FaseRapor::labelDariKode($identitas['fase'] ?? null) ?? '-' }}</td></tr>
        <tr><td class="label">No. / NIS</td><td class="colon">:</td><td class="value">{{ $identitas['nomor_urut'] ?? '-' }} / {{ $identitas['nis'] ?? '-' }}</td><td></td><td></td><td></td></tr>
        <tr><td class="label">NISN</td><td class="colon">:</td><td class="value">{{ $identitas['nisn'] ?? '-' }}</td><td></td><td></td><td></td></tr>
    </table>

    <h2 class="section-title">A. Sikap</h2>
    @foreach (['spiritual' => 'Sikap Spiritual', 'sosial' => 'Sikap Sosial'] as $kind => $label)
        @php($attitude = $sikap[$kind] ?? [])
        <div class="attitude-title">{{ $loop->iteration }}. {{ $label }} : &nbsp;&nbsp; {{ $attitude['predikat'] ?? '-' }}</div>
        <div class="attitude-box">{{ $attitude['deskripsi'] ?? $attitudeDescription($kind, $attitude['predikat'] ?? null) ?? 'Belum diisi.' }}</div>
    @endforeach

    <svg class="tut-wuri" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 220 230" role="img" aria-label="Tut Wuri Handayani">
        <path d="M110 8 L202 61 L184 174 L110 222 L36 174 L18 61 Z" fill="none" stroke="#222" stroke-width="4"/>
        <path d="M110 15 L194 64 L178 169 L110 213 L42 169 L26 64 Z" fill="none" stroke="#222" stroke-width="1.5"/>
        <text x="110" y="46" text-anchor="middle" font-family="DejaVu Sans" font-size="12" font-weight="bold">TUT WURI HANDAYANI</text>
        <path d="M110 73 C91 83 92 103 110 112 C128 103 129 83 110 73Z M110 114 C92 127 92 146 110 159 C128 146 128 127 110 114Z" fill="none" stroke="#222" stroke-width="3"/>
        <path d="M106 68 L110 54 L114 68 M110 66 L110 183 M108 96 L84 82 M112 96 L136 82 M107 137 L78 125 M113 137 L142 125" fill="none" stroke="#222" stroke-width="3" stroke-linecap="round"/>
        <path d="M82 84 C64 88 55 102 59 119 M138 84 C156 88 165 102 161 119 M77 126 C61 132 55 145 60 158 M143 126 C159 132 165 145 160 158" fill="none" stroke="#222" stroke-width="5" stroke-linecap="round"/>
        <path d="M65 177 Q110 158 155 177 L155 189 Q110 171 65 189Z" fill="none" stroke="#222" stroke-width="3"/>
    </svg>
</section>

<section class="page">
    <div class="watermark"><strong>METHODIST - 2</strong><span>AKAL BUDI</span></div>
    @if (! empty($logoData))
        <img class="watermark-logo" src="{{ $logoData }}" alt="">
    @endif
    @if (! empty($logoData))
        <img class="school-logo" src="{{ $logoData }}" alt="Logo sekolah">
    @else
        <div class="fallback-logo"><strong>METHODIST-2</strong><br>AKAL BUDI</div>
    @endif
    <table class="identity">
        <tr><td class="label">Nama</td><td class="colon">:</td><td class="value">{{ mb_strtoupper((string) ($identitas['nama_siswa'] ?? '-')) }}</td><td class="right-label">Semester</td><td class="colon">:</td><td class="right-value">{{ $semesterNumber }}</td></tr>
        <tr><td class="label">Kelas</td><td class="colon">:</td><td class="value">{{ $identitas['nama_kelas'] ?? '-' }}</td><td class="right-label">Tahun Ajaran</td><td class="colon">:</td><td class="right-value">{{ $schoolYear }}</td></tr>
        <tr><td class="label">No. / NIS</td><td class="colon">:</td><td class="value">{{ $identitas['nomor_urut'] ?? '-' }} / {{ $identitas['nis'] ?? '-' }}</td><td></td><td></td><td></td></tr>
        <tr><td class="label">NISN</td><td class="colon">:</td><td class="value">{{ $identitas['nisn'] ?? '-' }}</td><td></td><td></td><td></td></tr>
    </table>

    <h2 class="section-title">B. Pengetahuan</h2>
    <div class="minimum">Kriteria Ketuntasan Minimal : &nbsp; 75</div>
    <table class="grade-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 6%;">No.</th>
                <th rowspan="2" style="width: 36%;">Mata Pelajaran</th>
                <th colspan="3">P E N G E T A H U A N</th>
            </tr>
            <tr><th style="width: 11%;">Nilai</th><th style="width: 12%;">Predikat</th><th style="width: 35%;">Deskripsi</th></tr>
        </thead>
        <tbody>
            <?php foreach (array_keys($groups) as $groupCode) {
                $rows = $groups[$groupCode]; ?>
                <tr class="group-row"><td colspan="5">{{ $groupTitles[$groupCode] }}</td></tr>
                <?php foreach ($rows as $rowIndex => $row) {
                    $score = $row['nilai_pengetahuan'] ?? null;
                    $kktp = $row['kktp'] ?? 75;
                    $predicate = $row['predikat_pengetahuan'] ?? $row['predikat'] ?? $predicateFor($score, $kktp);
                    ?>
                    <tr>
                        <td class="number">{{ $rowIndex + 1 }}.</td>
                        <td>{{ $row['nama_mapel'] ?? '-' }}</td>
                        <td class="score">{{ $score === null ? '-' : rtrim(rtrim(number_format((float) $score, 2, ',', '.'), '0'), ',') }}</td>
                        <td class="predicate">{{ $predicate }}</td>
                        <td class="description">{{ $row['deskripsi'] ?? $descriptionFor($score, $kktp) }}</td>
                    </tr>
                <?php } ?>
            <?php } ?>
        </tbody>
    </table>
</section>

<section class="page">
    <div class="watermark"><strong>METHODIST - 2</strong><span>AKAL BUDI</span></div>
    @if (! empty($logoData))
        <img class="watermark-logo" src="{{ $logoData }}" alt="">
    @endif
    @if (! empty($logoData))
        <img class="school-logo" src="{{ $logoData }}" alt="Logo sekolah">
    @else
        <div class="fallback-logo"><strong>METHODIST-2</strong><br>AKAL BUDI</div>
    @endif
    <table class="identity">
        <tr><td class="label">Nama</td><td class="colon">:</td><td class="value">{{ mb_strtoupper((string) ($identitas['nama_siswa'] ?? '-')) }}</td><td class="right-label">Semester</td><td class="colon">:</td><td class="right-value">{{ $semesterNumber }}</td></tr>
        <tr><td class="label">Kelas</td><td class="colon">:</td><td class="value">{{ $identitas['nama_kelas'] ?? '-' }}</td><td class="right-label">Tahun Ajaran</td><td class="colon">:</td><td class="right-value">{{ $schoolYear }}</td></tr>
        <tr><td class="label">No. / NIS</td><td class="colon">:</td><td class="value">{{ $identitas['nomor_urut'] ?? '-' }} / {{ $identitas['nis'] ?? '-' }}</td><td></td><td></td><td></td></tr>
        <tr><td class="label">NISN</td><td class="colon">:</td><td class="value">{{ $identitas['nisn'] ?? '-' }}</td><td></td><td></td><td></td></tr>
    </table>

    <h2 class="section-title">C. Keterampilan</h2>
    <div class="minimum">Kriteria Ketuntasan Minimal : &nbsp; 75</div>
    <table class="grade-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 6%;">No.</th>
                <th rowspan="2" style="width: 36%;">Mata Pelajaran</th>
                <th colspan="3">K E T E R A M P I L A N</th>
            </tr>
            <tr><th style="width: 11%;">Nilai</th><th style="width: 12%;">Predikat</th><th style="width: 35%;">Deskripsi</th></tr>
        </thead>
        <tbody>
            <?php foreach (array_keys($groups) as $groupCode) {
                $rows = $groups[$groupCode]; ?>
                <tr class="group-row"><td colspan="5">{{ $groupTitles[$groupCode] }}</td></tr>
                <?php foreach ($rows as $rowIndex => $row) {
                    $kktp = $row['kktp'] ?? 75;
                    $practicalRow = $praktikum->firstWhere('nama_mapel', $row['nama_mapel'] ?? null);
                    $skillComponents = array_filter([
                        $row['nilai_tugas'] ?? null,
                        $practicalRow['nilai_pengetahuan'] ?? null,
                    ], static fn ($value): bool => $value !== null && $value !== '');
                    $skillScore = count($skillComponents) > 0
                        ? round(array_sum(array_map('floatval', $skillComponents)) / count($skillComponents), 2)
                        : null;
                    $skillPredicate = $row['predikat_keterampilan'] ?? $predicateFor($skillScore, $kktp);
                    ?>
                    <tr>
                        <td class="number">{{ $rowIndex + 1 }}.</td>
                        <td>{{ $row['nama_mapel'] ?? '-' }}</td>
                        <td class="score">{{ $skillScore === null ? '-' : rtrim(rtrim(number_format((float) $skillScore, 2, ',', '.'), '0'), ',') }}</td>
                        <td class="predicate">{{ $skillPredicate }}</td>
                        <td class="description">{{ $descriptionFor($skillScore, $kktp) }}</td>
                    </tr>
                <?php } ?>
            <?php } ?>
        </tbody>
    </table>
</section>

<section class="page page-four">
    <div class="watermark"><strong>METHODIST - 2</strong><span>AKAL BUDI</span></div>
    @if (! empty($logoData))
        <img class="watermark-logo" src="{{ $logoData }}" alt="">
    @endif
    @if (! empty($logoData))
        <img class="school-logo" src="{{ $logoData }}" alt="Logo sekolah">
    @else
        <div class="fallback-logo"><strong>METHODIST-2</strong><br>AKAL BUDI</div>
    @endif
    <table class="identity">
        <tr><td class="label">Nama</td><td class="colon">:</td><td class="value">{{ mb_strtoupper((string) ($identitas['nama_siswa'] ?? '-')) }}</td><td class="right-label">Semester</td><td class="colon">:</td><td class="right-value">{{ $semesterNumber }}</td></tr>
        <tr><td class="label">Kelas</td><td class="colon">:</td><td class="value">{{ $identitas['nama_kelas'] ?? '-' }}</td><td class="right-label">Tahun Ajaran</td><td class="colon">:</td><td class="right-value">{{ $schoolYear }}</td></tr>
        <tr><td class="label">No. / NIS</td><td class="colon">:</td><td class="value">{{ $identitas['nomor_urut'] ?? '-' }} / {{ $identitas['nis'] ?? '-' }}</td><td></td><td></td><td></td></tr>
        <tr><td class="label">NISN</td><td class="colon">:</td><td class="value">{{ $identitas['nisn'] ?? '-' }}</td><td></td><td></td><td></td></tr>
    </table>

    <h2 class="section-title">D. Kegiatan Ekstrakurikuler</h2>
    <table class="simple-table">
        <thead><tr><th style="width: 9%;">No.</th><th style="width: 42%;">Kegiatan Ekstrakurikuler</th><th>Keterangan</th></tr></thead>
        <tbody>
            @for ($index = 0; $index < $activityCount; $index++)
                @php($item = $activityRows->get($index, []))
                <tr><td class="number">{{ $index + 1 }}.</td><td>{{ $item['nama'] ?? '' }}</td><td>{{ $item['keterangan'] ?? ($item['nilai'] ?? '') }}</td></tr>
            @endfor
        </tbody>
    </table>

    <h2 class="section-title">E. Prestasi</h2>
    <table class="simple-table">
        <thead><tr><th style="width: 9%;">No.</th><th style="width: 42%;">Jenis Kegiatan</th><th>Keterangan</th></tr></thead>
        <tbody>
            @for ($index = 0; $index < $achievementCount; $index++)
                @php($item = $achievementRows->get($index, []))
                <tr><td class="number">{{ $index + 1 }}.</td><td>{{ $item['jenis'] ?? '' }}</td><td>{{ $item['keterangan'] ?? '' }}</td></tr>
            @endfor
        </tbody>
    </table>

    <h2 class="section-title">F. Ketidakhadiran</h2>
    <table class="attendance-table">
        <tbody>
            @foreach (['sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Tanpa Keterangan'] as $key => $label)
                @php($days = (int) ($content['kehadiran'][$key] ?? 0))
                <tr><td>{{ $label }}</td><td class="score" style="width: 18%;">{{ $days > 0 ? $days : '-' }}</td><td style="width: 20%;">hari</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2 class="section-title">G. Catatan Wali Kelas Mengenai Peserta Didik</h2>
    <div class="note-box">{{ $content['catatan_wali'] ?? '' }}</div>

    <div class="signatures">
        <div class="signature signature-parent">
            <div>Mengetahui</div>
            <div>Orang Tua / Wali,</div>
        </div>
        <div class="signature signature-homeroom">
            <div>Medan, {{ $tanggalRapor }}</div>
            <div>Wali Kelas,</div>
            <div class="signature-space">
                @if ($official && ! empty($sigWali['image']))
                    <img class="signature-image" src="{{ $sigWali['image'] }}" alt="Tanda tangan wali kelas">
                @endif
            </div>
            <div class="signature-name">{{ $namaWali }}</div>
        </div>
        <div class="signature signature-principal">
            <div>Mengetahui</div>
            <div>Kepala Sekolah,</div>
            <div class="signature-space">
                @if ($official && ! empty($stampData))
                    <img class="stamp-image" src="{{ $stampData }}" alt="Stempel sekolah">
                @endif
                @if ($official && ! empty($sigKepsek['image']))
                    <img class="signature-image" src="{{ $sigKepsek['image'] }}" alt="Tanda tangan Kepala Sekolah">
                @endif
            </div>
            <div class="signature-name">{{ $namaKepsek }}</div>
        </div>
    </div>
</section>
</body>
</html>
