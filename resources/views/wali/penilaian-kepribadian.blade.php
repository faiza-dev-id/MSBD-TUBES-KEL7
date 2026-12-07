@extends('layouts.app')
@section('title', 'Kepribadian Siswa')
@section('heading', 'Kepribadian Siswa')
@section('sub', 'Isi penilaian per periode untuk siswa di kelas perwalian.')
@section('content')
@if (session('success'))
    <div class="mb-4 rounded-lg bg-leaf/10 p-3 text-sm text-leaf">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-lg bg-bad/10 p-3 text-sm text-bad">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (! $class)
    <div class="card"><p class="text-sm text-mute">Belum ada kelas perwalian pada semester aktif.</p></div>
@elseif (! $period)
    <div class="card"><p class="text-sm text-mute">Periode penilaian belum tersedia untuk kelas ini.</p></div>
@else
    <form method="GET" action="{{ route('wali.penilaian-kepribadian') }}" class="card mb-5 flex flex-wrap items-end gap-3">
        <label class="min-w-52 text-sm">
            <span class="mb-1 block text-mute">Kelas</span>
            <select class="input" name="id_kelas" required>
                @foreach ($classes as $item)
                    <option value="{{ $item->id_kelas }}" @selected((int) $class->id_kelas === (int) $item->id_kelas)>{{ $item->nama_kelas }}</option>
                @endforeach
            </select>
        </label>
        <label class="min-w-52 text-sm">
            <span class="mb-1 block text-mute">Periode</span>
            <select class="input" name="id_periode_penilaian" required>
                @foreach ($periods as $item)
                    <option value="{{ $item->id_periode_penilaian }}" @selected((int) $period->id_periode_penilaian === (int) $item->id_periode_penilaian)>
                        {{ $item->label }} · {{ ucfirst(str_replace('_', ' ', $item->status)) }}
                    </option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-primary" type="submit">Tampilkan</button>
    </form>

    <div class="mb-5 grid gap-4 lg:grid-cols-2">
        <section class="card">
            <h2 class="sec-title">Impor Kepribadian</h2>
            <p class="mb-3 text-sm text-mute">Unduh templat berisi siswa kelas ini, isi empat nilai A–D, lalu pratinjau sebelum menerapkan. Sikap spiritual dan sosial diisi langsung di tabel khusus UTS/UAS.</p>
            <a class="btn btn-secondary mb-4" href="{{ route('wali.penilaian-impor.kepribadian.template', ['id_kelas' => $class->id_kelas, 'id_periode_penilaian' => $period->id_periode_penilaian]) }}">Unduh Templat</a>
            <form method="POST" action="{{ route('wali.penilaian-impor.kepribadian.upload') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="hidden" name="id_kelas" value="{{ $class->id_kelas }}">
                <input type="hidden" name="id_periode_penilaian" value="{{ $period->id_periode_penilaian }}">
                <x-file-dropzone label="File penilaian kepribadian CSV atau XLSX" hint="Unduh templat sebelum mengimpor." name="file" accept=".csv,.xlsx" required data-nama="File penilaian kepribadian" />
                <button class="btn btn-primary" type="submit">Pratinjau Impor</button>
            </form>
        </section>
        <section class="card">
            <h2 class="sec-title">Impor Nilai Ekstrakurikuler Kelas</h2>
            <p class="mb-3 text-sm text-mute">Baris siswa di luar kelas perwalian akan dilewati dan dilaporkan pada pratinjau.</p>
            <a class="btn btn-secondary mb-4" href="{{ route('wali.penilaian-impor.ekskul.template', ['id_kelas' => $class->id_kelas, 'id_semester' => $class->id_semester]) }}">Unduh Templat</a>
            <form method="POST" action="{{ route('wali.penilaian-impor.ekskul.upload') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="hidden" name="id_kelas" value="{{ $class->id_kelas }}">
                <input type="hidden" name="id_semester" value="{{ $class->id_semester }}">
                <x-file-dropzone label="File nilai ekstrakurikuler CSV atau XLSX" hint="Unduh templat sebelum mengimpor." name="file" accept=".csv,.xlsx" required data-nama="File nilai ekstrakurikuler" />
                <button class="btn btn-primary" type="submit">Pratinjau Impor</button>
            </form>
        </section>
    </div>

    @if (count($periods) > 1)
        <form method="POST" action="{{ route('wali.penilaian-kepribadian.salin') }}" class="card mb-5 flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="id_kelas" value="{{ $class->id_kelas }}">
            <label class="min-w-52 text-sm">
                <span class="mb-1 block text-mute">Salin dari</span>
                <select class="input" name="id_periode_sumber" required>
                    @foreach ($periods as $item)
                        @if ($item->id_periode_penilaian !== $period->id_periode_penilaian)
                            <option value="{{ $item->id_periode_penilaian }}">{{ $item->label }}</option>
                        @endif
                    @endforeach
                </select>
            </label>
            <input type="hidden" name="id_periode_tujuan" value="{{ $period->id_periode_penilaian }}">
            <button class="btn btn-secondary" type="submit" @disabled(! $periodOpen)>Salin Nilai Sebelumnya</button>
            <span class="text-xs text-mute">Nilai pada periode tujuan yang sudah ada tidak ditimpa.</span>
        </form>
    @endif

    <form method="POST" action="{{ route('wali.penilaian-kepribadian.simpan') }}" class="card">
        @csrf
        <input type="hidden" name="id_kelas" value="{{ $class->id_kelas }}">
        <input type="hidden" name="id_periode_penilaian" value="{{ $period->id_periode_penilaian }}">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="sec-title !mb-1">{{ $class->nama_kelas }} · {{ $period->label }}</h2>
                <p class="text-sm text-mute">Skala A–D mengikuti asumsi spesifikasi dan menunggu konfirmasi sekolah.</p>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $periodOpen ? 'bg-leaf/10 text-leaf' : 'bg-sun/15 text-sun-dark' }}">
                {{ $periodOpen ? 'Periode dibuka' : 'Periode ditutup' }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full {{ $period->templat === 'lengkap' ? 'min-w-[1800px]' : 'min-w-[880px]' }} text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-mute">
                        <th class="py-2 pr-3">Siswa</th>
                        @foreach (['perilaku' => 'Perilaku', 'kerajinan' => 'Kerajinan', 'kerapian' => 'Kerapian', 'kebersihan' => 'Kebersihan'] as $field => $label)
                            <th class="py-2 pr-3">{{ $label }}</th>
                        @endforeach
                        @if ($period->templat === 'lengkap')
                            <th class="py-2 pr-3">Predikat Sikap Spiritual</th>
                            <th class="py-2 pr-3">Deskripsi Sikap Spiritual</th>
                            <th class="py-2 pr-3">Predikat Sikap Sosial</th>
                            <th class="py-2 pr-3">Deskripsi Sikap Sosial</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr class="border-b border-line last:border-0">
                            <td class="py-3 pr-3">
                                <b class="block">{{ $student->nama_lengkap }}</b>
                                <span class="text-xs text-mute">{{ $student->nisn ?: $student->nis ?: '-' }}</span>
                            </td>
                            @foreach (['perilaku', 'kerajinan', 'kerapian', 'kebersihan'] as $field)
                                <td class="py-3 pr-3">
                                    <select class="input w-24" name="nilai[{{ $student->id_keanggotaan }}][{{ $field }}]" @disabled(! $periodOpen)>
                                        <option value="">-</option>
                                        @foreach (['A', 'B', 'C', 'D'] as $grade)
                                            <option value="{{ $grade }}" @selected(old('nilai.'.$student->id_keanggotaan.'.'.$field, $student->{$field} ?? 'A') === $grade)>{{ $grade }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            @endforeach
                            @if ($period->templat === 'lengkap')
                                @foreach (['predikat_sikap_spiritual', 'deskripsi_sikap_spiritual', 'predikat_sikap_sosial', 'deskripsi_sikap_sosial'] as $field)
                                    <td class="py-3 pr-3">
                                        @if (str_starts_with($field, 'predikat_'))
                                            <select class="input w-24" name="nilai[{{ $student->id_keanggotaan }}][{{ $field }}]" required @disabled(! $periodOpen)>
                                                <option value="">Pilih</option>
                                                @foreach (['A', 'B', 'C', 'D'] as $grade)
                                                    <option value="{{ $grade }}" @selected(old('nilai.'.$student->id_keanggotaan.'.'.$field, $student->{$field}) === $grade)>{{ $grade }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <textarea class="input min-w-72" rows="2" maxlength="1000" name="nilai[{{ $student->id_keanggotaan }}][{{ $field }}]" required @disabled(! $periodOpen)>{{ old('nilai.'.$student->id_keanggotaan.'.'.$field, $student->{$field}) }}</textarea>
                                        @endif
                                    </td>
                                @endforeach
                            @endif
                        </tr>
                    @empty
                        <tr><td class="py-5 text-center text-mute" colspan="{{ $period->templat === 'lengkap' ? 9 : 5 }}">Belum ada siswa aktif untuk kelas ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($periodOpen && $students->isNotEmpty())
            <div class="mt-5">
                <button class="btn btn-primary" type="submit">Simpan Kepribadian</button>
            </div>
        @endif
    </form>
@endif
@endsection
