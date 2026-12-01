@extends('layouts.app')

@section('title', 'Planes y cobros — Superadmin Aisy')

@section('content')
@php($input = 'w-full rounded-xl border border-slate-300 px-3 py-2 text-sm')
@php($today = now()->startOfDay())
<div class="max-w-5xl mx-auto px-4 py-8 space-y-6">
    @include('master.nav')
    <h1 class="text-2xl font-extrabold">Planes y cobros</h1>
    <p class="text-xs text-slate-500">Es un registro de control: Aisy no cobra ni mueve dinero.</p>

    <div class="grid gap-3 sm:grid-cols-2">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Pendiente de cobro</div>
            <div class="text-2xl font-extrabold">${{ number_format($pending->sum('amount'), 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">De eso, vencido</div>
            <div class="text-2xl font-extrabold text-rose-700">${{ number_format($pending->filter(fn ($p) => $p->due_date->lt($today))->sum('amount'), 2) }}</div>
        </div>
    </div>

    <form action="{{ route('master.billing.payments.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-4 grid gap-3 sm:grid-cols-5">
        @csrf
        <select name="business_id" required aria-label="Negocio" class="{{ $input }}">
            <option value="">Negocio…</option>
            @foreach($businesses as $b)<option value="{{ $b->id }}" @selected((int) old('business_id') === $b->id)>{{ $b->name }}</option>@endforeach
        </select>
        <input name="concept" value="{{ old('concept') }}" required maxlength="160" placeholder="Concepto" aria-label="Concepto" class="{{ $input }}">
        <input name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" required placeholder="Monto" aria-label="Monto" class="{{ $input }}">
        <input name="due_date" type="date" value="{{ old('due_date') }}" required aria-label="Fecha de vencimiento" class="{{ $input }}">
        <button type="submit" class="rounded-xl bg-slate-900 text-white text-sm font-bold py-2 cursor-pointer">Registrar cobro</button>
    </form>

    <section class="space-y-2">
        <h2 class="font-bold">Pagos pendientes ({{ $pending->count() }})</h2>
        @forelse($pending as $payment)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                <div>
                    <span class="font-bold">{{ $payment->business->name }}</span> · {{ $payment->concept }} · ${{ number_format($payment->amount, 2) }}
                    <div class="text-xs {{ $payment->due_date->lt($today) ? 'text-rose-700 font-bold' : 'text-slate-500' }}">
                        {{ $payment->due_date->lt($today) ? 'Venció' : 'Vence' }} el {{ $payment->due_date->format('d/m/Y') }}
                    </div>
                </div>
                <div class="flex gap-2">
                    <form action="{{ route('master.billing.payments.paid', $payment) }}" method="POST" onsubmit="return confirm('¿Marcar como pagado?')">
                        @csrf
                        <button type="submit" class="px-3 py-2 rounded-xl bg-emerald-700 text-white text-xs font-bold cursor-pointer">Marcar pagado</button>
                    </form>
                    <form action="{{ route('master.billing.payments.destroy', $payment) }}" method="POST" onsubmit="return confirm('¿Anular este cobro?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-3 py-2 rounded-xl bg-slate-100 text-xs font-bold cursor-pointer">Anular</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">No hay pagos pendientes.</p>
        @endforelse
    </section>

    <section class="space-y-2">
        <h2 class="font-bold">Plan por negocio</h2>
        @foreach($businesses as $b)
            <form action="{{ route('master.billing.plan', $b) }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-4 grid gap-3 sm:grid-cols-5 items-center">
                @csrf @method('PATCH')
                <div class="text-sm font-bold">
                    {{ $b->name }}
                    @if($b->plan_expires_at?->lt($today))
                        <span class="block text-xs text-rose-700">Plan vencido</span>
                    @elseif($b->plan_expires_at?->lte($today->copy()->addDays(7)))
                        <span class="block text-xs text-amber-700">Vence pronto</span>
                    @endif
                </div>
                <input name="plan_name" value="{{ $b->plan_name }}" maxlength="80" placeholder="Plan" aria-label="Plan de {{ $b->name }}" class="{{ $input }}">
                <input name="plan_price" type="number" min="0" step="0.01" value="{{ $b->plan_price }}" placeholder="Precio" aria-label="Precio de {{ $b->name }}" class="{{ $input }}">
                <input name="plan_expires_at" type="date" value="{{ $b->plan_expires_at?->format('Y-m-d') }}" aria-label="Vencimiento de {{ $b->name }}" class="{{ $input }}">
                <button type="submit" class="rounded-xl bg-slate-100 text-sm font-bold py-2 cursor-pointer">Guardar</button>
            </form>
        @endforeach
    </section>

    @if($paid->isNotEmpty())
        <section class="space-y-1 text-sm">
            <h2 class="font-bold">Últimos pagados</h2>
            @foreach($paid as $payment)
                <div class="text-slate-600">{{ $payment->paid_at->format('d/m/Y') }} · {{ $payment->business->name }} · {{ $payment->concept }} · ${{ number_format($payment->amount, 2) }}</div>
            @endforeach
        </section>
    @endif
</div>
@endsection
