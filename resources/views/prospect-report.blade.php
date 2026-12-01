@extends('layouts.app')

@section('title', "Diagnóstico gratuito de {$prospect->domain} — Aisy")

@push('head')
<meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
@php($color = $prospect->score >= 70 ? '#10b981' : ($prospect->score >= 40 ? '#f59e0b' : '#f43f5e'))
<main class="mx-auto max-w-2xl space-y-6 px-4 py-10 sm:py-16">
    @if(session('status'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif

    <header class="text-center">
        <p class="text-xs font-bold uppercase tracking-widest text-indigo-600">Diagnóstico gratuito</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight">{{ $prospect->name }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $prospect->domain }} · revisado el {{ $prospect->analyzed_at->format('d/m/Y') }}</p>
    </header>

    <section class="rounded-3xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200" aria-label="Calificación">
        <div class="mx-auto flex h-36 w-36 items-center justify-center rounded-full"
            style="background: conic-gradient({{ $color }} {{ $prospect->score * 3.6 }}deg, #e2e8f0 0)">
            <div class="flex h-28 w-28 flex-col items-center justify-center rounded-full bg-white">
                <span class="text-4xl font-extrabold">{{ $prospect->score }}</span>
                <span class="text-xs font-semibold text-slate-500">de 100</span>
            </div>
        </div>
        @if($strengths->isNotEmpty())
            <h2 class="mt-6 text-sm font-extrabold">Lo que su página ya hace bien</h2>
            <ul class="mt-3 flex flex-wrap justify-center gap-2">
                @foreach($strengths as $label)
                    <li class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">✓ {{ $label }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <p class="text-xs font-bold uppercase tracking-widest text-amber-600">Su mayor oportunidad</p>
        <h2 class="mt-2 text-xl font-extrabold">{{ $opportunity }}</h2>
        <p class="mt-3 text-sm leading-relaxed text-slate-600">
            Cada mensaje que no se contesta a tiempo es un cliente que se va con la competencia.
            Con <strong>Aisy</strong>, una asistente con inteligencia artificial en su WhatsApp, sus clientes pueden {{ $giro['accion'] }} a cualquier hora, y usted solo le habla como a una secretaria.
        </p>
        <ul class="mt-4 space-y-2 text-sm">
            <li>🎙️ Le escribe o le manda un audio, y ella lo hace.</li>
            <li>💬 Ella {{ $giro['beneficio'] }}.</li>
            <li>💡 Le propone ideas para vender más, sin que usted se lo pida.</li>
        </ul>
        <div class="mt-6 flex flex-col gap-3 sm:flex-row">
            @if($salesUrl)
                <a href="{{ $salesUrl }}" target="_blank" rel="noopener noreferrer" class="flex-1 rounded-xl bg-emerald-600 px-4 py-3 text-center text-sm font-bold text-white hover:bg-emerald-700">Quiero saber más por WhatsApp</a>
            @endif
            @if($demoUrl)
                <a href="{{ $demoUrl }}" target="_blank" rel="noopener" class="flex-1 rounded-xl bg-slate-100 px-4 py-3 text-center text-sm font-bold text-slate-800 hover:bg-slate-200">Así se ve un negocio de {{ mb_strtolower($giro['label']) }} con Aisy</a>
            @endif
        </div>
    </section>

    <footer id="baja" class="space-y-2 text-center text-xs text-slate-500">
        <p>Este diagnóstico solo revisa lo que cualquier visitante ve en su página de inicio.</p>
        @if($prospect->opted_out_at)
            <p class="font-semibold">No le volveremos a escribir.</p>
        @else
            <form action="{{ route('prospect.optout', $prospect->report_token) }}" method="POST">
                @csrf
                <button type="submit" class="cursor-pointer font-semibold underline hover:text-slate-800">No quiero recibir más mensajes</button>
            </form>
        @endif
    </footer>
</main>
@endsection
