@extends('layouts.app')
@section('title', 'Kartu Pelajar Digital')
@section('heading', 'Kartu Pelajar Digital')
@section('sub', 'Kartu digital ditampilkan hanya untuk akun siswa yang bersangkutan.')
@section('content')
@if ($card)
    <section class="card mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                <div><span class="text-xs text-mute">Status</span><div><x-badge :status="$card['status']" /></div></div>
                <div><span class="text-xs text-mute">Nomor kartu</span><div class="font-mono font-semibold">{{ $card['nomor'] }}</div></div>
                <div><span class="text-xs text-mute">Berlaku sampai</span><div class="font-semibold">{{ $card['berlaku_sampai_tampilan'] }}</div></div>
            </div>
            <a class="btn btn-flame" href="{{ route('siswa.kartu.pdf') }}">Unduh kartu PDF</a>
        </div>
    </section>

    @if ($card['foto_pesan'])
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
            {{ $card['foto_pesan'] }}
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        {{-- SISI DEPAN --}}
        <section>
            <h2 class="mb-2 text-sm font-semibold text-slate-600">Sisi Depan</h2>
            <article
                class="relative w-full overflow-hidden rounded-xl border border-slate-300 shadow-sm"
                style="aspect-ratio:85.6 / 54;background:#e8edf3;color:#111827;font-family:Arial,Helvetica,sans-serif;"
            >
                {{-- Header Biru Tua --}}
                <header style="position:absolute;top:0;left:0;width:100%;height:23.5%;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#263c8a;color:#ffffff;text-align:center;padding:0 12px;box-sizing:border-box;">
                    <div style="font-size:clamp(15px,2.05vw,24px);font-weight:800;letter-spacing:.04em;line-height:1.15;">
                        KARTU TANDA PELAJAR
                    </div>
                    <div style="font-size:clamp(13px,1.8vw,21px);font-weight:800;letter-spacing:.03em;line-height:1.2;margin-top:2px;">
                        SMA METHODIST - 2 MEDAN
                    </div>
                </header>

                {{-- Pas Foto 3x4 Kanan --}}
                <div style="position:absolute;top:28.5%;right:4.5%;width:26%;height:63.5%;box-sizing:border-box;border:3px solid #263c8a;background:#ffffff;overflow:hidden;">
                    @if ($card['foto'])
                        <img src="{{ $card['foto'] }}" alt="Pas foto siswa" style="width:100%;height:100%;object-fit:cover;display:block;">
                    @else
                        <div style="display:grid;width:100%;height:100%;place-items:center;padding:6px;box-sizing:border-box;color:#64748b;font-size:clamp(9px,1.1vw,12px);text-align:center;">
                            Foto belum tersedia
                        </div>
                    @endif
                </div>

                {{-- Blok Tanda Tangan & Stempel Kepala Sekolah --}}
                <div style="position:absolute;left:4%;top:41%;width:59%;text-align:center;color:#1e293b;">
                    <p style="margin:0;font-size:clamp(11px,1.35vw,16px);font-weight:600;line-height:1.25;">
                        Medan, {{ $card['bulan_tahun_terbit'] }}
                    </p>
                    <p style="margin:1px 0 0;font-size:clamp(11px,1.35vw,16px);font-weight:600;line-height:1.25;">
                        Kepala Sekolah
                    </p>

                    <div style="position:relative;width:100%;aspect-ratio:3.1 / 1;margin:2px 0;">
                        @if ($card['assets']['stempelSekolah'])
                            <img
                                src="{{ $card['assets']['stempelSekolah'] }}"
                                alt="Stempel sekolah"
                                style="position:absolute;left:3%;top:-6%;width:33%;height:112%;object-fit:contain;opacity:.85;pointer-events:none;"
                            >
                        @endif

                        @if ($card['assets']['ttdKepsek'])
                            <img
                                src="{{ $card['assets']['ttdKepsek'] }}"
                                alt="Tanda tangan Kepala Sekolah"
                                style="position:absolute;left:22%;top:2%;width:58%;height:96%;object-fit:contain;pointer-events:none;"
                            >
                        @else
                            <span style="position:absolute;inset:0;display:grid;place-items:center;color:#64748b;font-size:clamp(8px,.95vw,11px);">
                                Tanda tangan belum tersedia
                            </span>
                        @endif
                    </div>

                    <p style="margin:0;font-size:clamp(12px,1.5vw,18px);font-weight:800;color:#0f172a;line-height:1.2;">
                        {{ $card['assets']['namaKepsek'] ?: 'Kepala Sekolah belum dikonfigurasi' }}
                    </p>
                </div>
            </article>
        </section>

        {{-- SISI BELAKANG --}}
        <section>
            <h2 class="mb-2 text-sm font-semibold text-slate-600">Sisi Belakang</h2>
            <article
                class="relative w-full overflow-hidden rounded-xl border border-slate-300 shadow-sm"
                style="aspect-ratio:85.6 / 54;background:#e8edf3;color:#111827;font-family:Arial,Helvetica,sans-serif;"
            >
                {{-- Header Gedung Sekolah & Logo --}}
                <header style="position:absolute;top:0;left:0;width:100%;height:32%;background-image:linear-gradient(to bottom,rgba(232,237,243,.06) 0%,rgba(232,237,243,.18) 65%,#e8edf3 100%),url('{{ $card['assets']['gedungSekolah'] }}');background-position:right center;background-size:cover;background-repeat:no-repeat;">
                    <img
                        src="{{ $card['assets']['logoSekolah'] }}"
                        alt="Logo sekolah"
                        style="position:absolute;top:13%;left:3.5%;width:10.5%;height:62%;object-fit:contain;"
                    >
                    <div style="position:absolute;top:16%;left:15.5%;right:4%;color:#111827;line-height:1.22;">
                        <strong style="display:block;font-size:clamp(12px,1.55vw,18px);font-weight:800;letter-spacing:.02em;">
                            SMA METHODIST - 2
                        </strong>
                        <span style="display:block;font-size:clamp(9px,1.1vw,13px);font-weight:600;color:#1f2937;margin-top:1px;">
                            Jalan. M.H. Thamrin No. 96 Medan
                        </span>
                    </div>
                </header>

                {{-- Biodata 7 Baris --}}
                <div style="position:absolute;top:32%;left:4%;width:79%;font-size:clamp(10.5px,1.32vw,15.5px);font-weight:600;line-height:1.38;color:#111827;">
                    @foreach ([
                        'Nama' => $card['nama'],
                        'No. Induk' => $card['nis'] ?: '-',
                        'NISN' => $card['nisn'] ?: '-',
                        'Tempat & Tgl Lahir' => $card['tempat_tanggal_lahir'],
                        'Jenis Kelamin' => $card['jenis_kelamin'],
                        'Kelas' => $card['kelas'],
                        'Alamat' => $card['alamat'],
                    ] as $label => $value)
                        <div style="display:grid;grid-template-columns:35% 3% 62%;align-items:start;">
                            <span>{{ $label }}</span>
                            <span>:</span>
                            <span style="overflow-wrap:anywhere;">{{ $value }}</span>
                        </div>
                    @endforeach
                </div>

                {{-- QR Verifikasi --}}
                <img
                    src="{{ $card['qr'] }}"
                    alt="QR verifikasi kartu"
                    style="position:absolute;right:3.5%;bottom:13.5%;width:clamp(44px,5.2vw,62px);height:clamp(44px,5.2vw,62px);background:#ffffff;padding:2px;border-radius:4px;"
                >

                {{-- Footer Pengembalian Kartu --}}
                <footer style="position:absolute;left:3%;right:3%;bottom:2.5%;text-align:center;color:#111827;font-size:clamp(9px,1.12vw,13px);line-height:1.25;">
                    <div style="font-weight:600;">Apabila kartu ini ditemukan, mohon dikembalikan kepada :</div>
                    <strong style="display:block;font-weight:800;">YAYASAN METHODIST-2 MEDAN | Tel. (061) 4565281</strong>
                </footer>
            </article>
        </section>
    </div>
@else
    <div class="card max-w-2xl text-sm text-mute">Kartu digital belum tersedia. Tata Usaha akan menampilkan kartu setelah penerbitan dan pencetakan.</div>
@endif
@endsection