<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 portrait;
            margin: 18px 24px 16px 24px;
        }
        body {
            color: #000000;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            margin: 0;
            padding: 0;
        }
        /* Watermark Logo Sekolah Besar di Belakang Tabel hingga Area Tanda Tangan */
        .watermark-logo {
            position: fixed;
            top: 19%;
            left: 50%;
            width: 500px;
            height: 500px;
            margin-left: -250px;
            text-align: center;
            opacity: 0.08;
            z-index: -1;
        }
        .watermark-logo img {
            width: 500px;
            height: 500px;
            object-fit: contain;
        }

        /* Kop Surat: Logo dekat dengan teks & garis bawah pada alamat */
        .kop-wrapper {
            width: 100%;
            text-align: center;
            margin-bottom: 6px;
        }
        .kop-table {
            margin: 0 auto;
            border-collapse: collapse;
        }
        .kop-table td {
            border: 0;
            padding: 0;
            vertical-align: middle;
        }
        .kop-logo {
            padding-right: 10px !important;
            text-align: right;
        }
        .kop-logo img {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }
        .kop-text {
            text-align: center;
            line-height: 1.22;
        }
        .kop-sekolah {
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .kop-alamat {
            font-size: 8.8pt;
            display: inline-block;
            border-bottom: 0.8px solid #000000;
            padding-bottom: 1px;
            margin-bottom: 2px;
        }
        .kop-judul {
            font-size: 9.2pt;
            font-weight: bold;
        }
        .kop-subjudul {
            font-size: 9.2pt;
            font-weight: bold;
        }

        /* Identitas Siswa */
        .identitas-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
            font-size: 8.2pt;
        }
        .identitas-table td {
            border: 0;
            padding: 1.2px 2px;
            vertical-align: top;
        }

        /* Tabel Utama Terpadu */
        .main-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7.8pt;
        }
        .main-table th,
        .main-table td {
            border: 1px solid #000000;
            padding: 2px 3.5px;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .main-table th {
            text-align: center;
            font-weight: bold;
            background-color: transparent;
            line-height: 1.12;
            padding: 2.5px 2px;
        }
        .th-sub {
            font-size: 5.3pt;
            font-weight: bold;
            display: block;
        }
        .group-banner {
            background-color: rgba(217, 217, 217, 0.82);
            font-weight: bold;
            text-align: left;
            padding: 2px 4px !important;
        }
        .group-banner-italic {
            background-color: rgba(217, 217, 217, 0.82);
            font-weight: bold;
            font-style: italic;
            text-align: left;
            padding: 2px 4px !important;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .capaian-cell {
            font-size: 6.7pt;
            line-height: 1.12;
            white-space: nowrap;
        }
        .praktikum-side {
            padding: 0 !important;
            text-align: center;
            vertical-align: middle;
        }
        .inner-clean {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.8pt;
        }
        .inner-clean td {
            border: 0 !important;
            padding: 0 !important;
            vertical-align: middle;
        }
        .catatan-cell {
            height: 24px;
            vertical-align: top !important;
            padding: 2.5px 3.5px !important;
        }
        .catatan-label {
            font-weight: normal;
            font-style: italic;
        }
        .catatan-colon {
            font-weight: normal;
            font-style: normal;
        }

        /* Tanda Tangan Formasi Segitiga Terpusat */
        .ttd-top {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 8.2pt;
        }
        .ttd-top td {
            border: 0;
            padding: 0;
            vertical-align: top;
            text-align: center;
        }
        .ttd-bottom {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            font-size: 8.2pt;
        }
        .ttd-bottom td {
            border: 0;
            padding: 0;
            vertical-align: top;
            text-align: center;
        }
        .ttd-space {
            height: 38px;
            text-align: center;
        }
        .sig-box {
            display: inline-block;
            position: relative;
            height: 36px;
            min-width: 90px;
        }
        .sig-img {
            height: 36px;
            max-width: 120px;
            object-fit: contain;
        }
        .stamp-img {
            position: absolute;
            left: -22px;
            top: -10px;
            height: 54px;
            width: 54px;
            object-fit: contain;
            opacity: 0.85;
        }
        .nama-ttd {
            font-weight: bold;
            text-decoration: underline;
        }
        .garis-ortu {
            display: inline-block;
            width: 135px;
            border-bottom: 1px solid #000000;
            height: 10px;
        }
    </style>
</head>
<body>
    @php
        $identitas = $content['identitas'] ?? [];
        $nilai = collect($content['nilai'] ?? []);

        $wajib = $nilai->where('jenis_baris', 'mapel')->where('kelompok', 'wajib')->sortBy('urutan')->values();
        $pilihan = $nilai->where('jenis_baris', 'mapel')->where('kelompok', 'pilihan')->sortBy('urutan')->values();
        $muatanLokal = $nilai->where('jenis_baris', 'mapel')->where('kelompok', 'muatan_lokal')->sortBy('urutan')->values();
        $praktikum = $nilai->where('jenis_baris', 'praktikum')->sortBy('urutan')->values();

        $formatAngka = static fn ($val, $default = '-'): string => ($val === null || $val === '')
            ? $default
            : rtrim(rtrim(number_format((float) $val, 2, ',', '.'), '0'), ',');

        $semesterRaw = (string) ($period->nama_semester ?? '1');
        $semesterAngka = match (true) {
            stripos($semesterRaw, 'genap') !== false || trim($semesterRaw) === '2' => '2',
            stripos($semesterRaw, 'ganjil') !== false || trim($semesterRaw) === '1' => '1',
            default => trim(str_ireplace('Semester', '', $semesterRaw)) ?: '1',
        };

        $sigCollection = collect($signatures ?? []);
        $sigWali = $sigCollection->first(fn ($s) => stripos($s['title'] ?? '', 'wali') !== false) ?? ($signatures[0] ?? null);
        $sigKepsek = $sigCollection->first(fn ($s) => stripos($s['title'] ?? '', 'kepala') !== false) ?? ($signatures[1] ?? null);

        $namaWali = $sigWali['name'] ?? ($identitas['nama_wali'] ?? 'CALLVINS, S.Kom');
        $namaKepsek = $sigKepsek['name'] ?? 'Drs. KUSNO';
        $tanggalCetak = $period->tanggal_rapor
            ? \Illuminate\Support\Carbon::parse($period->tanggal_rapor)->locale('id')->translatedFormat('d F Y')
            : now()->locale('id')->translatedFormat('d F Y');

        $praktikumSvg = 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="44" viewBox="0 0 13 44">'
            .'<text x="9.5" y="22" font-family="Helvetica, Arial, sans-serif" font-size="6.4" font-weight="bold" fill="#000000" text-anchor="middle" transform="rotate(-90 9.5 22)">PRAKTIKUM</text>'
            .'</svg>'
        );
    @endphp

    @if (!empty($logoData))
        <div class="watermark-logo">
            <img src="{{ $logoData }}" alt="">
        </div>
    @endif

    <!-- KOP SURAT -->
    <div class="kop-wrapper">
        <table class="kop-table">
            <tr>
                @if (!empty($logoData))
                    <td class="kop-logo">
                        <img src="{{ $logoData }}" alt="Logo">
                    </td>
                @endif
                <td class="kop-text">
                    <div class="kop-sekolah">SMA SWASTA METHODIST - 2</div>
                    <div><span class="kop-alamat">JALAN M. H. THAMRIN NO. 96 MEDAN</span></div>
                    <div class="kop-judul">LAPORAN HASIL BELAJAR</div>
                    <div class="kop-subjudul">
                        {{ strtoupper($period->judul_rapor ?? 'PENILAIAN SUMATIF 1') }} TAHUN AJARAN {{ str_replace('/', ' / ', $period->nama_tahun_ajaran ?? '2026 / 2027') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- IDENTITAS SISWA -->
    <table class="identitas-table">
        <tr>
            <td style="width: 18%;">Nama Peserta Didik</td>
            <td style="width: 2%;">:</td>
            <td style="width: 50%;">{{ strtoupper($identitas['nama_siswa'] ?? '-') }}</td>
            <td style="width: 11%;">Kelas</td>
            <td style="width: 2%;">:</td>
            <td style="width: 17%;">{{ $identitas['nama_kelas'] ?? '-' }}</td>
        </tr>
        <tr>
            <td>No. Kelas</td>
            <td>:</td>
            <td>{{ $identitas['nomor_urut'] ?? '-' }}</td>
            <td>Fase</td>
            <td>:</td>
            <td>{{ \App\Support\FaseRapor::labelDariKode($identitas['fase'] ?? null) ?? '-' }}</td>
        </tr>
        <tr>
            <td>NIS / NISN</td>
            <td>:</td>
            <td>{{ $identitas['nis'] ?? '-' }} / {{ $identitas['nisn'] ?? '-' }}</td>
            <td>Semester</td>
            <td>:</td>
            <td>{{ $semesterAngka }}</td>
        </tr>
    </table>

    <!-- TABEL UTAMA -->
    <table class="main-table">
        <thead>
            <tr>
                <th style="width: 3.8%;">No.</th>
                <th style="width: 29.2%;">MATA PELAJARAN</th>
                <th style="width: 5.5%;">KKTP</th>
                <th style="width: 9.5%;">NILAI<span class="th-sub">PENGETAHUAN</span></th>
                <th style="width: 7.5%;">NILAI<span class="th-sub">TUGAS</span></th>
                <th style="width: 44.5%;">CAPAIAN PROSES<br>PEMBELAJARAN</th>
            </tr>
        </thead>
        <tbody>
            <!-- MATA PELAJARAN WAJIB -->
            <tr>
                <td colspan="6" class="group-banner">MATA PELAJARAN WAJIB</td>
            </tr>
            @foreach ($wajib as $baris)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}.</td>
                    <td class="text-left">{{ $baris['nama_mapel'] ?? '-' }}</td>
                    <td class="text-center">{{ $formatAngka($baris['kktp'] ?? 75, '75') }}</td>
                    <td class="text-center">{{ $formatAngka($baris['nilai_pengetahuan'] ?? null) }}</td>
                    <td class="text-center">{{ $formatAngka($baris['nilai_tugas'] ?? null) }}</td>
                    <td class="capaian-cell">{{ $baris['deskripsi'] ?? '' }}</td>
                </tr>
            @endforeach

            <!-- MATA PELAJARAN PILIHAN -->
            <tr>
                <td colspan="6" class="group-banner">MATA PELAJARAN PILIHAN</td>
            </tr>
            @foreach ($pilihan as $baris)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}.</td>
                    <td class="text-left">{{ $baris['nama_mapel'] ?? '-' }}</td>
                    <td class="text-center">{{ $formatAngka($baris['kktp'] ?? 75, '75') }}</td>
                    <td class="text-center">{{ $formatAngka($baris['nilai_pengetahuan'] ?? null) }}</td>
                    <td class="text-center">{{ $formatAngka($baris['nilai_tugas'] ?? null) }}</td>
                    <td class="capaian-cell">{{ $baris['deskripsi'] ?? '' }}</td>
                </tr>
            @endforeach

            <!-- Muatan Lokal -->
            <tr>
                <td colspan="6" class="group-banner">Muatan Lokal</td>
            </tr>
            @foreach ($muatanLokal as $baris)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}.</td>
                    <td class="text-left">{{ $baris['nama_mapel'] ?? '-' }}</td>
                    <td class="text-center">{{ $formatAngka($baris['kktp'] ?? 75, '75') }}</td>
                    <td class="text-center">{{ $formatAngka($baris['nilai_pengetahuan'] ?? null) }}</td>
                    <td class="text-center">{{ $formatAngka($baris['nilai_tugas'] ?? null) }}</td>
                    <td class="capaian-cell">{{ $baris['deskripsi'] ?? '' }}</td>
                </tr>
            @endforeach

            <!-- PRAKTIKUM -->
            @if ($praktikum->isNotEmpty())
                @foreach ($praktikum as $baris)
                    <tr>
                        @if ($loop->first)
                            <td rowspan="{{ $praktikum->count() }}" class="praktikum-side">
                                <img src="{{ $praktikumSvg }}" alt="PRAKTIKUM" style="width: 13px; height: 44px; display: block; margin: 0 auto;">
                            </td>
                        @endif
                        <td class="text-left">{{ $loop->iteration }}. {{ str_replace(' (Praktikum)', '', $baris['nama_mapel'] ?? '-') }}</td>
                        <td class="text-center">{{ $formatAngka($baris['kktp'] ?? 75, '75') }}</td>
                        <td class="text-center">{{ $formatAngka($baris['nilai_pengetahuan'] ?? null) }}</td>
                        @if ($loop->first)
                            <td colspan="2" rowspan="{{ $praktikum->count() }}"></td>
                        @endif
                    </tr>
                @endforeach
            @endif

            <!-- KEPRIBADIAN & KETIDAKHADIRAN (Bold & Italic) -->
            <tr>
                <td colspan="2" class="group-banner-italic">KEPRIBADIAN</td>
                <td colspan="4" class="group-banner-italic">KETIDAKHADIRAN</td>
            </tr>
            @php
                $kepribadianRows = [
                    ['a.', 'Perilaku', $content['kepribadian']['perilaku'] ?? '-', 'a.', 'Sakit', (int) ($content['kehadiran']['sakit'] ?? 0)],
                    ['b.', 'Kerajinan', $content['kepribadian']['kerajinan'] ?? '-', 'b.', 'Izin', (int) ($content['kehadiran']['izin'] ?? 0)],
                    ['c.', 'Kerapian', $content['kepribadian']['kerapian'] ?? '-', 'c.', 'Alpa', (int) ($content['kehadiran']['alpa'] ?? 0)],
                    ['d.', 'Kebersihan', $content['kepribadian']['kebersihan'] ?? '-', 'd.', 'Terlambat', (int) ($content['kehadiran']['terlambat'] ?? 0)],
                ];
            @endphp
            @foreach ($kepribadianRows as [$noK, $lblK, $valK, $noH, $lblH, $valH])
                <tr>
                    <td colspan="2">
                        <table class="inner-clean">
                            <tr>
                                <td style="width: 10%;">{{ $noK }}</td>
                                <td style="width: 50%;">{{ $lblK }}</td>
                                <td style="width: 6%;">:</td>
                                <td style="width: 34%;">{{ $valK }}</td>
                            </tr>
                        </table>
                    </td>
                    <td colspan="4">
                        <table class="inner-clean">
                            <tr>
                                <td style="width: 5%;">{{ $noH }}</td>
                                <td style="width: 22%;">{{ $lblH }}</td>
                                <td style="width: 4%;">:</td>
                                <td style="width: 8%; text-align: center;">{{ $valH > 0 ? $valH : '-' }}</td>
                                <td style="width: 61%;">hari</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            @endforeach

            <!-- CATATAN WALI KELAS (Teks italic tidak bold, tanda : tegak normal & sejajar persis dengan Kepribadian) -->
            <tr>
                <td colspan="6" class="catatan-cell">
                    <table class="inner-clean">
                        <tr>
                            <td style="width: 19.4%;" class="catatan-label">CATATAN WALI KELAS</td>
                            <td style="width: 2%;" class="catatan-colon">:</td>
                            <td style="width: 78.6%;">{{ $content['catatan_wali'] ?? '' }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- TANDA TANGAN SEGITIGA TERPUSAT -->
    <table class="ttd-top">
        <tr>
            <td style="width: 34%;">
                <div>Mengetahui</div>
                <div>Orang Tua / Wali,</div>
                <div class="ttd-space"></div>
                <div><span class="garis-ortu">&nbsp;</span></div>
            </td>
            <td style="width: 32%;"></td>
            <td style="width: 34%;">
                <div>{{ $identitasSekolah['kota'] ?? 'Medan' }}, {{ $tanggalCetak }}</div>
                <div>Wali Kelas,</div>
                <div class="ttd-space">
                    <div class="sig-box">
                        @if ($official && !empty($sigWali['image']))
                            <img class="sig-img" src="{{ $sigWali['image'] }}" alt="TTD Wali Kelas">
                        @endif
                    </div>
                </div>
                <div class="nama-ttd">{{ $namaWali }}</div>
            </td>
        </tr>
    </table>

    <table class="ttd-bottom">
        <tr>
            <td style="width: 33%;"></td>
            <td style="width: 34%;">
                <div>Mengetahui</div>
                <div>Kepala Sekolah,</div>
                <div class="ttd-space">
                    <div class="sig-box">
                        @if ($official && !empty($stampData))
                            <img class="stamp-img" src="{{ $stampData }}" alt="Stempel">
                        @endif
                        @if ($official && !empty($sigKepsek['image']))
                            <img class="sig-img" src="{{ $sigKepsek['image'] }}" alt="TTD Kepala Sekolah">
                        @endif
                    </div>
                </div>
                <div class="nama-ttd">{{ $namaKepsek }}</div>
            </td>
            <td style="width: 33%;"></td>
        </tr>
    </table>
</body>
</html>