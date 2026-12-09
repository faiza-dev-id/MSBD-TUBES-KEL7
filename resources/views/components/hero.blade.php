{{-- Banner sambutan di bagian atas dashboard. Isi slot = tombol aksi.
     <x-hero judul="..." sub="..."> <a class="btn ...">...</a> </x-hero>   warna: blue (biasa) atau abu (tidak aktif) --}}
@props(['judul', 'sub' => null, 'warna' => 'blue', 'gambar' => 'images/sekolah.jpeg'])
@php
    $bg = ['blue' => 'from-[#143354] to-[#1E4976] shadow-flame/25', 'abu' => 'from-slate-700 via-slate-500 to-slate-400 shadow-slate-500/20'][$warna] ?? 'from-[#143354] to-[#1E4976]';
    $fotoTersedia = $gambar && is_file(public_path($gambar));
    $latar = $fotoTersedia ? 'bg-[#143354] shadow-navy/25' : "bg-gradient-to-r $bg";
@endphp
<section {{ $attributes->merge(['class' => "relative mb-6 overflow-hidden rounded-3xl p-6 text-white shadow-lg sm:p-8 $latar"]) }}>
    @if ($fotoTersedia)
        <img data-latar-foto src="{{ asset($gambar) }}" alt="" class="absolute inset-0 size-full object-cover">
        <div class="absolute inset-0 bg-linear-to-r from-navy/90 via-navy/75 to-navy/40"></div>
    @endif
    <div class="absolute inset-0 opacity-[.08]" style="background-image: radial-gradient(#fff 1.2px, transparent 1.2px); background-size: 18px 18px"></div>
    <div class="absolute -right-12 -top-12 size-52 rounded-full bg-white/10"></div>
    <div class="absolute right-24 -bottom-14 size-36 rounded-full bg-sun/30"></div>
    <x-logo size="size-20 sm:size-36" class="absolute right-4 bottom-3 rotate-6 opacity-20 sm:right-5 sm:bottom-4" />

    <div class="relative max-w-xl pr-24 sm:pr-0">
        <h2 class="font-serif text-xl sm:text-2xl font-bold leading-snug !text-white">{{ $judul }}</h2>
        @if ($sub)<p class="mt-2 text-sm sm:text-base text-white/85">{{ $sub }}</p>@endif
        @if (trim((string) $slot) !== '')
            <div class="mt-5 flex flex-wrap gap-2.5">{{ $slot }}</div>
        @endif
    </div>
</section>