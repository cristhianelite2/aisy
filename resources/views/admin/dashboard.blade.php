@extends('layouts.app')

@section('title', "Panel · {$business->name} — Aisy")

@push('head')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
@if($business->branch === 'estetica')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/es.global.min.js"></script>
@endif
<style>
    :root { --bp: {{ $business->primary_color ?: '#0ea5e9' }}; --bs: {{ $business->secondary_color ?: '#6366f1' }}; }
    body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
    .safe-bottom { padding-bottom: env(safe-area-inset-bottom, 0px); }
    @media (max-width: 1023px) {
        input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        select,
        textarea {
            font-size: 16px !important;
        }
    }
    .fc .fc-header-toolbar {
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .fc .fc-toolbar-chunk {
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }
    .fc .fc-button-primary {
        background-color: var(--bp);
        border-color: var(--bp);
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: capitalize;
    }
    .fc .fc-button-primary:hover, .fc .fc-button-primary.fc-button-active {
        background-color: #0f172a;
        border-color: #0f172a;
    }
    .fc .fc-toolbar-title { font-size: 1rem !important; font-weight: 800; text-transform: capitalize; }
    @media (max-width: 639px) {
        .fc .fc-toolbar-title { font-size: 0.9rem !important; }
        .fc .fc-button { padding: 0.35rem 0.55rem !important; font-size: 0.75rem !important; }
    }
</style>
@endpush

@php
    $branchLabel = match($business->branch) {
        'estetica' => 'Estética',
        'comandas' => 'Comandas',
        default => 'Tienda',
    };
    $opLabels = [
        'appointment' => 'Cita',
        'sale' => 'Venta',
        'comanda' => 'Comanda',
        'promotion' => 'Promoción',
    ];
    $statusLabels = [
        'pending' => 'Pendiente',
        'preparing' => 'En preparación',
        'ready' => 'Lista',
        'confirmed' => 'Confirmada',
        'shipped' => 'Enviada',
        'completed' => 'Completada',
        'cancelled' => 'Cancelada',
    ];
    $calendarEvents = $operations
        ->where('operation_type', 'appointment')
        ->map(function ($op) use ($business) {
            $start = $op->scheduled_at ?: $op->created_at;
            $service = $op->items[0]['name'] ?? 'Cita';
            return [
                'id' => $op->id,
                'title' => "{$op->customer_name} · {$service} (Ref. #" . ($op->odoo_record_id ?? $op->id) . ")",
                'start' => $start->toIso8601String(),
                'end' => $start->copy()->addMinutes(45)->toIso8601String(),
                'color' => $business->primary_color ?: '#0ea5e9',
            ];
        })->values();
@endphp

@section('content')
@php
    $operacionIcon = $business->branch === 'estetica' ? '📅' : ($business->branch === 'comandas' ? '🍳' : '🚚');
    $operacionLabel = $business->branch === 'estetica' ? 'Agenda y Citas' : ($business->branch === 'comandas' ? 'Cocina, Mesas y QR' : 'Envíos y Métricas');
    $operacionShort = $business->branch === 'estetica' ? 'Agenda' : ($business->branch === 'comandas' ? 'Cocina' : 'Envíos');
@endphp
<div class="min-h-screen bg-slate-50 flex flex-col lg:flex-row overflow-x-clip">
    {{-- Mobile Sticky Header --}}
    <header class="lg:hidden sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between gap-2.5">
        <div class="flex items-center gap-2.5 min-w-0">
            <button type="button" id="mobile-menu-toggle" onclick="toggleMobileMenu()"
                aria-label="Abrir menú" aria-expanded="false" aria-controls="admin-sidebar"
                class="w-10 h-10 rounded-xl border border-slate-200 bg-slate-50 active:bg-slate-200 flex items-center justify-center text-slate-700 shrink-0 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-white text-xs font-extrabold shadow-sm shrink-0"
                  style="background: linear-gradient(135deg, var(--bp), var(--bs));">
                {{ mb_strtoupper(mb_substr($business->name, 0, 1)) }}
            </span>
            <div class="min-w-0">
                <div class="font-extrabold text-sm text-slate-900 truncate leading-tight">{{ $business->name }}</div>
                <div id="mobile-active-tab-label" class="text-[11px] font-medium text-slate-500 truncate">Resumen e IA</div>
            </div>
        </div>
        <a href="{{ route('business.landing', ['slug' => $business->slug]) }}" target="_blank"
           class="px-3 py-2 rounded-xl text-xs font-bold text-white shadow-sm shrink-0" style="background: var(--bp)">
            🌐 Sitio
        </a>
    </header>

    {{-- Mobile Drawer Backdrop --}}
    <div id="mobile-menu-backdrop" onclick="closeMobileMenu()"
         class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] opacity-0 pointer-events-none transition-opacity duration-200 lg:hidden"
         aria-hidden="true"></div>

    {{-- Sidebar (Slide-over Drawer on Mobile, Sticky Sidebar on Desktop) --}}
    <aside id="admin-sidebar"
           class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] -translate-x-full transition-transform duration-200 ease-out lg:static lg:translate-x-0 lg:w-64 lg:z-auto bg-white border-r border-slate-200 p-5 flex flex-col justify-between shrink-0 lg:sticky lg:top-0 lg:h-screen overflow-y-auto shadow-2xl lg:shadow-none">
        <div class="space-y-5 lg:space-y-6">
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl flex items-center justify-center text-white font-extrabold shadow-sm shrink-0"
                          style="background: linear-gradient(135deg, var(--bp), var(--bs));">
                        {{ mb_strtoupper(mb_substr($business->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <h1 class="font-extrabold text-sm text-slate-900 truncate">{{ $business->name }}</h1>
                        <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                            <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-100 font-semibold text-slate-700">{{ $branchLabel }}</span>
                            <span class="text-[11px] font-mono text-slate-400">Ref. #{{ $business->odoo_company_id }}</span>
                        </div>
                    </div>
                </div>
                <button type="button" onclick="closeMobileMenu()" aria-label="Cerrar menú"
                    class="lg:hidden w-9 h-9 rounded-xl bg-slate-100 active:bg-slate-200 flex items-center justify-center text-slate-600 shrink-0 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="lg:hidden px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                Propietario: <strong class="text-slate-900">{{ $business->owner_name }}</strong>
            </div>

            <nav class="flex flex-col gap-1.5" aria-label="Navegación principal">
                <button type="button" onclick="switchTab('resumen')" data-tab-btn="resumen" data-tab-title="Resumen e IA"
                    class="tab-btn w-full text-left flex items-center gap-3 px-3.5 py-3 lg:py-2.5 rounded-xl text-sm lg:text-xs font-bold whitespace-nowrap cursor-pointer bg-slate-900 text-white transition-colors">
                    <span class="text-base lg:text-sm">📊</span> Resumen e IA
                </button>
                <button type="button" onclick="switchTab('operacion')" data-tab-btn="operacion" data-tab-title="{{ $operacionLabel }}"
                    class="tab-btn w-full text-left flex items-center gap-3 px-3.5 py-3 lg:py-2.5 rounded-xl text-sm lg:text-xs font-bold whitespace-nowrap cursor-pointer text-slate-600 hover:bg-slate-100 transition-colors">
                    <span class="text-base lg:text-sm">{{ $operacionIcon }}</span> {{ $operacionLabel }}
                </button>
                <button type="button" onclick="switchTab('ventas')" data-tab-btn="ventas" data-tab-title="Cobro y Promos"
                    class="tab-btn w-full text-left flex items-center gap-3 px-3.5 py-3 lg:py-2.5 rounded-xl text-sm lg:text-xs font-bold whitespace-nowrap cursor-pointer text-slate-600 hover:bg-slate-100 transition-colors">
                    <span class="text-base lg:text-sm">💳</span> Cobro y Promos
                </button>
                <button type="button" onclick="switchTab('catalogo')" data-tab-btn="catalogo" data-tab-title="Servicios y Productos"
                    class="tab-btn w-full text-left flex items-center gap-3 px-3.5 py-3 lg:py-2.5 rounded-xl text-sm lg:text-xs font-bold whitespace-nowrap cursor-pointer text-slate-600 hover:bg-slate-100 transition-colors">
                    <span class="text-base lg:text-sm">📦</span> Servicios y Productos
                </button>
                <button type="button" onclick="switchTab('canales')" data-tab-btn="canales" data-tab-title="WhatsApp, Redes y Maps"
                    class="tab-btn w-full text-left flex items-center gap-3 px-3.5 py-3 lg:py-2.5 rounded-xl text-sm lg:text-xs font-bold whitespace-nowrap cursor-pointer text-slate-600 hover:bg-slate-100 transition-colors">
                    <span class="text-base lg:text-sm">📣</span> WhatsApp, Redes y Maps
                </button>
                <button type="button" onclick="switchTab('config')" data-tab-btn="config" data-tab-title="Módulos y Sitio Web"
                    class="tab-btn w-full text-left flex items-center gap-3 px-3.5 py-3 lg:py-2.5 rounded-xl text-sm lg:text-xs font-bold whitespace-nowrap cursor-pointer text-slate-600 hover:bg-slate-100 transition-colors">
                    <span class="text-base lg:text-sm">⚙️</span> Módulos y Sitio Web
                </button>
            </nav>
        </div>

        <div class="flex flex-col gap-2 pt-4 mt-5 border-t border-slate-200">
            <a href="{{ route('business.landing', ['slug' => $business->slug]) }}" target="_blank"
               class="text-center py-2.5 px-3 rounded-xl text-xs font-bold text-white shadow-sm" style="background: var(--bp)">
                🌐 Ver Sitio Público
            </a>
            <button type="button" onclick="triggerDeadTimes()"
               class="py-2.5 lg:py-2 px-3 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold cursor-pointer">
                ⚡ Detectar Tiempos Muertos
            </button>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2.5 lg:py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                    Cerrar sesión
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <main class="flex-1 p-4 sm:p-6 lg:p-8 pb-24 lg:pb-8 max-w-6xl w-full min-w-0 mx-auto space-y-5 lg:space-y-6">
        {{-- TAB 1: RESUMEN E IA --}}
        <div data-tab-panel="resumen" class="tab-panel space-y-5 lg:space-y-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm min-w-0">
                    <div class="text-xs font-medium text-slate-500">Ventas de Hoy</div>
                    <div class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1 truncate">${{ number_format($metrics['sales_today'], 2) }}</div>
                </div>
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm min-w-0">
                    <div class="text-xs font-medium text-slate-500">Órdenes de Hoy</div>
                    <div class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1 truncate">{{ $metrics['orders_today'] }}</div>
                </div>
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm min-w-0">
                    <div class="text-xs font-medium text-slate-500">Ventas últimos 7 días</div>
                    <div class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1 truncate">${{ number_format($metrics['sales_week'], 2) }}</div>
                </div>
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm min-w-0">
                    <div class="text-xs font-medium text-slate-500">
                        @if($business->branch === 'estetica') Citas Próximas
                        @elseif($business->branch === 'comandas') Comandas Activas
                        @else Catálogo Activo @endif
                    </div>
                    <div class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1 truncate">
                        @if($business->branch === 'estetica') {{ $metrics['upcoming_appointments'] }}
                        @elseif($business->branch === 'comandas') {{ $metrics['active_comandas'] }}
                        @else {{ $metrics['catalog_count'] }} @endif
                    </div>
                </div>
            </div>

            <div class="grid lg:grid-cols-2 gap-5 lg:gap-6">
                <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div class="flex items-center gap-2 min-w-0">
                                <h2 class="font-bold text-slate-900">🤖 Asistente IA (Mismo cerebro que WhatsApp)</h2>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-bold text-emerald-700 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Proactivo
                                </span>
                            </div>
                            <button type="button" onclick="proposeNextGrowthTopic()"
                                class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 cursor-pointer shrink-0">
                                💡 Otra idea
                            </button>
                        </div>
                        <div id="chat-log" class="h-64 sm:h-72 overflow-y-auto space-y-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs mb-3">
                            @php $firstProactive = $proactiveInitiatives[0] ?? null; @endphp
                            @if($firstProactive)
                                <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-2 shadow-xs" data-proactive-card="{{ $firstProactive['id'] }}">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white" style="background: var(--bp)">{{ $firstProactive['badge'] }}</span>
                                        <span class="text-[11px] font-bold text-slate-800">{{ $firstProactive['title'] }}</span>
                                    </div>
                                    <p class="text-slate-700 leading-relaxed">{{ $firstProactive['message'] }}</p>
                                    @if(!empty($firstProactive['actions']))
                                        <div class="flex flex-wrap gap-1.5 pt-1">
                                            @foreach($firstProactive['actions'] as $action)
                                                <button type="button"
                                                    onclick="runProactiveAction({{ \Illuminate\Support\Js::from($action['type']) }}, {{ \Illuminate\Support\Js::from($action['value']) }})"
                                                    class="text-[11px] font-bold px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-900 hover:text-white hover:border-slate-900 transition-colors cursor-pointer">
                                                    {{ $action['label'] }}
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="p-3 rounded-xl bg-white border border-slate-200">
                                    ¡Hola {{ $business->owner_name }}! Pídeme cobrar una venta, agendar una cita, consultar ventas o crear un anuncio para redes.
                                </div>
                            @endif
                        </div>
                    </div>
                    <div>
                        <form onsubmit="sendAssistant(event)" class="flex gap-2">
                            <input type="text" id="chat-input" placeholder="Responde al asistente o pide una acción..."
                                class="flex-1 min-w-0 rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-sky-500">
                            <button type="submit" class="px-4 sm:px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold shrink-0 cursor-pointer">Enviar</button>
                        </form>
                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            <button type="button" onclick="quickPrompt('¿Qué necesita mi negocio para crecer hoy?')" class="text-xs px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 cursor-pointer">🚀 ¿Cómo crecer hoy?</button>
                            <button type="button" onclick="quickPrompt('¿Cuánto vendí hoy?')" class="text-xs px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 cursor-pointer">📊 Ventas de hoy</button>
                            <button type="button" onclick="quickPrompt('Créame un anuncio de 20% de descuento para redes')" class="text-xs px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 cursor-pointer">🎨 Crear anuncio IA</button>
                        </div>
                    </div>
                </section>

                <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
                    <h2 class="font-bold text-slate-900">📋 Movimientos y Ventas Recientes</h2>
                    @if($operations->isEmpty())
                        <div class="p-6 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-500">
                            Aún no hay movimientos registrados. Usa el Asistente IA o la pestaña de Ventas.
                        </div>
                    @else
                        <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                            @foreach($operations as $op)
                                <div class="p-3 rounded-xl border border-slate-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 break-words">
                                            Ref. #{{ $op->odoo_record_id ?? $op->id }} · {{ $opLabels[$op->operation_type] ?? $op->operation_type }} {{ $op->table_label ? "({$op->table_label})" : '' }}
                                        </div>
                                        <div class="text-slate-600 break-words">
                                            {{ $op->customer_name }} · ${{ number_format($op->total_amount, 2) }}
                                            @if($op->scheduled_at) · {{ $op->scheduled_at->format('d/m H:i') }} @endif
                                        </div>
                                    </div>
                                    <span class="self-start sm:self-center shrink-0 px-2.5 py-1 rounded-full bg-slate-100 font-semibold text-slate-700">
                                        {{ $statusLabels[$op->status] ?? $op->status }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="pt-3 border-t border-slate-100">
                        <div class="text-xs font-bold text-slate-700 mb-2">🧠 Memoria IA y Bitácora</div>
                        <div class="space-y-1.5 max-h-36 overflow-y-auto">
                            @foreach($activities->take(5) as $act)
                                <div class="text-[11px] p-2 rounded-lg bg-slate-50 border border-slate-200">
                                    <span class="font-bold text-slate-800">{{ str_replace('Odoo', 'Sistema', $act->title) }}</span>
                                    <span class="text-slate-500"> — {{ str_replace('Odoo', 'Sistema', $act->details) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- TAB 2: OPERACIÓN DEL GIRO (Agenda / KDS+Mesas+QR / Envíos+Estadísticas) --}}
        <div data-tab-panel="operacion" class="tab-panel hidden space-y-5 lg:space-y-6">
            @if($business->branch === 'estetica')
                @if($business->isFeatureEnabled('agenda'))
                    <div class="grid lg:grid-cols-3 gap-5 lg:gap-6">
                        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4 h-fit">
                            <h2 class="font-bold text-slate-900">📅 Agendar Nueva Cita</h2>
                            <form onsubmit="submitAppointment(event)" class="space-y-3 text-xs">
                                <div>
                                    <label class="block font-semibold text-slate-600 mb-1">Cliente *</label>
                                    <input type="text" id="appt-customer" required placeholder="Nombre del cliente" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-600 mb-1">WhatsApp</label>
                                    <input type="text" id="appt-phone" placeholder="52155..." class="w-full rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-600 mb-1">Servicio</label>
                                    <select id="appt-service" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2">
                                        @foreach($catalog as $item)
                                            <option value="{{ $item->name }}">{{ $item->name }} (${{ number_format($item->price, 0) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-600 mb-1">Fecha y Hora</label>
                                    <input type="datetime-local" id="appt-date" value="{{ now()->addDay()->setTime(12, 0)->format('Y-m-d\TH:i') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2">
                                </div>
                                <button type="submit" class="w-full py-3 lg:py-2.5 rounded-xl text-white font-bold cursor-pointer" style="background: var(--bp)">
                                    Guardar Cita en Calendario
                                </button>
                            </form>
                        </section>

                        <section class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 min-w-0">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                                <div>
                                    <h2 class="font-bold text-slate-900">Calendario de Citas</h2>
                                    <p class="text-xs text-slate-500">Cambia entre vista diaria, semanal o mensual.</p>
                                </div>
                                <div class="grid grid-cols-3 sm:flex items-center gap-1 bg-slate-100 p-1 rounded-xl w-full sm:w-auto">
                                    <button type="button" data-cal-view="timeGridDay" onclick="setCalView('timeGridDay', this)" class="cal-view-btn px-3 py-2 sm:py-1.5 rounded-lg text-xs font-bold text-slate-700 cursor-pointer">Diario</button>
                                    <button type="button" data-cal-view="timeGridWeek" onclick="setCalView('timeGridWeek', this)" class="cal-view-btn px-3 py-2 sm:py-1.5 rounded-lg text-xs font-bold bg-white text-slate-900 shadow-sm cursor-pointer">Semanal</button>
                                    <button type="button" data-cal-view="dayGridMonth" onclick="setCalView('dayGridMonth', this)" class="cal-view-btn px-3 py-2 sm:py-1.5 rounded-lg text-xs font-bold text-slate-700 cursor-pointer">Mensual</button>
                                </div>
                            </div>
                            <div id="agenda-calendar" class="min-h-[420px]"></div>
                        </section>
                    </div>
                @else
                    <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 text-center text-sm text-slate-500">El módulo <strong>Agenda de Citas</strong> está apagado. Enciéndelo en la pestaña "Módulos y Sitio Web".</div>
                @endif
            @endif

            @if($business->branch === 'comandas')
                <div class="grid lg:grid-cols-2 gap-5 lg:gap-6">
                    @if($business->isFeatureEnabled('comandas_kds'))
                        @php $kdsOrders = $operations->where('operation_type', 'comanda')->whereIn('status', ['pending', 'preparing', 'ready']); @endphp
                        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-3">
                            <h2 class="font-bold text-slate-900">🍳 Pantalla de Cocina (KDS)</h2>
                            @if($kdsOrders->isEmpty())
                                <p class="text-xs text-slate-500">No hay comandas activas en cocina.</p>
                            @else
                                <div class="space-y-2.5">
                                    @foreach($kdsOrders as $kds)
                                        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-900 break-words">Ref. #{{ $kds->odoo_record_id ?? $kds->id }} · {{ $kds->table_label ?: $kds->customer_name }}</div>
                                                <div class="text-slate-600">${{ number_format($kds->total_amount, 2) }} · {{ $statusLabels[$kds->status] ?? $kds->status }}</div>
                                            </div>
                                            <div class="flex flex-wrap gap-1.5">
                                                @if($kds->status !== 'ready')
                                                    <button type="button" onclick="updateOpStatus({{ $kds->id }}, 'ready')" class="px-3 py-1.5 rounded-lg bg-amber-500 text-white font-bold cursor-pointer">Marcar Lista</button>
                                                @endif
                                                <button type="button" onclick="updateOpStatus({{ $kds->id }}, 'completed')" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold cursor-pointer">Entregada</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif

                    @if($business->isFeatureEnabled('mesas'))
                        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-3">
                            <h2 class="font-bold text-slate-900">🪑 Control de Mesas</h2>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                                @for($m = 1; $m <= 6; $m++)
                                    @php
                                        $tableName = "Mesa {$m}";
                                        $activeTable = $operations->where('operation_type', 'comanda')->where('table_label', $tableName)->whereIn('status', ['pending', 'preparing', 'ready'])->first();
                                    @endphp
                                    <button type="button" onclick="selectTable('{{ $tableName }}'); switchTab('ventas')"
                                        class="p-3.5 rounded-xl border text-left cursor-pointer {{ $activeTable ? 'bg-amber-50 border-amber-300' : 'bg-slate-50 border-slate-200 hover:bg-slate-100' }}">
                                        <div class="font-bold text-slate-900">{{ $tableName }}</div>
                                        <div class="text-[11px] {{ $activeTable ? 'text-amber-800 font-semibold' : 'text-slate-500' }}">
                                            {{ $activeTable ? 'Ocupada ($' . number_format($activeTable->total_amount, 0) . ')' : 'Libre' }}
                                        </div>
                                    </button>
                                @endfor
                            </div>
                        </section>
                    @endif
                </div>

                @if($business->isFeatureEnabled('menu_qr'))
                    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="font-bold text-slate-900">📱 Menú Digital QR</h2>
                            <a href="{{ route('business.landing', ['slug' => $business->slug]) }}#catalogo" target="_blank" class="text-xs font-bold text-sky-600 hover:underline">Abrir Menú Público →</a>
                        </div>
                        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 sm:gap-6 p-4 rounded-xl bg-slate-50 border border-slate-200 text-center sm:text-left">
                            <div id="menu-qr-canvas" class="bg-white p-2.5 rounded-xl border border-slate-200 shrink-0"></div>
                            <div class="space-y-2.5 text-xs min-w-0">
                                <div class="font-bold text-slate-800 text-sm">QR listo para imprimir en tus mesas</div>
                                <div class="text-slate-500 break-all">{{ url("/{$business->slug}#catalogo") }}</div>
                                <div class="flex flex-wrap justify-center sm:justify-start gap-2">
                                    <button type="button" onclick="downloadMenuQr()" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white font-bold cursor-pointer">📥 Descargar PNG</button>
                                    <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-slate-200 text-slate-800 font-bold cursor-pointer">🖨️ Imprimir</button>
                                    <button type="button" onclick="switchTab('catalogo')" class="px-3.5 py-2 rounded-xl text-white font-bold cursor-pointer" style="background: var(--bp)">Editar Platillos →</button>
                                </div>
                            </div>
                        </div>
                    </section>
                @endif
            @endif

            @if($business->branch === 'tienda')
                <div class="grid lg:grid-cols-2 gap-5 lg:gap-6">
                    @if($business->isFeatureEnabled('estadisticas'))
                        @php $avgTicket = $metrics['orders_today'] > 0 ? ($metrics['sales_today'] / $metrics['orders_today']) : 0; @endphp
                        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
                            <h2 class="font-bold text-slate-900">📈 Estadísticas e Insights IA</h2>
                            <div class="grid grid-cols-2 gap-3 text-xs">
                                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 min-w-0">
                                    <div class="text-slate-500">Ticket Promedio</div>
                                    <div class="text-xl font-extrabold text-slate-900 mt-1 truncate">${{ number_format($avgTicket, 2) }}</div>
                                </div>
                                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 min-w-0">
                                    <div class="text-slate-500">Ítems Activos</div>
                                    <div class="text-xl font-extrabold text-slate-900 mt-1 truncate">{{ $metrics['catalog_count'] }}</div>
                                </div>
                            </div>
                            <button type="button" onclick="switchTab('resumen'); quickPrompt('Dame un análisis de mis ventas y qué promocionar hoy')" class="w-full py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold cursor-pointer">
                                Pedir Análisis a la IA →
                            </button>
                        </section>
                    @endif

                    @if($business->isFeatureEnabled('envios'))
                        @php $shipOrders = $operations->where('operation_type', 'sale')->take(8); @endphp
                        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
                            <h2 class="font-bold text-slate-900">🚚 Gestión de Envíos</h2>
                            @if($shipOrders->isEmpty())
                                <p class="text-xs text-slate-500">Sin pedidos pendientes de envío.</p>
                            @else
                                <div class="space-y-2.5 max-h-80 overflow-y-auto">
                                    @foreach($shipOrders as $so)
                                        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-900 break-words">Ref. #{{ $so->odoo_record_id ?? $so->id }} · {{ $so->customer_name }}</div>
                                                <div class="text-slate-600">${{ number_format($so->total_amount, 2) }} · {{ $statusLabels[$so->status] ?? $so->status }}</div>
                                            </div>
                                            <div class="flex flex-wrap gap-1.5">
                                                <button type="button" onclick="updateOpStatus({{ $so->id }}, 'shipped')" class="px-3 py-1.5 rounded-lg bg-sky-600 text-white font-bold cursor-pointer">Enviada</button>
                                                <button type="button" onclick="updateOpStatus({{ $so->id }}, 'completed')" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold cursor-pointer">Entregada</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif
                </div>
            @endif
        </div>

        {{-- TAB 3: COBRO RÁPIDO / POS Y PROMOCIONES --}}
        <div data-tab-panel="ventas" class="tab-panel hidden">
            <div class="grid lg:grid-cols-2 gap-5 lg:gap-6">
                @if($business->isFeatureEnabled('ventas_pos') || $business->isFeatureEnabled('pos') || $business->isFeatureEnabled('pos_voz'))
                    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
                        <h2 class="font-bold text-slate-900">💳 Cobro Rápido / POS</h2>
                        <form onsubmit="submitPosSale(event)" class="space-y-3 text-xs">
                            <input type="text" id="pos-customer" placeholder="Cliente (o Mostrador)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                            <select id="pos-item" onchange="syncPosPrice()" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                                @foreach($catalog as $item)
                                    <option value="{{ $item->id }}" data-price="{{ $item->price }}" data-name="{{ $item->name }}">
                                        {{ $item->name }} — ${{ number_format($item->price, 2) }}
                                    </option>
                                @endforeach
                                <option value="0" data-price="150" data-name="Concepto personalizado">Otro concepto personalizado...</option>
                            </select>
                            <input type="text" id="pos-custom-name" placeholder="Nombre si es personalizado" class="hidden w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                            <div class="grid grid-cols-2 gap-3">
                                <input type="number" id="pos-qty" value="1" min="1" placeholder="Cantidad" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                                <input type="number" id="pos-price" value="{{ $catalog->first()?->price ?? 150 }}" step="0.01" placeholder="Precio ($)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                            </div>
                            @if($business->branch === 'comandas')
                                <input type="text" id="pos-table" placeholder="Mesa / Para llevar" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                            @endif
                            <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">
                                Registrar Cobro Ahora
                            </button>
                        </form>
                    </section>
                @endif

                @if($business->isFeatureEnabled('promociones'))
                    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
                        <h2 class="font-bold text-slate-900">🏷️ Crear Promoción</h2>
                        <form onsubmit="submitPromotion(event)" class="space-y-3 text-xs">
                            <input type="text" id="promo-title" required placeholder="Título (ej. 20% en Tinte Martes)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                            <input type="number" id="promo-discount" value="20" min="1" max="90" placeholder="% Descuento" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                            <textarea id="promo-desc" rows="3" placeholder="Condiciones visibles en tu sitio web..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5"></textarea>
                            <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                                Publicar Promoción en Sitio
                            </button>
                        </form>
                    </section>
                @endif
            </div>
        </div>

        {{-- TAB 4: ADMINISTRAR SERVICIOS Y PRODUCTOS (CRUD) --}}
        <div data-tab-panel="catalogo" class="tab-panel hidden">
            <section id="catalogo-admin" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">📦 Administrar Servicios y Productos</h2>
                        <p class="text-xs text-slate-500">
                            @if($business->isFeatureEnabled('catalogo_web')) Catálogo e Inventario activo. @endif
                            Agrega, edita precios, pausa o elimina los ítems visibles en tu sitio web, agenda y punto de venta.
                        </p>
                    </div>
                    <span class="text-xs px-3 py-1 rounded-full bg-slate-100 font-bold text-slate-700">{{ $catalog->count() }} registrados</span>
                </div>

                <form onsubmit="createCatalogItemFull(event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 p-3.5 sm:p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    <input type="text" id="new-cat-name" required placeholder="Nombre del servicio o producto *" class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2 bg-white">
                    <select id="new-cat-type" class="rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2 bg-white">
                        <option value="service" {{ $business->branch === 'estetica' ? 'selected' : '' }}>Servicio</option>
                        <option value="product" {{ $business->branch === 'tienda' ? 'selected' : '' }}>Producto</option>
                        <option value="consu" {{ $business->branch === 'comandas' ? 'selected' : '' }}>Platillo / Bebida</option>
                    </select>
                    <input type="number" id="new-cat-price" required step="0.01" placeholder="Precio ($) *" class="rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2 bg-white">
                    <input type="text" id="new-cat-category" placeholder="Categoría (ej. Color)" class="rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2 bg-white">
                    <button type="submit" class="sm:col-span-2 lg:col-span-1 rounded-xl text-white font-bold px-4 py-2.5 lg:py-2 cursor-pointer" style="background: var(--bp)">
                        + Agregar
                    </button>
                </form>

                @if($catalog->isEmpty())
                    <p class="text-xs text-slate-500">Aún no tienes servicios ni productos en tu catálogo.</p>
                @else
                    <div class="space-y-3 lg:space-y-0">
                        <div class="hidden lg:grid lg:grid-cols-12 gap-2 px-3 py-2 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                            <div class="col-span-3">Nombre</div>
                            <div class="col-span-1">Tipo</div>
                            <div class="col-span-2">Categoría</div>
                            <div class="col-span-1">Precio</div>
                            <div class="col-span-2">Duración / Stock</div>
                            <div class="col-span-1">Estado</div>
                            <div class="col-span-2 text-right">Acciones</div>
                        </div>
                        @foreach($catalog as $item)
                            <div id="cat-row-{{ $item->id }}"
                                 class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-3 text-xs lg:rounded-none lg:border-0 lg:border-b lg:border-slate-100 lg:bg-transparent lg:px-3 lg:py-2.5 lg:space-y-0 lg:grid lg:grid-cols-12 lg:items-center lg:gap-2">
                                <div class="lg:col-span-3">
                                    <label for="edit-name-{{ $item->id }}" class="lg:hidden block text-[11px] font-semibold text-slate-500 mb-1">Nombre</label>
                                    <input type="text" id="edit-name-{{ $item->id }}" value="{{ $item->name }}" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 lg:py-1.5 font-semibold text-slate-900">
                                </div>
                                <div class="lg:col-span-1 flex items-center justify-between lg:block">
                                    <span class="lg:hidden text-[11px] font-semibold text-slate-500">Tipo</span>
                                    <span class="capitalize text-slate-600 font-medium">
                                        {{ $item->type === 'service' ? 'Servicio' : ($item->type === 'product' ? 'Producto' : 'Platillo') }}
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5 lg:contents">
                                    <div class="lg:col-span-2">
                                        <label for="edit-cat-{{ $item->id }}" class="lg:hidden block text-[11px] font-semibold text-slate-500 mb-1">Categoría</label>
                                        <input type="text" id="edit-cat-{{ $item->id }}" value="{{ $item->category }}" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 lg:py-1.5">
                                    </div>
                                    <div class="lg:col-span-1">
                                        <label for="edit-price-{{ $item->id }}" class="lg:hidden block text-[11px] font-semibold text-slate-500 mb-1">Precio ($)</label>
                                        <input type="number" step="0.01" id="edit-price-{{ $item->id }}" value="{{ $item->price }}" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 lg:py-1.5 font-bold">
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5 items-end lg:contents">
                                    <div class="lg:col-span-2">
                                        <span class="lg:hidden block text-[11px] font-semibold text-slate-500 mb-1">{{ $item->type === 'service' ? 'Duración (min)' : 'Stock (uds)' }}</span>
                                        <div class="flex items-center gap-1.5">
                                            @if($item->type === 'service')
                                                <input type="number" id="edit-dur-{{ $item->id }}" value="{{ $item->duration_minutes ?? 45 }}" class="w-full lg:w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-2 lg:py-1.5">
                                                <span class="text-slate-500 shrink-0">min</span>
                                            @else
                                                <input type="number" id="edit-stock-{{ $item->id }}" value="{{ $item->stock_qty }}" class="w-full lg:w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-2 lg:py-1.5">
                                                <span class="text-slate-500 shrink-0">uds</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="lg:col-span-1 pb-1.5 lg:pb-0">
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" id="edit-active-{{ $item->id }}" {{ $item->active ? 'checked' : '' }} class="w-4 h-4 accent-emerald-600">
                                            <span class="font-medium text-slate-700">{{ $item->active ? 'Activo' : 'Pausado' }}</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="lg:col-span-2 grid grid-cols-2 lg:flex lg:justify-end gap-2 lg:gap-1.5 pt-1 lg:pt-0">
                                    <button type="button" onclick="saveCatalogRow({{ $item->id }}, '{{ $item->type }}')" class="px-3 py-2 lg:px-2.5 lg:py-1.5 rounded-lg bg-slate-900 text-white font-bold cursor-pointer">Guardar</button>
                                    <button type="button" onclick="deleteCatalogRow({{ $item->id }})" class="px-3 py-2 lg:px-2.5 lg:py-1.5 rounded-lg bg-rose-100 text-rose-700 font-bold cursor-pointer hover:bg-rose-200">Eliminar</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- TAB 5: WHATSAPP, REDES Y GOOGLE MAPS --}}
        <div data-tab-panel="canales" class="tab-panel hidden">
            <div class="grid md:grid-cols-3 gap-5 lg:gap-6">
                <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-3">
                    <h2 class="font-bold text-slate-900">📱 WhatsApp del Negocio</h2>
                    <p class="text-xs text-slate-500">Estado actual: <strong>{{ ($waStatus['state'] ?? '') === 'open' ? 'Conectado' : 'Desconectado' }}</strong></p>
                    <div id="admin-wa-qr" class="flex justify-center min-h-[140px] items-center bg-slate-50 rounded-xl border border-slate-200 p-3"></div>
                    <button type="button" onclick="loadAdminQr()" class="w-full py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                        Mostrar / Actualizar QR de WhatsApp
                    </button>
                </section>

                @if($business->isFeatureEnabled('anuncios_ia'))
                    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-3">
                        <h2 class="font-bold text-slate-900">📣 Anuncios IA y Redes</h2>
                        <p class="text-xs text-slate-600">Campaña vinculada: <strong>Ref. #{{ $business->sc_project_id }}</strong></p>
                        <button type="button" onclick="switchTab('resumen'); quickPrompt('Créame un anuncio atractivo para publicar hoy en mis redes sociales')"
                            class="w-full py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">
                            ✨ Generar y Programar Anuncio IA
                        </button>
                        <a href="{{ $scConnectUrl }}" target="_blank"
                           class="block text-center py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                            Conectar Facebook / Instagram / TikTok →
                        </a>
                    </section>
                @endif

                @if($business->isFeatureEnabled('google_maps'))
                    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-3">
                        <h2 class="font-bold text-slate-900">📍 Kit Google Maps & Reseñas 5★</h2>
                        <p class="text-xs text-slate-600">{{ $gmapsKit['seo_title'] ?? $business->name }}</p>
                        <a href="{{ $gmapsKit['create_url'] ?? 'https://business.google.com/create' }}" target="_blank"
                           class="block text-center py-2.5 rounded-xl bg-sky-600 text-white text-xs font-bold">
                            Dar de alta en Google Maps →
                        </a>
                        @if(!empty($gmapsKit['review_qr_svg']))
                            <div class="flex justify-center pt-2">
                                <div class="w-36">{!! $gmapsKit['review_qr_svg'] !!}</div>
                            </div>
                        @endif
                    </section>
                @endif
            </div>
        </div>

        {{-- TAB 6: MÓDULOS Y MODO AVANZADO DE SITIO WEB --}}
        <div data-tab-panel="config" class="tab-panel hidden space-y-5 lg:space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
                <h2 class="font-bold text-slate-900 mb-4">🎛️ Módulos Prendibles / Apagables</h2>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach(($business->features ?? []) as $key => $enabled)
                        <label class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100">
                            <span class="text-xs font-semibold text-slate-800">{{ $featureLabels[$key] ?? $key }}</span>
                            <input type="checkbox" {{ $enabled ? 'checked' : '' }} onchange="toggleFeature('{{ $key }}', this.checked)"
                                class="w-4 h-4 accent-sky-600 shrink-0">
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">🎨 Personalización de Sitio Web y Modo Avanzado</h2>
                        <p class="text-xs text-slate-500">Activa el modo avanzado para editar textos, imágenes, colores y secciones de tu sitio público.</p>
                    </div>
                    <label class="inline-flex items-center gap-2.5 px-4 py-2 rounded-xl bg-slate-100 border border-slate-200 cursor-pointer">
                        <input type="checkbox" id="toggle-advanced-mode" {{ $business->advanced_mode ? 'checked' : '' }} onchange="toggleAdvancedMode(this.checked)" class="w-4 h-4 accent-sky-600">
                        <span class="text-xs font-bold text-slate-800">Modo Avanzado</span>
                    </label>
                </div>

                <form id="advanced-landing-form" onsubmit="saveLandingConfig(event)" class="{{ $business->advanced_mode ? '' : 'hidden' }} space-y-5 pt-4 border-t border-slate-200">
                    <div class="grid sm:grid-cols-3 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Color Principal</label>
                            <input type="color" id="adv-primary" value="{{ $business->primary_color }}" class="w-full h-10 rounded-lg border border-slate-300 p-1 cursor-pointer">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Color Secundario</label>
                            <input type="color" id="adv-secondary" value="{{ $business->secondary_color }}" class="w-full h-10 rounded-lg border border-slate-300 p-1 cursor-pointer">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Estilo Visual</label>
                            <select id="adv-style" class="w-full h-10 rounded-lg border border-slate-300 px-3">
                                <option value="moderno" {{ $business->style_preset === 'moderno' ? 'selected' : '' }}>Moderno</option>
                                <option value="elegante" {{ $business->style_preset === 'elegante' ? 'selected' : '' }}>Elegante</option>
                                <option value="vibrante" {{ $business->style_preset === 'vibrante' ? 'selected' : '' }}>Vibrante</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Título Principal (Hero)</label>
                            <input type="text" id="adv-headline" value="{{ $business->landingSetting('hero_headline', '') }}" placeholder="Ej. Realza tu mejor versión" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Subtítulo</label>
                            <input type="text" id="adv-subheadline" value="{{ $business->landingSetting('hero_subheadline', '') }}" placeholder="Descripción atractiva de tu negocio" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Etiqueta Superior (Badge)</label>
                            <input type="text" id="adv-badge" value="{{ $business->landingSetting('hero_badge', '') }}" placeholder="✨ Belleza & Bienestar" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Horario Visible</label>
                            <input type="text" id="adv-hours" value="{{ $business->landingSetting('business_hours', '') }}" placeholder="Lun-Sáb 9am - 8pm" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-slate-700 mb-1">URL de Imagen Principal (opcional)</label>
                            <input type="url" id="adv-hero-img" value="{{ $business->landingSetting('hero_image_url', '') }}" placeholder="https://..." class="w-full rounded-xl border border-slate-300 px-3 py-2.5 lg:py-2">
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-bold text-slate-700 mb-2">Secciones visibles en el sitio público</div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 text-xs">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                                <input type="checkbox" id="adv-show-pillars" {{ $business->landingSetting('show_pillars', true) ? 'checked' : '' }}> Pilares
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                                <input type="checkbox" id="adv-show-gallery" {{ $business->landingSetting('show_gallery', true) ? 'checked' : '' }}> Galería
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                                <input type="checkbox" id="adv-show-reviews" {{ $business->landingSetting('show_reviews', true) ? 'checked' : '' }}> Reseñas
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                                <input type="checkbox" id="adv-show-map" {{ $business->landingSetting('show_map', true) ? 'checked' : '' }}> Mapa
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                                <input type="checkbox" id="adv-show-promos" {{ $business->landingSetting('show_promotions', true) ? 'checked' : '' }}> Promos
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <span id="adv-save-status" class="text-xs text-emerald-700 font-semibold"></span>
                        <button type="submit" class="w-full sm:w-auto px-5 py-3 sm:py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                            Guardar Cambios del Sitio →
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </main>

    {{-- Mobile Bottom Navigation Bar --}}
    <nav aria-label="Navegación rápida móvil"
         class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 safe-bottom shadow-[0_-2px_10px_rgba(15,23,42,0.06)]">
        <div class="grid grid-cols-5">
            <button type="button" onclick="switchTab('resumen')" data-bottom-tab="resumen"
                class="bottom-tab-btn min-h-[58px] px-1 py-1.5 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold text-slate-900 cursor-pointer">
                <span class="text-lg leading-none">📊</span>
                <span class="truncate max-w-full">Resumen</span>
            </button>
            <button type="button" onclick="switchTab('operacion')" data-bottom-tab="operacion"
                class="bottom-tab-btn min-h-[58px] px-1 py-1.5 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold text-slate-500 cursor-pointer">
                <span class="text-lg leading-none">{{ $operacionIcon }}</span>
                <span class="truncate max-w-full">{{ $operacionShort }}</span>
            </button>
            <button type="button" onclick="switchTab('ventas')" data-bottom-tab="ventas"
                class="bottom-tab-btn min-h-[58px] px-1 py-1.5 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold text-slate-500 cursor-pointer">
                <span class="text-lg leading-none">💳</span>
                <span class="truncate max-w-full">Cobro</span>
            </button>
            <button type="button" onclick="switchTab('catalogo')" data-bottom-tab="catalogo"
                class="bottom-tab-btn min-h-[58px] px-1 py-1.5 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold text-slate-500 cursor-pointer">
                <span class="text-lg leading-none">📦</span>
                <span class="truncate max-w-full">Catálogo</span>
            </button>
            <button type="button" onclick="toggleMobileMenu()" data-bottom-tab="more"
                class="bottom-tab-btn min-h-[58px] px-1 py-1.5 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold text-slate-500 cursor-pointer">
                <span class="text-lg leading-none">☰</span>
                <span class="truncate max-w-full">Menú</span>
            </button>
        </div>
    </nav>
</div>
@endsection

@push('scripts')
<script>
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const tabStorageKey = "aisy_tab_{{ $business->slug }}";
let mobileMenuOpen = false;

function setMobileMenuState(open) {
    mobileMenuOpen = open;
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.getElementById('mobile-menu-backdrop');
    const toggleBtn = document.getElementById('mobile-menu-toggle');
    if (!sidebar || !backdrop) return;

    if (open) {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        backdrop.classList.remove('opacity-0', 'pointer-events-none');
        backdrop.classList.add('opacity-100');
        document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
    } else {
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        backdrop.classList.add('opacity-0', 'pointer-events-none');
        backdrop.classList.remove('opacity-100');
        document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
    }
    if (toggleBtn) {
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
}

function toggleMobileMenu() {
    setMobileMenuState(!mobileMenuOpen);
}

function closeMobileMenu() {
    if (mobileMenuOpen) setMobileMenuState(false);
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && mobileMenuOpen) closeMobileMenu();
});

window.addEventListener('resize', () => {
    if (window.innerWidth >= 1024 && mobileMenuOpen) closeMobileMenu();
});

function switchTab(tabName, shouldScroll = true) {
    document.querySelectorAll('.tab-panel').forEach((p) => p.classList.add('hidden'));
    const target = document.querySelector(`[data-tab-panel="${tabName}"]`);
    if (target) target.classList.remove('hidden');

    document.querySelectorAll('.tab-btn').forEach((b) => {
        b.classList.remove('bg-slate-900', 'text-white');
        b.classList.add('text-slate-600', 'hover:bg-slate-100');
    });
    const activeBtn = document.querySelector(`[data-tab-btn="${tabName}"]`);
    if (activeBtn) {
        activeBtn.classList.add('bg-slate-900', 'text-white');
        activeBtn.classList.remove('text-slate-600', 'hover:bg-slate-100');
        const mobileLabel = document.getElementById('mobile-active-tab-label');
        if (mobileLabel && activeBtn.dataset.tabTitle) {
            mobileLabel.textContent = activeBtn.dataset.tabTitle;
        }
    }

    const bottomKey = ['resumen', 'operacion', 'ventas', 'catalogo'].includes(tabName) ? tabName : 'more';
    document.querySelectorAll('.bottom-tab-btn').forEach((b) => {
        const isActive = b.dataset.bottomTab === bottomKey;
        b.classList.toggle('text-slate-900', isActive);
        b.classList.toggle('bg-slate-100/80', isActive);
        b.classList.toggle('text-slate-500', !isActive);
    });

    localStorage.setItem(tabStorageKey, tabName);
    closeMobileMenu();

    if (shouldScroll && window.innerWidth < 1024) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    if (tabName === 'operacion' && window.aisyCalendar) {
        setTimeout(() => window.aisyCalendar.updateSize(), 60);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const savedTab = localStorage.getItem(tabStorageKey) || 'resumen';
    switchTab(savedTab, false);

    const qrTarget = document.getElementById('menu-qr-canvas');
    if (qrTarget && window.QRCode) {
        new QRCode(qrTarget, {
            text: "{{ url("/{$business->slug}#catalogo") }}",
            width: 112,
            height: 112,
            colorDark: "#0f172a",
            colorLight: "#ffffff",
        });
    }
});

@if($business->branch === 'estetica' && $business->isFeatureEnabled('agenda'))
window.aisyCalendar = null;
document.addEventListener('DOMContentLoaded', () => {
    const calEl = document.getElementById('agenda-calendar');
    if (calEl && window.FullCalendar) {
        const initialCalView = window.innerWidth < 768 ? 'timeGridDay' : 'timeGridWeek';
        window.aisyCalendar = new FullCalendar.Calendar(calEl, {
            locale: 'es',
            initialView: initialCalView,
            headerToolbar: { left: 'prev,next today', center: 'title', right: '' },
            slotMinTime: '08:00:00',
            slotMaxTime: '21:00:00',
            allDaySlot: false,
            height: window.innerWidth < 768 ? 440 : 480,
            events: @json($calendarEvents),
        });
        window.aisyCalendar.render();
        const initialBtn = document.querySelector(`.cal-view-btn[data-cal-view="${initialCalView}"]`);
        if (initialBtn) {
            document.querySelectorAll('.cal-view-btn').forEach((el) => {
                el.classList.remove('bg-white', 'text-slate-900', 'shadow-sm');
                el.classList.add('text-slate-700');
            });
            initialBtn.classList.add('bg-white', 'text-slate-900', 'shadow-sm');
            initialBtn.classList.remove('text-slate-700');
        }
    }
});

function setCalView(viewName, btn) {
    if (!window.aisyCalendar) return;
    window.aisyCalendar.changeView(viewName);
    document.querySelectorAll('.cal-view-btn').forEach((el) => {
        el.classList.remove('bg-white', 'text-slate-900', 'shadow-sm');
        el.classList.add('text-slate-700');
    });
    if (btn) {
        btn.classList.add('bg-white', 'text-slate-900', 'shadow-sm');
        btn.classList.remove('text-slate-700');
    }
}
@endif

function downloadMenuQr() {
    const canvas = document.querySelector('#menu-qr-canvas canvas');
    if (!canvas) return;
    const link = document.createElement('a');
    link.download = "menu-qr-{{ $business->slug }}.png";
    link.href = canvas.toDataURL('image/png');
    link.click();
}

async function createCatalogItemFull(e) {
    e.preventDefault();
    await fetch("{{ route('business.admin.catalog', ['slug' => $business->slug]) }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({
            name: document.getElementById('new-cat-name').value,
            type: document.getElementById('new-cat-type').value,
            price: parseFloat(document.getElementById('new-cat-price').value) || 0,
            category: document.getElementById('new-cat-category').value || 'General',
        })
    });
    window.location.reload();
}

async function saveCatalogRow(id, type) {
    const payload = {
        name: document.getElementById(`edit-name-${id}`).value,
        category: document.getElementById(`edit-cat-${id}`).value,
        price: parseFloat(document.getElementById(`edit-price-${id}`).value) || 0,
        active: document.getElementById(`edit-active-${id}`).checked,
    };
    if (type === 'service') {
        payload.duration_minutes = parseInt(document.getElementById(`edit-dur-${id}`)?.value || '45', 10);
    } else {
        payload.stock_qty = parseInt(document.getElementById(`edit-stock-${id}`)?.value || '10', 10);
    }
    await fetch(`{{ url("/{$business->slug}/admin/catalog") }}/${id}`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(payload)
    });
    window.location.reload();
}

async function deleteCatalogRow(id) {
    await fetch(`{{ url("/{$business->slug}/admin/catalog") }}/${id}`, {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }
    });
    window.location.reload();
}

async function toggleFeature(feature, enabled) {
    await fetch("{{ route('business.admin.toggle', ['slug' => $business->slug]) }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ feature, enabled })
    });
    window.location.reload();
}

function syncPosPrice() {
    const sel = document.getElementById('pos-item');
    const opt = sel.options[sel.selectedIndex];
    const customInput = document.getElementById('pos-custom-name');
    document.getElementById('pos-price').value = opt.dataset.price || 150;
    if (sel.value === '0') customInput.classList.remove('hidden');
    else customInput.classList.add('hidden');
}

async function submitAppointment(e) {
    e.preventDefault();
    await fetch("{{ route('business.admin.appointments', ['slug' => $business->slug]) }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({
            customer_name: document.getElementById('appt-customer').value,
            customer_phone: document.getElementById('appt-phone').value,
            service_name: document.getElementById('appt-service').value,
            scheduled_at: document.getElementById('appt-date').value,
        })
    });
    window.location.reload();
}

async function submitPosSale(e) {
    e.preventDefault();
    const sel = document.getElementById('pos-item');
    const opt = sel.options[sel.selectedIndex];
    const customName = document.getElementById('pos-custom-name').value;
    await fetch("{{ route('business.admin.pos_sale', ['slug' => $business->slug]) }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({
            catalog_item_id: parseInt(sel.value, 10) || 0,
            item_name: sel.value === '0' ? customName : (opt.dataset.name || 'Venta'),
            customer_name: document.getElementById('pos-customer').value || 'Cliente Mostrador',
            qty: parseInt(document.getElementById('pos-qty').value, 10) || 1,
            price: parseFloat(document.getElementById('pos-price').value) || 0,
            table_label: document.getElementById('pos-table')?.value || null,
        })
    });
    window.location.reload();
}

async function submitPromotion(e) {
    e.preventDefault();
    await fetch("{{ route('business.admin.promotions', ['slug' => $business->slug]) }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({
            title: document.getElementById('promo-title').value,
            discount_percent: parseFloat(document.getElementById('promo-discount').value) || 15,
            description: document.getElementById('promo-desc').value,
        })
    });
    window.location.reload();
}

async function updateOpStatus(opId, status) {
    await fetch(`{{ url("/{$business->slug}/admin/operations") }}/${opId}/status`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ status })
    });
    window.location.reload();
}

function selectTable(tableName) {
    const input = document.getElementById('pos-table');
    if (input) {
        input.value = tableName;
        input.focus();
    }
}

async function toggleAdvancedMode(enabled) {
    const form = document.getElementById('advanced-landing-form');
    if (enabled) form.classList.remove('hidden');
    else form.classList.add('hidden');

    await fetch("{{ route('business.admin.landing_config', ['slug' => $business->slug]) }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ advanced_mode: enabled })
    });
}

async function saveLandingConfig(e) {
    e.preventDefault();
    const statusEl = document.getElementById('adv-save-status');
    statusEl.textContent = 'Guardando...';
    await fetch("{{ route('business.admin.landing_config', ['slug' => $business->slug]) }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({
            advanced_mode: true,
            primary_color: document.getElementById('adv-primary').value,
            secondary_color: document.getElementById('adv-secondary').value,
            style_preset: document.getElementById('adv-style').value,
            landing_config: {
                hero_headline: document.getElementById('adv-headline').value,
                hero_subheadline: document.getElementById('adv-subheadline').value,
                hero_badge: document.getElementById('adv-badge').value,
                business_hours: document.getElementById('adv-hours').value,
                hero_image_url: document.getElementById('adv-hero-img').value,
                show_pillars: document.getElementById('adv-show-pillars').checked,
                show_gallery: document.getElementById('adv-show-gallery').checked,
                show_reviews: document.getElementById('adv-show-reviews').checked,
                show_map: document.getElementById('adv-show-map').checked,
                show_promotions: document.getElementById('adv-show-promos').checked,
            }
        })
    });
    statusEl.textContent = '✅ Cambios guardados en tu sitio público.';
}

const proactiveInitiatives = @json($proactiveInitiatives ?? []);
let proactiveCursor = proactiveInitiatives.length > 0 ? 1 : 0;
let proactiveFollowupTimer = null;

function appendChat(who, content, options = {}) {
    const log = document.getElementById('chat-log');
    const div = document.createElement('div');
    div.className = who === 'user'
        ? 'p-2.5 rounded-xl bg-slate-900 text-white ml-8'
        : 'p-3 rounded-xl bg-white border border-slate-200 mr-2 space-y-2 shadow-xs';

    if (who === 'user') {
        div.textContent = content;
    } else {
        if (options.badge || options.title) {
            const header = document.createElement('div');
            header.className = 'flex items-center gap-1.5 flex-wrap';
            if (options.badge) {
                const badge = document.createElement('span');
                badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold text-white';
                badge.style.background = 'var(--bp)';
                badge.textContent = options.badge;
                header.appendChild(badge);
            }
            if (options.title) {
                const title = document.createElement('span');
                title.className = 'text-[11px] font-bold text-slate-800';
                title.textContent = options.title;
                header.appendChild(title);
            }
            div.appendChild(header);
        }

        const body = document.createElement('div');
        body.className = 'text-slate-700 leading-relaxed whitespace-pre-line';
        body.textContent = content;
        div.appendChild(body);

        if (options.mediaUrl) {
            const mediaWrap = document.createElement('div');
            mediaWrap.className = 'pt-1';
            const img = document.createElement('img');
            img.src = options.mediaUrl;
            img.alt = 'Anuncio generado';
            img.className = 'w-36 rounded-lg border border-slate-200';
            mediaWrap.appendChild(img);
            div.appendChild(mediaWrap);
        }

        if (Array.isArray(options.actions) && options.actions.length > 0) {
            const actionsWrap = document.createElement('div');
            actionsWrap.className = 'flex flex-wrap gap-1.5 pt-1';
            options.actions.forEach((act) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'text-[11px] font-bold px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-900 hover:text-white hover:border-slate-900 transition-colors cursor-pointer';
                btn.textContent = act.label;
                btn.addEventListener('click', () => runProactiveAction(act.type, act.value));
                actionsWrap.appendChild(btn);
            });
            div.appendChild(actionsWrap);
        }
    }

    log.appendChild(div);
    log.scrollTop = log.scrollHeight;
}

function runProactiveAction(type, value) {
    if (type === 'tab') {
        switchTab(value);
        if (value === 'canales' && typeof loadAdminQr === 'function') {
            loadAdminQr();
        }
        return;
    }
    quickPrompt(value);
}

function proposeNextGrowthTopic(isFollowUp = false) {
    if (!proactiveInitiatives.length) return;
    if (proactiveCursor >= proactiveInitiatives.length) {
        if (isFollowUp) return;
        proactiveCursor = 0;
    }
    const item = proactiveInitiatives[proactiveCursor];
    proactiveCursor += 1;

    const prefix = isFollowUp ? '💡 Aprovechando para hacer crecer tu negocio: ' : '';
    appendChat('ai', prefix + item.message, {
        badge: item.badge,
        title: item.title,
        actions: item.actions || [],
    });
}

function quickPrompt(text) {
    document.getElementById('chat-input').value = text;
    sendAssistant(new Event('submit'));
}

async function sendAssistant(e) {
    e.preventDefault();
    const input = document.getElementById('chat-input');
    const text = input.value.trim();
    if (!text) return;
    input.value = '';
    appendChat('user', text);

    if (proactiveFollowupTimer) {
        clearTimeout(proactiveFollowupTimer);
        proactiveFollowupTimer = null;
    }

    const res = await fetch("{{ route('business.admin.assistant', ['slug' => $business->slug]) }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ text })
    });
    const data = await res.json();
    appendChat('ai', data.reply || 'Listo.', {
        badge: data.badge || null,
        mediaUrl: data.media_url || null,
        actions: data.actions || [],
    });

    if (data.tool_used !== 'proactive_growth_advisor' && proactiveCursor < proactiveInitiatives.length) {
        proactiveFollowupTimer = setTimeout(() => {
            proposeNextGrowthTopic(true);
        }, 1600);
    }
}

async function loadAdminQr() {
    const box = document.getElementById('admin-wa-qr');
    box.innerHTML = '<span class="text-xs text-slate-500">Cargando QR...</span>';
    const res = await fetch("{{ route('business.admin.wa_qr', ['slug' => $business->slug]) }}");
    const data = await res.json();
    if (data.qrcode) {
        box.innerHTML = `<img src="${data.qrcode}" class="w-44 h-44 rounded-xl border">`;
    } else if (data.state === 'open') {
        box.innerHTML = `<span class="text-xs font-bold text-emerald-700">✅ Conectado (${data.connectedPhone || 'activo'})</span>`;
    } else {
        box.innerHTML = `<span class="text-xs text-amber-700">Estado: Desconectado</span>`;
    }
}

async function triggerDeadTimes() {
    closeMobileMenu();
    const res = await fetch("{{ route('business.admin.dead_times', ['slug' => $business->slug]) }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }
    });
    const data = await res.json();
    switchTab('resumen');
    appendChat(
        'ai',
        data.recommended ? `⚡ Tiempo muerto detectado: ${data.message}` : '✅ Demanda saludable hoy.',
        { badge: data.recommended ? 'Alerta proactiva' : 'Estado' }
    );
}
</script>
@endpush
