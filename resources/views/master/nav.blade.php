<nav aria-label="Secciones del superadmin" class="flex flex-wrap items-center gap-2">
    @foreach([
        'master.index' => '🏢 Negocios',
        'master.users' => '👥 Usuarios',
        'master.crm' => '📈 CRM',
        'master.prospects' => '🔎 Prospectos',
        'master.billing' => '💳 Cobros',
        'master.status' => '🩺 Servicios',
        'master.audit' => '📜 Bitácora',
        'master.security' => '🔐 Seguridad',
    ] as $route => $label)
        <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif
            class="px-4 py-2 rounded-xl text-xs font-bold {{ request()->routeIs($route) ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">{{ $label }}</a>
    @endforeach
    <form action="{{ route('logout') }}" method="POST" class="ml-auto">
        @csrf
        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:underline cursor-pointer">Cerrar sesión</button>
    </form>
</nav>

@if($servicesDown)
    <div role="alert" class="p-3 rounded-xl bg-rose-600 text-white text-sm font-bold">
        ⚠️ Servicios caídos: {{ implode(', ', $servicesDown) }}.
        <a href="{{ route('master.status') }}" class="underline">Ver estado</a>
    </div>
@endif
@if(session('status'))
    <div role="status" class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">{{ session('status') }}</div>
@endif
@if(session('link'))
    <div class="p-3 rounded-xl bg-sky-50 border border-sky-200 text-xs space-y-1">
        <label for="access-link" class="font-bold block">Envía este enlace solo a esa persona. Sirve una vez, vence en 48 horas y no volverá a mostrarse.</label>
        <input id="access-link" readonly value="{{ session('link') }}" onfocus="this.select()" class="w-full rounded-lg border border-sky-300 bg-white px-2 py-1 font-mono">
    </div>
@endif
@if($errors->any())
    <div role="alert" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">{{ $errors->first() }}</div>
@endif
