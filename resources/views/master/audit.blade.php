@extends('layouts.master')

@section('title', 'Bitácora — Superadmin Aisy')
@section('heading', 'Bitácora de acciones')
@section('subtitle', 'Lo que cambia algo en Aisy, de todos los usuarios. Horas en UTC.')

@section('actions')
    <form action="{{ route('master.audit') }}" method="GET" class="flex gap-2">
        <select name="usuario" aria-label="Filtrar por usuario" class="input max-w-60">
            <option value="">Todos los usuarios</option>
            @foreach($users as $u)<option value="{{ $u->id }}" @selected((int) request('usuario') === $u->id)>{{ $u->email }}</option>@endforeach
        </select>
        <button type="submit" class="btn btn-primary">Filtrar</button>
    </form>
@endsection

@section('page')
<div class="card overflow-x-auto">
    <table class="w-full text-left text-xs">
        <thead class="border-b border-slate-200 bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
            <tr><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Usuario</th><th class="px-4 py-3">Acción</th><th class="px-4 py-3">IP</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($logs as $log)
                <tr class="hover:bg-slate-50">
                    <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                    <td class="px-4 py-3 font-semibold">
                        {{ $log->user?->email ?? '—' }}
                        @if($log->impersonator)<div class="mt-1"><span class="badge badge-warn">soporte: {{ $log->impersonator->email }}</span></div>@endif
                    </td>
                    <td class="min-w-64 break-words px-4 py-3">
                        @if($log->action === 'login.failed')<span class="badge badge-bad mr-1">Fallido</span>@endif
                        {{ $log->description }}
                    </td>
                    <td class="px-4 py-3 font-mono text-slate-500">{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">Aún no hay acciones registradas.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $logs->links() }}
@endsection
