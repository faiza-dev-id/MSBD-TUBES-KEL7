@extends('layouts.app')
@section('title', 'Kenaikan Kelas')
@section('heading', 'Kenaikan Kelas Massal')
@section('sub', 'Naikkan seluruh kelas sekaligus. Kelas tujuan dipetakan otomatis berdasarkan tingkat, jurusan, dan rombel pada semester ganjil tahun ajaran berikutnya.')
@section('content')
<form method="GET" action="{{ route('akademik.kenaikan') }}" class="card mb-4 flex flex-wrap items-end gap-3" data-auto-filter>
    <div>
        <label class="label" for="tahun_ajaran">Tahun ajaran asal</label>
        <select class="input" id="tahun_ajaran" name="tahun_ajaran">
            @foreach ($tahunAjaran as $t)
                <option value="{{ $t->id_tahun_ajaran }}" @selected((int) $idTahunAsal === (int) $t->id_tahun_ajaran)>{{ $t->nama_tahun_ajaran }}{{ $t->is_aktif ? ' (aktif)' : '' }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="label" for="filter_tingkat">Tingkat kelas</label>
        <select class="input" id="filter_tingkat" name="tingkat">
            <option value="">Semua tingkat</option>
            @foreach (['X', 'XI', 'XII'] as $tingkat)
                <option value="{{ $tingkat }}" @selected($tingkatTerpilih === $tingkat)>{{ $tingkat }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="label" for="filter_program">Program / jurusan</label>
        <select class="input" id="filter_program" name="program">
            <option value="">Semua program</option>
            @foreach (['MIA', 'IIS'] as $program)
                <option value="{{ $program }}" @selected($programTerpilih === $program)>{{ $program }}</option>
            @endforeach
        </select>
    </div>
    <a class="btn btn-ghost" href="{{ route('akademik.kenaikan') }}">Reset</a>
</form>

@if (!$rencana)
    <div class="card text-sm text-mute">Belum ada tahun ajaran. Tambahkan tahun ajaran dan semester di
        <a class="text-flame-dark font-semibold" href="{{ route('akademik.konfigurasi', 'tahun-ajaran') }}">Konfigurasi Akademik</a>.</div>
@else
    @php
        $asal = $rencana['tahun_asal'];
        $tujuan = $rencana['tahun_tujuan'];
        $semesterTujuan = $rencana['semester_tujuan'];
        $kelasBelumDipetakan = collect($rencana['baris'])->contains(fn ($baris) => count($baris['siswa']) > 0
            && ! $baris['tingkat_akhir']
            && (! $baris['kelas_tujuan'] || ! $baris['kelas_tujuan_tinggal']));
        $kelasTujuanNonaktif = collect($rencana['baris'])->contains(fn ($baris) => $baris['kelas_tujuan']
            && $baris['kelas_tujuan']['ada']
            && ! $baris['kelas_tujuan']['aktif']);
        $siap = $tujuan && $semesterTujuan && ! $kelasBelumDipetakan && ! $kelasTujuanNonaktif;
    @endphp

    @if (!empty($rencana['peringatan']))
        <div class="card mb-4 bg-white !border-sun/50 text-sm text-sun-dark" role="status">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($rencana['peringatan'] as $p)
                    <li>{{ $p }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if (!$tujuan)
        <div class="card mb-4 text-sm text-mute">
            Tambahkan tahun ajaran berikutnya dan semester ganjil melalui
            <a class="text-flame-dark font-semibold" href="{{ route('akademik.konfigurasi', 'tahun-ajaran') }}">Konfigurasi Akademik</a>.
        </div>
    @elseif (!$semesterTujuan)
        <div class="card mb-4 text-sm text-mute">
            Buat semester ganjil untuk {{ $tujuan->nama_tahun_ajaran }} di
            <a class="text-flame-dark font-semibold" href="{{ route('akademik.konfigurasi', 'semester') }}">Konfigurasi Akademik &gt; Semester</a>.
        </div>
    @elseif ($kelasBelumDipetakan)
        <div class="card mb-4 text-sm text-bad" role="alert">
            Identitas kelas sumber belum lengkap. Pastikan tingkat, jurusan, dan nomor paralel telah ditetapkan sebelum kenaikan diproses.
        </div>
    @elseif ($kelasTujuanNonaktif)
        <div class="card mb-4 text-sm text-bad" role="alert">
            Ada kelas tujuan dengan identitas yang sama tetapi berstatus tidak aktif. Aktifkan atau ubah pemetaan kelas tersebut sebelum diproses..
        </div>
    @endif

    <div class="card mb-4">
        <div class="grid sm:grid-cols-3 gap-3 text-sm">
            <div><div class="text-xs uppercase tracking-wide text-mute">Tahun ajaran asal</div><div class="font-semibold text-ink">{{ $asal->nama_tahun_ajaran }}</div></div>
            <div><div class="text-xs uppercase tracking-wide text-mute">Tahun ajaran tujuan</div><div class="font-semibold text-ink">{{ $tujuan->nama_tahun_ajaran ?? '—' }}</div></div>
            <div><div class="text-xs uppercase tracking-wide text-mute">Semester tujuan</div><div class="font-semibold text-ink">{{ $semesterTujuan->nama_semester ?? '—' }}</div></div>
        </div>
        <p class="text-xs text-mute mt-3">Pemetaan awal mengikuti tingkat berikutnya dengan jurusan dan paralel yang sama. Pemetaan dapat diubah per kelas; kelas tujuan yang belum tersedia dibuat saat proses dijalankan.</p>
        <p class="text-xs text-mute mt-2">
            <b id="kelasAkanDibuat">{{ $rencana['jumlah_kelas_akan_dibuat'] }}</b> kelas akan dibuat,
            <b id="siswaDipindah">{{ $rencana['jumlah_siswa_dipindah'] }}</b> siswa dipindahkan,
            <b id="siswaLulus">{{ $rencana['jumlah_siswa_lulus'] }}</b> siswa lulus.
            Semua siswa tercentang secara bawaan; hilangkan centang untuk siswa yang tidak naik kelas.
        </p>
    </div>

    <form method="POST" action="{{ route('akademik.kenaikan.simpan') }}" onsubmit="return confirm('Proses kenaikan kelas untuk semua siswa yang dicentang? Tindakan ini tercatat di jejak audit.')">
        @csrf
        <input type="hidden" name="id_tahun_ajaran" value="{{ $asal->id_tahun_ajaran }}">
        <input type="hidden" name="tingkat" value="{{ $tingkatTerpilih }}">
        <input type="hidden" name="program" value="{{ $programTerpilih }}">

        <div class="space-y-4">
        @forelse ($rencana['baris'] as $baris)
            @php
                $ka = $baris['kelas_asal'];
                $kt = $baris['kelas_tujuan'];
                $jml = count($baris['siswa']);
            @endphp
            <div class="card" data-kelas-sumber
                data-tingkat-akhir="{{ $baris['tingkat_akhir'] ? '1' : '0' }}"
                data-tingkat-tujuan="{{ $kt['id_tingkat'] ?? '' }}"
                data-tingkat-tujuan-nama="{{ $kt['nama_tingkat'] ?? '' }}"
                data-kunci-tinggal="{{ $baris['kelas_tujuan_tinggal'] ? $baris['kelas_tujuan_tinggal']['id_tingkat'].':'.$baris['kelas_tujuan_tinggal']['id_jurusan'].':'.$baris['kelas_tujuan_tinggal']['nomor_paralel'] : '' }}">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-2 border-b border-line">
                    <div>
                        <div class="font-semibold text-ink">{{ $ka['nama'] }}</div>
                        <div class="text-xs text-mute">
                            @if ($baris['tingkat_akhir'])
                                Tingkat akhir — siswa yang dicentang akan ditandai <b>lulus</b>.
                            @elseif ($kt)
                                Tujuan otomatis: <b class="text-ink" data-nama-kelas-tujuan>{{ $kt['nama'] }}</b>
                                <span class="text-mute" data-status-kelas-tujuan>
                                    {{ $kt['ada'] ? ($kt['aktif'] ? '(kelas sudah tersedia)' : '(kelas tidak aktif)') : '(akan dibuat saat proses)' }}
                                </span>
                            @else
                                <span class="text-bad">Identitas kelas tujuan belum lengkap.</span>
                            @endif
                            @if ($baris['kelas_tujuan_tinggal'])
                                <span class="block mt-1">Siswa yang tidak dicentang tetap di {{ $baris['kelas_tujuan_tinggal']['nama'] }}; kelas dibuat otomatis bila belum tersedia.</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs text-mute">{{ $jml }} siswa</span>
                        @if ($jml > 0)
                            <label class="flex items-center gap-2 text-xs font-semibold text-mute cursor-pointer">
                                <input type="checkbox" class="size-4 accent-flame" data-centang-kelas checked> Centang kelas ini
                            </label>
                        @endif
                    </div>
                </div>

                @if (!$baris['tingkat_akhir'] && $kt)
                    <div class="grid sm:grid-cols-3 gap-3 mb-2">
                        <div>
                            <label class="label" for="jurusan_tujuan_{{ $ka['id'] }}">Jurusan tujuan</label>
                            <select class="input" id="jurusan_tujuan_{{ $ka['id'] }}"
                                name="pemetaan_kelas[{{ $ka['id'] }}][id_jurusan]" data-jurusan-tujuan>
                                @foreach ($rencana['jurusan_tujuan'] as $jurusan)
                                    <option value="{{ $jurusan->id_jurusan }}"
                                        data-kode="{{ $jurusan->kode_jurusan }}"
                                        @selected((int) old('pemetaan_kelas.'.$ka['id'].'.id_jurusan', $kt['id_jurusan']) === (int) $jurusan->id_jurusan)>
                                        {{ $jurusan->kode_jurusan }} — {{ $jurusan->nama_jurusan }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="paralel_tujuan_{{ $ka['id'] }}">Nomor paralel tujuan</label>
                            <input class="input" id="paralel_tujuan_{{ $ka['id'] }}" type="number" min="1" max="32767"
                                name="pemetaan_kelas[{{ $ka['id'] }}][nomor_paralel]" data-paralel-tujuan
                                value="{{ old('pemetaan_kelas.'.$ka['id'].'.nomor_paralel', $kt['nomor_paralel']) }}" required>
                        </div>
                        <div class="text-xs text-mute self-end pb-2">
                            Tingkat tujuan ditetapkan otomatis: <b>{{ $kt['nama_tingkat'] }}</b>.
                        </div>
                    </div>
                @endif

                @forelse ($baris['siswa'] as $s)
                    <label class="flex items-center gap-3 py-2 text-sm border-b border-line last:border-0 cursor-pointer">
                        <input type="checkbox" name="id_siswa[]" value="{{ $s->id_siswa }}" class="size-4 accent-flame" checked>
                        <b class="text-ink">{{ $s->nama_lengkap }}</b>
                        <span class="text-mute">{{ $s->nisn ?? '-' }}</span>
                    </label>
                @empty
                    <p class="py-3 text-sm text-mute">Tidak ada siswa aktif di kelas ini.</p>
                @endforelse
            </div>
        @empty
            <div class="card text-sm text-mute">Belum ada kelas pada tahun ajaran ini. Tambahkan kelas terlebih dahulu di menu <b>Kelas dan Wali Kelas</b>.</div>
        @endforelse
        </div>

        <div class="card mt-4 flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm text-mute">Tercentang: <b id="jumlahNaik">0</b> siswa akan diproses.</div>
            <button class="btn btn-flame" @disabled(!$siap || $rencana['jumlah_siswa'] === 0)>Proses kenaikan kelas</button>
        </div>
    </form>
@endif

<script>
(function () {
    function semua() { return Array.prototype.slice.call(document.querySelectorAll('input[name="id_siswa[]"]')); }
    var label = document.getElementById('jumlahNaik');
    var kelasAkanDibuat = document.getElementById('kelasAkanDibuat');
    var siswaDipindah = document.getElementById('siswaDipindah');
    var siswaLulus = document.getElementById('siswaLulus');
    var kelasTersedia = new Set(@json($rencana['kunci_kelas_tujuan_tersedia']));

    function sync() {
        var list = semua();
        if (label) label.textContent = list.filter(function (b) { return b.checked; }).length;

        var kelasBaru = new Set();
        var pindah = 0;
        var lulus = 0;

        document.querySelectorAll('[data-kelas-sumber]').forEach(function (baris) {
            var siswa = Array.prototype.slice.call(baris.querySelectorAll('input[name="id_siswa[]"]'));
            var dipilih = siswa.filter(function (input) { return input.checked; }).length;
            var tidakDipilih = siswa.length - dipilih;
            var tingkatAkhir = baris.dataset.tingkatAkhir === '1';

            if (tingkatAkhir) {
                lulus += dipilih;
                if (tidakDipilih > 0 && baris.dataset.kunciTinggal && !kelasTersedia.has(baris.dataset.kunciTinggal)) {
                    kelasBaru.add(baris.dataset.kunciTinggal);
                }
                return;
            }

            pindah += siswa.length;
            var jurusan = baris.querySelector('[data-jurusan-tujuan]');
            var paralel = baris.querySelector('[data-paralel-tujuan]');
            var opsi = jurusan && jurusan.options[jurusan.selectedIndex];
            var kodeJurusan = opsi ? opsi.dataset.kode : '';
            var namaKelas = [baris.dataset.tingkatTujuanNama, kodeJurusan, paralel ? paralel.value : ''].join(' ');
            var labelKelas = baris.querySelector('[data-nama-kelas-tujuan]');
            if (labelKelas) labelKelas.textContent = namaKelas;

            var kunciNaik = baris.dataset.tingkatTujuan && jurusan && paralel && Number(paralel.value) > 0
                ? [baris.dataset.tingkatTujuan, jurusan.value, Number(paralel.value)].join(':')
                : '';
            if (dipilih > 0 && kunciNaik && !kelasTersedia.has(kunciNaik)) {
                kelasBaru.add(kunciNaik);
            }

            if (tidakDipilih > 0 && baris.dataset.kunciTinggal && !kelasTersedia.has(baris.dataset.kunciTinggal)) {
                kelasBaru.add(baris.dataset.kunciTinggal);
            }
        });

        if (kelasAkanDibuat) kelasAkanDibuat.textContent = kelasBaru.size;
        if (siswaDipindah) siswaDipindah.textContent = pindah;
        if (siswaLulus) siswaLulus.textContent = lulus;
    }

    document.querySelectorAll('[data-centang-kelas]').forEach(function (master) {
        var card = master.closest('.card');
        var grup = card ? Array.prototype.slice.call(card.querySelectorAll('input[name="id_siswa[]"]')) : [];

        master.addEventListener('change', function () {
            grup.forEach(function (b) { b.checked = master.checked; });
            sync();
        });

        grup.forEach(function (b) {
            b.addEventListener('change', function () {
                master.checked = grup.length > 0 && grup.every(function (x) { return x.checked; });
                sync();
            });
        });
    });

    semua().forEach(function (b) { b.addEventListener('change', sync); });
    document.querySelectorAll('[data-jurusan-tujuan], [data-paralel-tujuan]').forEach(function (input) {
        input.addEventListener('change', sync);
        input.addEventListener('input', sync);
    });
    sync();
})();
</script>
@endsection
