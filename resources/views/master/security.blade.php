@extends('layouts.master')

@section('title', 'Seguridad — Superadmin Aisy')
@section('heading', 'Seguridad de tu cuenta')
@section('subtitle', 'Verificación en dos pasos con una app de autenticación.')

@section('actions')
    <span class="badge {{ $user->two_factor_secret ? 'badge-ok' : 'badge-warn' }}">{{ $user->two_factor_secret ? 'Activada' : 'Sin activar' }}</span>
@endsection

@section('page')
@if(session('recovery_codes'))
    <section class="space-y-3 rounded-2xl border border-amber-200 bg-amber-50 p-5">
        <h2 class="font-extrabold text-amber-900">Guarda estos códigos de recuperación</h2>
        <p class="text-xs text-amber-900">Solo se muestran ahora. Cada uno sirve una vez si pierdes tu teléfono.</p>
        <ul class="grid grid-cols-2 gap-2 font-mono text-sm sm:grid-cols-4">
            @foreach(session('recovery_codes') as $code)<li class="rounded-lg bg-white px-3 py-2 text-center">{{ $code }}</li>@endforeach
        </ul>
    </section>
@endif

@if($user->two_factor_secret)
    <section class="card max-w-2xl space-y-4 p-6">
        <p class="text-sm">Códigos de recuperación disponibles: <strong>{{ count($user->two_factor_recovery_codes ?? []) }}</strong></p>
        <form action="{{ route('master.security.disable') }}" method="POST" class="grid items-end gap-3 sm:grid-cols-[1fr_auto]">
            @csrf @method('DELETE')
            <label class="field">Tu contraseña <input type="password" name="current_password" required autocomplete="current-password" class="input"></label>
            <button type="submit" class="btn btn-danger">Desactivar</button>
        </form>
    </section>
@else
    <ol class="max-w-2xl space-y-4">
        <li class="card space-y-3 p-6">
            <h2 class="flex items-center gap-3 font-extrabold"><span class="avatar h-8 w-8 bg-indigo-600">1</span>Agrega la cuenta a tu app</h2>
            <p class="text-sm text-slate-600">En Google Authenticator, Microsoft Authenticator o similar elige <strong>ingresar clave de configuración</strong> (basada en tiempo).</p>
            <p class="break-all rounded-xl bg-slate-100 p-4 text-center font-mono text-base font-bold tracking-wider">{{ implode(' ', str_split($secret, 4)) }}</p>
            <a href="{{ $uri }}" class="text-xs font-bold text-indigo-700 hover:underline">Desde el teléfono: abrir en la app de autenticación</a>
        </li>
        <li class="card space-y-3 p-6">
            <h2 class="flex items-center gap-3 font-extrabold"><span class="avatar h-8 w-8 bg-indigo-600">2</span>Confirma</h2>
            <form action="{{ route('master.security.enable') }}" method="POST" class="grid items-end gap-3 sm:grid-cols-[1fr_1fr_auto]">
                @csrf
                <label class="field">Código de 6 dígitos <input name="code" required inputmode="numeric" pattern="\d{6}" autocomplete="one-time-code" class="input"></label>
                <label class="field">Tu contraseña <input type="password" name="current_password" required autocomplete="current-password" class="input"></label>
                <button type="submit" class="btn btn-primary">Activar</button>
            </form>
        </li>
    </ol>
@endif
@endsection
