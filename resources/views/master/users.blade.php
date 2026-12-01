@extends('layouts.app')

@section('title', 'Usuarios — Superadmin Aisy')

@section('content')
@php($input = 'w-full rounded-xl border border-slate-300 px-3 py-2 text-sm')
<div class="max-w-5xl mx-auto px-4 py-8 space-y-6">
    @include('master.nav')
    <h1 class="text-2xl font-extrabold">Usuarios y cuentas</h1>

    <form action="{{ route('master.users.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 grid gap-3 sm:grid-cols-4">
        @csrf
        <input name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Nombre" aria-label="Nombre" class="{{ $input }}">
        <input name="email" type="email" value="{{ old('email') }}" required placeholder="Correo" aria-label="Correo" class="{{ $input }}">
        <input name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Contraseña (vacía = invitar)" aria-label="Contraseña" class="{{ $input }}">
        <button type="submit" class="rounded-xl bg-slate-900 text-white text-sm font-bold py-2 cursor-pointer">Agregar usuario</button>
        <label class="flex items-center gap-2 text-sm sm:col-span-2">
            <input type="checkbox" name="superadmin" value="1" @checked(old('superadmin'))> Hacerlo superadmin
        </label>
        <input name="current_password" type="password" autocomplete="current-password" placeholder="Tu contraseña (solo para superadmin)" aria-label="Tu contraseña, necesaria para crear un superadmin" class="{{ $input }} sm:col-span-2">
    </form>

    <ul class="space-y-3">
        @foreach($users as $user)
            <li class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                    <div>
                        <span class="font-bold">{{ $user->name }}</span>
                        <span class="text-slate-500">{{ $user->email }}</span>
                        @if($user->is_admin)
                            <span class="ml-1 px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-xs font-bold">Superadmin</span>
                        @elseif(!$user->is_active)
                            <span class="ml-1 px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-xs font-bold">Suspendida</span>
                        @endif
                        <div class="text-xs text-slate-500">{{ $user->businesses_count }} negocio(s)</div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <form action="{{ route('master.users.link', $user) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-2 rounded-xl bg-slate-100 text-xs font-bold cursor-pointer">Enlace de contraseña</button>
                        </form>
                        @unless($user->is_admin)
                            @if($user->is_active)
                                <form action="{{ route('master.users.impersonate', $user) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-2 rounded-xl bg-amber-100 text-amber-900 text-xs font-bold cursor-pointer">Entrar como</button>
                                </form>
                            @endif
                            <form action="{{ route('master.users.toggle', $user) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-2 rounded-xl bg-slate-100 text-xs font-bold cursor-pointer">{{ $user->is_active ? 'Suspender' : 'Reactivar' }}</button>
                            </form>
                        @endunless
                    </div>
                </div>
                @unless($user->is(auth()->user()))
                    <details>
                        <summary class="text-xs font-semibold text-indigo-700 cursor-pointer">{{ $user->is_admin ? 'Quitar superadmin' : 'Hacer superadmin' }}</summary>
                        <form action="{{ route('master.users.role', $user) }}" method="POST" class="mt-3 grid gap-3 sm:grid-cols-2">
                            @csrf
                            <input name="current_password" type="password" required autocomplete="current-password" placeholder="Confirma con tu contraseña" aria-label="Tu contraseña" class="{{ $input }}">
                            <button type="submit" class="rounded-xl bg-indigo-700 text-white text-sm font-bold py-2 cursor-pointer">Confirmar</button>
                        </form>
                    </details>
                @endunless
                <details>
                    <summary class="text-xs font-semibold text-sky-700 cursor-pointer">Editar cuenta</summary>
                    <form action="{{ route('master.users.update', $user) }}" method="POST" class="mt-3 grid gap-3 sm:grid-cols-4">
                        @csrf @method('PATCH')
                        <input name="name" value="{{ $user->name }}" required maxlength="120" aria-label="Nombre" class="{{ $input }}">
                        <input name="email" type="email" value="{{ $user->email }}" required aria-label="Correo" class="{{ $input }}">
                        <input name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Nueva contraseña (opcional)" aria-label="Nueva contraseña" class="{{ $input }}">
                        <button type="submit" class="rounded-xl bg-slate-900 text-white text-sm font-bold py-2 cursor-pointer">Guardar</button>
                    </form>
                </details>
            </li>
        @endforeach
    </ul>
</div>
@endsection
