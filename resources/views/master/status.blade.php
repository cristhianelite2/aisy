@extends('layouts.master')

@section('title', 'Estado de servicios — Superadmin Aisy')
@section('heading', 'Estado de servicios')
@section('subtitle', 'Se revisa como máximo una vez por minuto.')

@section('actions')
    <a href="{{ route('master.status', ['revisar' => 1]) }}" class="btn btn-primary">Revisar ahora</a>
@endsection

@section('page')
<ul class="grid gap-3 sm:grid-cols-2">
    @foreach($services as $name => $up)
        <li class="card flex items-center gap-4 p-5">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $up ? 'bg-emerald-50' : 'bg-rose-50' }}" aria-hidden="true">
                <span class="h-3 w-3 rounded-full {{ $up ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
            </span>
            <span class="flex-1 font-extrabold">{{ $name }}</span>
            <span class="badge {{ $up ? 'badge-ok' : 'badge-bad' }}">{{ $up ? 'Funcionando' : 'Caído' }}</span>
        </li>
    @endforeach
</ul>
@endsection
