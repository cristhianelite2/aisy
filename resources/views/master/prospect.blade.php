@extends('layouts.master')

@section('title', "{$prospect->name} — Prospectos")
@section('heading', $prospect->name)
@section('subtitle', "{$prospect->giroConfig()['label']} · {$prospect->municipality}" . ($prospect->address ? " · {$prospect->address}" : ''))

@section('actions')
    <a href="{{ route('master.prospects') }}" class="btn btn-soft">← Prospectos</a>
    @if($prospect->analysis_status === 'done')
        <a href="{{ route('prospect.report', $prospect->report_token) }}" target="_blank" rel="noopener" class="btn btn-soft">Ver su diagnóstico</a>
    @endif
@endsection

@section('page')
<div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
    <div class="space-y-6">
        <section class="card space-y-4 p-5" aria-labelledby="message-title">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="message-title" class="font-extrabold">{{ $next['kind'] ?? 'Mensaje' }}</h2>
                <span class="badge {{ $today >= $limit ? 'badge-bad' : 'badge-info' }}">Hoy: {{ $today }} de {{ $limit }}</span>
            </div>

            @if($next)
                <p class="text-xs text-slate-500">Es un borrador: revísalo, ajústalo si quieres y envíalo tú. Después márcalo como enviado.</p>
                <label class="field">Texto
                    <textarea id="draft" rows="14" class="input text-sm leading-relaxed">{{ $next['text'] }}</textarea>
                </label>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-soft" onclick="navigator.clipboard.writeText(document.getElementById('draft').value); this.textContent = 'Copiado ✓'">Copiar texto</button>
                    @foreach($channels as $key => $channel)
                        <a href="{{ $channel['url'] }}" target="_blank" rel="noopener noreferrer" class="btn {{ $loop->first ? 'btn-success' : 'btn-soft' }}"
                            @if($key === 'whatsapp') data-wa @endif>{{ $channel['label'] }}</a>
                    @endforeach
                    @if(!$channels)<span class="badge badge-warn">No se encontró WhatsApp, formulario ni correo: revisa su página.</span>@endif
                </div>
                <form action="{{ route('master.prospects.sent', $prospect) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary w-full" @disabled($today >= $limit)>Ya lo envié</button>
                </form>
            @elseif($prospect->opted_out_at)
                <p class="empty">Pidió no ser contactado ({{ $prospect->opted_out_at->format('d/m/Y') }}). No se le volverá a escribir.</p>
            @elseif($prospect->analysis_status !== 'done')
                <p class="empty">El mensaje se arma cuando termine el análisis de su página.</p>
            @elseif($prospect->stage === 'contactado')
                <p class="empty">
                    @if($prospect->follow_ups >= count(\App\Models\Prospect::FOLLOW_UP_DAYS))
                        Ya se enviaron todos los recordatorios. Si no responde, márcalo como "No contactar".
                    @else
                        El siguiente recordatorio toca el {{ $prospect->contacted_at->copy()->addDays(\App\Models\Prospect::FOLLOW_UP_DAYS[$prospect->follow_ups])->format('d/m/Y') }}.
                    @endif
                </p>
            @else
                <p class="empty">Ya respondió: sigue la conversación desde tu WhatsApp o el CRM.</p>
            @endif
        </section>

        @if($prospect->analysis_status === 'done')
            <section class="card p-5" aria-labelledby="diag-title">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="diag-title" class="font-extrabold">Diagnóstico interno</h2>
                    <span class="badge badge-info">{{ $prospect->score }}/100 · {{ $prospect->maturity === 'sistema' ? 'Ofrecer llamada' : 'Ofrecer mensaje' }}</span>
                </div>
                <p class="mt-2 text-sm"><span class="font-bold">Oportunidad que se le menciona:</span> {{ $opportunity }}</p>
                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                    @foreach($prospect->analysis['checks'] as $check)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span>{{ $check['ok'] ? '✅' : '❌' }} {{ $check['label'] }} @if($check['internal'])<span class="badge badge-muted">solo interno</span>@endif</span>
                            <span class="text-xs text-slate-400">{{ $check['weight'] }} pts</span>
                        </li>
                    @endforeach
                </ul>
                @if($prospect->analysis['generator'] ?? '')<p class="mt-3 text-xs text-slate-500">Hecha con: {{ $prospect->analysis['generator'] }}</p>@endif
            </section>
        @elseif($prospect->analysis_status === 'failed')
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800">No se pudo analizar: {{ $prospect->analysis['error'] ?? 'error desconocido' }}</div>
        @endif
    </div>

    <aside class="space-y-6">
        <section class="card space-y-2 p-5 text-sm" aria-labelledby="contact-title">
            <h2 id="contact-title" class="font-extrabold">Contacto</h2>
            <a href="{{ $prospect->website }}" target="_blank" rel="noopener noreferrer" class="block break-all font-semibold text-indigo-700 hover:underline">{{ $prospect->website }}</a>
            @if($prospect->phone)<div>📞 {{ $prospect->phone }} <span class="text-xs text-slate-400">(Maps)</span></div>@endif
            @if($prospect->contacts['whatsapp'] ?? null)<div>💬 {{ $prospect->contacts['whatsapp'] }} <span class="text-xs text-slate-400">(su página)</span></div>@endif
            @foreach($prospect->contacts['emails'] ?? [] as $email)<div class="break-all">✉️ {{ $email }}</div>@endforeach
            @foreach($prospect->contacts['phones'] ?? [] as $phone)<div>📞 {{ $phone }} <span class="text-xs text-slate-400">(su página)</span></div>@endforeach
            @if($prospect->rating)<div>⭐ {{ $prospect->rating }} ({{ $prospect->reviews_count ?? 0 }} reseñas)</div>@endif
            @if($prospect->report_opened_at)<div class="badge badge-warn">Abrió su diagnóstico {{ $prospect->report_views }} vez/veces</div>@endif
        </section>

        <section class="card space-y-3 p-5" aria-labelledby="stage-title">
            <h2 id="stage-title" class="font-extrabold">Etapa: {{ \App\Models\Prospect::STAGES[$prospect->stage] }}</h2>
            @foreach(['respondio' => 'Respondió', 'llamada' => 'Llamada agendada', 'cliente' => 'Es cliente'] as $stage => $label)
                <form action="{{ route('master.prospects.stage', $prospect) }}" method="POST">
                    @csrf
                    <input type="hidden" name="stage" value="{{ $stage }}">
                    <button type="submit" class="btn btn-soft w-full" @disabled($prospect->stage === $stage || $prospect->opted_out_at)>{{ $label }}</button>
                </form>
            @endforeach
            @unless($prospect->opted_out_at)
                <form action="{{ route('master.prospects.stage', $prospect) }}" method="POST" onsubmit="return confirm('No se le volverá a escribir. ¿Continuar?')">
                    @csrf
                    <input type="hidden" name="stage" value="descartado">
                    <button type="submit" class="btn btn-danger w-full">Pidió no ser contactado</button>
                </form>
            @endunless
            <form action="{{ route('master.prospects.reanalyze', $prospect) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-soft w-full">Volver a analizar su página</button>
            </form>
        </section>
    </aside>
</div>

<script>
    // El enlace de WhatsApp lleva el texto editado, no el original.
    document.getElementById('draft')?.addEventListener('input', (e) => {
        const link = document.querySelector('[data-wa]');
        if (link) link.href = link.href.split('?')[0] + '?text=' + encodeURIComponent(e.target.value);
    });
</script>
@endsection
