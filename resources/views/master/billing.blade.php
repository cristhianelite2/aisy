@extends('layouts.master')

@section('title', 'Planes y cobros — Superadmin Aisy')
@section('heading', 'Planes y cobros')
@section('subtitle', 'Registro de control: Aisy no cobra ni mueve dinero.')

@section('page')
@php($today = today())
@php($overdue = $pending->filter(fn ($p) => $p->due_date->lt($today)))

<div class="grid gap-3 sm:grid-cols-3">
    <div class="stat"><div class="stat-label">Por cobrar</div><div class="stat-value">${{ number_format($pending->sum('amount'), 2) }}</div></div>
    <div class="stat"><div class="stat-label">Vencido</div><div class="stat-value text-rose-700">${{ number_format($overdue->sum('amount'), 2) }}</div></div>
    <div class="stat"><div class="stat-label">Pagos pendientes</div><div class="stat-value">{{ $pending->count() }}</div></div>
</div>

<details class="card" @if($errors->any()) open @endif>
    <summary class="flex cursor-pointer items-center justify-between p-5">
        <span class="font-extrabold">Nuevo cobro</span>
        <span class="btn btn-primary">+ Registrar</span>
    </summary>
    <form action="{{ route('master.billing.payments.store') }}" method="POST" class="grid gap-4 border-t border-slate-200 p-5 sm:grid-cols-4">
        @csrf
        <label class="field">Negocio
            <select name="business_id" required class="input">
                <option value="">Elige…</option>
                @foreach($businesses as $b)<option value="{{ $b->id }}" @selected((int) old('business_id') === $b->id)>{{ $b->name }}</option>@endforeach
            </select>
        </label>
        <label class="field">Concepto <input name="concept" value="{{ old('concept') }}" required maxlength="160" class="input"></label>
        <label class="field">Monto <input name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" required class="input"></label>
        <label class="field">Vence <input name="due_date" type="date" value="{{ old('due_date') }}" required class="input"></label>
        <button type="submit" class="btn btn-primary sm:col-span-4">Registrar cobro</button>
    </form>
</details>

<section class="space-y-3">
    <h2 class="font-extrabold">Pagos pendientes</h2>
    @if($pending->isEmpty())
        <p class="empty">No hay pagos pendientes.</p>
    @else
        <ul class="card divide-y divide-slate-100">
            @foreach($pending as $payment)
                <li class="flex flex-wrap items-center gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-bold">{{ $payment->business->name }}</div>
                        <div class="text-xs text-slate-500">{{ $payment->concept }}</div>
                    </div>
                    <span class="badge {{ $payment->due_date->lt($today) ? 'badge-bad' : 'badge-muted' }}">{{ $payment->due_date->lt($today) ? 'Venció' : 'Vence' }} {{ $payment->due_date->format('d/m/Y') }}</span>
                    <span class="w-24 text-right font-extrabold">${{ number_format($payment->amount, 2) }}</span>
                    <div class="flex gap-2">
                        <form action="{{ route('master.billing.payments.paid', $payment) }}" method="POST" onsubmit="return confirm('¿Marcar como pagado?')">
                            @csrf
                            <button type="submit" class="btn btn-success">Marcar pagado</button>
                        </form>
                        <form action="{{ route('master.billing.payments.destroy', $payment) }}" method="POST" onsubmit="return confirm('¿Anular este cobro?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-soft">Anular</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="space-y-3">
    <h2 class="font-extrabold">Plan por negocio</h2>
    <div class="card divide-y divide-slate-100">
        @foreach($businesses as $b)
            <form action="{{ route('master.billing.plan', $b) }}" method="POST" class="grid items-end gap-3 p-4 sm:grid-cols-[2fr_2fr_1fr_1fr_auto]">
                @csrf @method('PATCH')
                <div class="self-center">
                    <div class="text-sm font-bold">{{ $b->name }}</div>
                    @if($b->plan_expires_at?->lt($today))
                        <span class="badge badge-bad">Plan vencido</span>
                    @elseif($b->plan_expires_at?->lte($today->copy()->addDays(7)))
                        <span class="badge badge-warn">Vence pronto</span>
                    @endif
                </div>
                <label class="field">Plan <input name="plan_name" value="{{ $b->plan_name }}" maxlength="80" class="input"></label>
                <label class="field">Precio <input name="plan_price" type="number" min="0" step="0.01" value="{{ $b->plan_price }}" class="input"></label>
                <label class="field">Vencimiento <input name="plan_expires_at" type="date" value="{{ $b->plan_expires_at?->format('Y-m-d') }}" class="input"></label>
                <button type="submit" class="btn btn-soft">Guardar</button>
            </form>
        @endforeach
    </div>
</section>

@if($paid->isNotEmpty())
    <section class="space-y-3">
        <h2 class="font-extrabold">Últimos pagados</h2>
        <ul class="card divide-y divide-slate-100 text-sm">
            @foreach($paid as $payment)
                <li class="flex flex-wrap items-center gap-3 p-4">
                    <span class="badge badge-ok">{{ $payment->paid_at->format('d/m/Y') }}</span>
                    <span class="min-w-0 flex-1">{{ $payment->business->name }} · {{ $payment->concept }}</span>
                    <span class="font-extrabold">${{ number_format($payment->amount, 2) }}</span>
                </li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
