@extends('layouts.app')
@section('title', 'Alur Rapor')
@section('heading', 'Alur Rapor')
@section('sub', 'Kelola rapor per kelas dan periode melalui tahapan draf, final, pengesahan, dan rilis.')
@section('content')
@php
    $routePrefix = match ($role) {
        'wali_kelas' => 'wali.rapor.alur',
        'tu' => 'tu.rapor.alur',
        'kepsek' => 'kepsek.rapor.alur',
        default => 'akademik.rapor.alur',
    };
    $actionRoutes = [
        'wali_kelas' => ['generate' => 'wali.rapor.generate', 'finalize' => 'wali.rapor.finalisasi'],
        'tu' => ['submit' => 'tu.rapor.ajukan', 'release' => 'tu.rapor.rilis'],
        'pks_kurikulum' => ['reopen' => 'akademik.rapor.buka-kembali'],
    ];
    $statusLabels = [
        'draf' => 'Draf',
        'final' => 'Final',
        'diajukan' => 'Diajukan',
        'disahkan' => 'Disahkan',
        'dirilis' => 'Dirilis',
    ];
@endphp

@if (session('success'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
@endif
@if ($errors->has('rapor'))
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ $errors->first('rapor') }}</div>
@endif
@if ($selectionError)
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">{{ $selectionError }}</div>
@endif

@if ($approvalResults)
    <section class="card mb-4">
        <h2 class="sec-title">Hasil pengesahan per kelas</h2>
        <ul class="space-y-2">
            @foreach ($approvalResults as $result)
                @php $class = $classes->firstWhere('id_kelas', $result['class_id']); @endphp
                <li class="rounded-lg {{ $result['success'] ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-800' }} p-3 text-sm">
                    {{ $class->nama_kelas ?? 'Kelas '.$result['class_id'] }}: {{ $result['message'] }}
                </li>
            @endforeach
        </ul>
    </section>
@endif

<section class="card">
    <h2 class="sec-title">Pilih kelas dan periode</h2>
    <form method="GET" action="{{ route($routePrefix) }}" class="grid gap-3 md:grid-cols-[1fr_1fr_1fr_auto]">
        <div>
            <label class="label" for="arsip">Tahun ajaran</label>
            <select class="input" id="arsip" name="arsip">
                <option value="0" @selected(!$arsip)>Berjalan</option>
                <option value="1" @selected($arsip)>Arsip</option>
            </select>
        </div>
        <div>
            <label class="label" for="id_kelas">Kelas{{ $role === 'kepsek' ? ' (opsional)' : '' }}</label>
            <select class="input" id="id_kelas" name="id_kelas" @required($role !== 'kepsek')>
                <option value="">Pilih kelas</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id_kelas }}" @selected($selectedClass === (int) $class->id_kelas)>
                        {{ $class->nama_kelas }} — {{ $class->nama_tahun_ajaran }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="id_periode">Periode rapor</label>
            <select class="input" id="id_periode" name="id_periode" required>
                <option value="">Pilih periode</option>
                @foreach ($periods as $period)
                    <option value="{{ $period->id_periode_penilaian }}" @selected($selectedPeriod === (int) $period->id_periode_penilaian)>
                        {{ $period->judul_rapor }} — {{ $period->nama_semester }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <button class="btn btn-flame">Tampilkan</button>
        </div>
    </form>
</section>

@if ($role === 'kepsek' && $selectedPeriod)
    <section class="card mt-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="sec-title">Rapor menunggu pengesahan</h2>
                <p class="text-sm text-mute">Daftar ini hanya berisi kelas dengan rapor berstatus diajukan pada periode terpilih.</p>
            </div>
            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
                {{ $approvalClasses->count() }} kelas menunggu
            </span>
        </div>

        @if ($approvalClasses->isEmpty())
            <p class="mt-3 rounded-lg border border-line bg-canvas p-3 text-sm text-mute">
                Tidak ada kelas yang menunggu pengesahan untuk periode ini.
            </p>
        @else
            <form method="POST" action="{{ route('kepsek.rapor.sahkan') }}" class="mt-4" data-pengesahan-kepsek data-validasi>
                @csrf
                <input type="hidden" name="id_periode" value="{{ $selectedPeriod }}">
                <input type="hidden" name="arsip" value="{{ $arsip ? 1 : 0 }}">

                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="min-w-60 flex-1">
                        <label class="label" for="cari-kelas-pengesahan">Cari kelas</label>
                        <input class="input" id="cari-kelas-pengesahan" type="search" placeholder="Ketik nama kelas..." data-cari-kelas>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button class="btn btn-ghost" type="button" data-pilih-semua>Pilih semua kelas</button>
                        <button class="btn btn-ghost" type="button" data-batal-pilih>Batalkan pilihan</button>
                    </div>
                </div>

                <p class="mt-2 text-xs text-mute" data-jumlah-pilihan aria-live="polite">
                    0 kelas dipilih · {{ $approvalClasses->count() }} ditampilkan
                </p>

                <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3" data-daftar-kelas>
                    @foreach ($approvalClasses as $class)
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line bg-canvas p-3 text-sm" data-kelas-item>
                            <input class="mt-1" type="checkbox" name="id_kelas[]" value="{{ $class->id_kelas }}" data-kelas-checkbox>
                            <span class="min-w-0">
                                <span class="block font-semibold">{{ $class->nama_kelas }}</span>
                                <span class="mt-1 block text-xs text-mute">{{ $class->nama_tahun_ajaran }} · {{ $class->jumlah_rapor }} rapor</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <div class="mt-4 flex flex-wrap items-end gap-3">
                    <div class="flex flex-wrap gap-2">
                        <button class="btn btn-ghost">Sahkan kelas terpilih</button>
                        <button class="btn btn-flame" name="sahkan_semua" value="1">Sahkan semua kelas diajukan</button>
                    </div>
                </div>
            </form>
        @endif
    </section>
@endif

@if ($selectedClass && $selectedPeriod)
    <section class="card mt-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="sec-title">Proses kelas</h2>
                <p class="text-sm text-mute">Pastikan data penilaian lengkap sebelum finalisasi.</p>
            </div>

            @if ($role === 'wali_kelas')
                <div class="flex flex-wrap items-center gap-3">
                    <form method="POST" action="{{ route($actionRoutes[$role]['generate']) }}">
                        @csrf
                        <input type="hidden" name="id_kelas" value="{{ $selectedClass }}">
                        <input type="hidden" name="id_periode" value="{{ $selectedPeriod }}">
                        <input type="hidden" name="arsip" value="{{ $arsip ? 1 : 0 }}">
                        <button class="btn btn-ghost">Buat / perbarui draf</button>
                    </form>
                    @if ($draftNeedsUpdate)
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900" role="status">Draf perlu diperbarui</span>
                    @endif
                    <form method="POST" action="{{ route($actionRoutes[$role]['finalize']) }}" data-validasi data-konfirmasi="Finalisasi akan mengunci isi rapor dan membubuhkan tanda tangan wali kelas.">
                        @csrf
                        <input type="hidden" name="id_kelas" value="{{ $selectedClass }}">
                        <input type="hidden" name="id_periode" value="{{ $selectedPeriod }}">
                        <input type="hidden" name="arsip" value="{{ $arsip ? 1 : 0 }}">
                        <button class="btn btn-flame">Finalisasi + tanda tangan</button>
                    </form>
                </div>
            @elseif ($role === 'tu')
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route($actionRoutes[$role]['submit']) }}">
                        @csrf
                        <input type="hidden" name="id_kelas" value="{{ $selectedClass }}">
                        <input type="hidden" name="id_periode" value="{{ $selectedPeriod }}">
                        <input type="hidden" name="arsip" value="{{ $arsip ? 1 : 0 }}">
                        <button class="btn btn-ghost">Ajukan ke Kepala Sekolah</button>
                    </form>
                    <form method="POST" action="{{ route($actionRoutes[$role]['release']) }}" data-validasi data-konfirmasi="Rapor disahkan akan terlihat dan dapat diunduh oleh siswa.">
                        @csrf
                        <input type="hidden" name="id_kelas" value="{{ $selectedClass }}">
                        <input type="hidden" name="id_periode" value="{{ $selectedPeriod }}">
                        <input type="hidden" name="arsip" value="{{ $arsip ? 1 : 0 }}">
                        <button class="btn btn-flame">Rilis kepada siswa</button>
                    </form>
                </div>
            @elseif ($role === 'pks_kurikulum')
                <form method="POST" action="{{ route($actionRoutes[$role]['reopen']) }}" class="flex flex-wrap items-end gap-3" data-validasi data-konfirmasi="Membuka kembali akan membatalkan tanda tangan dan nomor dokumen rapor.">
                    @csrf
                    <input type="hidden" name="id_kelas" value="{{ $selectedClass }}">
                    <input type="hidden" name="id_periode" value="{{ $selectedPeriod }}">
                    <input type="hidden" name="arsip" value="{{ $arsip ? 1 : 0 }}">
                    <div>
                        <label class="label" for="alasan">Alasan membuka kembali</label>
                        <input class="input" id="alasan" name="alasan" minlength="10" maxlength="1000" required>
                    </div>
                    <button class="btn btn-ghost">Buka kembali rapor</button>
                </form>
            @endif
        </div>

        @if ($role === 'wali_kelas')
            <section class="mt-4 grid gap-3 rounded-xl border border-line bg-canvas p-4 sm:grid-cols-2">
                <div>
                    <h3 class="font-semibold">{{ $completeStudents }} dari {{ $reports->count() }} siswa lengkap</h3>
                    <p class="mt-1 text-sm text-mute">
                        @if ($lastDraftUpdatedAt)
                            Draf terakhir diperbarui {{ $lastDraftUpdatedAt->locale('id')->translatedFormat('d M Y H:i') }}.
                        @else
                            Draf belum dibuat.
                        @endif
                    </p>
                    @if ($draftNeedsUpdate)
                        <p class="mt-1 text-sm font-semibold text-amber-800">Ada nilai atau kepribadian yang diperbarui setelah draf dibuat.</p>
                    @endif
                </div>
                <div>
                    <h3 class="font-semibold">Guru yang belum melengkapi nilai</h3>
                    @if ($teachersPending->isNotEmpty())
                        <ul class="mt-1 space-y-1 text-sm text-mute">
                            @foreach ($teachersPending as $teacher)
                                <li>{{ $teacher->nama_guru }} · {{ $teacher->nama_mapel }} ({{ $teacher->terisi }}/{{ $teacher->jumlah_siswa }} siswa)</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-1 text-sm text-mute">Tidak ada guru dengan nilai mapel yang kurang.</p>
                    @endif
                </div>
            </section>
            @if ($completeStudents < $reports->count())
                <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status">
                    Finalisasi tetap tersedia. Proses akan ditolak sampai semua mapel ({{ $subjectCount }} mapel per siswa) dan empat aspek kepribadian lengkap; rincian tiap siswa ada pada kolom Kelengkapan.
                </p>
            @endif
        @endif

        <div class="mt-5 overflow-x-auto">
            <table class="w-full min-w-[34rem] text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-mute">
                        <th class="py-2 pr-3">Siswa</th>
                        @if ($role === 'wali_kelas')
                            <th class="py-2 pr-3">Kelengkapan</th>
                        @endif
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 pr-3">Nomor dokumen</th>
                        <th class="py-2">Dokumen</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $report)
                        <tr class="border-b border-line">
                            <td class="py-3 pr-3">{{ $report->nama_siswa_snapshot ?: $report->nama_lengkap }}</td>
                            @if ($role === 'wali_kelas')
                                <td class="py-3 pr-3">
                                    @php
                                        $tone = match ($report->completeness_tone) {
                                            'green' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                                            'yellow' => 'border-amber-200 bg-amber-50 text-amber-900',
                                            default => 'border-red-200 bg-red-50 text-red-800',
                                        };
                                    @endphp
                                    <details>
                                        <summary class="w-fit cursor-pointer rounded-full border px-3 py-1 text-xs font-semibold {{ $tone }}">
                                            {{ $report->subjects_filled }}/{{ $report->subjects_total }} mapel terisi
                                            · {{ $report->personality_missing ? 'kepribadian kurang' : 'kepribadian lengkap' }}
                                        </summary>
                                        <div class="mt-2 min-w-52 rounded-lg border border-line bg-white p-3 text-xs">
                                            @if ($report->missing_subjects !== [])
                                                <p class="font-semibold">Mapel yang perlu dilengkapi</p>
                                                <ul class="mt-1 space-y-1">
                                                    @foreach ($report->missing_subjects as $subject)
                                                        <li>
                                                            {{ $subject['nama'] }} —
                                                            <a class="text-flame underline" href="{{ route('legger.index', ['id_kelas' => $selectedClass, 'id_periode' => $selectedPeriod, 'id_mapel' => $subject['id']]) }}">buka Legger</a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                            @if ($report->personality_missing)
                                                <p class="mt-2">Nilai kepribadian belum lengkap.</p>
                                            @endif
                                            @if ($report->is_complete)
                                                <p>Semua komponen rapor sudah lengkap.</p>
                                            @endif
                                        </div>
                                    </details>
                                </td>
                            @endif
                            <td class="py-3 pr-3">{{ $report->status ? ($statusLabels[$report->status] ?? $report->status) : 'Belum dibuat' }}</td>
                            <td class="py-3 pr-3">{{ $report->nomor_dokumen ?: '—' }}</td>
                            <td class="py-3">
                                @if ($role === 'wali_kelas' && $report->id_rapor)
                                    <a class="text-flame underline" href="{{ route('wali.rapor.pdf', $report->id_rapor) }}">Pratinjau DRAF PDF</a>
                                @elseif ($role === 'tu' && in_array($report->status, ['disahkan', 'dirilis'], true))
                                    <a class="text-flame underline" href="{{ route('tu.rapor.pdf', $report->id_rapor) }}">Unduh PDF resmi</a>
                                @else
                                    <span class="text-mute">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="py-4 text-mute" colspan="{{ $role === 'wali_kelas' ? 5 : 4 }}">Belum ada siswa aktif untuk pilihan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection

    @push('scripts')
        <script>
            (() => {
                const form = document.querySelector('[data-pengesahan-kepsek]');
                if (!form) return;

                const items = Array.from(form.querySelectorAll('[data-kelas-item]'));
                const search = form.querySelector('[data-cari-kelas]');
                const count = form.querySelector('[data-jumlah-pilihan]');
                const checkboxes = items.map((item) => item.querySelector('[data-kelas-checkbox]'));

                const update = () => {
                    const term = search.value.trim().toLocaleLowerCase('id');
                    let visible = 0;
                    let selected = 0;

                    items.forEach((item, index) => {
                        const matches = item.textContent.toLocaleLowerCase('id').includes(term);
                        item.hidden = !matches;
                        if (matches) visible += 1;
                        if (checkboxes[index].checked) selected += 1;
                    });

                    count.textContent = `${selected} kelas dipilih · ${visible} ditampilkan`;
                };

                search.addEventListener('input', update);
                form.querySelector('[data-pilih-semua]').addEventListener('click', () => {
                    checkboxes.forEach((checkbox) => { checkbox.checked = true; });
                    update();
                });
                form.querySelector('[data-batal-pilih]').addEventListener('click', () => {
                    checkboxes.forEach((checkbox) => { checkbox.checked = false; });
                    update();
                });
                checkboxes.forEach((checkbox) => checkbox.addEventListener('change', update));
            })();
        </script>
    @endpush
