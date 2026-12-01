@extends('layouts.app')

@section('title', 'CRM — Superadmin Aisy')

@section('content')
@php($input = 'w-full rounded-xl border border-slate-300 px-3 py-2 text-sm')
<div class="max-w-7xl mx-auto px-4 py-8 space-y-6">
    @include('master.nav')
    <h1 class="text-2xl font-extrabold">CRM de ventas <span class="text-sm font-semibold text-slate-500">sincronizado con Odoo</span></h1>

    @if($odooError)
        <div role="alert" class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm">No se pudo leer Odoo. Revisa que esté encendido y recarga la página.</div>
    @else
        <details class="bg-white rounded-2xl border border-slate-200 p-4" @if($errors->any()) open @endif>
            <summary class="text-sm font-bold cursor-pointer">+ Nueva oportunidad</summary>
            <form action="{{ route('master.crm.store') }}" method="POST" class="mt-4 grid gap-3 sm:grid-cols-3">
                @csrf
                <input name="name" value="{{ old('name') }}" required maxlength="160" placeholder="Oportunidad o negocio" aria-label="Oportunidad" class="{{ $input }}">
                <input name="contact_name" value="{{ old('contact_name') }}" placeholder="Contacto" aria-label="Contacto" class="{{ $input }}">
                <input name="phone" value="{{ old('phone') }}" placeholder="Teléfono" aria-label="Teléfono" class="{{ $input }}">
                <input name="email_from" type="email" value="{{ old('email_from') }}" placeholder="Correo" aria-label="Correo" class="{{ $input }}">
                <input name="expected_revenue" type="number" min="0" step="0.01" value="{{ old('expected_revenue') }}" placeholder="Ingreso esperado" aria-label="Ingreso esperado" class="{{ $input }}">
                <input name="description" value="{{ old('description') }}" maxlength="2000" placeholder="Nota" aria-label="Nota" class="{{ $input }}">
                <button type="submit" class="sm:col-span-3 rounded-xl bg-slate-900 text-white text-sm font-bold py-2 cursor-pointer">Crear en Odoo</button>
            </form>
        </details>

        <div class="flex gap-4 overflow-x-auto pb-4">
            @foreach($stages as $stage)
                @php($inStage = collect($leads)->filter(fn ($l) => ($l['stage_id'][0] ?? null) === $stage['id']))
                <section class="w-72 shrink-0 space-y-3">
                    <h2 class="text-sm font-bold">{{ $stage['name'] }} ({{ $inStage->count() }})</h2>
                    @forelse($inStage as $lead)
                        <article class="bg-white rounded-2xl border border-slate-200 p-3 text-xs space-y-2">
                            <div class="font-bold text-sm">{{ $lead['name'] }}</div>
                            <div class="text-slate-600 break-words">
                                @foreach(['partner_name', 'contact_name', 'phone', 'email_from'] as $field)
                                    @if($lead[$field] ?? false)<div>{{ $lead[$field] }}</div>@endif
                                @endforeach
                                @if($lead['expected_revenue'] ?? 0)<div class="font-semibold">${{ number_format($lead['expected_revenue'], 2) }}</div>@endif
                            </div>
                            <form action="{{ route('master.crm.move', $lead['id']) }}" method="POST" class="flex gap-2">
                                @csrf @method('PATCH')
                                <select name="stage_id" aria-label="Etapa de {{ $lead['name'] }}" class="flex-1 rounded-lg border border-slate-300 px-2 py-1">
                                    @foreach($stages as $option)
                                        <option value="{{ $option['id'] }}" @selected($option['id'] === $stage['id'])>{{ $option['name'] }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-2 py-1 rounded-lg bg-slate-900 text-white font-bold cursor-pointer">Mover</button>
                            </form>
                            <form action="{{ route('master.crm.lose', $lead['id']) }}" method="POST" onsubmit="return confirm('¿Marcar como perdida?')">
                                @csrf
                                <button type="submit" class="text-rose-700 font-semibold cursor-pointer">Marcar perdida</button>
                            </form>
                        </article>
                    @empty
                        <p class="text-xs text-slate-400">Sin oportunidades.</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    @endif
</div>
@endsection
