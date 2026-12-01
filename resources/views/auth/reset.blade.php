@extends('layouts.app')

@section('title', 'Define tu contraseña — Aisy')

@section('content')
@php($input = 'w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm')
<main class="min-h-screen flex items-center justify-center px-4 py-12">
    <form action="{{ route('password.update') }}" method="POST" class="w-full max-w-md bg-white rounded-2xl border border-slate-200 p-8 space-y-4">
        @csrf
        <h1 class="text-2xl font-extrabold">Define tu contraseña</h1>
        @if($errors->any())
            <div role="alert" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">{{ $errors->first() }}</div>
        @endif
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="block text-xs font-semibold">Tu usuario para entrar
            <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username" class="{{ $input }} mt-1">
        </label>
        <label class="block text-xs font-semibold">Contraseña nueva (mínimo 8)
            <input type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }} mt-1">
        </label>
        <label class="block text-xs font-semibold">Repite la contraseña
            <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="{{ $input }} mt-1">
        </label>
        <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 text-white font-bold text-sm cursor-pointer">Guardar contraseña</button>
    </form>
</main>
@endsection
