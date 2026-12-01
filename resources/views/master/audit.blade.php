@extends('layouts.app')

@section('title', 'Bitácora — Superadmin Aisy')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
    @include('master.nav')
    <h1 class="text-2xl font-extrabold">Bitácora de acciones</h1>

    <form action="{{ route('master.audit') }}" method="GET" class="flex flex-wrap gap-3">
        <select name="usuario" aria-label="Filtrar por usuario" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <option value="">Todos los usuarios</option>
            @foreach($users as $u)<option value="{{ $u->id }}" @selected((int) request('usuario') === $u->id)>{{ $u->email }}</option>@endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-bold cursor-pointer">Filtrar</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 text-slate-500 uppercase">
                <tr><th class="p-3">Fecha (UTC)</th><th class="p-3">Usuario</th><th class="p-3">Acción</th><th class="p-3">IP</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="p-3 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="p-3">
                            {{ $log->user?->email ?? '—' }}
                            @if($log->impersonator)<div class="text-amber-700 font-semibold">soporte: {{ $log->impersonator->email }}</div>@endif
                        </td>
                        <td class="p-3 break-words">{{ $log->description }}</td>
                        <td class="p-3">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-4 text-slate-500">Aún no hay acciones registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
