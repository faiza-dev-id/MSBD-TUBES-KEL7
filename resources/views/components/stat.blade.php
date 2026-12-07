{{-- Kartu angka. Cukup <x-stat angka="18" label="Menunggu diperiksa" />: ikon dan warna dipilih otomatis dari label.
     Bisa diatur sendiri: ikon="clock" warna="sun" ket="naik 3 dari kemarin". Warna: blue, sun, leaf, coral, grape. --}}
@props(['angka', 'label', 'ikon' => null, 'warna' => null, 'ket' => null, 'motion' => false])
@php
    $tones = [
        'blue'  => ['bg-flame/10 text-flame',    'from-sky to-flame',      'bg-flame/10'],
        'sun'   => ['bg-sun/15 text-sun-dark',   'from-sun to-amber-300',  'bg-sun/15'],
        'leaf'  => ['bg-leaf/12 text-leaf',      'from-leaf to-emerald-400', 'bg-leaf/10'],
        'coral' => ['bg-coral/12 text-coral',    'from-coral to-orange-400', 'bg-coral/10'],
        'grape' => ['bg-grape/12 text-grape',    'from-grape to-violet-400', 'bg-grape/10'],
    ];
    $warna ??= array_keys($tones)[crc32($label) % count($tones)];
    [$tile, $grad, $glow] = $tones[$warna] ?? $tones['blue'];

    $peta = ['siswa' => 'users', 'pendaftar' => 'idcard', 'disahkan' => 'check', 'verifikasi' => 'clock', 'menunggu' => 'clock',
             'perbaiki' => 'edit', 'pengajuan' => 'file', 'kelas' => 'home', 'kelengkapan' => 'trend', 'lengkap' => 'trend',
             'status' => 'shield', 'guru' => 'cap'];
    if (! $ikon) {
        $ikon = 'chart';
        foreach ($peta as $kata => $nama) {
            if (str_contains(mb_strtolower($label), $kata)) { $ikon = $nama; break; }
        }
    }

    $nilai = (string) $angka;
    $nilaiPanjang = mb_strlen($nilai) > 10;
    $kelasNilai = $nilaiPanjang
        ? 'text-sm sm:text-base font-bold leading-snug text-slate-800 line-clamp-2 break-words'
        : 'text-2xl font-bold tracking-tight leading-tight text-slate-800';
@endphp
<div @if ($motion) data-motion-card @endif class="card card-hover {{ $motion ? '' : 'rise' }} relative min-h-28 overflow-hidden !rounded-2xl !bg-white !px-4 !py-3.5">
    <div aria-hidden="true" class="pointer-events-none absolute -right-6 -top-6 size-24 rounded-full opacity-70 {{ $glow }}"></div>
    <div class="relative z-10 flex min-h-20 items-center gap-3">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tile }}">
            <x-icon :name="$ikon" size="w-5 h-5" />
        </div>
        <div class="min-w-0 flex-1">
            <div @if ($nilaiPanjang) title="{{ $nilai }}" @endif class="{{ $kelasNilai }}">{{ $angka }}</div>
            <div class="mt-0.5 text-xs font-medium leading-snug text-slate-500">{{ $label }}</div>
            @if ($ket)
                <div title="{{ $ket }}" class="mt-1 truncate text-[11px] font-medium leading-tight text-leaf">{{ $ket }}</div>
            @endif
        </div>
    </div>
    <div aria-hidden="true" class="absolute inset-x-0 bottom-0 h-1 bg-linear-to-r {{ $grad }}"></div>
</div>