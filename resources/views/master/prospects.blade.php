@extends('layouts.master')

@section('title', 'Prospectos — Superadmin Aisy')
@section('heading', 'Prospectos')
@section('subtitle', 'Negocios con página propia encontrados en Google Maps, analizados y listos para un mensaje.')

@section('actions')
    <span class="badge {{ $today >= $limit ? 'badge-bad' : 'badge-info' }}">Hoy: {{ $today }} de {{ $limit }} contactos</span>
    <a href="{{ route('master.crm') }}" class="btn btn-soft">Ver CRM</a>
@endsection

@section('page')
@include('master._funnel')

<details class="card" @if($errors->has('json')) open @endif>
    <summary class="flex cursor-pointer items-center justify-between gap-3 p-5">
        <span>
            <span class="block font-extrabold">Importar del agente extractor</span>
            <span class="block text-xs text-slate-500">Pega el JSON que generó el agente. Los repetidos y los que ya pidieron no ser contactados se ignoran.</span>
        </span>
        <span class="btn btn-primary">Importar</span>
    </summary>
    <form action="{{ route('master.prospects.import') }}" method="POST" class="space-y-3 border-t border-slate-200 p-5">
        @csrf
        <label class="field">JSON
            <textarea name="json" rows="8" required class="input font-mono text-xs" placeholder='{"municipio": "Ecatepec", "giro": "estetica", "negocios": [{"nombre": "…", "sitio_web": "…", "telefono": "…"}]}'>{{ old('json') }}</textarea>
        </label>
        <button type="submit" class="btn btn-primary">Importar y analizar</button>
    </form>
</details>

<nav aria-label="Filtrar prospectos" class="flex gap-2 overflow-x-auto pb-1">
    @foreach(\App\Http\Controllers\MasterProspectController::TABS as $key => $label)
        <a href="{{ route('master.prospects', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif
            class="btn {{ $tab === $key ? 'btn-primary' : 'btn-soft' }}">
            {{ $label }}
            @if($key === 'seguimiento' && $dueCount)<span class="badge bg-amber-400 text-slate-900">{{ $dueCount }}</span>@endif
        </a>
    @endforeach
</nav>

@if($prospects->isEmpty())
    <p class="empty">
        @if($tab === 'hoy') No hay negocios por contactar. Importa una búsqueda del agente o espera a que termine el análisis.
        @elseif($tab === 'seguimiento') No hay recordatorios pendientes hoy.
        @else Nada por aquí todavía.
        @endif
    </p>
@else
    <ul class="grid gap-3 md:grid-cols-2">
        @foreach($prospects as $prospect)
            <li class="card flex items-start gap-4 p-4">
                @if($prospect->score !== null)
                    <span class="avatar {{ $prospect->score >= 70 ? 'bg-emerald-500' : ($prospect->score >= 40 ? 'bg-amber-500' : 'bg-rose-500') }}" title="Calificación del sitio">{{ $prospect->score }}</span>
                @else
                    <span class="avatar bg-slate-300" title="Sin calificación">–</span>
                @endif
                <div class="min-w-0 flex-1">
                    <a href="{{ route('master.prospects.show', $prospect) }}" class="font-bold text-slate-900 hover:text-indigo-700 hover:underline">{{ $prospect->name }}</a>
                    <div class="mt-0.5 truncate text-xs text-slate-500">{{ $prospect->domain }} · {{ $prospect->municipality }} · {{ $prospect->giroConfig()['label'] }}</div>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @if($prospect->analysis_status === 'pending')
                            <span class="badge badge-muted">Analizando…</span>
                        @elseif($prospect->analysis_status === 'failed')
                            <span class="badge badge-bad">No se pudo analizar</span>
                        @else
                            <span class="badge badge-info">{{ $prospect->maturity === 'sistema' ? 'Ya vende/agenda en línea' : 'Solo página' }}</span>
                        @endif
                        @if($prospect->whatsappNumber())<span class="badge badge-ok">WhatsApp</span>@endif
                        @if($prospect->contacts['form_url'] ?? null)<span class="badge badge-ok">Formulario</span>@endif
                        @if($prospect->report_opened_at)<span class="badge badge-warn">Abrió el diagnóstico</span>@endif
                        @if($prospect->stage === 'contactado')<span class="badge badge-muted">Recordatorios: {{ $prospect->follow_ups }}/{{ count(\App\Models\Prospect::FOLLOW_UP_DAYS) }}</span>@endif
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
    {{ $prospects->links() }}
@endif
@endsection
