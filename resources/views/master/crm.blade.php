@extends('layouts.master')

@section('title', 'CRM — Superadmin Aisy')
@section('heading', 'CRM de ventas')
@section('subtitle', 'Oportunidades sincronizadas con Odoo.')

@section('actions')
    <a href="{{ route('master.prospects') }}" class="btn btn-soft">Prospectos</a>
@endsection

@section('page')
@include('master._funnel')
@if($odooError)
    <div role="alert" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900">No se pudo leer Odoo. Revisa que esté encendido y recarga la página.</div>
@else
    <details class="card" @if($errors->any()) open @endif>
        <summary class="flex cursor-pointer items-center justify-between p-5">
            <span class="font-extrabold">Nueva oportunidad</span>
            <span class="btn btn-primary">+ Agregar</span>
        </summary>
        <form action="{{ route('master.crm.store') }}" method="POST" class="grid gap-4 border-t border-slate-200 p-5 sm:grid-cols-3">
            @csrf
            <label class="field">Oportunidad o negocio <input name="name" value="{{ old('name') }}" required maxlength="160" class="input"></label>
            <label class="field">Contacto <input name="contact_name" value="{{ old('contact_name') }}" class="input"></label>
            <label class="field">Teléfono <input name="phone" value="{{ old('phone') }}" class="input"></label>
            <label class="field">Correo <input name="email_from" type="email" value="{{ old('email_from') }}" class="input"></label>
            <label class="field">Ingreso esperado <input name="expected_revenue" type="number" min="0" step="0.01" value="{{ old('expected_revenue') }}" class="input"></label>
            <label class="field">Nota <input name="description" value="{{ old('description') }}" maxlength="2000" class="input"></label>
            <button type="submit" class="btn btn-primary sm:col-span-3">Crear en Odoo</button>
        </form>
    </details>

    <div class="flex snap-x gap-4 overflow-x-auto pb-4">
        @foreach($stages as $stage)
            @php($inStage = collect($leads)->filter(fn ($l) => ($l['stage_id'][0] ?? null) === $stage['id']))
            <section class="w-72 shrink-0 snap-start space-y-3 rounded-2xl bg-slate-100 p-3">
                <header class="px-1">
                    <h2 class="text-sm font-extrabold text-slate-900">{{ $stage['name'] }} ({{ $inStage->count() }})</h2>
                    <p class="text-xs font-semibold text-slate-500">${{ number_format($inStage->sum('expected_revenue'), 2) }}</p>
                </header>
                @forelse($inStage as $lead)
                    <article class="card space-y-3 p-3.5 text-xs">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ $lead['name'] }}</h3>
                            <div class="mt-1 space-y-0.5 break-words text-slate-500">
                                @foreach(['partner_name', 'contact_name', 'phone', 'email_from'] as $field)
                                    @if($lead[$field] ?? false)<div>{{ $lead[$field] }}</div>@endif
                                @endforeach
                            </div>
                            @if($lead['expected_revenue'] ?? 0)<span class="badge badge-ok mt-2">${{ number_format($lead['expected_revenue'], 2) }}</span>@endif
                        </div>
                        <form action="{{ route('master.crm.move', $lead['id']) }}" method="POST" class="flex gap-2">
                            @csrf @method('PATCH')
                            <select name="stage_id" aria-label="Etapa de {{ $lead['name'] }}" class="input min-w-0 flex-1 py-1.5 text-xs">
                                @foreach($stages as $option)
                                    <option value="{{ $option['id'] }}" @selected($option['id'] === $stage['id'])>{{ $option['name'] }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-soft py-1.5">Mover</button>
                        </form>
                        <form action="{{ route('master.crm.lose', $lead['id']) }}" method="POST" onsubmit="return confirm('¿Marcar como perdida?')">
                            @csrf
                            <button type="submit" class="cursor-pointer font-bold text-rose-700 hover:underline">Marcar perdida</button>
                        </form>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-xs text-slate-500">Sin oportunidades.</p>
                @endforelse
            </section>
        @endforeach
    </div>
@endif
@endsection
