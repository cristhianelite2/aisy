@extends('layouts.master')

@section('title', 'Prospectos — Superadmin Aisy')
@section('heading', 'Buscar prospectos')
@section('subtitle', 'Negocios cercanos según © OpenStreetMap. No todos publican teléfono.')

@section('actions')
    <a href="{{ route('master.crm') }}" class="btn btn-soft">Ver CRM</a>
@endsection

@section('page')
<form action="{{ route('master.prospects') }}" method="GET" class="card grid gap-4 p-5 sm:grid-cols-[1fr_2fr_8rem_auto]">
    <label class="field">Giro
        <select name="giro" required class="input">
            @foreach(\App\Services\Integrations\ProspectSearchService::GIROS as $key => $giro)
                <option value="{{ $key }}" @selected(($filters['giro'] ?? '') === $key)>{{ $giro['label'] }}</option>
            @endforeach
        </select>
    </label>
    <label class="field">Zona <input name="zona" value="{{ $filters['zona'] ?? '' }}" required maxlength="120" placeholder="Colonia y ciudad" class="input"></label>
    <label class="field">Radio
        <select name="radio" class="input">
            @foreach([500 => '500 m', 1500 => '1.5 km', 3000 => '3 km', 5000 => '5 km'] as $meters => $label)
                <option value="{{ $meters }}" @selected((int) ($filters['radio'] ?? 1500) === $meters)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit" class="btn btn-primary self-end">Buscar</button>
</form>

@if($searchError)
    <div role="alert" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900">El servicio de mapas no respondió. Espera un momento e inténtalo de nuevo.</div>
@elseif($results === null)
    <p class="empty">Elige un giro y escribe una zona para empezar.</p>
@else
    <h2 class="text-sm font-extrabold text-slate-700">{{ count($results) }} resultado(s)</h2>
    <ul class="grid gap-3 md:grid-cols-2">
        @forelse($results as $prospect)
            <li class="card flex flex-col gap-3 p-4">
                <div class="min-w-0 break-words">
                    <div class="font-bold text-slate-900">{{ $prospect['name'] }}</div>
                    <div class="mt-1 text-xs text-slate-500">{{ implode(' · ', array_filter([$prospect['address'], $prospect['email']])) ?: 'Sin dirección publicada' }}</div>
                    @if($prospect['website'])
                        <a href="{{ $prospect['website'] }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-indigo-700 hover:underline">{{ $prospect['website'] }}</a>
                    @endif
                </div>
                <div class="mt-auto flex flex-wrap items-center justify-between gap-2">
                    <span class="badge {{ $prospect['phone'] ? 'badge-ok' : 'badge-muted' }}">{{ $prospect['phone'] ?: 'Sin teléfono' }}</span>
                    <form action="{{ route('master.prospects.add') }}" method="POST">
                        @csrf
                        @foreach($prospect as $field => $value)
                            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                        @endforeach
                        <button type="submit" class="btn btn-primary">Agregar al CRM</button>
                    </form>
                </div>
            </li>
        @empty
            <li class="empty md:col-span-2">No se encontraron negocios. Prueba otra zona o un radio mayor.</li>
        @endforelse
    </ul>
@endif
@endsection
