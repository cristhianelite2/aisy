@extends('layouts.master')

@section('title', 'Cuenta Maestra — Aisy')
@section('heading', 'Negocios')
@section('subtitle', 'Cuenta Maestra: todos los negocios y su actividad.')

@section('actions')
    <a href="{{ $odooUrl }}" target="_blank" rel="noopener" class="btn btn-primary">Abrir Odoo →</a>
@endsection

@section('page')
@php($branches = ['estetica' => 'Estética', 'tienda' => 'Tienda', 'comandas' => 'Comandas'])
@php($hex = fn ($color, $default) => preg_match('/^#[0-9a-f]{3,8}$/i', (string) $color) ? $color : $default)

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="stat">
        <div class="stat-label">Negocios activos</div>
        <div class="stat-value">{{ $businesses->where('is_active', true)->count() }}<span class="text-sm font-semibold text-slate-400"> / {{ $businesses->count() }}</span></div>
    </div>
    <div class="stat">
        <div class="stat-label">Cuentas</div>
        <div class="stat-value">{{ $users->count() }}</div>
    </div>
    <div class="stat">
        <div class="stat-label">Operaciones</div>
        <div class="stat-value">{{ number_format($businesses->sum('operations_count')) }}</div>
    </div>
    <a href="{{ route('master.billing') }}" class="stat hover:border-indigo-300">
        <div class="stat-label">Por cobrar</div>
        <div class="stat-value">${{ number_format($pendingTotal, 2) }}</div>
    </a>
</div>

<div class="grid gap-4 xl:grid-cols-2">
    @forelse($businesses as $b)
        <article class="card flex flex-col gap-4 p-5">
            <div class="flex items-start gap-3">
                <span class="avatar" style="background: linear-gradient(135deg, {{ $hex($b->primary_color, '#0ea5e9') }}, {{ $hex($b->secondary_color, '#6366f1') }});" aria-hidden="true">{{ mb_strtoupper(mb_substr($b->name, 0, 1)) }}</span>
                <div class="min-w-0 flex-1">
                    <h2 class="truncate font-extrabold text-slate-900">{{ $b->name }}</h2>
                    <p class="truncate text-xs text-slate-500">{{ $b->owner_name }} · {{ $b->owner_phone }}</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <span class="badge {{ $b->is_active ? 'badge-ok' : 'badge-bad' }}">{{ $b->is_active ? 'Activo' : 'Suspendido' }}</span>
                        <span class="badge badge-muted">{{ $branches[$b->branch] ?? $b->branch }}</span>
                        @if($b->plan_name)<span class="badge badge-info">{{ $b->plan_name }}</span>@endif
                        @if($b->plan_expires_at?->isBefore(today()))<span class="badge badge-warn">Plan vencido</span>@endif
                    </div>
                </div>
            </div>

            <dl class="grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-3 text-center">
                <div><dt class="text-[11px] text-slate-500">Operaciones</dt><dd class="font-extrabold">{{ $b->operations_count }}</dd></div>
                <div><dt class="text-[11px] text-slate-500">Actividades</dt><dd class="font-extrabold">{{ $b->activities_count }}</dd></div>
                <div><dt class="text-[11px] text-slate-500">Compañía Odoo</dt><dd class="font-extrabold">#{{ $b->odoo_company_id ?? '—' }}</dd></div>
            </dl>

            <form action="{{ route('master.businesses.owner', $b) }}" method="POST" class="flex items-end gap-2">
                @csrf @method('PATCH')
                <label class="field min-w-0 flex-1">Cuenta propietaria
                    <select name="user_id" required class="input">
                        <option value="" disabled @selected(!$b->user_id)>Sin cuenta</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected($b->user_id === $u->id)>{{ $u->email }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn btn-soft">Asignar</button>
            </form>

            <details class="rounded-xl border border-slate-200">
                <summary class="flex cursor-pointer items-center justify-between px-3 py-2.5 text-xs font-bold text-slate-700">Módulos <span aria-hidden="true">▾</span></summary>
                <form action="{{ route('master.businesses.features', $b) }}" method="POST" class="space-y-3 border-t border-slate-200 p-3">
                    @csrf @method('PATCH')
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach(array_keys(\App\Models\Business::defaultFeaturesForBranch($b->branch) + ($b->features ?? [])) as $feature)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs font-semibold has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-800">
                                <input type="checkbox" name="features[]" value="{{ $feature }}" @checked($b->isFeatureEnabled($feature)) class="h-4 w-4 accent-indigo-600">
                                {{ \App\Models\Business::featureLabels()[$feature] ?? $feature }}
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-primary w-full">Guardar módulos</button>
                </form>
            </details>

            <div class="mt-auto flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('business.admin', ['slug' => $b->slug]) }}" class="btn btn-primary">Abrir panel</a>
                <a href="{{ route('business.landing', ['slug' => $b->slug]) }}" target="_blank" rel="noopener" class="btn btn-soft">Ver sitio</a>
                <form action="{{ route('master.businesses.toggle', $b) }}" method="POST" class="ml-auto" onsubmit="return confirm('¿Cambiar el estado de este negocio y su página pública?')">
                    @csrf
                    <button type="submit" class="btn {{ $b->is_active ? 'btn-danger' : 'btn-success' }}">{{ $b->is_active ? 'Suspender' : 'Reactivar' }}</button>
                </form>
            </div>
        </article>
    @empty
        <p class="empty xl:col-span-2">Todavía no hay negocios registrados.</p>
    @endforelse
</div>

<section class="card p-5">
    <h2 class="font-extrabold text-slate-900">Actividad reciente</h2>
    <ol class="mt-4 max-h-96 space-y-4 overflow-y-auto">
        @forelse($recentActivities as $act)
            <li class="flex gap-3 text-sm">
                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-indigo-500" aria-hidden="true"></span>
                <div class="min-w-0 flex-1">
                    <div class="font-bold text-slate-900">{{ $act->title }}</div>
                    <div class="text-xs text-slate-500 break-words">{{ $act->business?->name ?? 'Negocio' }} · {{ $act->details }}</div>
                </div>
                <time class="shrink-0 text-[11px] text-slate-400">{{ $act->created_at->format('d/m H:i') }}</time>
            </li>
        @empty
            <li class="text-sm text-slate-500">Sin actividad todavía.</li>
        @endforelse
    </ol>
</section>

<details class="card p-5">
    <summary class="cursor-pointer text-sm font-bold text-slate-700">Acceso a Odoo (solo desde este equipo)</summary>
    <p class="mt-3 text-xs text-slate-600 break-words">
        <code class="font-mono">{{ $odooUrl }}</code> · Usuario: <code class="font-mono">maestro@aisy.ceballosleon.com</code> / <code class="font-mono">AisyMaster2026!</code>
    </p>
</details>
@endsection
