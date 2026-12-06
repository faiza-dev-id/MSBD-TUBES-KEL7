@extends('layouts.app')
@section('title', 'Rapor Siswa')
@section('heading', 'Rapor Siswa')
@section('sub', 'Lihat rapor yang sudah dirilis oleh Tata Usaha.')
@section('content')
@if ($semesters->isEmpty())
    <div class="card text-center">
        <h2 class="text-lg font-semibold">Belum ada rapor tersedia</h2>
        <p class="mt-2 text-sm text-mute">Rapor yang sudah dirilis akan tampil di sini.</p>
    </div>
@else
    <section class="card mb-4">
        <form method="GET" action="{{ route('siswa.rapor') }}" class="flex flex-wrap items-end gap-3">
            <label for="semester" class="min-w-56 flex-1 text-sm font-medium text-ink">
                Semester
                <select id="semester" name="semester" class="mt-1 w-full rounded-xl border border-line text-sm">
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id_semester }}"
                            @selected((int) $semester->id_semester === (int) $selectedSemester->id_semester)>
                            {{ $semester->nama_semester }} {{ $semester->nama_tahun_ajaran }}
                        </option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="btn btn-primary">Tampilkan</button>
        </form>
    </section>

    @if ($periods->isNotEmpty())
        <nav class="mb-4 flex flex-wrap gap-2" aria-label="Pilih periode rapor">
            @foreach ($periods as $period)
                @if ($period->id_rapor)
                    <a href="{{ route('siswa.rapor', ['semester' => $selectedSemester->id_semester, 'periode' => $period->id_periode_penilaian]) }}"
                       @if ($selectedPeriod && (int) $selectedPeriod->id_periode_penilaian === (int) $period->id_periode_penilaian) aria-current="page" @endif
                       class="rounded-full border px-4 py-2 text-sm font-medium transition
                           {{ $selectedPeriod && (int) $selectedPeriod->id_periode_penilaian === (int) $period->id_periode_penilaian ? 'border-flame bg-flame text-white' : 'border-line bg-white text-ink hover:bg-tint' }}">
                        {{ $period->label }}
                    </a>
                @else
                    <span aria-disabled="true" class="cursor-not-allowed rounded-full border border-line bg-paper px-4 py-2 text-sm text-mute">
                        {{ $period->label }} · Belum dirilis
                    </span>
                @endif
            @endforeach
        </nav>
    @endif

    @if ($content && $selectedPeriod)
        <div class="mb-4 rounded-xl border border-line bg-paper px-4 py-3 text-sm text-mute">
            Tampilan informasi, bukan dokumen resmi. Rapor resmi diterima langsung dari wali kelas.
        </div>
        <section class="card overflow-x-auto">
            @include('rapor.partials.isi', [
                'content' => $content,
                'period' => $selectedPeriod,
                'pageBreakAfterAcademic' => false,
            ])
        </section>
    @else
        <div class="card text-center">
            <h2 class="text-lg font-semibold">Belum ada rapor tersedia</h2>
            <p class="mt-2 text-sm text-mute">Periode yang belum dirilis tidak dapat dibuka.</p>
        </div>
    @endif
@endif
@endsection
