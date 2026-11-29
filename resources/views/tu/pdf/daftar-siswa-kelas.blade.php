<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Siswa {{ $kelas->nama_kelas }} - {{ $sem->nama_semester }} {{ $sem->nama_tahun_ajaran }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm 14mm; }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9pt;
            color: #0f172a;
            line-height: 1.3;
        }

        table { border-collapse: collapse; }

        /* Kop surat 3 kolom: kiri (logo) - tengah (teks) - kanan (penyeimbang)
           supaya teks berada tepat di tengah halaman A4 landscape. */
        .kop { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .kop td.logo { width: 14%; text-align: left; vertical-align: middle; }
        .kop td.logo img { width: 64px; height: auto; max-height: 21mm; }
        .kop td.teks { width: 72%; text-align: center; vertical-align: middle; }
        .kop td.penyeimbang { width: 14%; }

        .yayasan { font-size: 9.5pt; color: #334155; letter-spacing: 0.5px; }
        .nama-sekolah { font-size: 16pt; font-weight: bold; color: #0f172a; margin: 2pt 0 1pt; letter-spacing: .2pt; }
        .kontak { font-size: 9pt; }
        .akreditasi { font-size: 8.5pt; color: #475569; margin-top: 1pt; }

        .garis-ganda {
            height: 2.5pt;
            border-top: 2pt solid #0f172a;
            border-bottom: .6pt solid #0f172a;
            margin: 6pt 0 9pt;
        }

        h1 {
            margin: 0 0 7pt;
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: .2pt;
        }

        .meta { width: 100%; table-layout: fixed; margin-bottom: 5pt; font-size: 8pt; }
        .meta td { border: .4pt solid #cbd5e1; padding: 1.5pt 3pt; vertical-align: middle; }
        .meta td.lbl { background: #f8fafc; color: #334155; font-weight: bold; }
        .meta td.nilai { font-weight: 600; }

        table.data { width: 100%; font-size: 8.5pt; line-height: 1.05; }
        table.data th {
            background: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            font-size: 7pt;
            line-height: 1.15;
            padding: 2.5pt 1.2pt;
            border: .4pt solid #cbd5e1;
        }
        table.data td {
            padding: 1.4pt 1.2pt;
            border: .4pt solid #cbd5e1;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        /* DomPDF mengabaikan <colgroup>: lebar kolom harus ditaruh di sel. */
        table.data .c-no { width: 7mm; }
        table.data .c-nis { width: 17mm; }
        table.data .c-nisn { width: 20mm; }
        table.data .c-nik { width: 29mm; }
        table.data .c-nama { width: 34mm; }
        table.data .c-lp { width: 6.5mm; }
        table.data .c-ttl { width: 26mm; }
        table.data .c-agama { width: 12mm; }
        table.data .c-alamat { width: 39mm; }
        table.data .c-ortu { width: 31mm; }
        table.data .c-hp { width: 22mm; }
        table.data .c-pip { width: 9.5mm; }

        /* Seluruh header dan isi tabel rata tengah tanpa terkecuali. */
        table.data th,
        table.data td { text-align: center; vertical-align: middle; }
        table.data th.nowrap,
        table.data td.nowrap { white-space: nowrap; }
        table.data tr.genap td { background: #f8fafc; }
        table.data td.kecil { font-size: 7pt; line-height: 1.05; }
        table.data tr.kosong td { text-align: center; padding: 10pt; color: #475569; }

        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }

        /* Blok tanda tangan tidak boleh terpotong antarhalaman. */
        .ttd-wrapper { width: 100%; margin-top: 7pt; page-break-inside: avoid; }
        .ttd-wrapper td { text-align: right; vertical-align: top; }
        .ttd { width: 126mm; table-layout: fixed; font-size: 8pt; page-break-inside: avoid; }
        .ttd tr { page-break-inside: avoid; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; padding: 0 4pt; }
        .ttd .ruang { padding-top: 70px; vertical-align: top; }
        .ttd .garis-ttd { display: inline-block; width: 38mm; border-bottom: .5pt solid #94a3b8; }

        .catatan {
            margin-top: 5pt;
            font-size: 6.8pt;
            color: #64748b;
            text-align: left;
        }
    </style>
</head>
<body>

    <table class="kop">
        <colgroup>
            <col style="width: 14%;">
            <col style="width: 72%;">
            <col style="width: 14%;">
        </colgroup>
        <tr>
            <td class="logo">
                @if ($logo)
                    <img src="{!! $logo !!}" alt="Logo SMAS Methodist 2 Medan">
                @endif
            </td>
            <td class="teks">
                <div class="yayasan">YAYASAN PENDIDIKAN KRISTEN METHODIST THAMRIN</div>
                <div class="nama-sekolah">SMAS METHODIST 2 MEDAN</div>
                <div class="kontak">Jl. M.H. Thamrin No. 96, Medan &middot; Sumatera Utara</div>
                <div class="akreditasi">
                    Akreditasi {{ $sekolah['akreditasi'] ?? 'A' }} &middot; NPSN {{ $sekolah['npsn'] ?? '10210903' }}
                </div>
            </td>
            <td class="penyeimbang">&nbsp;</td>
        </tr>
    </table>
    <div class="garis-ganda"></div>

    <h1>DAFTAR DATA INDUK &amp; PERIODIK PESERTA DIDIK</h1>

    <table class="meta">
        <colgroup>
            <col style="width: 25mm;">
            <col style="width: 105mm;">
            <col style="width: 28mm;">
            <col style="width: 111mm;">
        </colgroup>
        <tr>
            <td class="lbl">Kelas / Rombel</td>
            <td class="nilai">{{ $kelas->nama_kelas }}</td>
            <td class="lbl">Tahun Ajaran &amp; Semester</td>
            <td class="nilai">{{ $sem->nama_tahun_ajaran }} - {{ $sem->nama_semester }}</td>
        </tr>
        <tr>
            <td class="lbl">Tingkat / Jurusan</td>
            <td>
                {{ $kelas->nama_tingkat ?: '-' }} /
                {{ $kelas->kode_jurusan ?: '-' }}{{ $kelas->nama_jurusan && $kelas->nama_jurusan !== $kelas->kode_jurusan ? ' - '.$kelas->nama_jurusan : '' }}
            </td>
            <td class="lbl">Wali Kelas</td>
            <td>{{ $wali ?: '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Jumlah Peserta Didik</td>
            <td class="nilai">{{ count($siswa) }} siswa</td>
            <td class="lbl">Dicetak pada</td>
            <td>{{ $tanggalCetak }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th class="c-no nowrap">No.</th>
                <th class="c-nis nowrap">NIS</th>
                <th class="c-nisn nowrap">NISN</th>
                <th class="c-nik nowrap">NIK</th>
                <th class="c-nama">Nama Lengkap</th>
                <th class="c-lp nowrap">L/P</th>
                <th class="c-ttl">Tempat, Tanggal Lahir</th>
                <th class="c-agama nowrap">Agama</th>
                <th class="c-alamat">Alamat Domisili</th>
                <th class="c-ortu">Nama Orang Tua / Wali</th>
                <th class="c-hp nowrap">No. HP / WA</th>
                <th class="c-pip nowrap">Status<br>PIP</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($siswa as $s)
                <tr class="{{ $loop->even ? 'genap' : '' }}">
                    <td class="c-no nowrap">{{ $s['no'] }}</td>
                    <td class="c-nis nowrap">{{ $s['nis'] }}</td>
                    <td class="c-nisn nowrap">{{ $s['nisn'] }}</td>
                    <td class="c-nik kecil nowrap">{{ $s['nik'] }}</td>
                    <td class="c-nama">{{ $s['nama'] }}</td>
                    <td class="c-lp nowrap">{{ $s['jenis_kelamin'] }}</td>
                    <td class="c-ttl kecil">{{ $s['ttl'] }}</td>
                    <td class="c-agama nowrap">{{ $s['agama'] }}</td>
                    <td class="c-alamat kecil">{{ $s['alamat'] }}</td>
                    <td class="c-ortu kecil">{{ $s['orang_tua'] }}</td>
                    <td class="c-hp kecil nowrap">{{ $s['hp'] }}</td>
                    <td class="c-pip nowrap">{{ $s['pip'] }}</td>
                </tr>
            @empty
                <tr class="kosong">
                    <td colspan="12">Belum ada siswa aktif pada kelas dan semester ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd-wrapper">
        <tr>
            <td>
                <table class="ttd">
                    <tr>
                        <td>Mengetahui,<br>Kepala Sekolah</td>
                        <td>Medan, {{ $tanggalCetak }}<br>Tata Usaha / Wali Kelas</td>
                    </tr>
                    <tr>
                        <td class="ruang"><span class="garis-ttd">&nbsp;</span></td>
                        <td class="ruang"><span class="garis-ttd">&nbsp;</span></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="catatan">
        Rekap ini dipakai untuk pemutakhiran data induk dan periodik peserta didik pada Dapodik semester berjalan.
        Data ditarik dari SIAKAD {{ $sekolah['nama'] ?? 'SMAS Methodist 2 Medan' }} pada {{ $tanggalCetak }}.
    </div>

</body>
</html>
