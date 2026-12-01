@extends('layouts.app')

@section('title', 'Estado de servicios — Superadmin Aisy')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-8 space-y-6">
    @include('master.nav')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-extrabold">Estado de servicios</h1>
        <a href="{{ route('master.status', ['revisar' => 1]) }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Revisar ahora</a>
    </div>
    <ul class="grid gap-3 sm:grid-cols-2">
        @foreach($services as $name => $up)
            <li class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center justify-between">
                <span class="font-bold">{{ $name }}</span>
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $up ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $up ? 'Funcionando' : 'Caído' }}</span>
            </li>
        @endforeach
    </ul>
    <p class="text-xs text-slate-500">Se revisa como máximo una vez por minuto. Las alertas aparecen en todas las secciones del superadmin.</p>
</div>
@endsection
