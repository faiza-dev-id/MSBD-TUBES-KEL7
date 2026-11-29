@extends('layouts.guest')
@section('title', 'Atur Kata Sandi Baru')

@section('content')
@php
    $fotoSekolah = is_file(public_path('images/sekolah.jpeg'))
        ? asset('images/sekolah.jpeg')
        : null;
@endphp
<div class="relative min-h-screen grid place-items-center px-4 py-10 sm:py-14 overflow-hidden">
    @if ($fotoSekolah)
        <img data-latar-foto src="{{ $fotoSekolah }}" alt="" class="absolute inset-0 size-full object-cover">
        <div aria-hidden="true" class="absolute inset-0 bg-navy/75"></div>
    @else
        <div aria-hidden="true" class="absolute inset-0 bg-linear-to-br from-navy via-navy-soft to-flame"></div>
    @endif

    {{-- Tombol kembali ke beranda --}}
    <a href="{{ route('home') }}" class="absolute top-4 left-4 z-20 inline-flex items-center gap-2 rounded-full bg-white/90 px-4 py-2 text-sm font-semibold text-navy shadow-lg shadow-navy/10 ring-1 ring-line transition hover:bg-white">
        <x-icon name="home" size="w-4 h-4" />
        <span>Kembali ke Beranda</span>
    </a>

    <div class="relative z-10 w-full max-w-3xl">
        <h1 class="mb-8 text-center font-serif text-3xl font-bold uppercase tracking-wide text-white sm:text-5xl">{{ config('sekolah.nama') }}</h1>

        <div class="grid overflow-hidden rounded-3xl bg-white shadow-2xl shadow-navy/20 md:grid-cols-2">

            {{-- FORM KATA SANDI BARU --}}
            <div class="p-7 sm:p-9">
                <div class="inline-flex items-center gap-2 bg-flame text-white rounded-full pl-1.5 pr-4 py-1.5 text-xs font-semibold uppercase">
                    <x-logo size="w-8 h-8" />
                    <span>{{ config('sekolah.nama') }}</span>
                </div>

                <h2 class="mt-6 mb-4 text-3xl font-bold">Atur kata sandi baru</h2>

                <p class="text-sm text-mute mt-1 mb-6">
                    Akun Anda sudah terverifikasi. Tentukan kata sandi baru di bawah ini.
                </p>

                <div class="mb-6 rounded-2xl border border-line bg-slate-50 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-mute">Akun terverifikasi</p>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex flex-wrap justify-between gap-x-4 gap-y-1">
                            <dt class="text-mute">Nama</dt>
                            <dd class="font-semibold text-navy text-right">{{ $akun['nama'] }}</dd>
                        </div>
                        <div class="flex flex-wrap justify-between gap-x-4 gap-y-1">
                            <dt class="text-mute">Username</dt>
                            <dd class="font-semibold text-navy text-right">{{ $akun['username'] }}</dd>
                        </div>
                        <div class="flex flex-wrap justify-between gap-x-4 gap-y-1">
                            <dt class="text-mute">Jenis akun</dt>
                            <dd class="font-semibold text-navy text-right">{{ $akun['role'] }}</dd>
                        </div>
                    </dl>
                </div>

                <form
                    method="POST"
                    action="{{ route('password.update', $token) }}"
                    data-validasi
                >
                    @csrf

                    <div class="space-y-4">

                        <div>
                            <label class="label" for="password">Kata sandi baru</label>
                            <div class="relative" x-data="{ showPassword: false }">
                                <input
                                    class="input pr-11 @error('password') !border-bad @enderror"
                                    id="password"
                                    name="password"
                                    type="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="new-password"
                                    data-wajib
                                    data-min="8"
                                    data-sandi
                                >
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    :aria-pressed="showPassword"
                                    class="absolute top-0 right-0 grid place-items-center w-11 h-[2.875rem] sm:h-[2.625rem] text-mute hover:text-flame cursor-pointer"
                                >
                                    <svg x-show="!showPassword" class="block w-5 h-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.432 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showPassword" class="block w-5 h-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.036 11.68a1.012 1.012 0 0 0 0 .639C3.423 16.49 7.36 19.5 12 19.5c.993 0 1.953-.138 2.85-.396M6.228 6.228A10.45 10.45 0 0 1 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.432 0 .639a10.52 10.52 0 0 1-4.293 5.3" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 9.88a3 3 0 0 0 4.24 4.24" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18" />
                                    </svg>
                                </button>
                            </div>
                            @error('password') <p class="err text-xs text-bad mt-1" role="alert">{{ $message }}</p> @enderror
                            <p class="text-[11px] text-mute mt-1">Minimal 8 karakter, mengandung huruf dan angka.</p>
                        </div>

                        <div>
                            <label class="label" for="password_confirmation">Ulangi kata sandi baru</label>
                            <div class="relative" x-data="{ showPassword: false }">
                                <input
                                    class="input pr-11 @error('password_confirmation') !border-bad @enderror"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="new-password"
                                    data-wajib
                                    data-cocok="#password"
                                    data-pesan="Ulangi kata sandi tidak sama."
                                >
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    :aria-pressed="showPassword"
                                    class="absolute top-0 right-0 grid place-items-center w-11 h-[2.875rem] sm:h-[2.625rem] text-mute hover:text-flame cursor-pointer"
                                >
                                    <svg x-show="!showPassword" class="block w-5 h-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.432 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showPassword" class="block w-5 h-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.036 11.68a1.012 1.012 0 0 0 0 .639C3.423 16.49 7.36 19.5 12 19.5c.993 0 1.953-.138 2.85-.396M6.228 6.228A10.45 10.45 0 0 1 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.432 0 .639a10.52 10.52 0 0 1-4.293 5.3" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 9.88a3 3 0 0 0 4.24 4.24" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18" />
                                    </svg>
                                </button>
                            </div>
                            @error('password_confirmation') <p class="err text-xs text-bad mt-1" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <button
                            type="submit"
                            class="btn btn-flame w-full !py-3.5 !text-base mt-2"
                        >
                            Simpan kata sandi baru
                        </button>

                        <p class="text-sm text-center text-mute">
                            <a
                                href="{{ route('login') }}"
                                class="font-semibold text-flame"
                            >
                                Kembali ke halaman masuk
                            </a>
                        </p>
                    </div>
                </form>
            </div>

            {{-- PANEL BIRU --}}
            <div class="relative hidden flex-col items-center justify-center overflow-hidden bg-linear-to-b from-navy-soft to-flame p-10 text-center md:flex">
                <div aria-hidden="true" class="absolute top-0 left-8 w-20 h-20 rounded-b-full bg-white/40"></div>
                <div aria-hidden="true" class="absolute bottom-0 right-0 w-20 h-44 rounded-t-full bg-navy"></div>
                <div aria-hidden="true" class="absolute bottom-0 right-24 w-14 h-24 rounded-t-full bg-navy/85"></div>

                <p class="relative font-serif text-4xl lg:text-5xl font-bold uppercase leading-tight text-white">
                    Sandi<br>Baru
                </p>

                <p class="relative mt-4 text-white/85 max-w-xs text-sm">
                    Gunakan kata sandi yang mudah Anda ingat, tetapi sulit ditebak orang lain.
                </p>

                <ul class="relative mt-6 space-y-2 text-left text-sm text-white/90">
                    <li>Minimal 8 karakter.</li>
                    <li>Mengandung huruf dan angka.</li>
                    <li>Jangan bagikan kata sandi kepada siapa pun.</li>
                </ul>

                <p class="relative mt-5 text-white/70 text-xs">
                    Setelah disimpan, tautan ini tidak dapat dipakai lagi.
                </p>
            </div>

        </div>
    </div>
</div>
@endsection
