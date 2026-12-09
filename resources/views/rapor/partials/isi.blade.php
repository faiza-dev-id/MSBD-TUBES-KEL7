@php
    $nilai = collect($content['nilai'] ?? []);
    $kelompok = [
        'wajib' => 'MATA PELAJARAN WAJIB',
        'pilihan' => 'MATA PELAJARAN PILIHAN',
        'muatan_lokal' => 'MUATAN LOKAL',
    ];
    $formatNilai = static fn ($value): string => $value === null || $value === ''
        ? '-'
        : rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
    $identitas = $content['identitas'] ?? [];
    $templatLengkap = ($period->templat ?? 'ringkas') === 'lengkap';
@endphp

<div class="report-content text-sm">
    <header class="mb-5 text-center">
        <h1 class="report-main-title text-xl font-bold tracking-wide">LAPORAN HASIL BELAJAR</h1>
        <p class="report-period-title mt-1 font-semibold">
            {{ $period->judul_rapor }} TAHUN AJARAN {{ $period->nama_tahun_ajaran }}
        </p>
    </header>

    <div class="overflow-x-auto">
        <table class="report-identity-table w-full border-collapse">
            <tbody>
                <tr>
                    <th class="p-1 text-left">Nama Peserta Didik</th>
                    <td class="p-1">{{ $identitas['nama_siswa'] ?? '-' }}</td>
                    <th class="p-1 text-left">Kelas</th>
                    <td class="p-1">{{ $identitas['nama_kelas'] ?? '-' }}</td>
                </tr>
                <tr>
                    <th class="p-1 text-left">No. Kelas</th>
                    <td class="p-1">{{ $identitas['nomor_urut'] ?? '-' }}</td>
                    <th class="p-1 text-left">Fase</th>
                    <td class="p-1">{{ \App\Support\FaseRapor::labelDariKode($identitas['fase'] ?? null) ?? '-' }}</td>
                </tr>
                <tr>
                    <th class="p-1 text-left">NIS / NISN</th>
                    <td class="p-1">{{ $identitas['nis'] ?? '-' }} / {{ $identitas['nisn'] ?? '-' }}</td>
                    <th class="p-1 text-left">Semester</th>
                    <td class="p-1">{{ $period->nama_semester }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="report-academic">
        @foreach ($kelompok as $kodeKelompok => $judulKelompok)
            @php($barisMapel = $nilai->where('jenis_baris', 'mapel')->where('kelompok', $kodeKelompok)->sortBy('urutan'))
            @if ($barisMapel->isNotEmpty())
                <section class="report-section mt-5">
                    <h2 class="report-section-title mb-2 font-bold">{{ $judulKelompok }}</h2>
                    <div class="overflow-x-auto">
                        <table class="report-table w-full min-w-[780px] border-collapse">
                            <thead>
                                <tr>
                                    <th class="border border-line bg-paper p-2">No.</th>
                                    <th class="border border-line bg-paper p-2">Mata Pelajaran</th>
                                    <th class="border border-line bg-paper p-2">KKTP</th>
                                    <th class="border border-line bg-paper p-2">Nilai Pengetahuan</th>
                                    <th class="border border-line bg-paper p-2">Nilai Tugas</th>
                                    <th class="border border-line bg-paper p-2">Capaian Proses Pembelajaran</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($barisMapel as $baris)
                                    <tr>
                                        <td class="report-number border border-line p-2">{{ $loop->iteration }}</td>
                                        <td class="border border-line p-2">{{ $baris['nama_mapel'] ?? '-' }}</td>
                                        <td class="report-number border border-line p-2">{{ $formatNilai($baris['kktp'] ?? null) }}</td>
                                        <td class="report-number border border-line p-2">{{ $formatNilai($baris['nilai_pengetahuan'] ?? null) }}</td>
                                        <td class="report-number border border-line p-2">{{ $formatNilai($baris['nilai_tugas'] ?? null) }}</td>
                                        <td class="border border-line p-2">{{ $baris['deskripsi'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif
        @endforeach

        @php($barisPraktikum = $nilai->where('jenis_baris', 'praktikum')->sortBy('urutan'))
        @if ($barisPraktikum->isNotEmpty())
            <section class="report-section mt-5">
                <h2 class="report-section-title mb-2 font-bold">PRAKTIKUM</h2>
                <div class="overflow-x-auto">
                    <table class="report-table report-practicum-table w-full border-collapse">
                        <thead>
                            <tr>
                                <th class="border border-line bg-paper p-2">No.</th>
                                <th class="border border-line bg-paper p-2">Mata Pelajaran</th>
                                <th class="border border-line bg-paper p-2">Nilai Pengetahuan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($barisPraktikum as $baris)
                                <tr>
                                    <td class="report-number border border-line p-2">{{ $loop->iteration }}</td>
                                    <td class="border border-line p-2">{{ $baris['nama_mapel'] ?? '-' }}</td>
                                    <td class="report-number border border-line p-2">{{ $formatNilai($baris['nilai_pengetahuan'] ?? null) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    @if ($pageBreakAfterAcademic ?? false)
        <div class="report-page-break"></div>
    @endif

    @if ($templatLengkap && ! empty($content['sikap']))
        <section class="report-section mt-5">
            <h2 class="report-section-title mb-2 font-bold">A. SIKAP</h2>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach (['spiritual' => 'Sikap Spiritual', 'sosial' => 'Sikap Sosial'] as $kind => $label)
                    @php($attitude = $content['sikap'][$kind] ?? [])
                    <div class="rounded-lg border border-line p-3">
                        <h3 class="font-semibold">{{ $label }} · {{ $attitude['predikat'] ?? '-' }}</h3>
                        <p class="mt-2 whitespace-pre-line">{{ $attitude['deskripsi'] ?? 'Belum diisi.' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="report-summary-grid mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <section class="report-summary">
            <h2 class="report-section-title mb-2 font-bold">KEPRIBADIAN</h2>
            <table class="report-table w-full border-collapse">
                <tbody>
                    <tr><th class="border border-line bg-paper p-2">Perilaku</th><td class="border border-line p-2">{{ $content['kepribadian']['perilaku'] ?? '-' }}</td></tr>
                    <tr><th class="border border-line bg-paper p-2">Kerajinan</th><td class="border border-line p-2">{{ $content['kepribadian']['kerajinan'] ?? '-' }}</td></tr>
                    <tr><th class="border border-line bg-paper p-2">Kerapian</th><td class="border border-line p-2">{{ $content['kepribadian']['kerapian'] ?? '-' }}</td></tr>
                    <tr><th class="border border-line bg-paper p-2">Kebersihan</th><td class="border border-line p-2">{{ $content['kepribadian']['kebersihan'] ?? '-' }}</td></tr>
                </tbody>
            </table>
        </section>
        <section class="report-summary">
            <h2 class="report-section-title mb-2 font-bold">KETIDAKHADIRAN</h2>
            <table class="report-table w-full border-collapse">
                <tbody>
                    @foreach (['sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpa', 'terlambat' => 'Terlambat'] as $kode => $label)
                        @php($jumlah = (int) ($content['kehadiran'][$kode] ?? 0))
                        <tr>
                            <th class="border border-line bg-paper p-2">{{ $label }}</th>
                            <td class="border border-line p-2">{{ $jumlah > 0 ? $jumlah.' hari' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>

    @if ($templatLengkap && ! empty($content['ekstrakurikuler']))
        <section class="report-section mt-5">
            <h2 class="report-section-title mb-2 font-bold">EKSTRAKURIKULER</h2>
            <table class="report-table w-full border-collapse">
                <thead><tr><th class="border border-line bg-paper p-2">Kegiatan</th><th class="border border-line bg-paper p-2">Nilai</th><th class="border border-line bg-paper p-2">Keterangan</th></tr></thead>
                <tbody>
                    @foreach ($content['ekstrakurikuler'] as $item)
                        <tr>
                            <td class="border border-line p-2">{{ $item['nama'] ?? '-' }}</td>
                            <td class="border border-line p-2">{{ $item['nilai'] ?? '-' }}</td>
                            <td class="border border-line p-2">{{ $item['keterangan'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    @if ($templatLengkap && ! empty($content['prestasi']))
        <section class="report-section mt-5">
            <h2 class="report-section-title mb-2 font-bold">PRESTASI</h2>
            <table class="report-table w-full border-collapse">
                <thead><tr><th class="border border-line bg-paper p-2">Kegiatan</th><th class="border border-line bg-paper p-2">Keterangan</th></tr></thead>
                <tbody>
                    @foreach ($content['prestasi'] as $item)
                        <tr>
                            <td class="border border-line p-2">{{ $item['jenis'] ?? '-' }}</td>
                            <td class="border border-line p-2">{{ $item['keterangan'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    <section class="report-section mt-5">
        <h2 class="report-section-title mb-2 font-bold">CATATAN WALI KELAS</h2>
        <div class="report-note min-h-12 whitespace-pre-line border border-line p-3">{{ $content['catatan_wali'] ?? '' }}</div>
    </section>
</div>
