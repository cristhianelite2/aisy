@extends('layouts.app')

@section('title', 'Seguridad — Superadmin Aisy')

@section('content')
@php($input = 'w-full rounded-xl border border-slate-300 px-3 py-2 text-sm')
<div class="max-w-5xl mx-auto px-4 py-8 space-y-6">
    @include('master.nav')
    <h1 class="text-2xl font-extrabold">Verificación en dos pasos</h1>

    @if(session('recovery_codes'))
        <section class="bg-amber-50 border border-amber-200 rounded-2xl p-6 space-y-2">
            <h2 class="font-bold">Guarda estos códigos de recuperación</h2>
            <p class="text-xs">Solo se muestran ahora. Cada uno sirve una vez si pierdes tu teléfono.</p>
            <ul class="grid grid-cols-2 sm:grid-cols-4 gap-2 font-mono text-sm">
                @foreach(session('recovery_codes') as $code)<li>{{ $code }}</li>@endforeach
            </ul>
        </section>
    @endif

    <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
        @if($user->two_factor_secret)
            <p class="text-sm"><span class="font-bold text-emerald-700">Activada.</span> Códigos de recuperación disponibles: {{ count($user->two_factor_recovery_codes ?? []) }}.</p>
            <form action="{{ route('master.security.disable') }}" method="POST" class="grid gap-3 sm:grid-cols-2">
                @csrf @method('DELETE')
                <input type="password" name="current_password" required autocomplete="current-password" placeholder="Tu contraseña" aria-label="Tu contraseña" class="{{ $input }}">
                <button type="submit" class="rounded-xl bg-rose-700 text-white text-sm font-bold py-2 cursor-pointer">Desactivar</button>
            </form>
        @else
            <p class="text-sm">1. En Google Authenticator, Microsoft Authenticator o similar, elige <strong>ingresar clave de configuración</strong> (tipo: basada en tiempo).</p>
            <p class="font-mono text-base break-all bg-slate-100 rounded-xl p-3">{{ implode(' ', str_split($secret, 4)) }}</p>
            <p class="text-xs"><a href="{{ $uri }}" class="text-sky-700 font-semibold hover:underline">Desde el teléfono: abrir en la app de autenticación</a></p>
            <p class="text-sm">2. Escribe el código que muestra la app y tu contraseña.</p>
            <form action="{{ route('master.security.enable') }}" method="POST" class="grid gap-3 sm:grid-cols-3">
                @csrf
                <input name="code" required inputmode="numeric" pattern="\d{6}" autocomplete="one-time-code" placeholder="Código de 6 dígitos" aria-label="Código" class="{{ $input }}">
                <input type="password" name="current_password" required autocomplete="current-password" placeholder="Tu contraseña" aria-label="Tu contraseña" class="{{ $input }}">
                <button type="submit" class="rounded-xl bg-slate-900 text-white text-sm font-bold py-2 cursor-pointer">Activar</button>
            </form>
        @endif
    </section>
</div>
@endsection
