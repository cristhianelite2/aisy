@extends('layouts.app')

@section('title', 'Prospectos — Superadmin Aisy')

@section('content')
@php($input = 'w-full rounded-xl border border-slate-300 px-3 py-2 text-sm')
<div class="max-w-5xl mx-auto px-4 py-8 space-y-6">
    @include('master.nav')
    <h1 class="text-2xl font-extrabold">Buscar prospectos</h1>

    <form action="{{ route('master.prospects') }}" method="GET" class="bg-white rounded-2xl border border-slate-200 p-6 grid gap-3 sm:grid-cols-4">
        <select name="giro" required aria-label="Giro" class="{{ $input }}">
            @foreach(\App\Services\Integrations\ProspectSearchService::GIROS as $key => $giro)
                <option value="{{ $key }}" @selected(($filters['giro'] ?? '') === $key)>{{ $giro['label'] }}</option>
            @endforeach
        </select>
        <input name="zona" value="{{ $filters['zona'] ?? '' }}" required maxlength="120" placeholder="Colonia y ciudad" aria-label="Zona" class="{{ $input }}">
        <select name="radio" aria-label="Radio de búsqueda" class="{{ $input }}">
            @foreach([500 => '500 m', 1500 => '1.5 km', 3000 => '3 km', 5000 => '5 km'] as $meters => $label)
                <option value="{{ $meters }}" @selected((int) ($filters['radio'] ?? 1500) === $meters)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-slate-900 text-white text-sm font-bold py-2 cursor-pointer">Buscar</button>
    </form>
    <p class="text-xs text-slate-500">Datos de © OpenStreetMap. No todos los negocios publican teléfono.</p>

    @if($searchError)
        <div role="alert" class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm">El servicio de mapas no respondió. Espera un momento e inténtalo de nuevo.</div>
    @elseif($results !== null)
        <h2 class="font-bold">{{ count($results) }} resultado(s)</h2>
        <ul class="space-y-3">
            @forelse($results as $prospect)
                <li class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                    <div class="break-words">
                        <div class="font-bold">{{ $prospect['name'] }}</div>
                        <div class="text-xs text-slate-600">{{ implode(' · ', array_filter([$prospect['phone'], $prospect['email'], $prospect['address']])) }}</div>
                        @if($prospect['website'])
                            <a href="{{ $prospect['website'] }}" target="_blank" rel="noopener noreferrer" class="text-xs text-sky-700 hover:underline">{{ $prospect['website'] }}</a>
                        @endif
                    </div>
                    <form action="{{ route('master.prospects.add') }}" method="POST">
                        @csrf
                        @foreach($prospect as $field => $value)
                            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                        @endforeach
                        <button type="submit" class="px-3 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold cursor-pointer">Agregar al CRM</button>
                    </form>
                </li>
            @empty
                <li class="text-sm text-slate-500">No se encontraron negocios. Prueba otra zona o un radio mayor.</li>
            @endforelse
        </ul>
    @endif
</div>
@endsection
