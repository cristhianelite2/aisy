@extends('layouts.app')

@section('title', 'Verificación en dos pasos — Aisy')

@section('content')
<main class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 p-8 space-y-4">
        <h1 class="text-2xl font-extrabold">Verificación en dos pasos</h1>
        <p class="text-xs text-slate-600">Escribe el código de 6 dígitos de tu app de autenticación, o un código de recuperación.</p>
        @if($errors->any())
            <div role="alert" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">{{ $errors->first() }}</div>
        @endif
        <form action="{{ route('login.verify.submit') }}" method="POST" class="space-y-4">
            @csrf
            <input name="code" required autofocus maxlength="32" autocomplete="one-time-code" aria-label="Código"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-lg tracking-widest">
            <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 text-white font-bold text-sm cursor-pointer">Entrar</button>
        </form>
        <a href="{{ route('login') }}" class="text-xs font-semibold text-sky-700 hover:underline">← Volver</a>
    </div>
</main>
@endsection
