@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('sub', 'Role aktif: '.str_replace('_', ' ', ucfirst((string) $role)))

@section('content')
    <section class="rounded-2xl border border-white/60 bg-white/90 p-6 shadow-sm">
        <p class="text-slate-700">
            Hak akses dan menu mengikuti role aktif. Dashboard khusus role ini akan tersedia pada fase pengembangan berikutnya.
        </p>
    </section>
@endsection
