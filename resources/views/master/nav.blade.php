@php($sections = [
    'master.index' => ['Negocios', 'M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h1m4 0h1M9 11h1m4 0h1M10 21v-4h4v4'],
    'master.users' => ['Usuarios', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 21a8 8 0 0116 0'],
    'master.crm' => ['CRM', 'M4 5h4v14H4zM10 5h4v9h-4zM16 5h4v6h-4z'],
    'master.prospects' => ['Prospectos', 'M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z'],
    'master.billing' => ['Cobros', 'M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7zM3 10h18M7 15h3'],
    'master.status' => ['Servicios', 'M3 12h4l3 8 4-16 3 8h4'],
    'master.audit' => ['Bitácora', 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01'],
    'master.security' => ['Seguridad', 'M12 3l8 3v6c0 5-3.5 8-8 9-4.500-1-8-4-8-9V6l8-3zM9 12l2 2 4-4'],
])
<nav aria-label="Secciones del superadmin" class="flex-1 space-y-1 overflow-y-auto px-3">
    @foreach($sections as $route => [$label, $icon])
        @php($current = request()->routeIs($route))
        <a href="{{ route($route) }}" @if($current) aria-current="page" @endif
            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition-colors {{ $current ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
            {{ $label }}
            @if($route === 'master.status' && $servicesDown)<span class="ml-auto h-2 w-2 rounded-full bg-rose-500"><span class="sr-only">hay fallas</span></span>@endif
        </a>
    @endforeach
</nav>
