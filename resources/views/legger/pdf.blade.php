<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 12mm; }
        body { color: #143354; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        h1 { font-size: 18px; margin: 0 0 2mm; }
        h2 { font-size: 13px; margin: 7mm 0 2mm; }
        p { margin: 0 0 2mm; color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 5px; border: 1px solid #cbd5e1; text-align: left; }
        th { background: #eaf1f7; }
        .subject + .subject { page-break-before: always; }
    </style>
</head>
<body>
    <h1>Legger Penilaian · {{ $kelas }}</h1>
    <p>{{ $periode }} · {{ $semester }} {{ $tahun_ajaran }}</p>
    <p>Data nilai per siswa dan mata pelajaran. Dokumen ini tidak memuat rata-rata atau peringkat.</p>
    @foreach ($subjects as $subject)
        <section class="subject">
            <h2>{{ $subject['nama'] }}</h2>
            <table>
                <thead><tr><th>Nama siswa</th><th>NIS</th><th>Pengetahuan</th><th>Tugas</th><th>Praktikum</th></tr></thead>
                <tbody>
                @foreach ($students as $student)
                    @php($score = $student['nilai'][$subject['id']] ?? [])
                    <tr>
                        <td>{{ $student['nama'] }}</td><td>{{ $student['nis'] }}</td>
                        <td>{{ $score['pengetahuan'] ?? '—' }}</td>
                        <td>{{ $score['tugas'] ?? '—' }}</td>
                        <td>{{ $score['praktikum'] ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @endforeach
</body>
</html>
