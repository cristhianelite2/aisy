@extends('layouts.app')

@push('head')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style type="text/tailwindcss">
    body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
    @layer components {
        .card { @apply bg-white rounded-2xl border border-slate-200 shadow-sm; }
        .btn { @apply inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-xs font-bold transition-colors cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600; }
        .btn-primary { @apply bg-indigo-600 text-white hover:bg-indigo-700; }
        .btn-soft { @apply bg-slate-100 text-slate-700 hover:bg-slate-200; }
        .btn-danger { @apply bg-rose-50 text-rose-700 hover:bg-rose-100; }
        .btn-success { @apply bg-emerald-600 text-white hover:bg-emerald-700; }
        .btn-warn { @apply bg-amber-100 text-amber-900 hover:bg-amber-200; }
        .input { @apply w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30; }
        .field { @apply block space-y-1 text-xs font-semibold text-slate-600; }
        .badge { @apply inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold; }
        .badge-ok { @apply bg-emerald-50 text-emerald-700; }
        .badge-bad { @apply bg-rose-50 text-rose-700; }
        .badge-warn { @apply bg-amber-50 text-amber-800; }
        .badge-info { @apply bg-indigo-50 text-indigo-700; }
        .badge-muted { @apply bg-slate-100 text-slate-600; }
        .avatar { @apply flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold text-white; }
        .stat { @apply block bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5; }
        .stat-label { @apply text-xs font-semibold text-slate-500; }
        .stat-value { @apply mt-1 text-2xl font-extrabold tracking-tight text-slate-900; }
        .empty { @apply rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500; }
    }
    summary { list-style: none; }
    summary::-webkit-details-marker { display: none; }
    @media (max-width: 1023px) {
        input:not([type="checkbox"]), select, textarea { font-size: 16px !important; }
    }
</style>
@endpush

@section('content')
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2 focus:text-sm focus:font-bold">Saltar al contenido</a>

<header class="lg:hidden sticky top-0 z-30 flex items-center gap-3 bg-slate-950 px-4 py-3 text-white">
    <button type="button" id="master-menu" aria-label="Abrir menú" aria-expanded="false" aria-controls="master-sidebar"
        class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 cursor-pointer">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <span class="text-sm font-extrabold">Aisy · Superadmin</span>
    @if($servicesDown)<a href="{{ route('master.status') }}" class="ml-auto badge bg-rose-500 text-white">{{ count($servicesDown) }} con falla</a>@endif
</header>

<div id="master-backdrop" class="fixed inset-0 z-30 hidden bg-slate-950/50 lg:hidden"></div>

<aside id="master-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full invisible flex-col bg-slate-950 text-slate-300 transition-transform lg:visible lg:translate-x-0">
    <div class="flex items-center gap-3 px-5 py-5">
        <span class="avatar bg-gradient-to-br from-indigo-500 to-sky-400" aria-hidden="true">A</span>
        <div>
            <div class="text-sm font-extrabold text-white">Aisy</div>
            <div class="text-[11px] font-semibold text-slate-400">Superadmin</div>
        </div>
    </div>
    @include('master.nav')
    <div class="space-y-3 border-t border-white/10 p-4">
        <div class="min-w-0">
            <div class="truncate text-xs font-bold text-white">{{ auth()->user()->name }}</div>
            <div class="truncate text-[11px] text-slate-400">{{ auth()->user()->email }}</div>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('home') }}" class="btn flex-1 bg-white/10 text-white hover:bg-white/20">Ver sitio</a>
            <form action="{{ route('logout') }}" method="POST" class="flex-1">
                @csrf
                <button type="submit" class="btn w-full bg-white/10 text-white hover:bg-white/20">Salir</button>
            </form>
        </div>
    </div>
</aside>

<div class="lg:pl-64">
    <main id="contenido" class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-8 lg:py-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">@yield('heading')</h1>
                <p class="mt-1 text-sm text-slate-500">@yield('subtitle')</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">@yield('actions')</div>
        </div>

        @if($servicesDown)
            <div role="alert" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
                <span>⚠️ Servicios caídos: {{ implode(', ', $servicesDown) }}</span>
                <a href="{{ route('master.status') }}" class="btn bg-white text-rose-700 hover:bg-rose-100">Ver estado</a>
            </div>
        @endif
        @if(session('status'))
            <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif
        @if(session('link'))
            <div class="space-y-2 rounded-2xl border border-indigo-200 bg-indigo-50 p-4">
                <label for="access-link" class="block text-sm font-bold text-indigo-900">Envía este enlace solo a esa persona. Sirve una vez, vence en 48 horas y no volverá a mostrarse.</label>
                <input id="access-link" readonly value="{{ session('link') }}" onfocus="this.select()" class="input font-mono">
            </div>
        @endif
        @if($errors->any())
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">{{ $errors->first() }}</div>
        @endif

        @yield('page')
    </main>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const button = document.getElementById('master-menu');
        const sidebar = document.getElementById('master-sidebar');
        const backdrop = document.getElementById('master-backdrop');
        const set = (open) => {
            sidebar.classList.toggle('-translate-x-full', !open);
            sidebar.classList.toggle('invisible', !open);
            backdrop.classList.toggle('hidden', !open);
            button.setAttribute('aria-expanded', open);
        };
        button.addEventListener('click', () => set(button.getAttribute('aria-expanded') !== 'true'));
        backdrop.addEventListener('click', () => set(false));
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape') set(false); });
    })();
</script>
@endpush
