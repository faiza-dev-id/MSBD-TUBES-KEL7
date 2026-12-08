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
        <section>
            <h2 class="mb-2 text-sm font-semibold text-slate-600">Sisi Depan</h2>
            <article
                class="relative w-full overflow-hidden rounded-xl border border-slate-200 shadow-sm"
                style="aspect-ratio:85.6 / 54;background:#eef2f7;color:#172554;font-family:Arial,sans-serif;"
            >
                <header style="position:absolute;top:0;left:0;width:100%;height:21%;display:flex;align-items:center;justify-content:center;background:#243b8a;color:#fff;text-align:center;line-height:1.2;">
                    <div style="font-size:clamp(11px,2.1vw,20px);font-weight:800;letter-spacing:.04em;">
                        <div>KARTU TANDA PELAJAR</div>
                        <div>SMA METHODIST - 2 MEDAN</div>
                    </div>
                </header>

                <div style="position:absolute;top:29%;right:5%;width:24%;height:60%;box-sizing:border-box;border:2.5px solid #243b8a;background:#fff;">
                    @if ($card['foto'])
                        <img src="{{ $card['foto'] }}" alt="Pas foto siswa" style="width:100%;height:100%;object-fit:cover;">
                    @else
                        <div style="display:grid;width:100%;height:100%;place-items:center;padding:4px;box-sizing:border-box;color:#64748b;font-size:clamp(7px,1vw,11px);text-align:center;">Foto belum tersedia</div>
                    @endif
                </div>

                <div style="position:absolute;left:5%;bottom:5%;width:62%;font-size:clamp(7px,1.15vw,12px);line-height:1.25;">
                    <p style="margin:0 0 1.5%;">Medan, {{ $card['bulan_tahun_terbit'] }}</p>
                    <p style="margin:0 0 1%;">Kepala Sekolah</p>
                    <div style="position:relative;width:68%;height:24%;min-height:32px;">
                        @if ($card['assets']['ttdKepsek'])
                            <img src="{{ $card['assets']['ttdKepsek'] }}" alt="Tanda tangan Kepala Sekolah" style="position:absolute;left:15%;bottom:0;width:80%;height:100%;object-fit:contain;">
                        @else
                            <span style="position:absolute;left:16%;bottom:2px;color:#64748b;font-size:clamp(6px,.8vw,9px);">Tanda tangan belum tersedia</span>
                        @endif
                        @if ($card['assets']['stempelSekolah'])
                            <img src="{{ $card['assets']['stempelSekolah'] }}" alt="Stempel sekolah" style="position:absolute;left:0;bottom:0;width:36%;height:100%;object-fit:contain;opacity:.85;">
                        @else
                            <span style="position:absolute;left:0;bottom:0;color:#64748b;font-size:clamp(6px,.8vw,9px);">Stempel belum tersedia</span>
                        @endif
                    </div>
                    <p style="margin:0;font-weight:800;">{{ $card['assets']['namaKepsek'] ?: 'Kepala Sekolah belum dikonfigurasi' }}</p>
                </div>
            </article>
        </section>

        <section>
            <h2 class="mb-2 text-sm font-semibold text-slate-600">Sisi Belakang</h2>
            <article
                class="relative w-full overflow-hidden rounded-xl border border-slate-200 shadow-sm"
                style="aspect-ratio:85.6 / 54;background:#eef2f7;color:#172554;font-family:Arial,sans-serif;"
            >
                <header style="position:absolute;top:0;left:0;width:100%;height:34%;background-image:linear-gradient(to bottom,rgba(238,242,247,0) 0%,#eef2f7 100%),url({{ $card['assets']['gedungSekolah'] }});background-position:center right;background-size:cover;">
                    <img src="{{ $card['assets']['logoSekolah'] }}" alt="Logo sekolah" style="position:absolute;top:11%;left:5%;width:13%;height:60%;object-fit:contain;">
                    <div style="position:absolute;top:17%;left:21%;right:4%;font-size:clamp(8px,1.4vw,14px);line-height:1.25;">
                        <strong style="display:block;">SMA METHODIST - 2</strong>
                        <span>Jalan. M.H. Thamrin No. 96 Medan</span>
                    </div>
                </header>

                <div style="position:absolute;top:32%;left:5%;width:76%;font-size:clamp(7px,1.15vw,12px);line-height:1.32;">
                    @foreach ([
                        'Nama' => $card['nama'],
                        'No. Induk' => $card['nis'] ?: '-',
                        'NISN' => $card['nisn'] ?: '-',
                        'Tempat & Tgl Lahir' => $card['tempat_tanggal_lahir'],
                        'Jenis Kelamin' => $card['jenis_kelamin'],
                        'Kelas' => $card['kelas'],
                        'Alamat' => $card['alamat'],
                    ] as $label => $value)
                        <div style="display:grid;grid-template-columns:37% 4% 59%;align-items:start;">
                            <span>{{ $label }}</span><span>:</span><span style="overflow-wrap:anywhere;">{{ $value }}</span>
                        </div>
                    @endforeach
                </div>

                <img src="{{ $card['qr'] }}" alt="QR verifikasi kartu" style="position:absolute;right:4%;bottom:15%;width:48px;height:48px;">
                <footer style="position:absolute;right:3%;bottom:2%;left:3%;font-size:clamp(5px,.9vw,9px);line-height:1.2;text-align:center;">
                    <div>Apabila kartu ini ditemukan, mohon dikembalikan kepada :</div>
                    <strong>YAYASAN METHODIST-2 MEDAN | Tel. (061) 4565281</strong>
                </footer>
            </article>
        </section>
    </div>
@else
    <div class="card max-w-2xl text-sm text-mute">Kartu digital belum tersedia. Tata Usaha akan menampilkan kartu setelah penerbitan dan pencetakan.</div>
@endif
@endsection
